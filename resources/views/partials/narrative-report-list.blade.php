{{--
    ✅ Narrative report list (Program Head and Admin).
    @include('partials.narrative-report-list', ['showRoute' => 'coordinator.narrative-reports.show', 'showDepartment' => false])
--}}
<div class="@container bg-white dark:bg-neutral-800 rounded-xl border border-gray-200 dark:border-neutral-700 overflow-hidden">

    <div class="px-4 sm:px-5 py-3 flex flex-wrap items-center justify-between gap-3">
        <x-portal.tabs label="Filter narrative reports">
            @foreach (\App\Models\NarrativeReport::LIST_TABS as $key => $label)
                <x-portal.tab :active="$tab === $key" :count="$this->counts[$key]" wire:click="$set('tab', '{{ $key }}')">{{ $label }}</x-portal.tab>
            @endforeach
        </x-portal.tabs>

        <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
            @isset($departments)
                <select wire:model.live="department" aria-label="Department"
                    class="w-full sm:w-48 px-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-neutral-600 bg-white dark:bg-neutral-900 dark:text-neutral-200 focus:outline-none focus:ring-2 focus:ring-[#1C6B45]/40">
                    <option value="">All departments</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->department_name }}</option>
                    @endforeach
                </select>
            @endisset
            <div class="relative w-full sm:w-64">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z"/></svg>
                <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search faculty, room or title"
                    class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-neutral-600 bg-white dark:bg-neutral-900 dark:text-neutral-200 focus:outline-none focus:ring-2 focus:ring-[#1C6B45]/40">
            </div>
        </div>
    </div>

    <div wire:loading.class="opacity-60" wire:target="tab,search,department">
        <table class="min-w-full text-sm block @3xl:table">
            <thead class="hidden @3xl:table-header-group">
                <tr class="border-y border-gray-100 dark:border-neutral-700 bg-[#F3F8F5] dark:bg-neutral-900/40">
                    <th class="px-5 py-2 text-left text-xs font-semibold uppercase tracking-wide text-[#1C6B45] dark:text-[#7FBF8E]">{{ $tab === 'missing' ? 'Reservation' : 'Report' }}</th>
                    <th class="px-5 py-2 text-left text-xs font-semibold uppercase tracking-wide text-[#1C6B45] dark:text-[#7FBF8E]">Faculty</th>
                    <th class="px-5 py-2 text-left text-xs font-semibold uppercase tracking-wide text-[#1C6B45] dark:text-[#7FBF8E]">Facility &amp; date</th>
                    <th class="px-5 py-2 text-left text-xs font-semibold uppercase tracking-wide text-[#1C6B45] dark:text-[#7FBF8E]">{{ $tab === 'missing' ? 'Ended' : 'Submitted' }}</th>
                    <th class="px-5 py-2"></th>
                </tr>
            </thead>
            <tbody class="block @3xl:table-row-group divide-y divide-gray-100 dark:divide-neutral-700 border-t @3xl:border-t-0 border-gray-100 dark:border-neutral-700">
                @forelse ($this->rows as $row)
                    @php
                        $isReport    = $row instanceof \App\Models\NarrativeReport;
                        $reservation = $isReport ? $row->request : $row;
                        $facility    = \App\Support\NarrativeReports::facilityItem($reservation);
                        $endsAt      = $isReport ? null : \App\Support\NarrativeReports::endsAt($reservation);
                    @endphp
                    <tr wire:key="nr-{{ $tab }}-{{ $row->id }}" class="block @3xl:table-row align-top px-4 py-4 @3xl:p-0 hover:bg-[#F3F8F5]/60 dark:hover:bg-neutral-900/30 transition">
                        <td class="block @3xl:table-cell @3xl:px-5 @3xl:py-3">
                            @if ($isReport)
                                <p class="font-medium text-gray-800 dark:text-neutral-200 break-words">{{ $row->title }}</p>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <x-portal.status :status="$row->statusTone()">{{ $row->statusLabel() }}</x-portal.status>
                                    @if ($row->facility_condition !== 'good')
                                        <x-portal.status :status="$row->facility_condition === 'damaged' ? 'rejected' : 'pending'">{{ $row->facility_condition === 'damaged' ? 'Facility damaged' : 'Minor issues' }}</x-portal.status>
                                    @endif
                                </div>
                            @else
                                <p class="font-medium text-gray-800 dark:text-neutral-200 break-words">{{ \Illuminate\Support\Str::limit($reservation->purpose, 60) }}</p>
                                <p class="text-xs text-gray-400 mt-0.5">Requested {{ $reservation->created_at->format('M d, Y') }}</p>
                            @endif
                        </td>
                        <td class="block @3xl:table-cell pt-1 @3xl:px-5 @3xl:py-3">
                            <p class="text-gray-700 dark:text-neutral-300">{{ $row->user->name ?? '—' }}</p>
                            @if ($showDepartment)
                                <p class="text-xs text-gray-400">{{ $row->department->department_name ?? '—' }}</p>
                            @endif
                        </td>
                        <td class="block @3xl:table-cell pt-1 @3xl:px-5 @3xl:py-3 text-xs text-gray-500 dark:text-neutral-400">
                            <p class="font-medium text-gray-700 dark:text-neutral-300">{{ $facility->item_name ?? '—' }}</p>
                            @if ($facility)
                                {{ \Carbon\Carbon::parse($facility->request_date)->format('M d, Y') }}
                            @endif
                        </td>
                        <td class="block @3xl:table-cell pt-1 @3xl:px-5 @3xl:py-3 text-xs text-gray-500 dark:text-neutral-400">
                            @if ($isReport)
                                {{ $row->submitted_at?->format('M d, Y h:i A') }}
                            @elseif ($endsAt)
                                <span class="{{ $endsAt->lt(now()->subDays(3)) ? 'text-red-600 dark:text-red-400 font-medium' : '' }}">{{ $endsAt->diffForHumans() }}</span>
                            @endif
                        </td>
                        <td class="block @3xl:table-cell pt-3 @3xl:px-5 @3xl:py-3 @3xl:text-right">
                            @if ($isReport)
                                <a href="{{ route($showRoute, $row->id) }}" wire:navigate
                                    class="inline-flex px-3 py-1.5 @3xl:px-2.5 @3xl:py-1 text-xs font-semibold rounded-md transition
                                        {{ $row->status === 'submitted' && $canReview ? 'bg-[#123524] text-white hover:bg-[#0B2418]' : 'text-gray-600 bg-gray-100 dark:bg-neutral-700 dark:text-neutral-200 hover:bg-gray-200 dark:hover:bg-neutral-600' }}">
                                    {{ $row->status === 'submitted' && $canReview ? 'Review' : 'View' }}
                                </a>
                            @else
                                <span class="text-[11px] text-gray-400">Waiting for faculty</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr class="block @3xl:table-row">
                        <td colspan="5" class="block @3xl:table-cell">
                            @php
                                $emptyText = [
                                    'submitted' => ['Nothing to review', 'New narrative reports from faculty will show up here.'],
                                    'returned'  => ['No reports waiting for revision', null],
                                    'noted'     => ['No noted reports yet', null],
                                    'missing'   => ['Every finished reservation has a report', 'Nice — nothing is missing.'],
                                ][$tab];
                            @endphp
                            <x-portal.empty :message="$emptyText[0]" :hint="$emptyText[1]" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-5 py-3">
        {{ $this->rows->links() }}
    </div>
</div>
