<?php

/**
 * Modelo de Producto del Gym
 *
 * Capa de acceso a datos del catálogo de productos y sus ventas.
 * Se ejecuta en el SERVIDOR; todas las consultas usan prepared statements.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/ProductValidator.php';

class Product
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
            "SELECT p.*, COALESCE(SUM(s.quantity), 0) AS units_sold
             FROM products p
             LEFT JOIN product_sales s ON s.product_id = p.id
             GROUP BY p.id
             ORDER BY p.status, p.category, p.name"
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
        $stmt = $this->db->prepare("SELECT * FROM products WHERE id = :id");
        $stmt->execute(['id' => (int) $id]);
        return $stmt->fetch();
    }

    /**
     * @param string $sku
     * @param int|null $excludeId
     */
    public function skuExists($sku, $excludeId = null): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM products WHERE sku = :sku AND id <> :exclude");
        $stmt->execute(['sku' => $sku, 'exclude' => (int) $excludeId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * @param array<string, mixed> $data
     * @return string
     */
    public function create($data)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO products (sku, name, category, price, stock, min_stock, status)
             VALUES (:sku, :name, :category, :price, :stock, :min_stock, :status)"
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
            "UPDATE products
             SET sku = :sku, name = :name, category = :category, price = :price,
                 stock = :stock, min_stock = :min_stock, status = :status
             WHERE id = :id"
        );
        return $stmt->execute(array_merge($data, ['id' => (int) $id]));
    }

    /**
     * Solo se eliminan productos sin ventas (las ventas son historial contable)
     *
     * @param int $id
     */
    public function delete($id): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM products
             WHERE id = :id AND NOT EXISTS (SELECT 1 FROM product_sales WHERE product_id = :id2)"
        );
        $stmt->execute(['id' => (int) $id, 'id2' => (int) $id]);
        return $stmt->rowCount() === 1;
    }

    /**
     * Registra una venta y descuenta el stock en una sola transacción.
     * El precio se toma de la base de datos, nunca del CLIENTE.
     *
     * @param int $productId
     * @param int $quantity
     * @param int|null $memberId
     * @return bool False si no hay stock suficiente o el producto está inactivo
     */
    public function sell($productId, $quantity, $memberId)
    {
        $this->db->beginTransaction();
        try {
            // Bloquea la fila para que dos ventas simultáneas no dejen stock negativo
            $stmt = $this->db->prepare(
                "SELECT price, stock, status FROM products WHERE id = :id FOR UPDATE"
            );
            $stmt->execute(['id' => (int) $productId]);
            $product = $stmt->fetch();

            if (
                !$product
                || $product['status'] !== 'active'
                || !ProductValidator::hasStock((int) $product['stock'], (int) $quantity)
            ) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare("UPDATE products SET stock = stock - :qty WHERE id = :id");
            $stmt->execute(['qty' => (int) $quantity, 'id' => (int) $productId]);

            $stmt = $this->db->prepare(
                "INSERT INTO product_sales (product_id, member_id, quantity, unit_price, total)
                 VALUES (:product_id, :member_id, :quantity, :unit_price, :total)"
            );
            $stmt->execute([
                'product_id' => (int) $productId,
                'member_id'  => $memberId,
                'quantity'   => (int) $quantity,
                'unit_price' => $product['price'],
                'total'      => round((float) $product['price'] * (int) $quantity, 2),
            ]);

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Últimas ventas registradas
     *
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    public function getSales($limit = 50)
    {
        $stmt = $this->db->prepare(
            "SELECT s.*, p.name AS product_name, p.sku, m.name AS member_name
             FROM product_sales s
             INNER JOIN products p ON s.product_id = p.id
             LEFT JOIN members m ON s.member_id = m.id
             ORDER BY s.sold_at DESC, s.id DESC
             LIMIT :limit"
        );
        $stmt->bindValue('limit', (int) $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Total vendido (dinero) de todas las ventas
     */
    public function salesTotal(): float
    {
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(total), 0) FROM product_sales");
        $stmt->execute();
        return (float) $stmt->fetchColumn();
    }
}
