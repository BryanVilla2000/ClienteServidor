<?php

/**
 * Controlador base de los módulos nuevos
 *
 * SERVIDOR: reúne lo que todos los controladores repiten: aceptar
 * escrituras solo por POST, redirigir al CLIENTE y generar la VISTA.
 * Sus métodos son protegidos: el router (is_callable) no deja que el
 * CLIENTE los invoque desde la URL.
 */

require_once __DIR__ . '/../models/Validator.php';
require_once __DIR__ . '/../models/Member.php';

abstract class BaseController
{
    /** Nombre del controlador en la URL (?controller=...) */
    protected const ROUTE = '';

    /**
     * SERVIDOR: Rechaza acciones de escritura que no lleguen por POST
     */
    protected function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            die('Método no permitido');
        }
    }

    /**
     * SERVIDOR: Redirige al CLIENTE a otra acción del módulo
     *
     * @param array<string, mixed> $params
     * @return never
     */
    protected function redirect(string $action, array $params = [])
    {
        $query = http_build_query(array_merge(['controller' => static::ROUTE, 'action' => $action], $params));
        header('Location: /index.php?' . $query);
        exit;
    }

    /**
     * SERVIDOR: Genera la VISTA (HTML) que se envía al CLIENTE
     *
     * @param array<string, mixed> $vars Variables disponibles en la vista
     */
    protected function render(string $view, array $vars = []): void
    {
        $vars['errors'] = $vars['errors'] ?? [];
        extract($vars, EXTR_SKIP);
        require __DIR__ . '/../views/' . $view . '.php';
    }

    /**
     * Miembros para los <select> (id => "Nombre - email")
     *
     * @return array<int, string>
     */
    protected function memberOptions(): array
    {
        $options = [];
        foreach ((new Member())->getAll() as $member) {
            $options[(int) $member['id']] = $member['name'] . ' - ' . $member['email'];
        }
        return $options;
    }

    /**
     * Devuelve el registro con ese ID o redirige al listado con "no encontrado"
     *
     * @param mixed $id ID recibido del CLIENTE
     * @param callable $finder Función del modelo que busca por ID
     * @return array<string, mixed>
     */
    protected function findOrRedirect($id, callable $finder): array
    {
        $row = Validator::isPositiveInt($id) ? $finder($id) : false;
        if (!$row) {
            $this->redirect('index', ['error' => 'not_found']);
        }
        return $row;
    }
}
