<div>
<div class="max-w-3xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-5 sm:py-8">

    <x-portal.page-header title="Narrative Report" :subtitle="$report->department->department_name ?? ''"
        :back="route('admin.narrative-reports')" back-label="Back to Narrative Reports">
        <x-slot:actions>
            <a href="{{ route('narrative-report.print', $report->id) }}" target="_blank"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-semibold bg-white dark:bg-neutral-800 text-[#123524] dark:text-white border border-[#1C6B45]/30 dark:border-neutral-600 rounded-lg hover:bg-[#F3F8F5] dark:hover:bg-neutral-700 transition">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z"/></svg>
                Print
            </a>
        </x-slot:actions>
    </x-portal.page-header>

    <div class="bg-white dark:bg-neutral-800 border border-gray-200 dark:border-neutral-700 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-6 py-5 flex flex-wrap justify-between items-start gap-3 border-b border-gray-100 dark:border-neutral-700">
            <h2 class="min-w-0 text-lg font-bold text-[#123524] dark:text-white break-words">{{ $report->title }}</h2>
            <x-portal.status class="shrink-0" :status="$report->statusTone()">{{ $report->statusLabel() }}</x-portal.status>
        </div>
        <div class="px-6 py-6">
            @include('partials.narrative-report-body', ['report' => $report])
        </div>
    </div>
</div>
</div>
