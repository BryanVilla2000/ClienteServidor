<?php
/**
 * Vista: Lista de Servicios
 *
 * CLIENTE: muestra los servicios que el SERVIDOR obtuvo de la base de datos.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Servicios del Gimnasio</h2>

<div class="actions">
    <a href="/index.php?controller=service&action=create" class="btn btn-primary">➕ Nuevo Servicio</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Servicio</th>
            <th>Categoría</th>
            <th>Precio</th>
            <th>Duración</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($services)) : ?>
            <tr><td colspan="7" class="text-center">No hay servicios registrados</td></tr>
        <?php endif; ?>
        <?php foreach ($services as $service) : ?>
            <tr>
                <td><?php echo htmlspecialchars((string) $service['id']); ?></td>
                <td>
                    <strong><?php echo htmlspecialchars($service['name']); ?></strong>
                    <?php if (!empty($service['description'])) : ?>
                        <br><small><?php echo htmlspecialchars($service['description']); ?></small>
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($categories[$service['category']] ?? $service['category']); ?></td>
                <td><?php echo htmlspecialchars('$' . number_format((float) $service['price'], 2)); ?></td>
                <td><?php echo htmlspecialchars($service['duration_minutes'] . ' min'); ?></td>
                <td>
                    <span class="badge badge-<?php echo htmlspecialchars($service['status'] === 'active' ? 'success' : 'warning'); ?>">
                        <?php echo htmlspecialchars($service['status'] === 'active' ? 'Activo' : 'Inactivo'); ?>
                    </span>
                </td>
                <td class="actions-cell">
                    <a href="/index.php?controller=service&action=edit&id=<?php echo htmlspecialchars((string) $service['id']); ?>" class="btn btn-sm btn-secondary">Editar</a>
                    <a href="/index.php?controller=service&action=delete&id=<?php echo htmlspecialchars((string) $service['id']); ?>"
                       class="btn btn-sm btn-danger"
                       onclick="return confirm('¿Eliminar este servicio?')">Eliminar</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
