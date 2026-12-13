<?php

/**
 * Controlador del Módulo Servicios
 *
 * Recibe las peticiones HTTP del CLIENTE y coordina el MODELO (Service)
 * con la VISTA (views/services). Acciones: index, create, store, edit, update, delete.
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Service.php';
require_once __DIR__ . '/../models/ServiceValidator.php';

class ServiceController extends BaseController
{
    protected const ROUTE = 'service';

    /** @var Service */
    private $model;

    public function __construct()
    {
        $this->model = new Service();
    }

    /**
     * GET: lista de servicios
     */
    public function index()
    {
        $this->render('services/index', [
            'services'   => $this->model->getAll(),
            'categories' => ServiceValidator::CATEGORIES,
        ]);
    }

    /**
     * GET: formulario de nuevo servicio
     */
    public function create()
    {
        $this->render('services/form', ['values' => [], 'service' => null] + $this->formOptions());
    }

    /**
     * POST: guarda un servicio nuevo
     */
    public function store()
    {
        $this->requirePost();
        $errors = $this->validate($_POST);

        if (empty($errors)) {
            $this->model->create(ServiceValidator::normalize($_POST));
            $this->redirect('index', ['success' => 'created']);
        }

        $this->render('services/form', ['values' => $_POST, 'service' => null, 'errors' => $errors]
            + $this->formOptions());
    }

    /**
     * GET: formulario de edición
     */
    public function edit()
    {
        $service = $this->findOrRedirect($_GET['id'] ?? null, [$this->model, 'getById']);
        $this->render('services/form', ['values' => $service, 'service' => $service] + $this->formOptions());
    }

    /**
     * POST: actualiza un servicio
     */
    public function update()
    {
        $this->requirePost();
        $service = $this->findOrRedirect($_POST['id'] ?? null, [$this->model, 'getById']);
        $errors = $this->validate($_POST, (int) $service['id']);

        if (empty($errors)) {
            $this->model->update($service['id'], ServiceValidator::normalize($_POST));
            $this->redirect('index', ['success' => 'updated']);
        }

        $this->render('services/form', [
            'values'  => array_merge($service, $_POST),
            'service' => $service,
            'errors'  => $errors,
        ] + $this->formOptions());
    }

    /**
     * GET (con confirmación en el CLIENTE): elimina un servicio
     */
    public function delete()
    {
        $service = $this->findOrRedirect($_GET['id'] ?? null, [$this->model, 'getById']);
        $this->model->delete($service['id']);
        $this->redirect('index', ['success' => 'deleted']);
    }

    /**
     * SERVIDOR: formato (lista blanca) + nombre único
     *
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function validate(array $data, ?int $excludeId = null): array
    {
        $errors = ServiceValidator::validate($data);
        if (!isset($errors['name']) && $this->model->nameExists(trim(Validator::str($data, 'name')), $excludeId)) {
            $errors['name'] = 'Ya existe un servicio con ese nombre';
        }
        return $errors;
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return ['categories' => ServiceValidator::CATEGORIES, 'statuses' => ServiceValidator::STATUSES];
    }
}
