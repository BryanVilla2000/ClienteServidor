<?php
/**
 * Vista: Lista de Casilleros
 *
 * CLIENTE: estado de cada casillero según el SERVIDOR (disponible, ocupado, mantenimiento).
 */

require_once __DIR__ . '/../layouts/header.php';

$badges = ['available' => 'success', 'occupied' => 'danger', 'maintenance' => 'warning'];
?>

<h2>Gestión de Casilleros</h2>

<div class="module-summary">
    <div><span>Disponibles</span><strong><?php echo htmlspecialchars((string) $counts['available']); ?></strong></div>
    <div><span>Ocupados</span><strong><?php echo htmlspecialchars((string) $counts['occupied']); ?></strong></div>
    <div><span>Mantenimiento</span><strong><?php echo htmlspecialchars((string) $counts['maintenance']); ?></strong></div>
</div>

<div class="actions">
    <a href="/index.php?controller=locker&action=create" class="btn btn-primary">➕ Nuevo Casillero</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Código</th>
            <th>Zona</th>
            <th>Tamaño</th>
            <th>Precio/mes</th>
            <th>Estado</th>
            <th>Asignado a</th>
            <th>Vence</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($lockers)) : ?>
            <tr><td colspan="8" class="text-center">No hay casilleros registrados</td></tr>
        <?php endif; ?>
        <?php foreach ($lockers as $locker) : ?>
            <?php $id = (string) $locker['id']; ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($locker['code']); ?></strong></td>
                <td><?php echo htmlspecialchars($zones[$locker['zone']] ?? $locker['zone']); ?></td>
                <td><?php echo htmlspecialchars($sizes[$locker['size']] ?? $locker['size']); ?></td>
                <td><?php echo htmlspecialchars('$' . number_format((float) $locker['monthly_price'], 2)); ?></td>
                <td>
                    <span class="badge badge-<?php echo htmlspecialchars($badges[$locker['status']] ?? 'warning'); ?>">
                        <?php echo htmlspecialchars($statuses[$locker['status']] ?? $locker['status']); ?>
                    </span>
                </td>
                <td><?php echo htmlspecialchars($locker['member_name'] ?? '—'); ?></td>
                <td class="<?php echo htmlspecialchars(!empty($locker['assigned_until']) && $locker['assigned_until'] < $today ? 'text-danger' : ''); ?>">
                    <?php echo htmlspecialchars($locker['assigned_until'] ?? '—'); ?>
                </td>
                <td class="actions-cell">
                    <?php if ($locker['status'] === 'available') : ?>
                        <a href="/index.php?controller=locker&action=assign&id=<?php echo htmlspecialchars($id); ?>" class="btn btn-sm btn-primary">Asignar</a>
                    <?php elseif ($locker['status'] === 'occupied') : ?>
                        <a href="/index.php?controller=locker&action=release&id=<?php echo htmlspecialchars($id); ?>"
                           class="btn btn-sm btn-success"
                           onclick="return confirm('¿Liberar este casillero?')">Liberar</a>
                    <?php endif; ?>
                    <a href="/index.php?controller=locker&action=edit&id=<?php echo htmlspecialchars($id); ?>" class="btn btn-sm btn-secondary">Editar</a>
                    <?php if ($locker['status'] !== 'occupied') : ?>
                        <a href="/index.php?controller=locker&action=delete&id=<?php echo htmlspecialchars($id); ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('¿Eliminar este casillero?')">Eliminar</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
