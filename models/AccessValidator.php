<?php

/**
 * Validador del Módulo Gestionar Accesos
 *
 * SERVIDOR: valida el registro de entradas y decide si el acceso se
 * permite o se niega. La decisión la toma SIEMPRE el servidor, nunca el cliente.
 */

require_once __DIR__ . '/Validator.php';

class AccessValidator
{
    public const METHODS = [
        'card'   => 'Tarjeta',
        'qr'     => 'Código QR',
        'manual' => 'Manual (recepción)',
    ];

    public const RESULTS = [
        'granted' => 'Permitido',
        'denied'  => 'Denegado',
    ];

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public static function validateCheckIn(array $data): array
    {
        $errors = [];
        Validator::requiredId($data, 'member_id', 'Debe seleccionar un miembro', $errors);
        Validator::inList($data, 'method', self::METHODS, 'Debe seleccionar un método de acceso válido', $errors);
        return $errors;
    }

    /**
     * Regla de negocio del control de acceso
     *
     * @param string $memberStatus Estado del miembro (active, inactive, suspended)
     * @param string|null $membershipUntil Último día cubierto por sus pagos (AAAA-MM-DD) o null
     * @param string $today Fecha actual del SERVIDOR
     * @return array{result: string, reason: string|null}
     */
    public static function decide(string $memberStatus, ?string $membershipUntil, string $today): array
    {
        if ($memberStatus !== 'active') {
            $label = $memberStatus === 'suspended' ? 'suspendido' : 'inactivo';
            return ['result' => 'denied', 'reason' => 'Miembro ' . $label];
        }
        if ($membershipUntil === null) {
            return ['result' => 'denied', 'reason' => 'No tiene membresía pagada'];
        }
        if ($membershipUntil < $today) {
            return ['result' => 'denied', 'reason' => 'Membresía vencida el ' . $membershipUntil];
        }
        return ['result' => 'granted', 'reason' => null];
    }

    /**
     * Valida el filtro de fecha del historial (vacío = hoy)
     *
     * @param mixed $date
     */
    public static function filterDate($date, string $today): string
    {
        return Validator::isValidDate($date) ? (string) $date : $today;
    }
}
