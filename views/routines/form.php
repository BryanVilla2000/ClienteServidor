<?php
/**
 * Vista: Crear / Editar Rutina
 *
 * CLIENTE: formulario que envía los datos al SERVIDOR mediante POST.
 */

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/form_helpers.php';

$isEdit = $routine !== null;
?>

<h2><?php echo htmlspecialchars($isEdit ? 'Editar Rutina: ' . $routine['name'] : 'Nueva Rutina de Ejercicios'); ?></h2>

<?php if (empty($members)) : ?>
    <div class="alert alert-error">Primero debe registrar al menos un miembro.</div>
<?php endif; ?>

<form method="POST" action="/index.php?controller=routine&action=<?php echo htmlspecialchars($isEdit ? 'update' : 'store'); ?>" class="form">
    <?php if ($isEdit) : ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $routine['id']); ?>">
    <?php endif; ?>

    <?php
    form_select('member_id', 'Miembro', $members, $values, $errors, 'Seleccione un miembro');
    form_field('name', 'Nombre de la rutina', $values, $errors, 'text', ['maxlength' => 100, 'placeholder' => 'Ej: Hipertrofia tren superior']);
    form_select('goal', 'Objetivo', $goals, $values, $errors, null, true, 'hypertrophy');
    form_select('level', 'Nivel', $levels, $values, $errors, null, true, 'beginner');
    form_field('days_per_week', 'Días de entrenamiento por semana', $values, $errors, 'number', ['min' => 1, 'max' => 7], true, 3);
    form_textarea('notes', 'Notas / indicaciones', $values, $errors);
    if ($isEdit) {
        form_select('status', 'Estado', $statuses, $values, $errors);
    }
    ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?php echo htmlspecialchars($isEdit ? 'Actualizar Rutina' : 'Guardar Rutina'); ?></button>
        <a href="/index.php?controller=routine&action=<?php echo htmlspecialchars($isEdit ? 'show&id=' . $routine['id'] : 'index'); ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
