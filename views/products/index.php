<?php
/**
 * Vista: Catálogo de Productos del Gym
 *
 * CLIENTE: productos y stock según el SERVIDOR. Se resaltan los de stock bajo.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Productos del Gym</h2>

<div class="actions">
    <a href="/index.php?controller=product&action=create" class="btn btn-primary">➕ Nuevo Producto</a>
    <a href="/index.php?controller=product&action=sales" class="btn btn-secondary">🧾 Historial de Ventas</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>SKU</th>
            <th>Producto</th>
            <th>Categoría</th>
            <th>Precio</th>
            <th>Stock</th>
            <th>Vendidos</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($products)) : ?>
            <tr><td colspan="8" class="text-center">No hay productos registrados</td></tr>
        <?php endif; ?>
        <?php foreach ($products as $product) : ?>
            <?php
            $id = (string) $product['id'];
            $low = ProductValidator::isLowStock((int) $product['stock'], (int) $product['min_stock']);
            ?>
            <tr>
                <td><code><?php echo htmlspecialchars($product['sku']); ?></code></td>
                <td><?php echo htmlspecialchars($product['name']); ?></td>
                <td><?php echo htmlspecialchars($categories[$product['category']] ?? $product['category']); ?></td>
                <td><?php echo htmlspecialchars('$' . number_format((float) $product['price'], 2)); ?></td>
                <td>
                    <span class="<?php echo htmlspecialchars($low ? 'text-danger' : ''); ?>"><?php echo htmlspecialchars((string) $product['stock']); ?></span>
                    <?php if ($low) : ?>
                        <span class="badge badge-danger">Stock bajo (mín. <?php echo htmlspecialchars((string) $product['min_stock']); ?>)</span>
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars((string) $product['units_sold']); ?></td>
                <td>
                    <span class="badge badge-<?php echo htmlspecialchars($product['status'] === 'active' ? 'success' : 'warning'); ?>">
                        <?php echo htmlspecialchars($product['status'] === 'active' ? 'Activo' : 'Inactivo'); ?>
                    </span>
                </td>
                <td class="actions-cell">
                    <?php if ($product['status'] === 'active' && (int) $product['stock'] > 0) : ?>
                        <a href="/index.php?controller=product&action=sell&id=<?php echo htmlspecialchars($id); ?>" class="btn btn-sm btn-primary">Vender</a>
                    <?php endif; ?>
                    <a href="/index.php?controller=product&action=edit&id=<?php echo htmlspecialchars($id); ?>" class="btn btn-sm btn-secondary">Editar</a>
                    <?php if ((int) $product['units_sold'] === 0) : ?>
                        <a href="/index.php?controller=product&action=delete&id=<?php echo htmlspecialchars($id); ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('¿Eliminar este producto?')">Eliminar</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
