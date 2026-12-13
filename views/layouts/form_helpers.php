<?php

/**
 * Ayudantes de formularios para las VISTAS
 *
 * CLIENTE: generan los campos HTML que el usuario llena. Cada valor que
 * viene del SERVIDOR o del usuario pasa por htmlspecialchars() (anti-XSS).
 */

if (!function_exists('form_field')) {
    /**
     * Escapa un valor para HTML
     *
     * @param mixed $value
     */
    function e($value): string
    {
        return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES, 'UTF-8');
    }

    /**
     * Valor actual del campo: lo enviado por el usuario o el valor por defecto
     *
     * @param array<string, mixed> $values
     * @param mixed $default
     */
    function form_value(array $values, string $name, $default = ''): string
    {
        $value = $values[$name] ?? $default;
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * Abre el grupo del campo con su etiqueta
     */
    function form_open_group(string $name, string $label, bool $required): string
    {
        return '<div class="form-group"><label for="' . e($name) . '">'
            . e($label) . ($required ? ' *' : '') . '</label>';
    }

    /**
     * Mensaje de error del SERVIDOR + cierre del grupo
     *
     * @param array<string, string> $errors
     */
    function form_close_group(array $errors, string $name): string
    {
        $html = isset($errors[$name]) ? '<span class="error-message">' . e($errors[$name]) . '</span>' : '';
        return $html . '</div>';
    }

    /**
     * Atributos extra (min, max, step, maxlength, placeholder...)
     *
     * @param array<string, scalar> $attrs
     */
    function form_attrs(array $attrs): string
    {
        $html = '';
        foreach ($attrs as $key => $value) {
            $html .= ' ' . e($key) . '="' . e($value) . '"';
        }
        return $html;
    }

    /**
     * Campo <input> (text, number, date...)
     *
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     * @param array<string, scalar> $attrs
     * @param mixed $default
     */
    function form_field(
        string $name,
        string $label,
        array $values,
        array $errors,
        string $type = 'text',
        array $attrs = [],
        bool $required = true,
        $default = ''
    ): void {
        $html = form_open_group($name, $label, $required)
            . '<input type="' . e($type) . '" id="' . e($name) . '" name="' . e($name) . '"'
            . ' value="' . e(form_value($values, $name, $default)) . '"'
            . (isset($errors[$name]) ? ' class="error"' : '')
            . ($required ? ' required' : '')
            . form_attrs($attrs) . '>'
            . form_close_group($errors, $name);
        echo $html; // cada parte ya pasó por e() = htmlspecialchars()
    }

    /**
     * Campo <select> con lista blanca de opciones
     *
     * @param array<int|string, string> $options valor => etiqueta
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     * @param mixed $default
     */
    function form_select(
        string $name,
        string $label,
        array $options,
        array $values,
        array $errors,
        ?string $placeholder = null,
        bool $required = true,
        $default = ''
    ): void {
        $current = form_value($values, $name, $default);
        $html = form_open_group($name, $label, $required)
            . '<select id="' . e($name) . '" name="' . e($name) . '"'
            . (isset($errors[$name]) ? ' class="error"' : '')
            . ($required ? ' required' : '') . '>';
        if ($placeholder !== null) {
            $html .= '<option value="">' . e($placeholder) . '</option>';
        }
        foreach ($options as $value => $text) {
            $html .= '<option value="' . e($value) . '"' . ((string) $value === $current ? ' selected' : '') . '>'
                . e($text) . '</option>';
        }
        $html .= '</select>' . form_close_group($errors, $name);
        echo $html; // cada parte ya pasó por e() = htmlspecialchars()
    }

    /**
     * Campo <textarea>
     *
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     */
    function form_textarea(string $name, string $label, array $values, array $errors, int $maxlength = 1000): void
    {
        $html = form_open_group($name, $label, false)
            . '<textarea id="' . e($name) . '" name="' . e($name) . '" rows="3" maxlength="' . e($maxlength) . '">'
            . e(form_value($values, $name)) . '</textarea>'
            . form_close_group($errors, $name);
        echo $html; // cada parte ya pasó por e() = htmlspecialchars()
    }
}
