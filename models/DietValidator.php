<?php

/**
 * Validador del Módulo de Alimentación - Dieta Semanal
 *
 * Se ejecuta en el SERVIDOR. Valida (lista blanca) todos los datos que
 * envía el CLIENTE antes de que lleguen a la base de datos.
 * No depende de la base de datos, por lo que puede probarse con PHPUnit.
 */

class DietValidator
{
    /** Objetivos permitidos (valor en BD => etiqueta para el CLIENTE) */
    public const GOALS = [
        'weight_loss' => 'Pérdida de peso',
        'muscle_gain' => 'Ganancia muscular',
        'maintenance' => 'Mantenimiento',
        'definition'  => 'Definición',
    ];

    /** Días de la semana (1 = Lunes ... 7 = Domingo) */
    public const DAYS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    /** Tipos de comida permitidos, en el orden en que se muestran */
    public const MEAL_TYPES = [
        'breakfast'   => 'Desayuno',
        'mid_morning' => 'Media mañana',
        'lunch'       => 'Almuerzo',
        'snack'       => 'Merienda',
        'dinner'      => 'Cena',
    ];

    /** Estados permitidos para un plan */
    public const STATUSES = [
        'active'   => 'Activo',
        'inactive' => 'Inactivo',
    ];

    public const MIN_DAILY_CALORIES = 800;
    public const MAX_DAILY_CALORIES = 6000;
    public const MAX_MEAL_CALORIES = 3000;
    public const MAX_MACRO_GRAMS = 1000;

    /**
     * Valida los datos de un plan de dieta enviados por el CLIENTE
     *
     * @param array $data Datos del formulario
     * @return array Errores de validación (campo => mensaje)
     */
    public static function validatePlan(array $data): array
    {
        $errors = [];

        if (!self::isPositiveInt($data['member_id'] ?? null)) {
            $errors['member_id'] = 'Debe seleccionar un miembro';
        }

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            $errors['name'] = 'El nombre del plan es requerido';
        } elseif (mb_strlen($name) > 100) {
            $errors['name'] = 'El nombre no puede superar 100 caracteres';
        }

        if (!array_key_exists((string) ($data['goal'] ?? ''), self::GOALS)) {
            $errors['goal'] = 'Debe seleccionar un objetivo válido';
        }

        if (!self::isValidDate((string) ($data['start_date'] ?? ''))) {
            $errors['start_date'] = 'La fecha de inicio es requerida (AAAA-MM-DD)';
        }

        $calories = $data['daily_calories'] ?? null;
        if (
            !self::isPositiveInt($calories)
            || (int) $calories < self::MIN_DAILY_CALORIES
            || (int) $calories > self::MAX_DAILY_CALORIES
        ) {
            $errors['daily_calories'] = 'Las calorías diarias deben estar entre '
                . self::MIN_DAILY_CALORIES . ' y ' . self::MAX_DAILY_CALORIES;
        }

        if (isset($data['status']) && !array_key_exists((string) $data['status'], self::STATUSES)) {
            $errors['status'] = 'Estado no válido';
        }

        if (mb_strlen((string) ($data['notes'] ?? '')) > 1000) {
            $errors['notes'] = 'Las notas no pueden superar 1000 caracteres';
        }

        return $errors;
    }

    /**
     * Valida los datos de una comida de la dieta enviados por el CLIENTE
     *
     * @param array $data Datos del formulario
     * @return array Errores de validación (campo => mensaje)
     */
    public static function validateMeal(array $data): array
    {
        $errors = [];

        if (!self::isPositiveInt($data['diet_plan_id'] ?? null)) {
            $errors['diet_plan_id'] = 'Plan de dieta no válido';
        }

        $day = $data['day_of_week'] ?? null;
        if (!self::isPositiveInt($day) || !array_key_exists((int) $day, self::DAYS)) {
            $errors['day_of_week'] = 'Debe seleccionar un día de la semana válido';
        }

        if (!array_key_exists((string) ($data['meal_type'] ?? ''), self::MEAL_TYPES)) {
            $errors['meal_type'] = 'Debe seleccionar un tipo de comida válido';
        }

        $description = trim((string) ($data['description'] ?? ''));
        if ($description === '') {
            $errors['description'] = 'La descripción de la comida es requerida';
        } elseif (mb_strlen($description) > 255) {
            $errors['description'] = 'La descripción no puede superar 255 caracteres';
        }

        $calories = $data['calories'] ?? null;
        if (
            !is_numeric($calories)
            || (int) $calories != $calories
            || (int) $calories < 0
            || (int) $calories > self::MAX_MEAL_CALORIES
        ) {
            $errors['calories'] = 'Las calorías deben ser un entero entre 0 y ' . self::MAX_MEAL_CALORIES;
        }

        foreach (['protein_g' => 'Proteínas', 'carbs_g' => 'Carbohidratos', 'fat_g' => 'Grasas'] as $field => $label) {
            $value = $data[$field] ?? '';
            if ($value === '') {
                continue; // Opcional: se guarda como 0
            }
            if (!is_numeric($value) || (float) $value < 0 || (float) $value > self::MAX_MACRO_GRAMS) {
                $errors[$field] = $label . ' debe ser un número entre 0 y ' . self::MAX_MACRO_GRAMS;
            }
        }

        return $errors;
    }

    /**
     * Normaliza los datos de una comida (tipos y valores por defecto)
     *
     * @param array $data Datos ya validados
     * @return array Datos listos para el MODELO
     */
    public static function normalizeMeal(array $data): array
    {
        return [
            'diet_plan_id' => (int) $data['diet_plan_id'],
            'day_of_week'  => (int) $data['day_of_week'],
            'meal_type'    => (string) $data['meal_type'],
            'description'  => trim((string) $data['description']),
            'calories'     => (int) $data['calories'],
            'protein_g'    => self::toDecimal($data['protein_g'] ?? null),
            'carbs_g'      => self::toDecimal($data['carbs_g'] ?? null),
            'fat_g'        => self::toDecimal($data['fat_g'] ?? null),
        ];
    }

    /**
     * Normaliza los datos de un plan (tipos y valores por defecto)
     *
     * @param array $data Datos ya validados
     * @return array Datos listos para el MODELO
     */
    public static function normalizePlan(array $data): array
    {
        $notes = trim((string) ($data['notes'] ?? ''));

        return [
            'member_id'      => (int) $data['member_id'],
            'name'           => trim((string) $data['name']),
            'goal'           => (string) $data['goal'],
            'start_date'     => (string) $data['start_date'],
            'daily_calories' => (int) $data['daily_calories'],
            'notes'          => $notes === '' ? null : $notes,
            'status'         => (string) ($data['status'] ?? 'active'),
        ];
    }

    /**
     * Verifica que un valor sea un entero positivo (acepta strings numéricos)
     *
     * @param mixed $value
     */
    public static function isPositiveInt($value): bool
    {
        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false;
    }

    /**
     * Verifica que una fecha tenga formato AAAA-MM-DD y sea real
     */
    public static function isValidDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    /**
     * Convierte un valor opcional a decimal con 2 cifras
     *
     * @param mixed $value
     */
    private static function toDecimal($value): float
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return 0.0;
        }
        return round((float) $value, 2);
    }
}
