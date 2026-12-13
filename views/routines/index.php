<?php
/**
 * Vista: Lista de Rutinas de Ejercicios
 *
 * CLIENTE: muestra las rutinas que el SERVIDOR obtuvo de la base de datos.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Rutinas de Ejercicios</h2>

<div class="actions">
    <a href="/index.php?controller=routine&action=create" class="btn btn-primary">➕ Nueva Rutina</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Rutina</th>
            <th>Miembro</th>
            <th>Objetivo</th>
            <th>Nivel</th>
            <th>Días/semana</th>
            <th>Ejercicios</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($routines)) : ?>
            <tr><td colspan="9" class="text-center">No hay rutinas registradas</td></tr>
        <?php endif; ?>
        <?php foreach ($routines as $routine) : ?>
            <?php $id = (string) $routine['id']; ?>
            <tr>
                <td><?php echo htmlspecialchars($id); ?></td>
                <td><?php echo htmlspecialchars($routine['name']); ?></td>
                <td><?php echo htmlspecialchars($routine['member_name']); ?></td>
                <td><?php echo htmlspecialchars($goals[$routine['goal']] ?? $routine['goal']); ?></td>
                <td><?php echo htmlspecialchars($levels[$routine['level']] ?? $routine['level']); ?></td>
                <td><?php echo htmlspecialchars((string) $routine['days_per_week']); ?></td>
                <td><?php echo htmlspecialchars((string) $routine['exercises_count']); ?></td>
                <td>
                    <span class="badge badge-<?php echo htmlspecialchars($routine['status'] === 'active' ? 'success' : 'warning'); ?>">
                        <?php echo htmlspecialchars($routine['status'] === 'active' ? 'Activa' : 'Inactiva'); ?>
                    </span>
                </td>
                <td class="actions-cell">
                    <a href="/index.php?controller=routine&action=show&id=<?php echo htmlspecialchars($id); ?>" class="btn btn-sm btn-primary">Ver semana</a>
                    <a href="/index.php?controller=routine&action=edit&id=<?php echo htmlspecialchars($id); ?>" class="btn btn-sm btn-secondary">Editar</a>
                    <a href="/index.php?controller=routine&action=delete&id=<?php echo htmlspecialchars($id); ?>"
                       class="btn btn-sm btn-danger"
                       onclick="return confirm('¿Eliminar esta rutina y todos sus ejercicios?')">Eliminar</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
