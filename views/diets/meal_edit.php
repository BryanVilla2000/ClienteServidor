<?php
/**
 * Vista: Editar Comida de la Dieta Semanal
 *
 * CLIENTE: Formulario con los datos actuales que el SERVIDOR envió
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Editar Comida - <?php echo htmlspecialchars($plan['name']); ?></h2>

<!-- CLIENTE: Formulario que envía datos al SERVIDOR mediante POST -->
<form method="POST" action="/index.php?controller=diet&action=updateMeal" class="form">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $meal['id']); ?>">

    <?php require __DIR__ . '/_meal_form.php'; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Actualizar Comida</button>
        <a href="/index.php?controller=diet&action=show&id=<?php echo htmlspecialchars((string) $plan['id']); ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
