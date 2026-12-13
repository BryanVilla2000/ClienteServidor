<?php
/**
 * Vista: Crear / Editar Servicio
 *
 * CLIENTE: formulario que envía los datos al SERVIDOR mediante POST.
 */

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/form_helpers.php';

$isEdit = $service !== null;
?>

<h2><?php echo htmlspecialchars($isEdit ? 'Editar Servicio: ' . $service['name'] : 'Nuevo Servicio'); ?></h2>

<form method="POST" action="/index.php?controller=service&action=<?php echo htmlspecialchars($isEdit ? 'update' : 'store'); ?>" class="form">
    <?php if ($isEdit) : ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $service['id']); ?>">
    <?php endif; ?>

    <?php
    form_field('name', 'Nombre del servicio', $values, $errors, 'text', ['maxlength' => 100, 'placeholder' => 'Ej: Masaje deportivo']);
    form_select('category', 'Categoría', $categories, $values, $errors, 'Seleccione una categoría');
    form_field('price', 'Precio ($)', $values, $errors, 'number', ['min' => 0, 'max' => 10000, 'step' => '0.01']);
    form_field('duration_minutes', 'Duración (minutos)', $values, $errors, 'number', ['min' => 5, 'max' => 480], true, 60);
    form_textarea('description', 'Descripción', $values, $errors);
    if ($isEdit) {
        form_select('status', 'Estado', $statuses, $values, $errors);
    }
    ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?php echo htmlspecialchars($isEdit ? 'Actualizar Servicio' : 'Guardar Servicio'); ?></button>
        <a href="/index.php?controller=service&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
