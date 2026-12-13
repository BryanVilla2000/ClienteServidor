<?php
/**
 * Vista: Agregar / Editar Ejercicio de una Rutina
 *
 * CLIENTE: formulario que envía los datos al SERVIDOR mediante POST.
 */

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/form_helpers.php';

$isEdit = $exercise !== null;
?>

<h2><?php echo htmlspecialchars(($isEdit ? 'Editar Ejercicio - ' : 'Agregar Ejercicio - ') . $routine['name']); ?></h2>

<form method="POST" action="/index.php?controller=routine&action=<?php echo htmlspecialchars($isEdit ? 'updateExercise' : 'storeExercise'); ?>" class="form">
    <?php if ($isEdit) : ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $exercise['id']); ?>">
    <?php else : ?>
        <input type="hidden" name="routine_id" value="<?php echo htmlspecialchars((string) $routine['id']); ?>">
    <?php endif; ?>

    <?php
    form_select('day_of_week', 'Día', $days, $values, $errors, 'Seleccione un día');
    form_field('exercise', 'Ejercicio', $values, $errors, 'text', ['maxlength' => 100, 'placeholder' => 'Ej: Sentadilla con barra']);
    form_select('muscle_group', 'Grupo muscular', $muscleGroups, $values, $errors, 'Seleccione un grupo muscular');
    form_field('sets', 'Series', $values, $errors, 'number', ['min' => 1, 'max' => 10]);
    form_field('reps', 'Repeticiones', $values, $errors, 'number', ['min' => 1, 'max' => 100]);
    form_field('rest_seconds', 'Descanso (segundos)', $values, $errors, 'number', ['min' => 0, 'max' => 600]);
    form_field('weight_kg', 'Peso (kg, opcional)', $values, $errors, 'number', ['min' => 0, 'max' => 500, 'step' => '0.5'], false);
    ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?php echo htmlspecialchars($isEdit ? 'Actualizar Ejercicio' : 'Guardar Ejercicio'); ?></button>
        <a href="/index.php?controller=routine&action=show&id=<?php echo htmlspecialchars((string) $routine['id']); ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
