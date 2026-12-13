<?php
/**
 * Vista: Editar Plan de Dieta Semanal
 *
 * CLIENTE: Formulario con los datos actuales que el SERVIDOR envió
 */

require_once __DIR__ . '/../layouts/header.php';

// Si el SERVIDOR devolvió errores, se muestran los datos que envió el CLIENTE
$values = empty($errors) ? $plan : array_merge($plan, $_POST);
?>

<h2>Editar Plan de Dieta: <?php echo htmlspecialchars($plan['name']); ?></h2>

<!-- CLIENTE: Formulario que envía datos al SERVIDOR mediante POST -->
<form method="POST" action="/index.php?controller=diet&action=update" class="form">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $plan['id']); ?>">

    <?php require __DIR__ . '/_plan_form.php'; ?>

    <div class="form-group">
        <label for="status">Estado</label>
        <select id="status" name="status">
            <?php foreach ($statuses as $statusKey => $statusLabel) : ?>
                <option value="<?php echo htmlspecialchars($statusKey); ?>"
                    <?php if (($values['status'] ?? 'active') === $statusKey) : ?>selected<?php endif; ?>>
                    <?php echo htmlspecialchars($statusLabel); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['status'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['status']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Actualizar Plan</button>
        <a href="/index.php?controller=diet&action=show&id=<?php echo htmlspecialchars((string) $plan['id']); ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
