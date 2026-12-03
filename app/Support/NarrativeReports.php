<?php

namespace App\Support;

use App\Models\NarrativeReport;
use App\Models\Notification;
use App\Models\Request as ResourceRequest;
use App\Models\RequestItem;
use App\Models\RequestType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * ✅ Narrative reports after a facility reservation.
 *
 *   Faculty   — once their approved reservation has ended → "Write report" (reports.view-own)
 *   Program Head — sees the department's reports, Notes them or Returns them (reports.view-department)
 *   Admin     — sees every report, read only (reports.view-all)
 */
class NarrativeReports
{
    /** Reservations held before this day never need a report (the day the feature started). */
    public static function startDate(): string
    {
        return Carbon::parse(config('app.narrative_reports_from', '2026-12-03'))->toDateString();
    }

    /** The facility line of a reservation (resource_id is empty). */
    public static function facilityItem(ResourceRequest $request): ?RequestItem
    {
        $request->loadMissing('items');

        return $request->items->firstWhere('resource_id', null);
    }

    /** When the reservation ends (date + end time, or end of that day). */
    public static function endsAt(ResourceRequest $request): ?Carbon
    {
        $item = static::facilityItem($request);
        if (! $item || ! $item->request_date) {
            return null;
        }

        $date = Carbon::parse($item->request_date)->toDateString();

        return $item->end_time
            ? Carbon::parse($date . ' ' . Carbon::parse($item->end_time)->format('H:i:s'))
            : Carbon::parse($date)->endOfDay();
    }

    /** Approved faculty facility reservation that has already ended → a report can be written. */
    public static function isReportable(ResourceRequest $request): bool
    {
        if ($request->status !== 'approved'
            || (int) $request->request_type_id !== RequestType::FACILITY
            || $request->forwarded_from_request_id) {   // the Program Head's endorsed copy — the faculty request has the report
            return false;
        }

        $endsAt = static::endsAt($request);

        return $endsAt !== null
            && $endsAt->lte(now())
            && $endsAt->toDateString() >= static::startDate();   // ✅ older reservations are skipped
    }

    /**
     * SQL: approved facility reservations that have ended.
     * (forwarded copies sent by the Program Head to the Admin are left out)
     */
    public static function endedReservations(): Builder
    {
        $today = today()->toDateString();
        $now   = now()->format('H:i:s');

        return ResourceRequest::query()
            ->where('request_type_id', RequestType::FACILITY)
            ->where('status', 'approved')
            ->whereNull('forwarded_from_request_id')
            ->whereHas('items', fn ($i) => $i->whereNull('resource_id')
                ->whereDate('request_date', '>=', static::startDate())   // ✅ older reservations are skipped
                ->where(fn ($q) => $q->whereDate('request_date', '<', $today)
                    ->orWhere(fn ($q2) => $q2->whereDate('request_date', $today)
                        ->whereNotNull('end_time')
                        ->whereTime('end_time', '<=', $now))));
    }

    /** A faculty member's ended reservations that still have no report. */
    public static function dueFor(User $user): Builder
    {
        return static::endedReservations()
            ->where('user_id', $user->id)
            ->whereDoesntHave('narrativeReport');
    }

    /** A department's faculty reservations that ended without a report. */
    public static function missingForDepartment(?int $departmentId): Builder
    {
        return static::endedReservations()
            ->where('department_id', $departmentId)
            ->whereDoesntHave('narrativeReport')
            ->whereHas('user', fn ($u) => $u->whereDoesntHave('roles', fn ($r) => $r->where('name', 'program head')));
    }

    /** Can this user open the report? owner · Program Head of that department · Admin */
    public static function canView(User $user, NarrativeReport $report): bool
    {
        if ((int) $report->user_id === (int) $user->id && $user->can('reports.view-own')) {
            return true;
        }

        if ($user->can('reports.view-all')) {
            return true;
        }

        return $user->can('reports.view-department')
            && (int) $user->department_id === (int) $report->department_id;
    }

    /** Only the Program Head of that department notes / returns a report. */
    public static function canReview(User $user, NarrativeReport $report): bool
    {
        return $user->hasRole('program head')
            && $user->can('reports.view-department')
            && (int) $user->department_id === (int) $report->department_id
            && (int) $report->user_id !== (int) $user->id;
    }

    // =================================================================
    // Bell notifications (type "Report")
    // =================================================================

    /** Faculty submitted (or resubmitted) → every Program Head of the department. */
    public static function notifySubmitted(NarrativeReport $report, bool $again = false): void
    {
        $report->loadMissing('user', 'request');
        $facility = static::facilityItem($report->request)?->item_name ?? 'a facility';

        $heads = User::role('program head')
            ->where('department_id', $report->department_id)
            ->pluck('id');

        foreach ($heads as $headId) {
            Notification::create([
                'user_id'    => $headId,
                'request_id' => $report->request_id,
                'message'    => "{$report->user->name} " . ($again ? 'resubmitted' : 'submitted')
                    . " a narrative report for {$facility}: \"{$report->title}\"",
                'type'       => 'Report',
                'status'     => 'pending',
            ]);
        }
    }

    /** Program Head noted / returned it → the faculty member. */
    /** ✅ Tell the faculty member the Admin noted (received) their report. */
    public static function notifyAdminNoted(NarrativeReport $report): void
    {
        $report->loadMissing('adminNoter');
        $who = $report->adminNoter?->name ?? 'The Admin';

        Notification::create([
            'user_id'    => $report->user_id,
            'request_id' => $report->request_id,
            'message'    => "{$who} (Admin) noted your narrative report \"{$report->title}\".",
            'type'       => 'Report',
            'status'     => 'pending',
        ]);
    }

    public static function notifyReviewed(NarrativeReport $report): void
    {
        $report->loadMissing('reviewer');
        $who = $report->reviewer?->name ?? 'Your Program Head';

        $message = $report->status === NarrativeReport::NOTED
            ? "{$who} (Program Head) noted your narrative report \"{$report->title}\"."
            : "{$who} (Program Head) returned your narrative report \"{$report->title}\" for revision"
                . ($report->review_remarks ? ': ' . $report->review_remarks : '.');

        Notification::create([
            'user_id'    => $report->user_id,
            'request_id' => $report->request_id,
            'message'    => $message,
            'type'       => 'Report',
            'status'     => 'pending',
        ]);
    }
}
