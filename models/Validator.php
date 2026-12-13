<?php

/**
 * Reglas de validación compartidas por los módulos del gimnasio
 *
 * Se ejecutan en el SERVIDOR: todo dato que envía el CLIENTE se revisa
 * con estas reglas (lista blanca) antes de llegar a la base de datos.
 * No dependen de la base de datos, por lo que se prueban con PHPUnit.
 */

class Validator
{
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
     *
     * @param mixed $date
     */
    public static function isValidDate($date): bool
    {
        if (!is_string($date)) {
            return false;
        }
        $parsed = DateTime::createFromFormat('Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    /**
     * Texto obligatorio con longitud máxima
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $errors
     */
    public static function requiredText(array $data, string $field, string $label, int $max, array &$errors): void
    {
        $value = trim(self::str($data, $field));
        if ($value === '') {
            $errors[$field] = $label . ' es requerido';
        } elseif (mb_strlen($value) > $max) {
            $errors[$field] = $label . ' no puede superar ' . $max . ' caracteres';
        }
    }

    /**
     * Texto opcional con longitud máxima
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $errors
     */
    public static function optionalText(array $data, string $field, string $label, int $max, array &$errors): void
    {
        if (mb_strlen(trim(self::str($data, $field))) > $max) {
            $errors[$field] = $label . ' no puede superar ' . $max . ' caracteres';
        }
    }

    /**
     * Entero dentro de un rango (obligatorio u opcional)
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $errors
     */
    public static function intRange(
        array $data,
        string $field,
        string $label,
        int $min,
        int $max,
        array &$errors,
        bool $required = true
    ): void {
        $value = $data[$field] ?? '';
        if (!$required && $value === '') {
            return;
        }
        $int = filter_var($value, FILTER_VALIDATE_INT);
        if ($int === false || $int < $min || $int > $max) {
            $errors[$field] = $label . ' debe ser un entero entre ' . $min . ' y ' . $max;
        }
    }

    /**
     * Número decimal (máximo 2 decimales) dentro de un rango
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $errors
     */
    public static function decimalRange(
        array $data,
        string $field,
        string $label,
        float $min,
        float $max,
        array &$errors,
        bool $required = true
    ): void {
        $value = $data[$field] ?? '';
        if (!$required && $value === '') {
            return;
        }
        if (
            !is_string($value) && !is_int($value) && !is_float($value)
            || !preg_match('/^\d+(\.\d{1,2})?$/', (string) $value)
            || (float) $value < $min
            || (float) $value > $max
        ) {
            $errors[$field] = $label . ' debe ser un número entre ' . $min . ' y ' . $max . ' (máx. 2 decimales)';
        }
    }

    /**
     * Valor que debe pertenecer a una lista blanca
     *
     * @param array<string, mixed> $data
     * @param array<int|string, string> $allowed
     * @param array<string, string> $errors
     */
    public static function inList(array $data, string $field, array $allowed, string $message, array &$errors): void
    {
        if (!array_key_exists(self::str($data, $field), $allowed)) {
            $errors[$field] = $message;
        }
    }

    /**
     * ID obligatorio (entero positivo)
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $errors
     */
    public static function requiredId(array $data, string $field, string $message, array &$errors): void
    {
        if (!self::isPositiveInt($data[$field] ?? null)) {
            $errors[$field] = $message;
        }
    }

    /**
     * Obtiene un campo como string (los arrays u objetos se tratan como vacío)
     *
     * @param array<string, mixed> $data
     */
    public static function str(array $data, string $field): string
    {
        $value = $data[$field] ?? '';
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * Texto limpio o null si viene vacío
     *
     * @param array<string, mixed> $data
     */
    public static function nullableText(array $data, string $field): ?string
    {
        $value = trim(self::str($data, $field));
        return $value === '' ? null : $value;
    }
}
