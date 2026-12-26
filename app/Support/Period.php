<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * El periodo de un ranking: un año ("2026") o un mes ("2026-12").
 */
final readonly class Period
{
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

    public function isCurrent(CarbonImmutable $now): bool
    {
        return $this->year === $now->year && (! $this->isMonthly() || $this->month === $now->month);
    }

    /**
     * El año se puede editar siempre; el mes, solo durante sus últimos días.
     */
    public function isOpen(CarbonImmutable $now): bool
    {
        if (! $this->isMonthly()) {
            return $now->year >= $this->year;
        }

        if (! $this->isCurrent($now)) {
            return false;
        }

        return config('soty.monthly_always_open') || $now->day >= $this->opensOn()->day;
    }

    /**
     * Primer día en que se puede editar un ranking mensual.
     */
    public function opensOn(): CarbonImmutable
    {
        return $this->lastDay()->subDays(config('soty.monthly_open_days') - 1);
    }

    public function lastDay(): CarbonImmutable
    {
        return CarbonImmutable::create($this->year, $this->month ?: 12, 1)->endOfMonth()->startOfDay();
    }

    /** "2026" o "diciembre de 2026". */
    public function label(): string
    {
        return $this->isMonthly() ? $this->monthName().' de '.$this->year : (string) $this->year;
    }

    public function monthName(): string
    {
        return $this->lastDay()->translatedFormat('F');
    }

    /** "canción del año" o "canción del mes". */
    public function winnerName(): string
    {
        return $this->isMonthly() ? 'canción del mes' : 'canción del año';
    }
}
