<?php

/**
 * Modelo de Comida de la Dieta Semanal
 *
 * Representa cada comida (desayuno, almuerzo, cena...) de un día de la semana
 * dentro de un plan de dieta. Se ejecuta en el SERVIDOR.
 * Todas las consultas usan prepared statements (prevención de SQL Injection).
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/DietValidator.php';

class DietMeal
{
    /** @var PDO */
    private $db;

    public function __construct()
    {
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }

    /**
     * Obtiene todas las comidas de un plan, ordenadas por día y tipo de comida
     *
     * @param int $planId ID del plan
     * @return array Lista de comidas
     */
    public function getByPlanId($planId)
    {
        $sql = "SELECT * FROM diet_meals
                WHERE diet_plan_id = :plan_id
                ORDER BY day_of_week ASC,
                         CASE meal_type
                             WHEN 'breakfast' THEN 1
                             WHEN 'mid_morning' THEN 2
                             WHEN 'lunch' THEN 3
                             WHEN 'snack' THEN 4
                             WHEN 'dinner' THEN 5
                         END";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['plan_id' => (int) $planId]);
        return $stmt->fetchAll();
    }

    /**
     * Obtiene una comida por ID
     *
     * @param int $id ID de la comida
     * @return array|false Datos de la comida o false si no existe
     */
    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM diet_meals WHERE id = :id");
        $stmt->execute(['id' => (int) $id]);
        return $stmt->fetch();
    }

    /**
     * Verifica si ya existe una comida del mismo tipo ese día en el plan
     *
     * @param int $planId ID del plan
     * @param int $day Día de la semana (1-7)
     * @param string $mealType Tipo de comida
     * @param int|null $excludeId ID a excluir (para edición)
     * @return bool True si ya existe
     */
    public function slotExists($planId, $day, $mealType, $excludeId = null)
    {
        $sql = "SELECT COUNT(*) FROM diet_meals
                WHERE diet_plan_id = :plan_id AND day_of_week = :day AND meal_type = :meal_type";
        $params = [
            'plan_id'   => (int) $planId,
            'day'       => (int) $day,
            'meal_type' => $mealType,
        ];

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = (int) $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Crea una nueva comida en el plan
     *
     * @param array $data Datos normalizados de la comida
     * @return string ID de la comida creada
     */
    public function create($data)
    {
        $sql = "INSERT INTO diet_meals
                    (diet_plan_id, day_of_week, meal_type, description, calories, protein_g, carbs_g, fat_g)
                VALUES
                    (:diet_plan_id, :day_of_week, :meal_type, :description, :calories, :protein_g, :carbs_g, :fat_g)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'diet_plan_id' => $data['diet_plan_id'],
            'day_of_week'  => $data['day_of_week'],
            'meal_type'    => $data['meal_type'],
            'description'  => $data['description'],
            'calories'     => $data['calories'],
            'protein_g'    => $data['protein_g'],
            'carbs_g'      => $data['carbs_g'],
            'fat_g'        => $data['fat_g'],
        ]);
        return $this->db->lastInsertId();
    }

    /**
     * Actualiza una comida existente
     *
     * @param int $id ID de la comida
     * @param array $data Datos normalizados de la comida
     * @return bool True si se actualizó correctamente
     */
    public function update($id, $data)
    {
        $sql = "UPDATE diet_meals
                SET day_of_week = :day_of_week, meal_type = :meal_type, description = :description,
                    calories = :calories, protein_g = :protein_g, carbs_g = :carbs_g, fat_g = :fat_g
                WHERE id = :id AND diet_plan_id = :diet_plan_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id'           => (int) $id,
            'diet_plan_id' => $data['diet_plan_id'],
            'day_of_week'  => $data['day_of_week'],
            'meal_type'    => $data['meal_type'],
            'description'  => $data['description'],
            'calories'     => $data['calories'],
            'protein_g'    => $data['protein_g'],
            'carbs_g'      => $data['carbs_g'],
            'fat_g'        => $data['fat_g'],
        ]);
    }

    /**
     * Elimina una comida del plan
     *
     * @param int $id ID de la comida
     * @return bool True si se eliminó correctamente
     */
    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM diet_meals WHERE id = :id");
        return $stmt->execute(['id' => (int) $id]);
    }

    /**
     * Organiza las comidas en una matriz [día][tipo_comida] y calcula totales por día
     * (función pura: no accede a la base de datos)
     *
     * @param array $meals Lista de comidas
     * @return array ['grid' => [...], 'totals' => [...]]
     */
    public static function buildWeeklyGrid(array $meals)
    {
        $grid = [];
        $totals = [];

        foreach (array_keys(DietValidator::DAYS) as $day) {
            $grid[$day] = [];
            $totals[$day] = ['calories' => 0, 'protein_g' => 0.0, 'carbs_g' => 0.0, 'fat_g' => 0.0];
        }

        foreach ($meals as $meal) {
            $day = (int) $meal['day_of_week'];
            if (!isset($grid[$day])) {
                continue;
            }
            $grid[$day][$meal['meal_type']] = $meal;
            $totals[$day]['calories'] += (int) $meal['calories'];
            $totals[$day]['protein_g'] += (float) $meal['protein_g'];
            $totals[$day]['carbs_g'] += (float) $meal['carbs_g'];
            $totals[$day]['fat_g'] += (float) $meal['fat_g'];
        }

        return ['grid' => $grid, 'totals' => $totals];
    }
}
