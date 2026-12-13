<?php

/**
 * Modelo de Rutina de Ejercicios
 *
 * Capa de acceso a datos de las rutinas y sus ejercicios por día.
 * Se ejecuta en el SERVIDOR; todas las consultas usan prepared statements.
 */

require_once __DIR__ . '/../config/database.php';

class Routine
{
    /** @var PDO */
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // ------------------------------------------------------------------
    // Rutinas
    // ------------------------------------------------------------------

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll()
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, m.name AS member_name, COUNT(re.id) AS exercises_count
             FROM routines r
             INNER JOIN members m ON r.member_id = m.id
             LEFT JOIN routine_exercises re ON re.routine_id = r.id
             GROUP BY r.id, m.name
             ORDER BY r.status, r.created_at DESC, r.id DESC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @param int $id
     * @return array<string, mixed>|false
     */
    public function getById($id)
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, m.name AS member_name
             FROM routines r
             INNER JOIN members m ON r.member_id = m.id
             WHERE r.id = :id"
        );
        $stmt->execute(['id' => (int) $id]);
        return $stmt->fetch();
    }

    /**
     * @param array<string, mixed> $data
     * @return string
     */
    public function create($data)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO routines (member_id, name, goal, level, days_per_week, notes, status)
             VALUES (:member_id, :name, :goal, :level, :days_per_week, :notes, :status)"
        );
        $stmt->execute($data);
        return $this->db->lastInsertId();
    }

    /**
     * @param int $id
     * @param array<string, mixed> $data
     */
    public function update($id, $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE routines
             SET member_id = :member_id, name = :name, goal = :goal, level = :level,
                 days_per_week = :days_per_week, notes = :notes, status = :status
             WHERE id = :id"
        );
        return $stmt->execute(array_merge($data, ['id' => (int) $id]));
    }

    /**
     * Elimina la rutina y sus ejercicios (ON DELETE CASCADE)
     *
     * @param int $id
     */
    public function delete($id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM routines WHERE id = :id");
        return $stmt->execute(['id' => (int) $id]);
    }

    // ------------------------------------------------------------------
    // Ejercicios de la rutina
    // ------------------------------------------------------------------

    /**
     * @param int $routineId
     * @return array<int, array<string, mixed>>
     */
    public function getExercises($routineId)
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM routine_exercises WHERE routine_id = :routine_id ORDER BY day_of_week, id"
        );
        $stmt->execute(['routine_id' => (int) $routineId]);
        return $stmt->fetchAll();
    }

    /**
     * @param int $id
     * @return array<string, mixed>|false
     */
    public function getExerciseById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM routine_exercises WHERE id = :id");
        $stmt->execute(['id' => (int) $id]);
        return $stmt->fetch();
    }

    /**
     * @param array<string, mixed> $data
     * @return string
     */
    public function createExercise($data)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO routine_exercises
                (routine_id, day_of_week, exercise, muscle_group, sets, reps, rest_seconds, weight_kg)
             VALUES (:routine_id, :day_of_week, :exercise, :muscle_group, :sets, :reps, :rest_seconds, :weight_kg)"
        );
        $stmt->execute($data);
        return $this->db->lastInsertId();
    }

    /**
     * El ejercicio solo se actualiza dentro de su propia rutina
     *
     * @param int $id
     * @param array<string, mixed> $data
     */
    public function updateExercise($id, $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE routine_exercises
             SET day_of_week = :day_of_week, exercise = :exercise, muscle_group = :muscle_group,
                 sets = :sets, reps = :reps, rest_seconds = :rest_seconds, weight_kg = :weight_kg
             WHERE id = :id AND routine_id = :routine_id"
        );
        return $stmt->execute(array_merge($data, ['id' => (int) $id]));
    }

    /**
     * @param int $id
     */
    public function deleteExercise($id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM routine_exercises WHERE id = :id");
        return $stmt->execute(['id' => (int) $id]);
    }
}
