<?php
/**
 * Vista: Agregar Comida a la Dieta Semanal
 *
 * CLIENTE: Formulario que captura la comida y la envía al SERVIDOR
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Agregar Comida - <?php echo htmlspecialchars($plan['name']); ?></h2>

<!-- CLIENTE: Formulario que envía datos al SERVIDOR mediante POST -->
<form method="POST" action="/index.php?controller=diet&action=storeMeal" class="form">
    <input type="hidden" name="diet_plan_id" value="<?php echo htmlspecialchars((string) $plan['id']); ?>">

    <?php require __DIR__ . '/_meal_form.php'; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar Comida</button>
        <a href="/index.php?controller=diet&action=show&id=<?php echo htmlspecialchars((string) $plan['id']); ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
