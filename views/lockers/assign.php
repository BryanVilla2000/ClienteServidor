<?php
/**
 * Vista: Asignar Casillero a un Miembro
 *
 * CLIENTE: el SERVIDOR valida que el casillero siga disponible, que el
 * miembro esté activo y que no tenga ya otro casillero.
 */

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/form_helpers.php';
?>

<h2>Asignar Casillero <?php echo htmlspecialchars($locker['code']); ?></h2>

<?php if (empty($members)) : ?>
    <div class="alert alert-error">Primero debe registrar al menos un miembro.</div>
<?php endif; ?>

<form method="POST" action="/index.php?controller=locker&action=storeAssign" class="form">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $locker['id']); ?>">

    <?php
    form_select('member_id', 'Miembro', $members, $values, $errors, 'Seleccione un miembro');
    form_field('assigned_until', 'Asignado hasta', $values, $errors, 'date');
    ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Asignar Casillero</button>
        <a href="/index.php?controller=locker&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
