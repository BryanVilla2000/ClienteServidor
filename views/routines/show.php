<?php
/**
 * Vista: Rutina semanal (ejercicios por día)
 *
 * CLIENTE: el SERVIDOR agrupó los ejercicios por día y sumó las series.
 */

require_once __DIR__ . '/../layouts/header.php';

$routineId = (string) $routine['id'];
?>

<h2>Rutina: <?php echo htmlspecialchars($routine['name']); ?></h2>

<div class="module-summary">
    <div><span>Miembro</span><strong><?php echo htmlspecialchars($routine['member_name']); ?></strong></div>
    <div><span>Objetivo</span><strong><?php echo htmlspecialchars($goals[$routine['goal']] ?? $routine['goal']); ?></strong></div>
    <div><span>Nivel</span><strong><?php echo htmlspecialchars($levels[$routine['level']] ?? $routine['level']); ?></strong></div>
    <div><span>Días/semana</span><strong><?php echo htmlspecialchars((string) $routine['days_per_week']); ?></strong></div>
</div>

<?php if (!empty($routine['notes'])) : ?>
    <p class="module-notes"><?php echo htmlspecialchars($routine['notes']); ?></p>
<?php endif; ?>

<div class="actions">
    <a href="/index.php?controller=routine&action=createExercise&routine_id=<?php echo htmlspecialchars($routineId); ?>" class="btn btn-primary">➕ Agregar Ejercicio</a>
    <a href="/index.php?controller=routine&action=edit&id=<?php echo htmlspecialchars($routineId); ?>" class="btn btn-secondary">Editar Rutina</a>
    <a href="/index.php?controller=routine&action=index" class="btn btn-secondary">Volver</a>
</div>

<div class="routine-week">
    <?php foreach ($days as $dayNumber => $dayLabel) : ?>
        <?php $day = $week[$dayNumber]; ?>
        <div class="routine-day<?php echo htmlspecialchars(empty($day['exercises']) ? ' routine-rest' : ''); ?>">
            <h3>
                <?php echo htmlspecialchars($dayLabel); ?>
                <small><?php echo htmlspecialchars(empty($day['exercises']) ? 'Descanso' : $day['sets'] . ' series'); ?></small>
            </h3>
            <?php foreach ($day['exercises'] as $exercise) : ?>
                <div class="routine-exercise">
                    <strong><?php echo htmlspecialchars($exercise['exercise']); ?></strong>
                    <small>
                        <?php echo htmlspecialchars(($muscleGroups[$exercise['muscle_group']] ?? $exercise['muscle_group'])
                            . ' · ' . $exercise['sets'] . '×' . $exercise['reps']
                            . ($exercise['weight_kg'] !== null ? ' · ' . (float) $exercise['weight_kg'] . ' kg' : '')
                            . ' · descanso ' . $exercise['rest_seconds'] . ' s'); ?>
                    </small>
                    <div class="routine-exercise-actions">
                        <a href="/index.php?controller=routine&action=editExercise&id=<?php echo htmlspecialchars((string) $exercise['id']); ?>">Editar</a>
                        <a href="/index.php?controller=routine&action=deleteExercise&id=<?php echo htmlspecialchars((string) $exercise['id']); ?>"
                           class="link-danger"
                           onclick="return confirm('¿Eliminar este ejercicio?')">Eliminar</a>
                    </div>
                </div>
            <?php endforeach; ?>
            <a class="routine-add" title="Agregar ejercicio"
               href="/index.php?controller=routine&action=createExercise&routine_id=<?php echo htmlspecialchars($routineId . '&day=' . $dayNumber); ?>">+ ejercicio</a>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
