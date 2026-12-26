<?php

namespace Tests\Unit;

use App\Support\Period;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PeriodTest extends TestCase
{
    public function test_parses_years_and_months_and_rejects_the_rest(): void
    {
        $this->assertEquals(new Period(2026), Period::parse('2026'));
        $this->assertEquals(new Period(2026, 2), Period::parse('2026-02'));

        foreach (['', '1999', '2026-13', '2026-00', '2026-2', "2026\n", '2026-02-01', 'abc'] as $invalid) {
            $this->assertNull(Period::parse($invalid), "«{$invalid}» no debería ser válido");
        }
    }

    public static function monthlyDates(): array
    {
        return [
            'antepenúltimo día' => ['2026-12-29 23:59:59', false],
            'empieza el penúltimo' => ['2026-12-30 00:00:00', true],
            'último segundo' => ['2026-12-31 23:59:59', true],
            'febrero normal, cerrado' => ['2026-02-26 12:00:00', false],
            'febrero normal, abierto' => ['2026-02-27 12:00:00', true],
            'bisiesto, cerrado' => ['2028-02-27 12:00:00', false],
            'bisiesto, abierto' => ['2028-02-28 12:00:00', true],
            'mes de 30 días' => ['2026-04-29 12:00:00', true],
        ];
    }

    #[DataProvider('monthlyDates')]
    public function test_a_month_is_open_only_on_its_last_two_days(string $date, bool $open): void
    {
        $now = CarbonImmutable::parse($date, 'Europe/Madrid');

        $this->assertSame($open, Period::monthOf($now)->isOpen($now));
    }

    public function test_a_past_month_stays_closed_even_on_the_last_days_of_another(): void
    {
        $this->assertFalse((new Period(2026, 11))->isOpen(CarbonImmutable::parse('2026-12-31')));
        $this->assertFalse((new Period(2025, 12))->isOpen(CarbonImmutable::parse('2026-12-31')));
    }

    public function test_the_testing_switch_opens_only_the_current_month(): void
    {
        config(['soty.monthly_always_open' => true]);
        $now = CarbonImmutable::parse('2026-12-10');

        $this->assertTrue((new Period(2026, 12))->isOpen($now));
        $this->assertFalse((new Period(2026, 11))->isOpen($now));
    }

    public function test_labels_are_in_spanish(): void
    {
        $this->assertSame('diciembre de 2026', (new Period(2026, 12))->label());
        $this->assertSame('2026', (new Period(2026))->label());
    }
}
