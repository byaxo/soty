<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * El periodo de un ranking: un año ("2026") o un mes ("2026-12").
 */
final readonly class Period
{
    /** El primer año del calendario. */
    public const int FIRST_YEAR = 2023;

    public function __construct(public int $year, public int $month = 0) {}

    public static function parse(string $key): ?self
    {
        if (! preg_match('/\A(20\d{2})(?:-(0[1-9]|1[0-2]))?\z/', $key, $parts)) {
            return null;
        }

        return new self((int) $parts[1], (int) ($parts[2] ?? 0));
    }

    public static function yearOf(CarbonImmutable $now): self
    {
        return new self($now->year);
    }

    public static function monthOf(CarbonImmutable $now): self
    {
        return new self($now->year, $now->month);
    }

    public function isMonthly(): bool
    {
        return $this->month !== 0;
    }

    public function key(): string
    {
        return $this->isMonthly() ? sprintf('%d-%02d', $this->year, $this->month) : (string) $this->year;
    }

    /**
     * Los años del calendario. El siguiente asoma el 31 de diciembre.
     *
     * @return list<int>
     */
    public static function years(CarbonImmutable $now): array
    {
        return range(self::FIRST_YEAR, $now->addDay()->year);
    }

    /** Si está en el calendario, aunque todavía no se pueda hacer. */
    public function isListed(CarbonImmutable $now): bool
    {
        return in_array($this->year, self::years($now), true);
    }

    /** Se puede hacer desde que empieza, y ya no se cierra: así se completan los años anteriores. */
    public function isOpen(CarbonImmutable $now): bool
    {
        return [$now->year, $now->month] >= [$this->year, $this->month];
    }

    public function isMonthOf(CarbonImmutable $now): bool
    {
        return $this->year === $now->year && $this->month === $now->month;
    }

    public function opensOn(): CarbonImmutable
    {
        return CarbonImmutable::create($this->year, $this->month ?: 1, 1);
    }

    /** "2026" o "diciembre de 2026". */
    public function label(): string
    {
        return $this->isMonthly() ? $this->monthName().' de '.$this->year : (string) $this->year;
    }

    public function monthName(): string
    {
        return $this->opensOn()->translatedFormat('F');
    }

    /** "canción del año" o "canción del mes". */
    public function winnerName(): string
    {
        return $this->isMonthly() ? 'canción del mes' : 'canción del año';
    }
}
