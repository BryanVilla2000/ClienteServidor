<?php
/**
 * Vista: Dieta Semanal (Lunes a Domingo)
 *
 * CLIENTE: Muestra la matriz semanal de comidas que el SERVIDOR armó
 * a partir de la base de datos, con los totales diarios de calorías y macros.
 */

require_once __DIR__ . '/../layouts/header.php';

$planId = (string) $plan['id'];
$target = (int) $plan['daily_calories'];
?>

<h2>Dieta Semanal: <?php echo htmlspecialchars($plan['name']); ?></h2>

<div class="diet-summary">
    <div class="diet-summary-item">
        <span>Miembro</span>
        <strong><?php echo htmlspecialchars($plan['member_name']); ?></strong>
    </div>
    <div class="diet-summary-item">
        <span>Objetivo</span>
        <strong><?php echo htmlspecialchars($goals[$plan['goal']] ?? $plan['goal']); ?></strong>
    </div>
    <div class="diet-summary-item">
        <span>Semana desde</span>
        <strong><?php echo htmlspecialchars($plan['start_date']); ?></strong>
    </div>
    <div class="diet-summary-item">
        <span>Meta diaria</span>
        <strong><?php echo htmlspecialchars($target . ' kcal'); ?></strong>
    </div>
    <div class="diet-summary-item">
        <span>Estado</span>
        <strong><?php echo htmlspecialchars($plan['status'] === 'active' ? 'Activo' : 'Inactivo'); ?></strong>
    </div>
</div>

<?php if (!empty($plan['notes'])) : ?>
    <p><strong>Indicaciones:</strong> <?php echo htmlspecialchars($plan['notes']); ?></p>
<?php endif; ?>

<!-- CLIENTE: Botones que envían peticiones GET al SERVIDOR -->
<div class="actions">
    <a href="/index.php?controller=diet&action=createMeal&plan_id=<?php echo htmlspecialchars($planId); ?>" class="btn btn-primary">➕ Agregar Comida</a>
    <a href="/index.php?controller=diet&action=edit&id=<?php echo htmlspecialchars($planId); ?>" class="btn btn-secondary">Editar Plan</a>
    <a href="/index.php?controller=diet&action=index" class="btn btn-secondary">Volver</a>
</div>

<!-- CLIENTE: Matriz semanal recibida del SERVIDOR (filas = comidas, columnas = días) -->
<div class="diet-week-wrapper">
    <table class="table diet-week">
        <thead>
            <tr>
                <th>Comida</th>
                <?php foreach ($days as $dayLabel) : ?>
                    <th><?php echo htmlspecialchars($dayLabel); ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($mealTypes as $typeKey => $typeLabel) : ?>
                <tr>
                    <td><?php echo htmlspecialchars($typeLabel); ?></td>
                    <?php foreach (array_keys($days) as $dayNumber) : ?>
                        <td>
                            <?php if (isset($grid[$dayNumber][$typeKey])) : ?>
                                <?php $meal = $grid[$dayNumber][$typeKey]; ?>
                                <div class="diet-meal">
                                    <?php echo htmlspecialchars($meal['description']); ?>
                                    <small>
                                        <?php echo htmlspecialchars($meal['calories'] . ' kcal · P ' . (float) $meal['protein_g'] . 'g · C ' . (float) $meal['carbs_g'] . 'g · G ' . (float) $meal['fat_g'] . 'g'); ?>
                                    </small>
                                    <div class="diet-meal-actions">
                                        <a href="/index.php?controller=diet&action=editMeal&id=<?php echo htmlspecialchars((string) $meal['id']); ?>">Editar</a>
                                        <a href="/index.php?controller=diet&action=deleteMeal&id=<?php echo htmlspecialchars((string) $meal['id']); ?>"
                                           class="diet-link-danger"
                                           onclick="return confirm('¿Eliminar esta comida?')">Eliminar</a>
                                    </div>
                                </div>
                            <?php else : ?>
                                <a class="diet-empty" title="Agregar comida"
                                   href="/index.php?controller=diet&action=createMeal&plan_id=<?php echo htmlspecialchars($planId . '&day=' . $dayNumber . '&meal_type=' . $typeKey); ?>">+</a>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            <tr class="diet-total-row">
                <td>Total del día</td>
                <?php foreach (array_keys($days) as $dayNumber) : ?>
                    <?php $dayTotal = $totals[$dayNumber]; ?>
                    <td>
                        <span class="<?php echo htmlspecialchars($dayTotal['calories'] > $target ? 'diet-over' : ''); ?>">
                            <?php echo htmlspecialchars($dayTotal['calories'] . ' / ' . $target . ' kcal'); ?>
                        </span>
                        <small>
                            <?php echo htmlspecialchars('P ' . round($dayTotal['protein_g'], 1) . 'g · C ' . round($dayTotal['carbs_g'], 1) . 'g · G ' . round($dayTotal['fat_g'], 1) . 'g'); ?>
                        </small>
                    </td>
                <?php endforeach; ?>
            </tr>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
