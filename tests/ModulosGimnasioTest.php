<?php

use PHPUnit\Framework\TestCase;

/**
 * Pruebas unitarias de los módulos Servicios, Casilleros, Rutinas,
 * Accesos y Productos.
 *
 * Verifican las reglas que el SERVIDOR aplica a los datos del CLIENTE:
 * lista blanca, rangos, intentos de inyección y reglas de negocio.
 */
class ModulosGimnasioTest extends TestCase
{
    private const SQLI = "1 OR 1=1; DROP TABLE members;--";

    // ------------------------------------------------------------------
    // Validador compartido
    // ------------------------------------------------------------------

    public function testSharedValidatorRejectsArraysAndInjection(): void
    {
        $errors = [];
        Validator::requiredId(['id' => self::SQLI], 'id', 'ID no válido', $errors);
        Validator::inList(['k' => ['a']], 'k', ['a' => 'A'], 'Lista', $errors);
        Validator::decimalRange(['p' => '1e3'], 'p', 'Precio', 0, 10, $errors);

        $this->assertSame(['id', 'k', 'p'], array_keys($errors));
    }

    public function testSharedValidatorDatesAndDecimals(): void
    {
        $this->assertTrue(Validator::isValidDate('2026-02-28'));
        $this->assertFalse(Validator::isValidDate('2026-02-30'));
        $this->assertFalse(Validator::isValidDate(['2026-01-01']));

        $errors = [];
        Validator::decimalRange(['p' => '10.5'], 'p', 'Precio', 0, 100, $errors);
        Validator::decimalRange(['q' => ''], 'q', 'Opcional', 0, 100, $errors, false);
        $this->assertSame([], $errors);
    }

    // ------------------------------------------------------------------
    // Servicios
    // ------------------------------------------------------------------

    public function testValidServiceIsNormalized(): void
    {
        $data = [
            'name' => '  Sauna ', 'category' => 'spa', 'price' => '8',
            'duration_minutes' => '30', 'description' => '',
        ];

        $this->assertSame([], ServiceValidator::validate($data));
        $normalized = ServiceValidator::normalize($data);
        $this->assertSame('Sauna', $normalized['name']);
        $this->assertSame(8.0, $normalized['price']);
        $this->assertNull($normalized['description']);
        $this->assertSame('active', $normalized['status']);
    }

    public function testServiceRejectsOutOfRangeValues(): void
    {
        $data = [
            'name' => '', 'category' => 'casino', 'price' => '-5',
            'duration_minutes' => '1000', 'status' => 'deleted',
        ];

        $errors = ServiceValidator::validate($data);
        foreach (['name', 'category', 'price', 'duration_minutes', 'status'] as $field) {
            $this->assertArrayHasKey($field, $errors);
        }
    }

    // ------------------------------------------------------------------
    // Casilleros
    // ------------------------------------------------------------------

    public function testLockerCodeFormat(): void
    {
        $base = ['zone' => 'men', 'size' => 'small', 'monthly_price' => '5'];

        $this->assertSame([], LockerValidator::validate($base + ['code' => 'a-01']));
        $this->assertSame('A-01', LockerValidator::normalize($base + ['code' => ' a-01 '])['code']);
        $this->assertArrayHasKey('code', LockerValidator::validate($base + ['code' => "A-01'; --"]));
    }

    public function testLockerOccupiedStatusCannotBeSetByHand(): void
    {
        $data = ['code' => 'A-01', 'zone' => 'men', 'size' => 'small', 'monthly_price' => '5', 'status' => 'occupied'];

        $this->assertArrayHasKey('status', LockerValidator::validate($data));
    }

    public function testLockerAssignmentRules(): void
    {
        $today = '2026-12-13';

        $assign = function (string $member, string $until) use ($today): array {
            return LockerValidator::validateAssignment(['member_id' => $member, 'assigned_until' => $until], $today);
        };

        $this->assertSame([], $assign('1', '2027-01-12'));
        $this->assertArrayHasKey('assigned_until', $assign('1', '2026-12-12'));
        $this->assertArrayHasKey('assigned_until', $assign('1', '2028-01-01'));
        $this->assertArrayHasKey('member_id', $assign(self::SQLI, $today));
        $this->assertTrue(LockerValidator::canAssign('available'));
        $this->assertFalse(LockerValidator::canAssign('occupied'));
        $this->assertFalse(LockerValidator::canAssign('maintenance'));
    }

    // ------------------------------------------------------------------
    // Rutinas
    // ------------------------------------------------------------------

    public function testRoutineValidation(): void
    {
        $valid = [
            'member_id' => '3', 'name' => 'Full Body', 'goal' => 'strength',
            'level' => 'beginner', 'days_per_week' => '3',
        ];
        $this->assertSame([], RoutineValidator::validateRoutine($valid));

        $errors = RoutineValidator::validateRoutine([
            'member_id' => self::SQLI, 'goal' => 'x', 'level' => 'pro', 'days_per_week' => '8',
        ]);
        foreach (['member_id', 'name', 'goal', 'level', 'days_per_week'] as $field) {
            $this->assertArrayHasKey($field, $errors);
        }
    }

