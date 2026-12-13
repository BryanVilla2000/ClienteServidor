<?php
/**
 * Vista: Registrar Entrada
 *
 * CLIENTE: solo envía el miembro y el método. El SERVIDOR decide si el
 * acceso se permite (miembro activo + membresía pagada y vigente).
 */

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/form_helpers.php';
?>

<h2>Registrar Entrada al Gimnasio</h2>

<form method="POST" action="/index.php?controller=access&action=store" class="form">
    <?php
    form_select('member_id', 'Miembro', $members, $values, $errors, 'Seleccione un miembro');
    form_select('method', 'Método de acceso', $methods, $values, $errors);
    ?>

    <p class="form-help">El servidor verifica que el miembro esté activo y que su membresía (módulo Pagos) esté vigente.</p>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Registrar Entrada</button>
        <a href="/index.php?controller=access&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
