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

    public static function openings(): array
    {
        return [
            'el mes, un segundo antes' => [new Period(2027, 1), '2026-12-31 23:59:59', false],
            'el mes, el día 1' => [new Period(2027, 1), '2027-01-01 00:00:00', true],
            'un mes pasado' => [new Period(2026, 11), '2027-01-01 00:00:00', true],
            'un mes de otro año, aunque el número sea mayor' => [new Period(2023, 12), '2026-02-01 00:00:00', true],
            'un mes que falta, aunque el número sea menor' => [new Period(2027, 2), '2026-12-31 12:00:00', false],
            'el año, antes de empezar' => [new Period(2027), '2026-12-31 23:59:59', false],
            'el año, desde el primer día' => [new Period(2027), '2027-01-01 00:00:00', true],
            'un año pasado' => [new Period(2023), '2027-01-01 00:00:00', true],
        ];
    }

    #[DataProvider('openings')]
    public function test_a_period_opens_on_its_first_day_and_stays_open(Period $period, string $date, bool $open): void
    {
        $this->assertSame($open, $period->isOpen(CarbonImmutable::parse($date, 'Europe/Madrid')));
    }

    public function test_the_calendar_starts_in_2023_and_shows_the_next_year_on_the_last_day(): void
    {
        $this->assertSame([2023, 2024, 2025, 2026], Period::years(CarbonImmutable::parse('2026-12-30 23:59')));
        $this->assertSame([2023, 2024, 2025, 2026, 2027], Period::years(CarbonImmutable::parse('2026-12-31 00:00')));
        $this->assertSame(2027, max(Period::years(CarbonImmutable::parse('2027-12-30'))));
    }

    public function test_labels_are_in_spanish(): void
    {
        $this->assertSame('diciembre de 2026', (new Period(2026, 12))->label());
        $this->assertSame('2026', (new Period(2026))->label());
    }
}
