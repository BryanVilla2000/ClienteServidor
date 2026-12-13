<?php

/**
 * Validador del Módulo Servicios
 *
 * SERVIDOR: valida los servicios adicionales que ofrece el gimnasio
 * (entrenamiento personal, spa, nutrición, fisioterapia...).
 */

require_once __DIR__ . '/Validator.php';

class ServiceValidator
{
    public const CATEGORIES = [
        'personal_training' => 'Entrenamiento personal',
        'nutrition'         => 'Asesoría nutricional',
        'physiotherapy'     => 'Fisioterapia',
        'spa'               => 'Spa / Sauna',
        'evaluation'        => 'Evaluación física',
        'other'             => 'Otro',
    ];

    public const STATUSES = [
        'active'   => 'Activo',
        'inactive' => 'Inactivo',
    ];

    public const MAX_PRICE = 10000;
    public const MIN_DURATION = 5;
    public const MAX_DURATION = 480;

    /**
     * @param array<string, mixed> $data Datos enviados por el CLIENTE
     * @return array<string, string> Errores (campo => mensaje)
     */
    public static function validate(array $data): array
    {
        $errors = [];
        Validator::requiredText($data, 'name', 'El nombre del servicio', 100, $errors);
        Validator::inList($data, 'category', self::CATEGORIES, 'Debe seleccionar una categoría válida', $errors);
        Validator::decimalRange($data, 'price', 'El precio', 0, self::MAX_PRICE, $errors);
        Validator::intRange($data, 'duration_minutes', 'La duración', self::MIN_DURATION, self::MAX_DURATION, $errors);
        Validator::optionalText($data, 'description', 'La descripción', 1000, $errors);
        if (isset($data['status'])) {
            Validator::inList($data, 'status', self::STATUSES, 'Estado no válido', $errors);
        }
        return $errors;
    }

    /**
     * @param array<string, mixed> $data Datos ya validados
     * @return array<string, mixed> Datos listos para el MODELO
     */
    public static function normalize(array $data): array
    {
        return [
            'name'             => trim(Validator::str($data, 'name')),
            'category'         => Validator::str($data, 'category'),
            'price'            => round((float) $data['price'], 2),
            'duration_minutes' => (int) $data['duration_minutes'],
            'description'      => Validator::nullableText($data, 'description'),
            'status'           => isset($data['status']) ? Validator::str($data, 'status') : 'active',
        ];
    }
}
