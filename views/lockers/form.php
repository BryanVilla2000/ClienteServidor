<?php
/**
 * Vista: Crear / Editar Casillero
 *
 * CLIENTE: formulario que envía los datos al SERVIDOR mediante POST.
 */

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/form_helpers.php';

$isEdit = $locker !== null;
?>

<h2><?php echo htmlspecialchars($isEdit ? 'Editar Casillero ' . $locker['code'] : 'Nuevo Casillero'); ?></h2>

<form method="POST" action="/index.php?controller=locker&action=<?php echo htmlspecialchars($isEdit ? 'update' : 'store'); ?>" class="form">
    <?php if ($isEdit) : ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $locker['id']); ?>">
    <?php endif; ?>

    <?php
    form_field('code', 'Código (ej: A-01)', $values, $errors, 'text', ['maxlength' => 5, 'placeholder' => 'A-01']);
    form_select('zone', 'Zona', $zones, $values, $errors, 'Seleccione una zona');
    form_select('size', 'Tamaño', $sizes, $values, $errors, null, true, 'medium');
    form_field('monthly_price', 'Precio mensual ($)', $values, $errors, 'number', ['min' => 0, 'max' => 1000, 'step' => '0.01'], true, '5.00');
    ?>

    <?php if ($isEdit && $locker['status'] === 'occupied') : ?>
        <p class="alert alert-info">
            Casillero ocupado por <?php echo htmlspecialchars($locker['member_name'] ?? ''); ?>.
            Para cambiar su estado primero debe liberarlo.
        </p>
    <?php elseif ($isEdit) : ?>
        <?php form_select('status', 'Estado', $statuses, $values, $errors); ?>
    <?php endif; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?php echo htmlspecialchars($isEdit ? 'Actualizar Casillero' : 'Guardar Casillero'); ?></button>
        <a href="/index.php?controller=locker&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
