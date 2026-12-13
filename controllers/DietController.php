<?php

/**
 * Controlador de Alimentación - Dieta Semanal (Grupo #4)
 *
 * Este controlador maneja las peticiones HTTP del CLIENTE y coordina
 * la comunicación entre la VISTA (cliente) y el MODELO (servidor).
 *
 * Acciones de PLANES:  index, create, store, show, edit, update, delete
 * Acciones de COMIDAS: createMeal, storeMeal, editMeal, updateMeal, deleteMeal
 */

require_once __DIR__ . '/../models/Diet.php';
require_once __DIR__ . '/../models/DietMeal.php';
require_once __DIR__ . '/../models/DietValidator.php';
require_once __DIR__ . '/../models/Member.php';

class DietController
{
    /** @var Diet */
    private $dietModel;

    /** @var DietMeal */
    private $mealModel;

    /** @var Member */
    private $memberModel;

    public function __construct()
    {
        $this->dietModel = new Diet();
        $this->mealModel = new DietMeal();
        $this->memberModel = new Member();
    }

    // =====================================================================
    // PLANES DE DIETA
    // =====================================================================

    /**
     * Maneja la petición GET del CLIENTE para listar los planes de dieta
     */
    public function index()
    {
        // SERVIDOR: Obtiene datos de la base de datos
        $plans = $this->dietModel->getAll();
        $goals = DietValidator::GOALS;

        // SERVIDOR: Genera respuesta HTML para el CLIENTE
        require_once __DIR__ . '/../views/diets/index.php';
    }

    /**
     * Maneja la petición GET del CLIENTE para mostrar el formulario de creación
     */
    public function create()
    {
        $members = $this->memberModel->getAll();
        $goals = DietValidator::GOALS;
        $errors = [];
        require_once __DIR__ . '/../views/diets/create.php';
    }

    /**
     * Maneja la petición POST del CLIENTE para crear un plan de dieta
     */
    public function store()
    {
        $this->requirePost();

        // SERVIDOR: Valida datos recibidos del CLIENTE
        $errors = $this->validatePlan($_POST);

        if (empty($errors)) {
            // SERVIDOR: Guarda en base de datos
            $id = $this->dietModel->create(DietValidator::normalizePlan($_POST));

            // SERVIDOR: Redirige al CLIENTE a la vista semanal del nuevo plan
            $this->redirect('show', ['id' => (int) $id, 'success' => 'created']);
        }

        // SERVIDOR: Devuelve formulario con errores al CLIENTE
        $members = $this->memberModel->getAll();
        $goals = DietValidator::GOALS;
        require_once __DIR__ . '/../views/diets/create.php';
    }

    /**
     * Maneja la petición GET del CLIENTE para ver la dieta semanal (Lunes a Domingo)
     */
    public function show()
    {
        $plan = $this->findPlanOrRedirect($_GET['id'] ?? null);

        // SERVIDOR: Obtiene las comidas y arma la matriz semanal
        $meals = $this->mealModel->getByPlanId($plan['id']);
        $weekly = DietMeal::buildWeeklyGrid($meals);
        $grid = $weekly['grid'];
        $totals = $weekly['totals'];
        $days = DietValidator::DAYS;
        $mealTypes = DietValidator::MEAL_TYPES;
        $goals = DietValidator::GOALS;

        require_once __DIR__ . '/../views/diets/show.php';
    }

    /**
     * Maneja la petición GET del CLIENTE para mostrar el formulario de edición
     */
    public function edit()
    {
        $plan = $this->findPlanOrRedirect($_GET['id'] ?? null);

        $members = $this->memberModel->getAll();
        $goals = DietValidator::GOALS;
        $statuses = DietValidator::STATUSES;
        $errors = [];
        require_once __DIR__ . '/../views/diets/edit.php';
    }

    /**
     * Maneja la petición POST del CLIENTE para actualizar un plan de dieta
     */
    public function update()
    {
        $this->requirePost();
        $plan = $this->findPlanOrRedirect($_POST['id'] ?? null);

        // SERVIDOR: Valida datos del CLIENTE
        $errors = $this->validatePlan($_POST);

        if (empty($errors)) {
            // SERVIDOR: Actualiza en base de datos
            $this->dietModel->update($plan['id'], DietValidator::normalizePlan($_POST));
            $this->redirect('show', ['id' => (int) $plan['id'], 'success' => 'updated']);
        }

        // SERVIDOR: Devuelve formulario con errores
        $members = $this->memberModel->getAll();
        $goals = DietValidator::GOALS;
        $statuses = DietValidator::STATUSES;
        require_once __DIR__ . '/../views/diets/edit.php';
    }

    /**
     * Maneja la petición del CLIENTE para eliminar un plan (y sus comidas)
     */
    public function delete()
    {
        $id = $_GET['id'] ?? null;

        if (DietValidator::isPositiveInt($id) && $this->dietModel->getById($id)) {
            $this->dietModel->delete($id);
            $this->redirect('index', ['success' => 'deleted']);
        }

        $this->redirect('index', ['error' => 'delete_failed']);
    }

    // =====================================================================
    // COMIDAS DE LA DIETA SEMANAL
    // =====================================================================

    /**
     * Maneja la petición GET del CLIENTE para mostrar el formulario de nueva comida
     */
    public function createMeal()
    {
        $plan = $this->findPlanOrRedirect($_GET['plan_id'] ?? null);

        $days = DietValidator::DAYS;
        $mealTypes = DietValidator::MEAL_TYPES;
        $errors = [];

        // Valores sugeridos desde la vista semanal (clic en una celda vacía)
        $meal = [
            'day_of_week' => (int) ($_GET['day'] ?? 0),
            'meal_type'   => (string) ($_GET['meal_type'] ?? ''),
        ];

        require_once __DIR__ . '/../views/diets/meal_create.php';
    }

