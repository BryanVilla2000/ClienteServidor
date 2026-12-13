<?php

/**
 * Validador del Módulo Gestionar Productos del Gym
 *
 * SERVIDOR: valida el catálogo de productos (suplementos, bebidas,
 * accesorios, ropa) y las ventas que descuentan stock.
 */

require_once __DIR__ . '/Validator.php';

class ProductValidator
{
    /** SKU: mayúsculas, números y guiones. Ej: SUP-WHEY-01 */
    public const SKU_PATTERN = '/^[A-Z0-9-]{3,20}$/';

    public const CATEGORIES = [
        'supplements' => 'Suplementos',
        'drinks'      => 'Bebidas',
        'accessories' => 'Accesorios',
        'clothing'    => 'Ropa deportiva',
    ];

    public const STATUSES = [
        'active'   => 'Activo',
        'inactive' => 'Inactivo',
    ];

    public const MAX_PRICE = 5000;
    public const MAX_STOCK = 100000;
    public const MAX_SALE_QUANTITY = 100;

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public static function validate(array $data): array
    {
        $errors = [];
        $sku = strtoupper(trim(Validator::str($data, 'sku')));
        if (!preg_match(self::SKU_PATTERN, $sku)) {
            $errors['sku'] = 'El SKU debe tener de 3 a 20 caracteres: letras, números o guiones';
        }
        Validator::requiredText($data, 'name', 'El nombre del producto', 100, $errors);
        Validator::inList($data, 'category', self::CATEGORIES, 'Debe seleccionar una categoría válida', $errors);
        Validator::decimalRange($data, 'price', 'El precio', 0.01, self::MAX_PRICE, $errors);
        Validator::intRange($data, 'stock', 'El stock', 0, self::MAX_STOCK, $errors);
        Validator::intRange($data, 'min_stock', 'El stock mínimo', 0, self::MAX_STOCK, $errors);
        if (isset($data['status'])) {
            Validator::inList($data, 'status', self::STATUSES, 'Estado no válido', $errors);
        }
        return $errors;
    }

    /**
     * Valida una venta: cantidad y comprador opcional
     *
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public static function validateSale(array $data): array
    {
        $errors = [];
        Validator::requiredId($data, 'product_id', 'Producto no válido', $errors);
        Validator::intRange($data, 'quantity', 'La cantidad', 1, self::MAX_SALE_QUANTITY, $errors);
        $member = $data['member_id'] ?? '';
        if ($member !== '' && !Validator::isPositiveInt($member)) {
            $errors['member_id'] = 'Miembro no válido';
        }
        return $errors;
    }

    /**
     * Regla de negocio: no se vende más de lo que hay en stock
     */
    public static function hasStock(int $stock, int $quantity): bool
    {
        return $quantity > 0 && $stock >= $quantity;
    }

    /**
     * Regla de negocio: el producto está en stock bajo
     */
    public static function isLowStock(int $stock, int $minStock): bool
    {
        return $stock <= $minStock;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function normalize(array $data): array
    {
        return [
            'sku'       => strtoupper(trim(Validator::str($data, 'sku'))),
            'name'      => trim(Validator::str($data, 'name')),
            'category'  => Validator::str($data, 'category'),
            'price'     => round((float) $data['price'], 2),
            'stock'     => (int) $data['stock'],
            'min_stock' => (int) $data['min_stock'],
            'status'    => isset($data['status']) ? Validator::str($data, 'status') : 'active',
        ];
    }
}
