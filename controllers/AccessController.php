<?php

/**
 * Controlador del Módulo Gestionar Accesos
 *
 * Acciones: index (bitácora del día), create (formulario de entrada),
 *           store (registra la entrada; el SERVIDOR decide si se permite),
 *           checkout (registra la salida).
 * No hay editar ni eliminar: la bitácora de accesos es de solo agregar.
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Access.php';
require_once __DIR__ . '/../models/AccessValidator.php';

class AccessController extends BaseController
{
    protected const ROUTE = 'access';

    /** @var Access */
    private $model;

    /** @var Member */
    private $memberModel;

    public function __construct()
    {
        $this->model = new Access();
        $this->memberModel = new Member();
    }

    /**
     * GET: bitácora de accesos de un día (por defecto hoy)
     */
    public function index()
    {
        $today = date('Y-m-d');
        $date = AccessValidator::filterDate($_GET['date'] ?? null, $today);

        $this->render('access/index', [
            'logs'    => $this->model->getByDate($date),
            'summary' => $this->model->summary($date),
            'date'    => $date,
            'today'   => $today,
            'methods' => AccessValidator::METHODS,
        ]);
    }

    /**
     * GET: formulario para registrar una entrada
     */
    public function create()
    {
        $this->render('access/create', [
            'values'  => ['method' => 'card'],
            'members' => $this->memberOptions(),
            'methods' => AccessValidator::METHODS,
        ]);
    }

    /**
     * POST: registra la entrada. El SERVIDOR revisa el estado del miembro
     * y la vigencia de su membresía (pagos) y guarda si se permitió o no.
     */
    public function store()
    {
        $this->requirePost();
        $errors = AccessValidator::validateCheckIn($_POST);
        $member = false;

        if (!isset($errors['member_id'])) {
            $member = $this->memberModel->getById((int) $_POST['member_id']);
            if (!$member) {
                $errors['member_id'] = 'El miembro seleccionado no existe';
            } elseif ($this->model->isInside($member['id'])) {
                $errors['member_id'] = $member['name'] . ' ya está dentro del gimnasio (registre primero su salida)';
            }
        }

        if (empty($errors) && $member) {
            $decision = AccessValidator::decide(
                (string) $member['status'],
                $this->model->membershipUntil($member['id']),
                date('Y-m-d')
            );
            $this->model->registerCheckIn(
                $member['id'],
                (string) $_POST['method'],
                $decision['result'],
                $decision['reason']
            );
            // Acceso permitido = mensaje de éxito; denegado = mensaje de error
            $this->redirect('index', $decision['result'] === 'granted'
                ? ['success' => 'access_granted']
                : ['error' => 'access_denied']);
        }

        $this->render('access/create', [
            'values'  => $_POST,
            'members' => $this->memberOptions(),
            'methods' => AccessValidator::METHODS,
            'errors'  => $errors,
        ]);
    }

    /**
     * Registra la salida de una entrada permitida y abierta
     */
    public function checkout()
    {
        $log = $this->findOrRedirect($_GET['id'] ?? null, [$this->model, 'getById']);

        if ($this->model->registerCheckOut($log['id'])) {
            $this->redirect('index', ['success' => 'checked_out']);
        }
        $this->redirect('index', ['error' => 'checkout_failed']);
    }
}