    /**
     * Maneja la petición POST del CLIENTE para agregar una comida al plan
     */
    public function storeMeal()
    {
        $this->requirePost();
        $plan = $this->findPlanOrRedirect($_POST['diet_plan_id'] ?? null);

        $errors = $this->validateMeal($_POST);

        if (empty($errors)) {
            $this->mealModel->create(DietValidator::normalizeMeal($_POST));
            $this->redirect('show', ['id' => (int) $plan['id'], 'success' => 'created']);
        }

        $days = DietValidator::DAYS;
        $mealTypes = DietValidator::MEAL_TYPES;
        $meal = $_POST;
        require_once __DIR__ . '/../views/diets/meal_create.php';
    }

    /**
     * Maneja la petición GET del CLIENTE para editar una comida
     */
    public function editMeal()
    {
        $meal = $this->findMealOrRedirect($_GET['id'] ?? null);
        $plan = $this->findPlanOrRedirect($meal['diet_plan_id']);

        $days = DietValidator::DAYS;
        $mealTypes = DietValidator::MEAL_TYPES;
        $errors = [];
        require_once __DIR__ . '/../views/diets/meal_edit.php';
    }

    /**
     * Maneja la petición POST del CLIENTE para actualizar una comida
     */
    public function updateMeal()
    {
        $this->requirePost();
        $meal = $this->findMealOrRedirect($_POST['id'] ?? null);
        $plan = $this->findPlanOrRedirect($meal['diet_plan_id']);

        // El plan siempre se toma del registro en BD, no del CLIENTE
        $data = $_POST;
        $data['diet_plan_id'] = $plan['id'];

        $errors = $this->validateMeal($data, (int) $meal['id']);

        if (empty($errors)) {
            $this->mealModel->update($meal['id'], DietValidator::normalizeMeal($data));
            $this->redirect('show', ['id' => (int) $plan['id'], 'success' => 'updated']);
        }

        $days = DietValidator::DAYS;
        $mealTypes = DietValidator::MEAL_TYPES;
        $meal = array_merge($meal, $data);
        require_once __DIR__ . '/../views/diets/meal_edit.php';
    }

    /**
     * Maneja la petición del CLIENTE para eliminar una comida
     */
    public function deleteMeal()
    {
        $meal = $this->findMealOrRedirect($_GET['id'] ?? null);

        $this->mealModel->delete($meal['id']);
        $this->redirect('show', ['id' => (int) $meal['diet_plan_id'], 'success' => 'deleted']);
    }

    // =====================================================================
    // MÉTODOS PRIVADOS DEL SERVIDOR
    // =====================================================================

    /**
     * SERVIDOR: Valida un plan (formato + existencia del miembro)
     *
     * @param array $data Datos del CLIENTE
     * @return array Errores de validación
     */
    private function validatePlan(array $data)
    {
        $errors = DietValidator::validatePlan($data);

        if (!isset($errors['member_id']) && !$this->memberModel->getById($data['member_id'])) {
            $errors['member_id'] = 'El miembro seleccionado no existe';
        }

        return $errors;
    }

    /**
     * SERVIDOR: Valida una comida (formato + que no se repita día/tipo en el plan)
     *
     * @param array $data Datos del CLIENTE
     * @param int|null $excludeId ID de la comida que se edita
     * @return array Errores de validación
     */
    private function validateMeal(array $data, $excludeId = null)
    {
        $errors = DietValidator::validateMeal($data);

        if (
            empty($errors['diet_plan_id'])
            && empty($errors['day_of_week'])
            && empty($errors['meal_type'])
            && $this->mealModel->slotExists(
                $data['diet_plan_id'],
                $data['day_of_week'],
                $data['meal_type'],
                $excludeId
            )
        ) {
            $errors['meal_type'] = 'Ya existe esa comida para ese día en el plan';
        }

        return $errors;
    }

    /**
     * SERVIDOR: Obtiene un plan o redirige al CLIENTE si no existe
     *
     * @param mixed $id ID recibido del CLIENTE
     * @return array Datos del plan
     */
    private function findPlanOrRedirect($id)
    {
        $plan = DietValidator::isPositiveInt($id) ? $this->dietModel->getById($id) : false;

        if (!$plan) {
            $this->redirect('index', ['error' => 'not_found']);
        }

        return $plan;
    }

    /**
     * SERVIDOR: Obtiene una comida o redirige al CLIENTE si no existe
     *
     * @param mixed $id ID recibido del CLIENTE
     * @return array Datos de la comida
     */
    private function findMealOrRedirect($id)
    {
        $meal = DietValidator::isPositiveInt($id) ? $this->mealModel->getById($id) : false;

        if (!$meal) {
            $this->redirect('index', ['error' => 'not_found']);
        }

        return $meal;
    }

    /**
     * SERVIDOR: Rechaza acciones de escritura que no lleguen por POST
     */
    private function requirePost()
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
     * @param string $action Acción destino
     * @param array $params Parámetros adicionales de la URL
     */
    private function redirect($action, array $params = [])
    {
        $query = http_build_query(array_merge(['controller' => 'diet', 'action' => $action], $params));
        header('Location: /index.php?' . $query);
        exit;
    }
}
