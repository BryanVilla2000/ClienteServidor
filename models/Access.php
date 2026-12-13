<?php

/**
 * Modelo de Acceso (entradas y salidas del gimnasio)
 *
 * Capa de acceso a datos del control de accesos. Los registros no se
 * editan ni se eliminan: funcionan como bitácora de auditoría.
 * Se ejecuta en el SERVIDOR; todas las consultas usan prepared statements.
 */

require_once __DIR__ . '/../config/database.php';

class Access
{
    /** @var PDO */
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Registros de un día (AAAA-MM-DD), del más reciente al más antiguo
     *
     * @param string $date
     * @return array<int, array<string, mixed>>
     */
    public function getByDate($date)
    {
        $stmt = $this->db->prepare(
            "SELECT a.*, m.name AS member_name
             FROM access_logs a
             INNER JOIN members m ON a.member_id = m.id
             WHERE CAST(a.check_in AS DATE) = CAST(:day AS DATE)
             ORDER BY a.check_in DESC, a.id DESC"
        );
        $stmt->execute(['day' => $date]);
        return $stmt->fetchAll();
    }

    /**
     * Resumen del día: permitidos, denegados y personas dentro ahora
     *
     * @param string $date
     * @return array<string, int>
     */
    public function summary($date)
    {
        $stmt = $this->db->prepare(
            "SELECT
                COUNT(*) FILTER (WHERE result = 'granted') AS granted,
                COUNT(*) FILTER (WHERE result = 'denied') AS denied,
                (SELECT COUNT(*) FROM access_logs WHERE result = 'granted' AND check_out IS NULL) AS inside
             FROM access_logs
             WHERE CAST(check_in AS DATE) = CAST(:day AS DATE)"
        );
        $stmt->execute(['day' => $date]);
        $row = $stmt->fetch();
        return [
            'granted' => (int) ($row['granted'] ?? 0),
            'denied'  => (int) ($row['denied'] ?? 0),
            'inside'  => (int) ($row['inside'] ?? 0),
        ];
    }

    /**
     * @param int $id
     * @return array<string, mixed>|false
     */
    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM access_logs WHERE id = :id");
        $stmt->execute(['id' => (int) $id]);
        return $stmt->fetch();
    }

    /**
     * Último día cubierto por los pagos del miembro (o null si no tiene pagos)
     *
     * @param int $memberId
     * @return string|null
     */
    public function membershipUntil($memberId)
    {
        $stmt = $this->db->prepare(
            "SELECT MAX(p.payment_date + mt.duration_days - 1)
             FROM payments p
             INNER JOIN membership_types mt ON p.membership_type_id = mt.id
             WHERE p.member_id = :member_id"
        );
        $stmt->execute(['member_id' => (int) $memberId]);
        $until = $stmt->fetchColumn();
        return $until === false || $until === null ? null : (string) $until;
    }

    /**
     * Indica si el miembro ya está dentro (entrada permitida sin salida)
     *
     * @param int $memberId
     */
    public function isInside($memberId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM access_logs WHERE member_id = :member_id AND result = 'granted' AND check_out IS NULL"
        );
        $stmt->execute(['member_id' => (int) $memberId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * @param int $memberId
     * @param string $method
     * @param string $result
     * @param string|null $reason
     * @return string
     */
    public function registerCheckIn($memberId, $method, $result, $reason)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO access_logs (member_id, method, result, reason)
             VALUES (:member_id, :method, :result, :reason)"
        );
        $stmt->execute([
            'member_id' => (int) $memberId,
            'method'    => $method,
            'result'    => $result,
            'reason'    => $reason,
        ]);
        return $this->db->lastInsertId();
    }

    /**
     * Registra la salida solo si la entrada fue permitida y sigue abierta
     *
     * @param int $id
     */
    public function registerCheckOut($id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE access_logs SET check_out = CURRENT_TIMESTAMP
             WHERE id = :id AND result = 'granted' AND check_out IS NULL"
        );
        $stmt->execute(['id' => (int) $id]);
        return $stmt->rowCount() === 1;
    }
}
