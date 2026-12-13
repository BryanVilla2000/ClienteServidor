<?php
/**
 * Vista parcial: Campos del formulario de Comida
 *
 * CLIENTE: Se reutiliza en agregar y editar comida. Recibe del SERVIDOR:
 * $days, $mealTypes, $errors y $meal (datos actuales del formulario).
 */
?>
<div class="form-group">
    <label for="day_of_week">Día de la semana *</label>
    <select id="day_of_week" name="day_of_week" required
            class="<?php echo htmlspecialchars(isset($errors['day_of_week']) ? 'error' : ''); ?>">
        <option value="">Seleccione un día</option>
        <?php foreach ($days as $dayNumber => $dayLabel) : ?>
            <option value="<?php echo htmlspecialchars((string) $dayNumber); ?>"
                <?php if ((int) ($meal['day_of_week'] ?? 0) === $dayNumber) : ?>selected<?php endif; ?>>
                <?php echo htmlspecialchars($dayLabel); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['day_of_week'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['day_of_week']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="meal_type">Comida *</label>
    <select id="meal_type" name="meal_type" required
            class="<?php echo htmlspecialchars(isset($errors['meal_type']) ? 'error' : ''); ?>">
        <option value="">Seleccione el tipo de comida</option>
        <?php foreach ($mealTypes as $typeKey => $typeLabel) : ?>
            <option value="<?php echo htmlspecialchars($typeKey); ?>"
                <?php if ((string) ($meal['meal_type'] ?? '') === $typeKey) : ?>selected<?php endif; ?>>
                <?php echo htmlspecialchars($typeLabel); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['meal_type'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['meal_type']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="description">Descripción / alimentos *</label>
    <input type="text" id="description" name="description" required maxlength="255"
           placeholder="Ej: Pechuga a la plancha con arroz integral"
           value="<?php echo htmlspecialchars((string) ($meal['description'] ?? '')); ?>"
           class="<?php echo htmlspecialchars(isset($errors['description']) ? 'error' : ''); ?>">
    <?php if (isset($errors['description'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['description']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="calories">Calorías (kcal) *</label>
    <input type="number" id="calories" name="calories" required min="0" max="3000" step="1"
           value="<?php echo htmlspecialchars((string) ($meal['calories'] ?? '')); ?>"
           class="<?php echo htmlspecialchars(isset($errors['calories']) ? 'error' : ''); ?>">
    <?php if (isset($errors['calories'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['calories']); ?></span>
    <?php endif; ?>
</div>

<?php foreach (['protein_g' => 'Proteínas (g)', 'carbs_g' => 'Carbohidratos (g)', 'fat_g' => 'Grasas (g)'] as $field => $label) : ?>
    <div class="form-group">
        <label for="<?php echo htmlspecialchars($field); ?>"><?php echo htmlspecialchars($label); ?></label>
        <input type="number" id="<?php echo htmlspecialchars($field); ?>" name="<?php echo htmlspecialchars($field); ?>"
               min="0" max="1000" step="0.01"
               value="<?php echo htmlspecialchars((string) ($meal[$field] ?? '')); ?>"
               class="<?php echo htmlspecialchars(isset($errors[$field]) ? 'error' : ''); ?>">
        <?php if (isset($errors[$field])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors[$field]); ?></span>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
