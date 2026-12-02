<?php

namespace App\Traits;

use App\Models\NarrativeReport;
use App\Support\NarrativeReports;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * ✅ Shared by the Program Head and Admin "Narrative Reports" lists.
 *    Tabs: submitted (to review) · returned · noted · missing (ended, no report yet).
 *    The page sets departmentScope(): one department (Program Head) or null = all (Admin).
 */
trait ListsNarrativeReports
{
    use WithPagination;

    #[Url]
    public string $tab = 'submitted';

    #[Url]
    public string $search = '';


    /** One department id, or null for every department. */
    abstract protected function departmentScope(): ?int;

    public function updatingTab(): void    { $this->resetPage(); }
    public function updatingSearch(): void { $this->resetPage(); }

    protected function normalizeTab(): void
    {
        if (! array_key_exists($this->tab, NarrativeReport::LIST_TABS)) {
            $this->tab = 'submitted';
        }
    }

    protected function reportsQuery(string $status)
    {
        $dept = $this->departmentScope();
        $term = trim($this->search);

        return NarrativeReport::query()
            ->where('status', $status)
            ->when($dept !== null, fn ($q) => $q->where('department_id', $dept))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$term}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%"))
                ->orWhereHas('request.items', fn ($i) => $i->whereNull('resource_id')->where('item_name', 'like', "%{$term}%"))));
    }

    protected function missingQuery()
    {
        $dept = $this->departmentScope();
        $term = trim($this->search);

        $query = $dept !== null
            ? NarrativeReports::missingForDepartment($dept)
            : NarrativeReports::endedReservations()
                ->whereDoesntHave('narrativeReport')
                ->whereHas('user', fn ($u) => $u->whereDoesntHave('roles', fn ($r) => $r->where('name', 'program head')));

        return $query->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
            ->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%"))
            ->orWhereHas('items', fn ($i) => $i->whereNull('resource_id')->where('item_name', 'like', "%{$term}%"))));
    }

    #[Computed]
    public function counts(): array
    {
        return [
            'submitted' => $this->reportsQuery(NarrativeReport::SUBMITTED)->count(),
            'returned'  => $this->reportsQuery(NarrativeReport::RETURNED)->count(),
            'noted'     => $this->reportsQuery(NarrativeReport::NOTED)->count(),
            'missing'   => $this->missingQuery()->count(),
        ];
    }

    #[Computed]
    public function rows()
    {
        if ($this->tab === 'missing') {
            return $this->missingQuery()
                ->with(['user', 'department', 'items'])
                ->latest('updated_at')
                ->paginate(10);
        }

        return $this->reportsQuery($this->tab)
            ->with(['user', 'department', 'reviewer', 'request.items'])
            ->latest('submitted_at')
            ->paginate(10);
    }
}