    public function testExerciseValidationAndOptionalWeight(): void
    {
        $exercise = [
            'routine_id' => '1', 'day_of_week' => '1', 'exercise' => 'Sentadilla', 'muscle_group' => 'legs',
            'sets' => '4', 'reps' => '8', 'rest_seconds' => '120', 'weight_kg' => '',
        ];
        $this->assertSame([], RoutineValidator::validateExercise($exercise));
        $this->assertNull(RoutineValidator::normalizeExercise($exercise)['weight_kg']);

        $bad = array_merge($exercise, ['day_of_week' => '0', 'sets' => '11', 'reps' => '0', 'weight_kg' => '501']);
        $errors = RoutineValidator::validateExercise($bad);
        foreach (['day_of_week', 'sets', 'reps', 'weight_kg'] as $field) {
            $this->assertArrayHasKey($field, $errors);
        }
    }

    public function testRoutineGroupsExercisesByDay(): void
    {
        $week = RoutineValidator::groupByDay([
            ['day_of_week' => 1, 'sets' => 4],
            ['day_of_week' => 1, 'sets' => 3],
            ['day_of_week' => 5, 'sets' => 2],
            ['day_of_week' => 9, 'sets' => 5],
        ]);

        $this->assertCount(7, $week);
        $this->assertSame(7, $week[1]['sets']);
        $this->assertCount(2, $week[1]['exercises']);
        $this->assertSame(0, $week[2]['sets']);
        $this->assertSame(2, $week[5]['sets']);
    }

    // ------------------------------------------------------------------
    // Accesos
    // ------------------------------------------------------------------

    public function testAccessDecisionIsMadeByServerRules(): void
    {
        $today = '2026-12-13';

        $this->assertSame('granted', AccessValidator::decide('active', '2026-12-31', $today)['result']);
        $this->assertSame('granted', AccessValidator::decide('active', $today, $today)['result']);
        $this->assertSame('denied', AccessValidator::decide('active', '2026-12-12', $today)['result']);
        $this->assertSame('denied', AccessValidator::decide('active', null, $today)['result']);
        $this->assertSame('Miembro suspendido', AccessValidator::decide('suspended', '2027-01-01', $today)['reason']);
        $this->assertSame('denied', AccessValidator::decide('inactive', '2027-01-01', $today)['result']);
    }

    public function testAccessCheckInValidationAndDateFilter(): void
    {
        $this->assertSame([], AccessValidator::validateCheckIn(['member_id' => '1', 'method' => 'qr']));
        $errors = AccessValidator::validateCheckIn(['member_id' => self::SQLI, 'method' => 'face']);
        $this->assertArrayHasKey('member_id', $errors);
        $this->assertArrayHasKey('method', $errors);

        $this->assertSame('2026-12-01', AccessValidator::filterDate('2026-12-01', '2026-12-13'));
        $this->assertSame('2026-12-13', AccessValidator::filterDate("2026-12-01' OR '1'='1", '2026-12-13'));
    }

    // ------------------------------------------------------------------
    // Productos
    // ------------------------------------------------------------------

    public function testProductValidation(): void
    {
        $valid = [
            'sku' => 'sup-whey-01', 'name' => 'Whey', 'category' => 'supplements',
            'price' => '35', 'stock' => '10', 'min_stock' => '5',
        ];
        $this->assertSame([], ProductValidator::validate($valid));
        $this->assertSame('SUP-WHEY-01', ProductValidator::normalize($valid)['sku']);

        $errors = ProductValidator::validate(['sku' => '<b>', 'price' => '0', 'stock' => '-1', 'min_stock' => '1.5']);
        foreach (['sku', 'name', 'category', 'price', 'stock', 'min_stock'] as $field) {
            $this->assertArrayHasKey($field, $errors);
        }
    }

    public function testProductSaleRules(): void
    {
        $sale = ['product_id' => '1', 'quantity' => '2', 'member_id' => ''];
        $this->assertSame([], ProductValidator::validateSale($sale));
        $this->assertArrayHasKey('quantity', ProductValidator::validateSale(['product_id' => '1', 'quantity' => '0']));
        $sale['member_id'] = self::SQLI;
        $this->assertArrayHasKey('member_id', ProductValidator::validateSale($sale));

        $this->assertTrue(ProductValidator::hasStock(3, 3));
        $this->assertFalse(ProductValidator::hasStock(3, 4));
        $this->assertFalse(ProductValidator::hasStock(3, 0));
        $this->assertTrue(ProductValidator::isLowStock(5, 5));
        $this->assertFalse(ProductValidator::isLowStock(6, 5));
    }
}
