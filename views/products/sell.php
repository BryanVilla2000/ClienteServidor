<?php
/**
 * Vista: Registrar Venta
 *
 * CLIENTE: envía solo la cantidad y el comprador. El SERVIDOR toma el
 * precio de la base de datos y descuenta el stock en una transacción.
 */

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/form_helpers.php';
?>

<h2>Vender: <?php echo htmlspecialchars($product['name']); ?></h2>

<div class="module-summary">
    <div><span>Precio unitario</span><strong><?php echo htmlspecialchars('$' . number_format((float) $product['price'], 2)); ?></strong></div>
    <div><span>Stock disponible</span><strong><?php echo htmlspecialchars((string) $product['stock']); ?></strong></div>
</div>

<form method="POST" action="/index.php?controller=product&action=storeSale" class="form">
    <input type="hidden" name="product_id" value="<?php echo htmlspecialchars((string) $product['id']); ?>">

    <?php
    form_field('quantity', 'Cantidad', $values, $errors, 'number', ['min' => 1, 'max' => 100]);
    form_select('member_id', 'Comprador (opcional)', $members, $values, $errors, 'Cliente no registrado', false);
    ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Registrar Venta</button>
        <a href="/index.php?controller=product&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
