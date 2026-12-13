<?php
/**
 * Vista: Crear / Editar Producto
 *
 * CLIENTE: formulario que envía los datos al SERVIDOR mediante POST.
 */

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/form_helpers.php';

$isEdit = $product !== null;
?>

<h2><?php echo htmlspecialchars($isEdit ? 'Editar Producto: ' . $product['name'] : 'Nuevo Producto'); ?></h2>

<form method="POST" action="/index.php?controller=product&action=<?php echo htmlspecialchars($isEdit ? 'update' : 'store'); ?>" class="form">
    <?php if ($isEdit) : ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $product['id']); ?>">
    <?php endif; ?>

    <?php
    form_field('sku', 'SKU (código)', $values, $errors, 'text', ['maxlength' => 20, 'placeholder' => 'SUP-WHEY-01']);
    form_field('name', 'Nombre del producto', $values, $errors, 'text', ['maxlength' => 100]);
    form_select('category', 'Categoría', $categories, $values, $errors, 'Seleccione una categoría');
    form_field('price', 'Precio de venta ($)', $values, $errors, 'number', ['min' => '0.01', 'max' => 5000, 'step' => '0.01']);
    form_field('stock', 'Stock (unidades)', $values, $errors, 'number', ['min' => 0, 'max' => 100000], true, 0);
    form_field('min_stock', 'Stock mínimo (alerta)', $values, $errors, 'number', ['min' => 0, 'max' => 100000]);
    if ($isEdit) {
        form_select('status', 'Estado', $statuses, $values, $errors);
    }
    ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?php echo htmlspecialchars($isEdit ? 'Actualizar Producto' : 'Guardar Producto'); ?></button>
        <a href="/index.php?controller=product&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
