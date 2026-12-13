<?php

/**
 * Controlador del Módulo Gestionar Rutinas de Ejercicios
 *
 * Rutinas:    index, create, store, show, edit, update, delete
 * Ejercicios: createExercise, storeExercise, editExercise, updateExercise, deleteExercise
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Routine.php';
require_once __DIR__ . '/../models/RoutineValidator.php';

class RoutineController extends BaseController
{
    protected const ROUTE = 'routine';

    /** @var Routine */
    private $model;

    /** @var Member */
    private $memberModel;

    public function __construct()
    {
        $this->model = new Routine();
        $this->memberModel = new Member();
    }

    // ------------------------------------------------------------------
    // Rutinas
    // ------------------------------------------------------------------

    public function index()
    {
        $this->render('routines/index', [
            'routines' => $this->model->getAll(),
            'goals'    => RoutineValidator::GOALS,
            'levels'   => RoutineValidator::LEVELS,
        ]);
    }

    public function create()
    {
        $this->render('routines/form', ['values' => [], 'routine' => null] + $this->routineOptions());
    }

    public function store()
    {
        $this->requirePost();
        $errors = $this->validateRoutine($_POST);

        if (empty($errors)) {
            $id = $this->model->create(RoutineValidator::normalizeRoutine($_POST));
            $this->redirect('show', ['id' => (int) $id, 'success' => 'created']);
        }

        $this->render('routines/form', ['values' => $_POST, 'routine' => null, 'errors' => $errors]
            + $this->routineOptions());
    }

    /**
     * GET: rutina semanal (ejercicios agrupados por día)
     */
    public function show()
    {
        $routine = $this->findOrRedirect($_GET['id'] ?? null, [$this->model, 'getById']);
        $this->render('routines/show', [
            'routine'      => $routine,
            'week'         => RoutineValidator::groupByDay($this->model->getExercises($routine['id'])),
            'days'         => RoutineValidator::DAYS,
            'goals'        => RoutineValidator::GOALS,
            'levels'       => RoutineValidator::LEVELS,
            'muscleGroups' => RoutineValidator::MUSCLE_GROUPS,
        ]);
    }

    public function edit()
    {
        $routine = $this->findOrRedirect($_GET['id'] ?? null, [$this->model, 'getById']);
        $this->render('routines/form', ['values' => $routine, 'routine' => $routine] + $this->routineOptions());
    }

    public function update()
    {
        $this->requirePost();
        $routine = $this->findOrRedirect($_POST['id'] ?? null, [$this->model, 'getById']);
        $errors = $this->validateRoutine($_POST);

        if (empty($errors)) {
            $this->model->update($routine['id'], RoutineValidator::normalizeRoutine($_POST));
            $this->redirect('show', ['id' => (int) $routine['id'], 'success' => 'updated']);
        }

        $this->render('routines/form', [
            'values'  => array_merge($routine, $_POST),
            'routine' => $routine,
            'errors'  => $errors,
        ] + $this->routineOptions());
    }

    public function delete()
    {
        $routine = $this->findOrRedirect($_GET['id'] ?? null, [$this->model, 'getById']);
        $this->model->delete($routine['id']);
        $this->redirect('index', ['success' => 'deleted']);
    }

    // ------------------------------------------------------------------
    // Ejercicios
    // ------------------------------------------------------------------

    public function createExercise()
    {
        $routine = $this->findOrRedirect($_GET['routine_id'] ?? null, [$this->model, 'getById']);
        $values = ['day_of_week' => Validator::str($_GET, 'day'), 'sets' => 3, 'reps' => 10, 'rest_seconds' => 60];
        $this->render('routines/exercise_form', ['routine' => $routine, 'exercise' => null, 'values' => $values]
            + $this->exerciseOptions());
    }

    public function storeExercise()
    {
        $this->requirePost();
        $routine = $this->findOrRedirect($_POST['routine_id'] ?? null, [$this->model, 'getById']);
        $errors = RoutineValidator::validateExercise($_POST);

        if (empty($errors)) {
            $this->model->createExercise(RoutineValidator::normalizeExercise($_POST));
            $this->redirect('show', ['id' => (int) $routine['id'], 'success' => 'created']);
        }

        $this->render('routines/exercise_form', [
            'routine'  => $routine,
            'exercise' => null,
            'values'   => $_POST,
            'errors'   => $errors,
        ] + $this->exerciseOptions());
    }

    public function editExercise()
    {
        $exercise = $this->findOrRedirect($_GET['id'] ?? null, [$this->model, 'getExerciseById']);
        $routine = $this->findOrRedirect($exercise['routine_id'], [$this->model, 'getById']);
        $this->render('routines/exercise_form', ['routine' => $routine, 'exercise' => $exercise, 'values' => $exercise]
            + $this->exerciseOptions());
    }

    public function updateExercise()
    {
        $this->requirePost();
        $exercise = $this->findOrRedirect($_POST['id'] ?? null, [$this->model, 'getExerciseById']);
        $routine = $this->findOrRedirect($exercise['routine_id'], [$this->model, 'getById']);

        // La rutina se toma de la base de datos, nunca del CLIENTE
        $data = array_merge($_POST, ['routine_id' => $routine['id']]);
        $errors = RoutineValidator::validateExercise($data);

        if (empty($errors)) {
            $this->model->updateExercise($exercise['id'], RoutineValidator::normalizeExercise($data));
            $this->redirect('show', ['id' => (int) $routine['id'], 'success' => 'updated']);
        }

        $this->render('routines/exercise_form', [
            'routine'  => $routine,
            'exercise' => $exercise,
            'values'   => array_merge($exercise, $_POST),
            'errors'   => $errors,
        ] + $this->exerciseOptions());
    }

    public function deleteExercise()
    {
        $exercise = $this->findOrRedirect($_GET['id'] ?? null, [$this->model, 'getExerciseById']);
        $this->model->deleteExercise($exercise['id']);
        $this->redirect('show', ['id' => (int) $exercise['routine_id'], 'success' => 'deleted']);
    }

    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function validateRoutine(array $data): array
    {
        $errors = RoutineValidator::validateRoutine($data);
        if (!isset($errors['member_id']) && !$this->memberModel->getById((int) $data['member_id'])) {
            $errors['member_id'] = 'El miembro seleccionado no existe';
        }
        return $errors;
    }

    /**
     * @return array<string, mixed>
     */
    private function routineOptions(): array
    {
        return [
            'members'  => $this->memberOptions(),
            'goals'    => RoutineValidator::GOALS,
            'levels'   => RoutineValidator::LEVELS,
            'statuses' => RoutineValidator::STATUSES,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function exerciseOptions(): array
    {
        return ['days' => RoutineValidator::DAYS, 'muscleGroups' => RoutineValidator::MUSCLE_GROUPS];
    }
}
