<?php
/**
 * Vista: Historial de Ventas
 *
 * CLIENTE: últimas ventas registradas por el SERVIDOR.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Historial de Ventas</h2>

<div class="module-summary">
    <div><span>Total vendido</span><strong><?php echo htmlspecialchars('$' . number_format($total, 2)); ?></strong></div>
    <div><span>Ventas mostradas</span><strong><?php echo htmlspecialchars((string) count($sales)); ?></strong></div>
</div>

<div class="actions">
    <a href="/index.php?controller=product&action=index" class="btn btn-secondary">Volver a Productos</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Fecha</th>
            <th>Producto</th>
            <th>Comprador</th>
            <th>Cantidad</th>
            <th>Precio unit.</th>
            <th>Total</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($sales)) : ?>
            <tr><td colspan="6" class="text-center">Todavía no hay ventas</td></tr>
        <?php endif; ?>
        <?php foreach ($sales as $sale) : ?>
            <tr>
                <td><?php echo htmlspecialchars(substr((string) $sale['sold_at'], 0, 16)); ?></td>
                <td><?php echo htmlspecialchars($sale['product_name'] . ' (' . $sale['sku'] . ')'); ?></td>
                <td><?php echo htmlspecialchars($sale['member_name'] ?? 'Cliente no registrado'); ?></td>
                <td><?php echo htmlspecialchars((string) $sale['quantity']); ?></td>
                <td><?php echo htmlspecialchars('$' . number_format((float) $sale['unit_price'], 2)); ?></td>
                <td><strong><?php echo htmlspecialchars('$' . number_format((float) $sale['total'], 2)); ?></strong></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
