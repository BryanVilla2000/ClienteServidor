<?php
/**
 * Vista parcial: Campos del formulario de Plan de Dieta
 *
 * CLIENTE: Se reutiliza en crear y editar. Recibe del SERVIDOR:
 * $members, $goals, $errors y $values (datos actuales del formulario).
 */

$values = $values ?? [];
?>
<div class="form-group">
    <label for="member_id">Miembro *</label>
    <select id="member_id" name="member_id" required
            class="<?php echo htmlspecialchars(isset($errors['member_id']) ? 'error' : ''); ?>">
        <option value="">Seleccione un miembro</option>
        <?php foreach ($members as $member) : ?>
            <option value="<?php echo htmlspecialchars((string) $member['id']); ?>"
                <?php if ((string) ($values['member_id'] ?? '') === (string) $member['id']) : ?>selected<?php endif; ?>>
                <?php echo htmlspecialchars($member['name'] . ' - ' . $member['email']); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['member_id'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['member_id']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="name">Nombre del plan *</label>
    <input type="text" id="name" name="name" required maxlength="100"
           placeholder="Ej: Plan Definición Semana 1"
           value="<?php echo htmlspecialchars((string) ($values['name'] ?? '')); ?>"
           class="<?php echo htmlspecialchars(isset($errors['name']) ? 'error' : ''); ?>">
    <?php if (isset($errors['name'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['name']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="goal">Objetivo *</label>
    <select id="goal" name="goal" required
            class="<?php echo htmlspecialchars(isset($errors['goal']) ? 'error' : ''); ?>">
        <?php foreach ($goals as $goalKey => $goalLabel) : ?>
            <option value="<?php echo htmlspecialchars($goalKey); ?>"
                <?php if (($values['goal'] ?? 'maintenance') === $goalKey) : ?>selected<?php endif; ?>>
                <?php echo htmlspecialchars($goalLabel); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['goal'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['goal']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="start_date">Fecha de inicio de la semana *</label>
    <input type="date" id="start_date" name="start_date" required
           value="<?php echo htmlspecialchars((string) ($values['start_date'] ?? date('Y-m-d'))); ?>"
           class="<?php echo htmlspecialchars(isset($errors['start_date']) ? 'error' : ''); ?>">
    <?php if (isset($errors['start_date'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['start_date']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="daily_calories">Meta de calorías diarias (kcal) *</label>
    <input type="number" id="daily_calories" name="daily_calories" required min="800" max="6000" step="1"
           value="<?php echo htmlspecialchars((string) ($values['daily_calories'] ?? '2000')); ?>"
           class="<?php echo htmlspecialchars(isset($errors['daily_calories']) ? 'error' : ''); ?>">
    <?php if (isset($errors['daily_calories'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['daily_calories']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="notes">Indicaciones / notas</label>
    <textarea id="notes" name="notes" rows="3" maxlength="1000"><?php echo htmlspecialchars((string) ($values['notes'] ?? '')); ?></textarea>
    <?php if (isset($errors['notes'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['notes']); ?></span>
    <?php endif; ?>
</div>
