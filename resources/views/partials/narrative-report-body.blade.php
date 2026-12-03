{{--
    ✅ One narrative report, the same everywhere (faculty, Program Head, Admin).
    @include('partials.narrative-report-body', ['report' => $report])
--}}
@php
    $reservation   = $report->request;
    $facilityItem  = \App\Support\NarrativeReports::facilityItem($reservation);
    $materialItems = $reservation->items->whereNotNull('resource_id');
    $photos        = $report->photoUrls();
    $conditionTone = ['good' => 'approved', 'minor' => 'pending', 'damaged' => 'rejected'][$report->facility_condition] ?? 'gray';
@endphp

<div class="space-y-6">

    {{-- Program Head's note when it was returned for revision --}}
    @if ($report->status === \App\Models\NarrativeReport::RETURNED && $report->review_remarks)
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900/50 dark:bg-red-900/20">
            <p class="text-xs font-semibold uppercase tracking-wide text-red-700 dark:text-red-400">Returned for revision</p>
            <p class="mt-1 whitespace-pre-line text-sm text-red-900 dark:text-red-200">{{ $report->review_remarks }}</p>
            @if ($report->reviewer)
                <p class="mt-2 text-[11px] text-red-600/70 dark:text-red-400/70">
                    {{ $report->reviewer->name }} · {{ $report->reviewed_at?->format('M d, Y h:i A') }}
                </p>
            @endif
        </div>
    @endif

    {{-- Event details --}}
    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
        <div>
            <dt class="text-[11px] font-semibold uppercase tracking-wide text-[#1C6B45]/80 dark:text-[#7FBF8E]">Facility</dt>
            <dd class="mt-0.5 font-medium text-gray-800 dark:text-neutral-100">{{ $facilityItem->item_name ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-[11px] font-semibold uppercase tracking-wide text-[#1C6B45]/80 dark:text-[#7FBF8E]">Date &amp; time</dt>
            <dd class="mt-0.5 font-medium text-gray-800 dark:text-neutral-100">
                @if ($facilityItem)
                    {{ \Carbon\Carbon::parse($facilityItem->request_date)->format('M d, Y') }}
                    @if ($facilityItem->start_time && $facilityItem->end_time)
                        · {{ \Carbon\Carbon::parse($facilityItem->start_time)->format('g:i A') }} – {{ \Carbon\Carbon::parse($facilityItem->end_time)->format('g:i A') }}
                    @endif
                @else
                    —
                @endif
            </dd>
        </div>
        <div>
            <dt class="text-[11px] font-semibold uppercase tracking-wide text-[#1C6B45]/80 dark:text-[#7FBF8E]">Prepared by</dt>
            <dd class="mt-0.5 font-medium text-gray-800 dark:text-neutral-100">{{ $report->user->name ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-[11px] font-semibold uppercase tracking-wide text-[#1C6B45]/80 dark:text-[#7FBF8E]">Department</dt>
            <dd class="mt-0.5 font-medium text-gray-800 dark:text-neutral-100">{{ $report->department->department_name ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-[11px] font-semibold uppercase tracking-wide text-[#1C6B45]/80 dark:text-[#7FBF8E]">Attendees</dt>
            <dd class="mt-0.5 font-medium text-gray-800 dark:text-neutral-100">{{ $report->attendees !== null ? number_format($report->attendees) : '—' }}</dd>
        </div>
        <div>
            <dt class="text-[11px] font-semibold uppercase tracking-wide text-[#1C6B45]/80 dark:text-[#7FBF8E]">Facility condition</dt>
            <dd class="mt-1"><x-portal.status :status="$conditionTone">{{ $report->conditionLabel() }}</x-portal.status></dd>
        </div>
    </dl>

    <div>
        <p class="text-[11px] font-semibold uppercase tracking-wide text-[#1C6B45]/80 dark:text-[#7FBF8E]">Purpose of the reservation</p>
        <p class="mt-1 text-sm text-gray-700 dark:text-neutral-300">{{ $reservation->purpose }}</p>
    </div>

    <div>
        <p class="text-[11px] font-semibold uppercase tracking-wide text-[#1C6B45]/80 dark:text-[#7FBF8E]">Narrative</p>
        <div class="mt-1.5 whitespace-pre-line break-words text-sm leading-relaxed text-gray-800 dark:text-neutral-200">{{ $report->narrative }}</div>
    </div>

    @if ($report->condition_notes)
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-wide text-[#1C6B45]/80 dark:text-[#7FBF8E]">About the facility condition</p>
            <p class="mt-1 whitespace-pre-line text-sm text-gray-700 dark:text-neutral-300">{{ $report->condition_notes }}</p>
        </div>
    @endif

    @if ($materialItems->isNotEmpty())
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-wide text-[#1C6B45]/80 dark:text-[#7FBF8E]">Materials used</p>
            <ul class="mt-1.5 flex flex-wrap gap-1.5">
                @foreach ($materialItems as $item)
                    <li class="px-2 py-0.5 rounded-md bg-gray-100 dark:bg-neutral-700 text-xs text-gray-700 dark:text-neutral-200">
                        {{ $item->item_name }} ×{{ $item->quantity }}
                        @if ($item->due_back_at)
                            <span class="{{ $item->returned_at ? 'text-[#1C6B45] dark:text-[#9FD3AE]' : 'text-amber-700 dark:text-amber-300' }}">· {{ $item->returned_at ? 'returned' : 'not returned yet' }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($report->remarks)
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-wide text-[#1C6B45]/80 dark:text-[#7FBF8E]">Remarks &amp; suggestions</p>
            <p class="mt-1 whitespace-pre-line text-sm text-gray-700 dark:text-neutral-300">{{ $report->remarks }}</p>
        </div>
    @endif

    @if (count($photos))
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-wide text-[#1C6B45]/80 dark:text-[#7FBF8E]">Photos</p>
            <div class="mt-2 grid grid-cols-2 sm:grid-cols-3 gap-2 print:grid-cols-3">
                @foreach ($photos as $url)
                    <a href="{{ $url }}" target="_blank" class="block aspect-[4/3] overflow-hidden rounded-lg ring-1 ring-gray-200 dark:ring-neutral-700 print:break-inside-avoid">
                        <img src="{{ $url }}" alt="Photo from the activity" class="size-full object-cover hover:scale-105 transition" loading="lazy">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Trail --}}
    <div class="pt-4 border-t border-gray-100 dark:border-neutral-700 text-xs text-gray-500 dark:text-neutral-400 space-y-0.5">
        <p>Submitted {{ $report->submitted_at?->format('M d, Y h:i A') }}</p>
        @if ($report->status === \App\Models\NarrativeReport::NOTED && $report->reviewer)
            <p class="text-[#1C6B45] dark:text-[#9FD3AE] font-medium">
                ✓ Noted by {{ $report->reviewer->name }} (Program Head) · {{ $report->reviewed_at?->format('M d, Y h:i A') }}
            </p>
            @if ($report->review_remarks)
                <p class="italic">“{{ $report->review_remarks }}”</p>
            @endif
        @endif
        @if ($report->admin_noted_at)
            <p class="text-[#1C6B45] dark:text-[#9FD3AE] font-medium">
                ✓ Noted by {{ $report->adminNoter?->name ?? 'the Admin' }} (Admin) · {{ $report->admin_noted_at->format('M d, Y h:i A') }}
            </p>
        @endif
    </div>
</div>
