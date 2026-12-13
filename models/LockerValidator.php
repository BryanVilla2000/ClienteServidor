<?php

/**
 * Validador del Módulo Gestionar Casilleros
 *
 * SERVIDOR: valida los casilleros y las reglas de asignación a miembros.
 */

require_once __DIR__ . '/Validator.php';

class LockerValidator
{
    /** Código del casillero: letra de zona + guion + número. Ej: A-01, B-120 */
    public const CODE_PATTERN = '/^[A-Z]-\d{2,3}$/';

    public const ZONES = [
        'men'   => 'Vestidor hombres',
        'women' => 'Vestidor mujeres',
        'mixed' => 'Zona mixta',
    ];

    public const SIZES = [
        'small'  => 'Pequeño',
        'medium' => 'Mediano',
        'large'  => 'Grande',
    ];

    public const STATUSES = [
        'available'   => 'Disponible',
        'occupied'    => 'Ocupado',
        'maintenance' => 'Mantenimiento',
    ];

    /** Estados que el usuario puede elegir a mano ("occupied" solo se pone al asignar) */
    public const EDITABLE_STATUSES = [
        'available'   => 'Disponible',
        'maintenance' => 'Mantenimiento',
    ];

    public const MAX_PRICE = 1000;
    public const MAX_ASSIGN_DAYS = 366;

    /**
     * @param array<string, mixed> $data Datos enviados por el CLIENTE
     * @return array<string, string>
     */
    public static function validate(array $data): array
    {
        $errors = [];
        $code = strtoupper(trim(Validator::str($data, 'code')));
        if (!preg_match(self::CODE_PATTERN, $code)) {
            $errors['code'] = 'El código debe tener el formato LETRA-NÚMERO (ej: A-01)';
        }
        Validator::inList($data, 'zone', self::ZONES, 'Debe seleccionar una zona válida', $errors);
        Validator::inList($data, 'size', self::SIZES, 'Debe seleccionar un tamaño válido', $errors);
        Validator::decimalRange($data, 'monthly_price', 'El precio mensual', 0, self::MAX_PRICE, $errors);
        if (isset($data['status'])) {
            Validator::inList($data, 'status', self::EDITABLE_STATUSES, 'Estado no válido', $errors);
        }
        return $errors;
    }

    /**
     * Valida la asignación de un casillero a un miembro
     *
     * @param array<string, mixed> $data Datos del CLIENTE (member_id, assigned_until)
     * @param string $today Fecha actual del SERVIDOR (AAAA-MM-DD)
     * @return array<string, string>
     */
    public static function validateAssignment(array $data, string $today): array
    {
        $errors = [];
        Validator::requiredId($data, 'member_id', 'Debe seleccionar un miembro', $errors);

        $until = Validator::str($data, 'assigned_until');
        if (!Validator::isValidDate($until)) {
            $errors['assigned_until'] = 'La fecha de vencimiento es requerida (AAAA-MM-DD)';
        } else {
            $max = (new DateTime($today))->modify('+' . self::MAX_ASSIGN_DAYS . ' days')->format('Y-m-d');
            if ($until < $today || $until > $max) {
                $errors['assigned_until'] = 'La fecha debe estar entre hoy y ' . $max;
            }
        }
        return $errors;
    }

    /**
     * Regla de negocio: solo se asigna un casillero disponible
     */
    public static function canAssign(string $status): bool
    {
        return $status === 'available';
    }

    /**
     * @param array<string, mixed> $data Datos ya validados
     * @return array<string, mixed>
     */
    public static function normalize(array $data): array
    {
        return [
            'code'          => strtoupper(trim(Validator::str($data, 'code'))),
            'zone'          => Validator::str($data, 'zone'),
            'size'          => Validator::str($data, 'size'),
            'monthly_price' => round((float) $data['monthly_price'], 2),
            'status'        => isset($data['status']) ? Validator::str($data, 'status') : 'available',
        ];
    }
}
