<?php

/**
 * Modelo de Plan de Dieta Semanal
 *
 * Este modelo representa la capa de acceso a datos para los planes de dieta.
 * Se ejecuta en el SERVIDOR y se comunica con la base de datos.
 * Todas las consultas usan prepared statements (prevención de SQL Injection).
 */

require_once __DIR__ . '/../config/database.php';

class Diet
{
    /** @var PDO */
    private $db;

    public function __construct()
    {
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }

    /**
     * Obtiene todos los planes de dieta con el miembro y resumen de comidas
     *
     * @return array Lista de planes
     */
    public function getAll()
    {
        $sql = "SELECT dp.*, m.name AS member_name, m.email AS member_email,
                       COUNT(dm.id) AS meals_count,
                       COALESCE(SUM(dm.calories), 0) AS week_calories
                FROM diet_plans dp
                INNER JOIN members m ON dp.member_id = m.id
                LEFT JOIN diet_meals dm ON dm.diet_plan_id = dp.id
                GROUP BY dp.id, m.name, m.email
                ORDER BY dp.start_date DESC, dp.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Obtiene un plan de dieta por ID desde el SERVIDOR
     *
     * @param int $id ID del plan
     * @return array|false Datos del plan o false si no existe
     */
    public function getById($id)
    {
        $sql = "SELECT dp.*, m.name AS member_name, m.email AS member_email
                FROM diet_plans dp
                INNER JOIN members m ON dp.member_id = m.id
                WHERE dp.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => (int) $id]);
        return $stmt->fetch();
    }

    /**
     * Crea un nuevo plan de dieta en el SERVIDOR de base de datos
     *
     * @param array $data Datos normalizados del plan
     * @return string ID del plan creado
     */
    public function create($data)
    {
        $sql = "INSERT INTO diet_plans (member_id, name, goal, start_date, daily_calories, notes, status)
                VALUES (:member_id, :name, :goal, :start_date, :daily_calories, :notes, :status)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'member_id'      => $data['member_id'],
            'name'           => $data['name'],
            'goal'           => $data['goal'],
            'start_date'     => $data['start_date'],
            'daily_calories' => $data['daily_calories'],
            'notes'          => $data['notes'],
            'status'         => $data['status'],
        ]);
        return $this->db->lastInsertId();
    }

    /**
     * Actualiza un plan de dieta existente en el SERVIDOR
     *
     * @param int $id ID del plan
     * @param array $data Datos normalizados del plan
     * @return bool True si se actualizó correctamente
     */
    public function update($id, $data)
    {
        $sql = "UPDATE diet_plans
                SET member_id = :member_id, name = :name, goal = :goal, start_date = :start_date,
                    daily_calories = :daily_calories, notes = :notes, status = :status
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id'             => (int) $id,
            'member_id'      => $data['member_id'],
            'name'           => $data['name'],
            'goal'           => $data['goal'],
            'start_date'     => $data['start_date'],
            'daily_calories' => $data['daily_calories'],
            'notes'          => $data['notes'],
            'status'         => $data['status'],
        ]);
    }

    /**
     * Elimina un plan de dieta (y sus comidas, por ON DELETE CASCADE)
     *
     * @param int $id ID del plan
     * @return bool True si se eliminó correctamente
     */
    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM diet_plans WHERE id = :id");
        return $stmt->execute(['id' => (int) $id]);
    }
}
