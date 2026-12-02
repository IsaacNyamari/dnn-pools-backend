<?php

namespace App\Livewire\Concerns;

use App\Support\Reporting;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Date range and attendant filters, kept in the URL.
 */
trait FiltersByPeriod
{
    use WithPagination;

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $attendant = '';

    public function updatedFiltersByPeriod(string $property): void
    {
        // Pagination itself is also a property update, which must not reset the page.
        if (in_array($property, ['from', 'to', 'attendant'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('from', 'to', 'attendant');
        $this->resetPage();
    }

    /**
     * One-click ranges: "today", "week" (7 days), "month" (30 days), "this-month" or "all".
     */
    public function preset(string $name): void
    {
        [$this->from, $this->to] = $this->presetRange($name);

        $this->resetPage();
    }

    /**
     * Which one-click range is showing, if any. Reads only: it is called while drawing the page.
     */
    public function activePreset(): string
    {
        foreach (['today', 'week', 'month', 'this-month'] as $name) {
            if ($this->presetRange($name) === [$this->from, $this->to]) {
                return $name;
            }
        }

        return $this->from === '' && $this->to === '' ? 'all' : '';
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function presetRange(string $name): array
    {
        $today = Reporting::day(Reporting::today());

        return match ($name) {
            'today' => [$today->toDateString(), $today->toDateString()],
            'week' => [$today->subDays(6)->toDateString(), $today->toDateString()],
            'month' => [$today->subDays(29)->toDateString(), $today->toDateString()],
            'this-month' => [$today->startOfMonth()->toDateString(), $today->toDateString()],
            default => ['', ''],
        };
    }

    /**
     * Apply the filters to a query that is already limited to one institution.
     *
     * @template TQuery of Builder
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    protected function applyFilters(Builder $query, string $timeColumn): Builder
    {
        Reporting::between($query, $timeColumn, $this->from, $this->to);

        if (ctype_digit($this->attendant)) {
            $query->where('attendant_id', (int) $this->attendant);
        }

        return $query;
    }
}
