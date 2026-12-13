<?php

/**
 * Validador del Módulo Gestionar Rutinas de Ejercicios
 *
 * SERVIDOR: valida las rutinas asignadas a miembros y sus ejercicios por día.
 */

require_once __DIR__ . '/Validator.php';

class RoutineValidator
{
    public const GOALS = [
        'strength'    => 'Fuerza',
        'hypertrophy' => 'Hipertrofia',
        'endurance'   => 'Resistencia',
        'weight_loss' => 'Pérdida de peso',
        'flexibility' => 'Flexibilidad',
    ];

    public const LEVELS = [
        'beginner'     => 'Principiante',
        'intermediate' => 'Intermedio',
        'advanced'     => 'Avanzado',
    ];

    public const MUSCLE_GROUPS = [
        'chest'     => 'Pecho',
        'back'      => 'Espalda',
        'legs'      => 'Piernas',
        'shoulders' => 'Hombros',
        'arms'      => 'Brazos',
        'core'      => 'Abdomen / Core',
        'cardio'    => 'Cardio',
        'full_body' => 'Cuerpo completo',
    ];

    public const DAYS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    public const STATUSES = [
        'active'   => 'Activa',
        'inactive' => 'Inactiva',
    ];

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public static function validateRoutine(array $data): array
    {
        $errors = [];
        Validator::requiredId($data, 'member_id', 'Debe seleccionar un miembro', $errors);
        Validator::requiredText($data, 'name', 'El nombre de la rutina', 100, $errors);
        Validator::inList($data, 'goal', self::GOALS, 'Debe seleccionar un objetivo válido', $errors);
        Validator::inList($data, 'level', self::LEVELS, 'Debe seleccionar un nivel válido', $errors);
        Validator::intRange($data, 'days_per_week', 'Los días por semana', 1, 7, $errors);
        Validator::optionalText($data, 'notes', 'Las notas', 1000, $errors);
        if (isset($data['status'])) {
            Validator::inList($data, 'status', self::STATUSES, 'Estado no válido', $errors);
        }
        return $errors;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public static function validateExercise(array $data): array
    {
        $errors = [];
        Validator::requiredId($data, 'routine_id', 'Rutina no válida', $errors);
        Validator::inList($data, 'day_of_week', self::DAYS, 'Debe seleccionar un día válido', $errors);
        Validator::requiredText($data, 'exercise', 'El nombre del ejercicio', 100, $errors);
        Validator::inList($data, 'muscle_group', self::MUSCLE_GROUPS, 'Debe seleccionar un grupo muscular', $errors);
        Validator::intRange($data, 'sets', 'Las series', 1, 10, $errors);
        Validator::intRange($data, 'reps', 'Las repeticiones', 1, 100, $errors);
        Validator::intRange($data, 'rest_seconds', 'El descanso', 0, 600, $errors);
        Validator::decimalRange($data, 'weight_kg', 'El peso', 0, 500, $errors, false);
        return $errors;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function normalizeRoutine(array $data): array
    {
        return [
            'member_id'     => (int) $data['member_id'],
            'name'          => trim(Validator::str($data, 'name')),
            'goal'          => Validator::str($data, 'goal'),
            'level'         => Validator::str($data, 'level'),
            'days_per_week' => (int) $data['days_per_week'],
            'notes'         => Validator::nullableText($data, 'notes'),
            'status'        => isset($data['status']) ? Validator::str($data, 'status') : 'active',
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function normalizeExercise(array $data): array
    {
        $weight = Validator::str($data, 'weight_kg');
        return [
            'routine_id'   => (int) $data['routine_id'],
            'day_of_week'  => (int) $data['day_of_week'],
            'exercise'     => trim(Validator::str($data, 'exercise')),
            'muscle_group' => Validator::str($data, 'muscle_group'),
            'sets'         => (int) $data['sets'],
            'reps'         => (int) $data['reps'],
            'rest_seconds' => (int) $data['rest_seconds'],
            'weight_kg'    => $weight === '' ? null : round((float) $weight, 2),
        ];
    }

    /**
     * Agrupa los ejercicios por día (1..7) y calcula las series por día
     *
     * @param array<int, array<string, mixed>> $exercises
     * @return array<int, array{exercises: array<int, array<string, mixed>>, sets: int}>
     */
    public static function groupByDay(array $exercises): array
    {
        $week = [];
        foreach (array_keys(self::DAYS) as $day) {
            $week[$day] = ['exercises' => [], 'sets' => 0];
        }
        foreach ($exercises as $exercise) {
            $day = (int) $exercise['day_of_week'];
            if (isset($week[$day])) {
                $week[$day]['exercises'][] = $exercise;
                $week[$day]['sets'] += (int) $exercise['sets'];
            }
        }
        return $week;
    }
}
