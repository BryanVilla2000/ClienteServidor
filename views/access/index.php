<?php
/**
 * Vista: Bitácora de Accesos
 *
 * CLIENTE: entradas y salidas del día. El resultado (permitido/denegado)
 * lo decidió el SERVIDOR al registrar la entrada.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Control de Accesos</h2>

<div class="module-summary">
    <div><span>Dentro ahora</span><strong><?php echo htmlspecialchars((string) $summary['inside']); ?></strong></div>
    <div><span>Permitidos (<?php echo htmlspecialchars($date); ?>)</span><strong><?php echo htmlspecialchars((string) $summary['granted']); ?></strong></div>
    <div><span>Denegados (<?php echo htmlspecialchars($date); ?>)</span><strong><?php echo htmlspecialchars((string) $summary['denied']); ?></strong></div>
</div>

<div class="actions">
    <a href="/index.php?controller=access&action=create" class="btn btn-primary">🚪 Registrar Entrada</a>
    <form method="GET" action="/index.php?controller=access&action=index" class="inline-form">
        <input type="hidden" name="controller" value="access">
        <input type="hidden" name="action" value="index">
        <label for="date">Día:</label>
        <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($date); ?>" max="<?php echo htmlspecialchars($today); ?>">
        <button type="submit" class="btn btn-sm btn-secondary">Ver</button>
    </form>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Entrada</th>
            <th>Miembro</th>
            <th>Método</th>
            <th>Resultado</th>
            <th>Salida</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($logs)) : ?>
            <tr><td colspan="6" class="text-center">No hay accesos registrados ese día</td></tr>
        <?php endif; ?>
        <?php foreach ($logs as $log) : ?>
            <tr>
                <td><?php echo htmlspecialchars(substr((string) $log['check_in'], 0, 16)); ?></td>
                <td><?php echo htmlspecialchars($log['member_name']); ?></td>
                <td><?php echo htmlspecialchars($methods[$log['method']] ?? $log['method']); ?></td>
                <td>
                    <?php if ($log['result'] === 'granted') : ?>
                        <span class="badge badge-success">Permitido</span>
                    <?php else : ?>
                        <span class="badge badge-danger">Denegado</span>
                        <br><small><?php echo htmlspecialchars((string) $log['reason']); ?></small>
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($log['check_out'] !== null ? substr((string) $log['check_out'], 0, 16) : ($log['result'] === 'granted' ? 'Dentro' : '—')); ?></td>
                <td class="actions-cell">
                    <?php if ($log['result'] === 'granted' && $log['check_out'] === null) : ?>
                        <a href="/index.php?controller=access&action=checkout&id=<?php echo htmlspecialchars((string) $log['id']); ?>" class="btn btn-sm btn-secondary">Registrar salida</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
