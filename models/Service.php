<?php

/**
 * Modelo de Servicio
 *
 * Capa de acceso a datos de los servicios del gimnasio.
 * Se ejecuta en el SERVIDOR; todas las consultas usan prepared statements.
 */

require_once __DIR__ . '/../config/database.php';

class Service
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
        $stmt = $this->db->prepare("SELECT * FROM services ORDER BY status, category, name");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @param int $id
     * @return array<string, mixed>|false
     */
    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM services WHERE id = :id");
        $stmt->execute(['id' => (int) $id]);
        return $stmt->fetch();
    }

    /**
     * Verifica si ya existe otro servicio con el mismo nombre
     *
     * @param string $name
     * @param int|null $excludeId
     */
    public function nameExists($name, $excludeId = null): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM services WHERE LOWER(name) = LOWER(:name) AND id <> :exclude"
        );
        $stmt->execute(['name' => $name, 'exclude' => (int) $excludeId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * @param array<string, mixed> $data
     * @return string ID creado
     */
    public function create($data)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO services (name, category, price, duration_minutes, description, status)
             VALUES (:name, :category, :price, :duration_minutes, :description, :status)"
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
            "UPDATE services
             SET name = :name, category = :category, price = :price, duration_minutes = :duration_minutes,
                 description = :description, status = :status
             WHERE id = :id"
        );
        return $stmt->execute(array_merge($data, ['id' => (int) $id]));
    }

    /**
     * @param int $id
     */
    public function delete($id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM services WHERE id = :id");
        return $stmt->execute(['id' => (int) $id]);
    }
}
