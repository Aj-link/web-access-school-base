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

    @if (session()->has('success'))
        <div class="mb-4 p-3 rounded-lg bg-green-50 text-green-700 border border-green-200 text-sm dark:bg-green-900/20 dark:text-green-300 dark:border-green-900">{{ session('success') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-700 border border-red-200 text-sm dark:bg-red-900/20 dark:text-red-300 dark:border-red-900">{{ session('error') }}</div>
    @endif

    <div class="bg-white dark:bg-neutral-800 border border-gray-200 dark:border-neutral-700 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-6 py-5 flex flex-wrap justify-between items-start gap-3 border-b border-gray-100 dark:border-neutral-700">
            <h2 class="min-w-0 text-lg font-bold text-[#123524] dark:text-white break-words">{{ $report->title }}</h2>
            <x-portal.status class="shrink-0" :status="$report->statusTone()">{{ $report->statusLabel() }}</x-portal.status>
        </div>
        <div class="px-6 py-6">
            @include('partials.narrative-report-body', ['report' => $report])
        </div>

        {{-- ✅ Admin note (after the Program Head) → "Received by" on the printout --}}
        @if ($report->canAdminNote())
            <div class="px-6 py-4 bg-[#F3F8F5] dark:bg-neutral-900/40 border-t border-gray-100 dark:border-neutral-700 flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-gray-600 dark:text-neutral-400">Note it to put your name on the “Received by” line when it is printed.</p>
                <button type="button" wire:click="note" wire:loading.attr="disabled"
                    wire:confirm="Note this report? Your name will show on the “Received by” line of the printout."
                    class="px-4 py-2 text-sm font-semibold bg-[#123524] text-white rounded-lg hover:bg-[#0B2418] disabled:opacity-60 transition">
                    ✓ Note report
                </button>
            </div>
        @elseif (! $report->admin_noted_at)
            <div class="px-6 py-3 bg-[#F3F8F5] dark:bg-neutral-900/40 border-t border-gray-100 dark:border-neutral-700 text-xs text-gray-500 dark:text-neutral-400">
                You can note it after the Program Head notes it.
            </div>
        @endif
    </div>
</div>
</div>
