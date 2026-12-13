<?php

use PHPUnit\Framework\TestCase;

/**
 * Pruebas unitarias del Módulo Alimentación - Dieta Semanal (Grupo #4)
 *
 * Verifican la validación del SERVIDOR sobre los datos que envía el CLIENTE,
 * incluyendo intentos de inyección (SQL/XSS) y valores fuera de rango.
 */
class DietValidatorTest extends TestCase
{
    private function validPlan(): array
    {
        return [
            'member_id'      => '1',
            'name'           => 'Plan Definición',
            'goal'           => 'definition',
            'start_date'     => '2026-01-05',
            'daily_calories' => '2200',
            'notes'          => 'Beber agua',
        ];
    }

    private function validMeal(): array
    {
        return [
            'diet_plan_id' => '1',
            'day_of_week'  => '1',
            'meal_type'    => 'breakfast',
            'description'  => 'Avena con frutas',
            'calories'     => '450',
            'protein_g'    => '25',
            'carbs_g'      => '55.5',
            'fat_g'        => '',
        ];
    }

    public function testValidPlanHasNoErrors(): void
    {
        $this->assertSame([], DietValidator::validatePlan($this->validPlan()));
    }

    public function testPlanRequiresFields(): void
    {
        $errors = DietValidator::validatePlan([]);

        foreach (['member_id', 'name', 'goal', 'start_date', 'daily_calories'] as $field) {
            $this->assertArrayHasKey($field, $errors);
        }
    }

    public function testPlanRejectsSqlInjectionInMemberId(): void
    {
        $data = $this->validPlan();
        $data['member_id'] = "1 OR 1=1; DROP TABLE members;--";

        $this->assertArrayHasKey('member_id', DietValidator::validatePlan($data));
    }

    public function testPlanRejectsGoalOutsideWhitelist(): void
    {
        $data = $this->validPlan();
        $data['goal'] = "<script>alert('xss')</script>";

        $this->assertArrayHasKey('goal', DietValidator::validatePlan($data));
    }

    public function testPlanRejectsCaloriesOutOfRange(): void
    {
        foreach (['799', '6001', '-100', 'abc', '2000.5'] as $calories) {
            $data = $this->validPlan();
            $data['daily_calories'] = $calories;
            $this->assertArrayHasKey('daily_calories', DietValidator::validatePlan($data), $calories);
        }
    }

    public function testPlanRejectsInvalidDate(): void
    {
        foreach (['2026-02-30', '05/01/2026', 'hoy', ''] as $date) {
            $data = $this->validPlan();
            $data['start_date'] = $date;
            $this->assertArrayHasKey('start_date', DietValidator::validatePlan($data), $date);
        }
    }

    public function testPlanRejectsInvalidStatus(): void
    {
        $data = $this->validPlan();
        $data['status'] = 'deleted';

        $this->assertArrayHasKey('status', DietValidator::validatePlan($data));
    }

    public function testValidMealHasNoErrors(): void
    {
        $this->assertSame([], DietValidator::validateMeal($this->validMeal()));
    }

    public function testMealRejectsInvalidDayAndType(): void
    {
        $data = $this->validMeal();
        $data['day_of_week'] = '8';
        $data['meal_type'] = 'brunch';

        $errors = DietValidator::validateMeal($data);
        $this->assertArrayHasKey('day_of_week', $errors);
        $this->assertArrayHasKey('meal_type', $errors);
    }

    public function testMealRejectsNegativeOrHugeValues(): void
    {
        $data = $this->validMeal();
        $data['calories'] = '-5';
        $data['protein_g'] = '-1';
        $data['fat_g'] = '5000';

        $errors = DietValidator::validateMeal($data);
        $this->assertArrayHasKey('calories', $errors);
        $this->assertArrayHasKey('protein_g', $errors);
        $this->assertArrayHasKey('fat_g', $errors);
    }

    public function testMealRejectsLongDescription(): void
    {
        $data = $this->validMeal();
        $data['description'] = str_repeat('a', 256);

        $this->assertArrayHasKey('description', DietValidator::validateMeal($data));
    }

    public function testNormalizeMealCastsTypesAndDefaults(): void
    {
        $meal = DietValidator::normalizeMeal($this->validMeal());

        $this->assertSame(1, $meal['day_of_week']);
        $this->assertSame(450, $meal['calories']);
        $this->assertSame(55.5, $meal['carbs_g']);
        $this->assertSame(0.0, $meal['fat_g']);
    }

    public function testNormalizePlanDefaultsStatusAndEmptyNotes(): void
    {
        $data = $this->validPlan();
        $data['notes'] = '   ';

        $plan = DietValidator::normalizePlan($data);
        $this->assertSame('active', $plan['status']);
        $this->assertNull($plan['notes']);
        $this->assertSame(2200, $plan['daily_calories']);
    }

    private function meal(int $day, string $type, int $kcal, float $protein, float $carbs, float $fat): array
    {
        return [
            'day_of_week' => $day,
            'meal_type'   => $type,
            'calories'    => $kcal,
            'protein_g'   => $protein,
            'carbs_g'     => $carbs,
            'fat_g'       => $fat,
        ];
    }

    public function testWeeklyGridGroupsMealsAndComputesTotals(): void
    {
        $meals = [
            $this->meal(1, 'breakfast', 400, 20, 50, 10),
            $this->meal(1, 'dinner', 600, 40, 30, 20),
            $this->meal(7, 'lunch', 700, 35, 80, 25),
        ];

        $weekly = DietMeal::buildWeeklyGrid($meals);

        $this->assertCount(7, $weekly['grid']);
        $this->assertArrayHasKey('breakfast', $weekly['grid'][1]);
        $this->assertSame(1000, $weekly['totals'][1]['calories']);
        $this->assertSame(60.0, $weekly['totals'][1]['protein_g']);
        $this->assertSame(700, $weekly['totals'][7]['calories']);
        $this->assertSame(0, $weekly['totals'][3]['calories']);
    }
}
