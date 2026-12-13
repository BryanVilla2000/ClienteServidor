<?php

/**
 * Controlador del Módulo Gestionar Casilleros
 *
 * Acciones: index, create, store, edit, update, delete,
 *           assign (formulario), storeAssign (POST), release.
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Locker.php';
require_once __DIR__ . '/../models/LockerValidator.php';

class LockerController extends BaseController
{
    protected const ROUTE = 'locker';

    /** @var Locker */
    private $model;

    /** @var Member */
    private $memberModel;

    public function __construct()
    {
        $this->model = new Locker();
        $this->memberModel = new Member();
    }

    /**
     * GET: lista de casilleros con su estado y resumen
     */
    public function index()
    {
        $this->render('lockers/index', [
            'lockers'  => $this->model->getAll(),
            'counts'   => $this->model->countByStatus(),
            'zones'    => LockerValidator::ZONES,
            'sizes'    => LockerValidator::SIZES,
            'statuses' => LockerValidator::STATUSES,
            'today'    => date('Y-m-d'),
        ]);
    }

    public function create()
    {
        $this->render('lockers/form', ['values' => [], 'locker' => null] + $this->formOptions());
    }

    public function store()
    {
        $this->requirePost();
        $errors = $this->validate($_POST);

        if (empty($errors)) {
            $this->model->create(LockerValidator::normalize($_POST));
            $this->redirect('index', ['success' => 'created']);
        }

        $this->render('lockers/form', ['values' => $_POST, 'locker' => null, 'errors' => $errors]
            + $this->formOptions());
    }

    public function edit()
    {
        $locker = $this->findOrRedirect($_GET['id'] ?? null, [$this->model, 'getById']);
        $this->render('lockers/form', ['values' => $locker, 'locker' => $locker] + $this->formOptions());
    }

    public function update()
    {
        $this->requirePost();
        $locker = $this->findOrRedirect($_POST['id'] ?? null, [$this->model, 'getById']);

        $data = $_POST;
        if ($locker['status'] === 'occupied') {
            $data['status'] = 'available'; // se ignora: un casillero ocupado sigue ocupado
        }
        $errors = $this->validate($data, (int) $locker['id']);

        if (empty($errors)) {
            $this->model->update($locker['id'], LockerValidator::normalize($data));
            $this->redirect('index', ['success' => 'updated']);
        }

        $this->render('lockers/form', [
            'values' => array_merge($locker, $_POST),
            'locker' => $locker,
            'errors' => $errors,
        ] + $this->formOptions());
    }

    /**
     * Elimina un casillero (no se permite si está ocupado)
     */
    public function delete()
    {
        $locker = $this->findOrRedirect($_GET['id'] ?? null, [$this->model, 'getById']);

        if ($this->model->delete($locker['id'])) {
            $this->redirect('index', ['success' => 'deleted']);
        }
        $this->redirect('index', ['error' => 'locker_occupied']);
    }

    /**
     * GET: formulario para asignar un casillero disponible a un miembro
     */
    public function assign()
    {
        $locker = $this->findAvailableOrRedirect($_GET['id'] ?? null);
        $this->render('lockers/assign', [
            'locker'  => $locker,
            'values'  => ['assigned_until' => date('Y-m-d', strtotime('+30 days'))],
            'members' => $this->memberOptions(),
        ]);
    }

    /**
     * POST: asigna el casillero (reglas de negocio en el SERVIDOR)
     */
    public function storeAssign()
    {
        $this->requirePost();
        $locker = $this->findAvailableOrRedirect($_POST['id'] ?? null);
        $errors = LockerValidator::validateAssignment($_POST, date('Y-m-d'));

        if (!isset($errors['member_id'])) {
            $member = $this->memberModel->getById((int) $_POST['member_id']);
            $current = $member ? $this->model->findByMember($member['id']) : false;
            if (!$member) {
                $errors['member_id'] = 'El miembro seleccionado no existe';
            } elseif ($member['status'] !== 'active') {
                $errors['member_id'] = 'Solo se asignan casilleros a miembros activos';
            } elseif ($current) {
                $errors['member_id'] = 'Ese miembro ya tiene el casillero ' . $current['code'];
            }
        }

        if (empty($errors)) {
            if ($this->model->assign($locker['id'], (int) $_POST['member_id'], (string) $_POST['assigned_until'])) {
                $this->redirect('index', ['success' => 'assigned']);
            }
            $this->redirect('index', ['error' => 'locker_unavailable']);
        }

        $this->render('lockers/assign', [
            'locker'  => $locker,
            'values'  => $_POST,
            'members' => $this->memberOptions(),
            'errors'  => $errors,
        ]);
    }

    /**
     * Libera un casillero ocupado
     */
    public function release()
    {
        $locker = $this->findOrRedirect($_GET['id'] ?? null, [$this->model, 'getById']);
        $this->model->release($locker['id']);
        $this->redirect('index', ['success' => 'released']);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function validate(array $data, ?int $excludeId = null): array
    {
        $errors = LockerValidator::validate($data);
        $code = strtoupper(trim(Validator::str($data, 'code')));
        if (!isset($errors['code']) && $this->model->codeExists($code, $excludeId)) {
            $errors['code'] = 'Ya existe un casillero con ese código';
        }
        return $errors;
    }

    /**
     * @param mixed $id
     * @return array<string, mixed>
     */
    private function findAvailableOrRedirect($id): array
    {
        $locker = $this->findOrRedirect($id, [$this->model, 'getById']);
        if (!LockerValidator::canAssign($locker['status'])) {
            $this->redirect('index', ['error' => 'locker_unavailable']);
        }
        return $locker;
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'zones'    => LockerValidator::ZONES,
            'sizes'    => LockerValidator::SIZES,
            'statuses' => LockerValidator::EDITABLE_STATUSES,
        ];
    }
}
