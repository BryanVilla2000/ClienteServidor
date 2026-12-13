<?php
/**
 * Vista: Crear Plan de Dieta Semanal
 *
 * CLIENTE: Formulario que captura datos del usuario y los envía al SERVIDOR
 */

require_once __DIR__ . '/../layouts/header.php';

$values = $_POST;
?>

<h2>Nuevo Plan de Dieta Semanal</h2>

<?php if (empty($members)) : ?>
    <div class="alert alert-error">Primero debe registrar al menos un miembro.</div>
<?php endif; ?>

<!-- CLIENTE: Formulario que envía datos al SERVIDOR mediante POST -->
<form method="POST" action="/index.php?controller=diet&action=store" class="form">
    <?php require __DIR__ . '/_plan_form.php'; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar Plan</button>
        <a href="/index.php?controller=diet&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
