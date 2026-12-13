<?php

/**
 * Modelo de Casillero
 *
 * Capa de acceso a datos de los casilleros y su asignación a miembros.
 * Se ejecuta en el SERVIDOR; todas las consultas usan prepared statements.
 */

require_once __DIR__ . '/../config/database.php';

class Locker
{
    /** @var PDO */
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll()
    {
        $stmt = $this->db->prepare(
            "SELECT l.*, m.name AS member_name
             FROM lockers l
             LEFT JOIN members m ON l.member_id = m.id
             ORDER BY l.code"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Cantidad de casilleros por estado
     *
     * @return array<string, int>
     */
    public function countByStatus()
    {
        $stmt = $this->db->prepare("SELECT status, COUNT(*) AS total FROM lockers GROUP BY status");
        $stmt->execute();
        $counts = ['available' => 0, 'occupied' => 0, 'maintenance' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    /**
     * @param int $id
     * @return array<string, mixed>|false
     */
    public function getById($id)
    {
        $stmt = $this->db->prepare(
            "SELECT l.*, m.name AS member_name
             FROM lockers l
             LEFT JOIN members m ON l.member_id = m.id
             WHERE l.id = :id"
        );
        $stmt->execute(['id' => (int) $id]);
        return $stmt->fetch();
    }

    /**
     * @param string $code
     * @param int|null $excludeId
     */
    public function codeExists($code, $excludeId = null): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM lockers WHERE code = :code AND id <> :exclude");
        $stmt->execute(['code' => $code, 'exclude' => (int) $excludeId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Casillero que ya tiene asignado un miembro (o false)
     *
     * @param int $memberId
     * @return array<string, mixed>|false
     */
    public function findByMember($memberId)
    {
        $stmt = $this->db->prepare("SELECT * FROM lockers WHERE member_id = :member_id");
        $stmt->execute(['member_id' => (int) $memberId]);
        return $stmt->fetch();
    }

    /**
     * @param array<string, mixed> $data
     * @return string
     */
    public function create($data)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO lockers (code, zone, size, monthly_price, status)
             VALUES (:code, :zone, :size, :monthly_price, :status)"
        );
        $stmt->execute($data);
        return $this->db->lastInsertId();
    }

    /**
     * Actualiza los datos del casillero. Si está ocupado se mantiene ocupado
     * (el estado "occupied" solo cambia al asignar o liberar).
     *
     * @param int $id
     * @param array<string, mixed> $data
     */
    public function update($id, $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE lockers
             SET code = :code, zone = :zone, size = :size, monthly_price = :monthly_price,
                 status = CASE WHEN status = 'occupied' THEN status ELSE :status END
             WHERE id = :id"
        );
        return $stmt->execute(array_merge($data, ['id' => (int) $id]));
    }

    /**
     * Asigna el casillero solo si sigue disponible (evita dos asignaciones a la vez)
     *
     * @param int $id
     * @param int $memberId
     * @param string $until
     * @return bool True si se asignó
     */
    public function assign($id, $memberId, $until): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE lockers
             SET status = 'occupied', member_id = :member_id, assigned_at = CURRENT_DATE, assigned_until = :until
             WHERE id = :id AND status = 'available'"
        );
        $stmt->execute(['id' => (int) $id, 'member_id' => (int) $memberId, 'until' => $until]);
        return $stmt->rowCount() === 1;
    }

    /**
     * @param int $id
     */
    public function release($id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE lockers
             SET status = 'available', member_id = NULL, assigned_at = NULL, assigned_until = NULL
             WHERE id = :id AND status = 'occupied'"
        );
        $stmt->execute(['id' => (int) $id]);
        return $stmt->rowCount() === 1;
    }

    /**
     * Solo se eliminan casilleros que no estén ocupados
     *
     * @param int $id
     */
    public function delete($id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM lockers WHERE id = :id AND status <> 'occupied'");
        $stmt->execute(['id' => (int) $id]);
        return $stmt->rowCount() === 1;
    }
}
