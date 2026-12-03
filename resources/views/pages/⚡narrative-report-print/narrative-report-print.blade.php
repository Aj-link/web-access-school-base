@php
    $reservation  = $report->request;
    $facilityItem = \App\Support\NarrativeReports::facilityItem($reservation);
    $materials    = $reservation->items->whereNotNull('resource_id');
    $photos       = $report->photoUrls();
    $headName     = $report->reviewer?->name
        ?? \App\Models\User::role('program head')->where('department_id', $report->department_id)->value('name');
@endphp

<div class="max-w-3xl mx-auto px-3 sm:px-4 py-6 sm:py-8 print:p-0 print:max-w-none text-gray-900">

    {{-- Toolbar (screen only) --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4 print:hidden">
        <p class="text-sm text-gray-500 dark:text-neutral-400">
            @if ($report->status !== \App\Models\NarrativeReport::NOTED)
                <span class="font-semibold text-amber-700 dark:text-amber-300">Not noted yet</span> — the “Noted by” line stays blank until the Program Head notes it.
            @elseif (! $report->admin_noted_at)
                <span class="font-semibold text-amber-700 dark:text-amber-300">Not noted by the Admin yet</span> — the “Received by” line stays blank until the Admin notes it.
            @else
                Ready to print.
            @endif
        </p>
        <button onclick="window.print()"
            class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-semibold rounded-lg bg-[#123524] text-white hover:bg-[#0B2418] shadow-sm transition">
            <svg class="shrink-0 size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z"/></svg>
            Print report
        </button>
    </div>

    <article class="bg-white border border-gray-200 rounded-xl shadow-sm print:shadow-none print:border-0 print:rounded-none px-6 sm:px-10 py-8 sm:py-10 print:px-0 print:py-0">

        {{-- Letterhead --}}
        <header class="flex items-center gap-4 pb-4 border-b-2 border-[#123524]">
            <img src="{{ asset('images/csav-logo.png') }}" alt="CSAV Logo" class="size-14 object-contain shrink-0">
            <div class="min-w-0">
                <p class="text-base sm:text-lg font-bold leading-tight text-[#123524]">Colegio de Sta. Ana de Victorias</p>
                <p class="text-xs text-gray-600">{{ $report->department->department_name ?? '' }}</p>
            </div>
            <div class="ms-auto text-right shrink-0">
                <p class="text-[10px] uppercase tracking-wider text-gray-500">Report No.</p>
                <p class="text-sm font-bold">NR-{{ str_pad($report->id, 5, '0', STR_PAD_LEFT) }}</p>
            </div>
        </header>

        <h1 class="mt-6 text-center text-lg font-bold tracking-[0.2em] uppercase text-[#123524]">Narrative Report</h1>
        <p class="mt-1 text-center text-sm font-medium text-gray-700">{{ $report->title }}</p>

        {{-- Details --}}
        <table class="mt-6 w-full text-sm border border-gray-300">
            <tbody class="divide-y divide-gray-300">
                <tr class="divide-x divide-gray-300">
                    <th class="w-1/4 px-3 py-2 text-left font-semibold bg-gray-50">Facility</th>
                    <td class="px-3 py-2">{{ $facilityItem->item_name ?? '—' }}</td>
                    <th class="w-1/5 px-3 py-2 text-left font-semibold bg-gray-50">Requested</th>
                    <td class="px-3 py-2">{{ $reservation->created_at->format('M d, Y') }}</td>
                </tr>
                <tr class="divide-x divide-gray-300">
                    <th class="px-3 py-2 text-left font-semibold bg-gray-50">Date &amp; time</th>
                    <td class="px-3 py-2" colspan="3">
                        @if ($facilityItem)
                            {{ \Carbon\Carbon::parse($facilityItem->request_date)->format('l, F d, Y') }}
                            @if ($facilityItem->start_time && $facilityItem->end_time)
                                · {{ \Carbon\Carbon::parse($facilityItem->start_time)->format('g:i A') }} – {{ \Carbon\Carbon::parse($facilityItem->end_time)->format('g:i A') }}
                            @endif
                        @endif
                    </td>
                </tr>
                <tr class="divide-x divide-gray-300">
                    <th class="px-3 py-2 text-left font-semibold bg-gray-50">Purpose</th>
                    <td class="px-3 py-2" colspan="3">{{ $reservation->purpose }}</td>
                </tr>
                <tr class="divide-x divide-gray-300">
                    <th class="px-3 py-2 text-left font-semibold bg-gray-50">Attendees</th>
                    <td class="px-3 py-2">{{ $report->attendees !== null ? number_format($report->attendees) : '—' }}</td>
                    <th class="px-3 py-2 text-left font-semibold bg-gray-50">Facility condition</th>
                    <td class="px-3 py-2">{{ $report->conditionLabel() }}</td>
                </tr>
                @if ($materials->isNotEmpty())
                    <tr class="divide-x divide-gray-300">
                        <th class="px-3 py-2 text-left font-semibold bg-gray-50">Materials used</th>
                        <td class="px-3 py-2" colspan="3">{{ $materials->map(fn ($m) => $m->item_name . ' ×' . $m->quantity)->implode(', ') }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        {{-- Narrative --}}
        <section class="mt-6">
            <h2 class="text-xs font-bold uppercase tracking-wider text-[#123524]">Narrative</h2>
            <div class="mt-2 whitespace-pre-line text-sm leading-relaxed text-justify">{{ $report->narrative }}</div>
        </section>

        @if ($report->condition_notes)
            <section class="mt-5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-[#123524]">Facility condition notes</h2>
                <p class="mt-2 whitespace-pre-line text-sm">{{ $report->condition_notes }}</p>
            </section>
        @endif

        @if ($report->remarks)
            <section class="mt-5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-[#123524]">Remarks &amp; suggestions</h2>
                <p class="mt-2 whitespace-pre-line text-sm">{{ $report->remarks }}</p>
            </section>
        @endif

        @if (count($photos))
            <section class="mt-6 print:break-inside-avoid">
                <h2 class="text-xs font-bold uppercase tracking-wider text-[#123524]">Documentation</h2>
                <div class="mt-2 grid grid-cols-3 gap-2">
                    @foreach ($photos as $url)
                        <img src="{{ $url }}" alt="Photo from the activity" class="w-full aspect-[4/3] object-cover border border-gray-300">
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Signatures --}}
        <section class="mt-12 grid grid-cols-3 gap-6 text-center text-sm print:break-inside-avoid">
            <div>
                <p class="text-left text-xs text-gray-500 mb-8">Prepared by:</p>
                <p class="font-bold uppercase border-b border-gray-800 pb-0.5">{{ $report->user->name ?? '' }}</p>
                <p class="text-xs text-gray-600 mt-1">Faculty</p>
                <p class="text-[11px] text-gray-500">{{ $report->submitted_at?->format('M d, Y') }}</p>
            </div>
            <div>
                <p class="text-left text-xs text-gray-500 mb-8">Noted by:</p>
                <p class="font-bold uppercase border-b border-gray-800 pb-0.5 min-h-[1.5rem]">{{ $report->status === \App\Models\NarrativeReport::NOTED ? $headName : '' }}</p>
                <p class="text-xs text-gray-600 mt-1">Program Head</p>
                <p class="text-[11px] text-gray-500">{{ $report->status === \App\Models\NarrativeReport::NOTED ? $report->reviewed_at?->format('M d, Y') : '' }}&nbsp;</p>
            </div>
            <div>
                <p class="text-left text-xs text-gray-500 mb-8">Received by:</p>
                <p class="font-bold uppercase border-b border-gray-800 pb-0.5 min-h-[1.5rem]">{{ $report->admin_noted_at ? ($report->adminNoter?->name ?? '') : '' }}</p>
                <p class="text-xs text-gray-600 mt-1">Admin</p>
                <p class="text-[11px] text-gray-500">{{ $report->admin_noted_at?->format('M d, Y') }}&nbsp;</p>
            </div>
        </section>
    </article>
</div>
