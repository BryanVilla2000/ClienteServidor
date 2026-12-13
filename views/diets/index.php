<?php
/**
 * Vista: Lista de Planes de Dieta Semanal
 *
 * CLIENTE: Esta vista se renderiza en el navegador del usuario.
 * Muestra los planes que el SERVIDOR obtuvo de la base de datos.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Alimentación - Dieta Semanal</h2>

<!-- CLIENTE: Botón que envía petición GET al SERVIDOR -->
<div class="actions">
    <a href="/index.php?controller=diet&action=create" class="btn btn-primary">➕ Nuevo Plan de Dieta</a>
</div>

<!-- CLIENTE: Tabla que muestra datos recibidos del SERVIDOR -->
<table class="table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Plan</th>
            <th>Miembro</th>
            <th>Objetivo</th>
            <th>Inicio</th>
            <th>Kcal/día</th>
            <th>Comidas</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($plans)) : ?>
            <tr>
                <td colspan="9" class="text-center">No hay planes de dieta registrados</td>
            </tr>
        <?php else : ?>
            <?php foreach ($plans as $plan) : ?>
                <tr>
                    <td><?php echo htmlspecialchars((string) $plan['id']); ?></td>
                    <td><?php echo htmlspecialchars($plan['name']); ?></td>
                    <td><?php echo htmlspecialchars($plan['member_name']); ?></td>
                    <td><?php echo htmlspecialchars($goals[$plan['goal']] ?? $plan['goal']); ?></td>
                    <td><?php echo htmlspecialchars($plan['start_date']); ?></td>
                    <td><?php echo htmlspecialchars((string) $plan['daily_calories']); ?></td>
                    <td><?php echo htmlspecialchars($plan['meals_count'] . ' / 35'); ?></td>
                    <td>
                        <span class="badge badge-<?php echo htmlspecialchars($plan['status'] === 'active' ? 'success' : 'warning'); ?>">
                            <?php echo htmlspecialchars($plan['status'] === 'active' ? 'Activo' : 'Inactivo'); ?>
                        </span>
                    </td>
                    <td class="actions-cell">
                        <!-- CLIENTE: Enlaces que envían peticiones al SERVIDOR -->
                        <a href="/index.php?controller=diet&action=show&id=<?php echo htmlspecialchars((string) $plan['id']); ?>" class="btn btn-sm btn-primary">Ver semana</a>
                        <a href="/index.php?controller=diet&action=edit&id=<?php echo htmlspecialchars((string) $plan['id']); ?>" class="btn btn-sm btn-secondary">Editar</a>
                        <a href="/index.php?controller=diet&action=delete&id=<?php echo htmlspecialchars((string) $plan['id']); ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('¿Está seguro de eliminar este plan y todas sus comidas?')">Eliminar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
