<?php

namespace App\Livewire\Portal;

use App\Models\RequestItem;
use App\Models\RequestType;
use App\Models\Request as ResourceRequest;
use App\Support\ForwardedRequests;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;

new #[Layout('layouts.student-faculty')] class extends Component
{
    use WithPagination;

    // ✅ upcoming | past | closed (cancelled & rejected)
    #[Url]
    public string $tab = 'upcoming';

    public function mount(): void
    {
        // ✅ Facility Requests page → facility-requests.* (unticking it in Roles closes this page)
        abort_unless(
            auth()->user()->canAny([
                'facility-requests.view',
                'facility-requests.view-all',
            ]),
            403
        );

        if (! in_array($this->tab, ['upcoming', 'past', 'closed'], true)) {
            $this->tab = 'upcoming';
        }
    }

    public function updatingTab(): void
    {
        $this->resetPage();
    }

    /** My facility reservations. */
    protected function mine()
    {
        return ResourceRequest::where('user_id', Auth::id())
            ->where('request_type_id', RequestType::FACILITY);
    }

    /** SQL: the day the room is booked for (the facility line of the request). */
    protected function bookingDate()
    {
        return RequestItem::select('request_date')
            ->whereColumn('request_items.request_id', 'requests.id')
            ->whereNull('resource_id')
            ->limit(1);
    }

    /** Apply one tab to a query. */
    protected function forTab($query, string $tab)
    {
        $today = today()->toDateString();
        $now   = now()->format('H:i:s');

        // ✅ Finished = an earlier day, or today with the end time already gone by
        //    (e.g. 7:00 – 9:00 AM today when it is now 10:00 AM goes to Past).
        $ended = fn ($i) => $i->whereNull('resource_id')
            ->where(fn ($q) => $q->whereDate('request_date', '<', $today)
                ->orWhere(fn ($q2) => $q2->whereDate('request_date', $today)
                    ->whereNotNull('end_time')
                    ->whereTime('end_time', '<=', $now)));

        return match ($tab) {
            // Still to come (or happening now): pending or approved — soonest first
            'upcoming' => $query->whereIn('status', ['pending', 'approved'])
                ->whereHas('items', fn ($i) => $i->whereNull('resource_id')->whereDate('request_date', '>=', $today))
                ->whereDoesntHave('items', $ended)
                ->orderBy($this->bookingDate()),
            // Already finished (or the time passed while still pending) — latest first
            'past'     => $query->whereIn('status', ['pending', 'approved'])
                ->whereHas('items', $ended)
                ->orderByDesc($this->bookingDate()),
            // Cancelled & rejected
            default    => $query->whereIn('status', ['cancelled', 'rejected'])->latest(),
        };
    }

    #[Computed]
    public function counts(): array
    {
        return [
            'upcoming' => $this->forTab($this->mine(), 'upcoming')->count(),
            'past'     => $this->forTab($this->mine(), 'past')->count(),
            'closed'   => $this->forTab($this->mine(), 'closed')->count(),
        ];
    }

    #[Computed]
    public function reservations()
    {
        return $this->forTab($this->mine(), $this->tab)
            ->with(['items', 'department', 'approvals', 'narrativeReport'])
            ->paginate(10);
    }

    /** ✅ Finished reservations that still need a narrative report. */
    #[Computed]
    public function reportsDue(): int
    {
        return auth()->user()->can('reports.view-own')
            ? \App\Support\NarrativeReports::dueFor(Auth::user())->count()
            : 0;
    }

    /** ✅ Can a narrative report be written / opened for this reservation? */
    public function canReport(ResourceRequest $request): bool
    {
        return auth()->user()->can('reports.view-own')
            && ($request->narrativeReport || \App\Support\NarrativeReports::isReportable($request));
    }

    /** ✅ Endorsed by the Program Head and the Admin hasn't decided yet. */
    public function isEndorsed(ResourceRequest $request): bool
    {
        return ForwardedRequests::isWaitingForAdmin($request);
    }

    /** ✅ Why it was rejected (the latest rejection note), if any. */
    public function rejectionReason(ResourceRequest $request): ?string
    {
        return $request->approvals
            ->where('status', 'rejected')
            ->sortByDesc('id')
            ->first()?->remarks;
    }

    /**
     * Can the current user edit this reservation?
     * ✅ Not once it's endorsed to the Admin — the Admin is reviewing exactly that version.
     */
    public function canEdit(ResourceRequest $request): bool
    {
        if ($request->user_id !== Auth::id() || $request->status !== 'pending') {
            return false;
        }

        if ($this->isEndorsed($request)) {
            return false;
        }

        return auth()->user()->canAny([
            'facility-requests.update',
            'material-requests.update',
        ]);
    }

    /** Can the current user cancel this reservation? */
    public function canCancel(ResourceRequest $request): bool
    {
        if ($request->user_id !== Auth::id() || $request->status !== 'pending') {
            return false;
        }

        return auth()->user()->canAny([
            'facility-requests.cancel',
            'material-requests.cancel',
        ]);
    }

    public function cancelReservation($id)
    {
        abort_unless(
            auth()->user()->canAny([
                'facility-requests.cancel',
                'material-requests.cancel',
            ]),
            403
        );

        $request = ResourceRequest::with('items')->findOrFail($id);

        if ($request->user_id !== Auth::id()) {
            session()->flash('error', 'You are not authorized to cancel this reservation.');
            return;
        }

        if ($request->status !== 'pending') {
            session()->flash('error', 'Only pending reservations can be cancelled.');
            return;
        }

        // ✅ Also withdraws the endorsed copy at the Admin and tells the Program Head / Admin
        $note = ForwardedRequests::onStudentCancelled($request, Auth::user());

        session()->flash('success', 'Reservation cancelled.' . ($note ? ' ' . $note : '') . ' Your Program Head was told.');
        unset($this->reservations, $this->counts);
    }
};
