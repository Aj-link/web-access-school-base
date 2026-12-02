<div>
<div class="max-w-3xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-5 sm:py-8">

    <x-portal.page-header title="Narrative Report" :subtitle="'By ' . ($report->user->name ?? 'faculty')"
        :back="route('coordinator.narrative-reports')" back-label="Back to Narrative Reports">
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

        @if ($this->canReview())
            {{-- Review --}}
            <div class="px-6 py-5 bg-[#F3F8F5] dark:bg-neutral-900/40 border-t border-gray-100 dark:border-neutral-700">
                <label for="review-remarks" class="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">
                    {{ $returning ? 'What needs to be fixed?' : 'Comment (optional)' }}
                    @if ($returning) <span class="text-red-500">*</span> @endif
                </label>
                <textarea id="review-remarks" wire:model="reviewRemarks" rows="3" maxlength="1000"
                    class="w-full px-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-neutral-600 bg-white dark:bg-neutral-900 dark:text-neutral-100 focus:outline-none focus:ring-2 focus:ring-[#1C6B45]/40"
                    placeholder="{{ $returning ? 'e.g. Please add the number of attendees and a photo of the room after the event.' : 'e.g. Well done, thank you.' }}"></textarea>
                @error('reviewRemarks') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                <div class="mt-3 flex flex-wrap justify-end gap-2">
                    @if ($returning)
                        <button type="button" wire:click="$set('returning', false)"
                            class="px-4 py-2 text-sm font-semibold bg-white dark:bg-neutral-800 text-gray-700 dark:text-neutral-200 border border-gray-300 dark:border-neutral-600 rounded-lg hover:bg-gray-50 transition">
                            Back
                        </button>
                        <button type="button" wire:click="returnForRevision" wire:loading.attr="disabled"
                            class="px-4 py-2 text-sm font-semibold bg-red-600 text-white rounded-lg hover:bg-red-700 disabled:opacity-60 transition">
                            Return to faculty
                        </button>
                    @else
                        <button type="button" wire:click="$set('returning', true)"
                            class="px-4 py-2 text-sm font-semibold bg-white dark:bg-neutral-800 text-red-600 dark:text-red-300 border border-red-200 dark:border-red-900 rounded-lg hover:bg-red-50 dark:hover:bg-red-950/30 transition">
                            Return for revision
                        </button>
                        <button type="button" wire:click="note" wire:loading.attr="disabled"
                            wire:confirm="Mark this report as noted? The faculty member won't be able to change it after this."
                            class="px-4 py-2 text-sm font-semibold bg-[#123524] text-white rounded-lg hover:bg-[#0B2418] disabled:opacity-60 transition">
                            ✓ Note report
                        </button>
                    @endif
                </div>
            </div>
        @elseif ($report->status === \App\Models\NarrativeReport::RETURNED)
            <div class="px-6 py-3 bg-[#F3F8F5] dark:bg-neutral-900/40 border-t border-gray-100 dark:border-neutral-700 text-xs text-gray-500 dark:text-neutral-400">
                Waiting for {{ $report->user->name ?? 'the faculty member' }} to revise and resubmit it.
            </div>
        @endif
    </div>
</div>
</div>
