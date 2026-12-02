<div>
<div class="max-w-3xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-5 sm:py-8">

    <x-portal.page-header
        :title="$report ? 'Narrative Report' : 'Write Narrative Report'"
        :subtitle="'How your facility reservation went'"
        :back="route('portal.view-material-reservation', $reservation->id)"
        back-label="Back to the reservation">
        @if ($report && ! $editing)
            <x-slot:actions>
                <a href="{{ route('narrative-report.print', $report->id) }}" target="_blank"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-semibold bg-white dark:bg-neutral-800 text-[#123524] dark:text-white border border-[#1C6B45]/30 dark:border-neutral-600 rounded-lg hover:bg-[#F3F8F5] dark:hover:bg-neutral-700 transition">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z"/></svg>
                    Print
                </a>
                @if ($report->isEditable())
                    <button type="button" wire:click="startEditing"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-semibold bg-[#123524] text-white rounded-lg hover:bg-[#0B2418] transition">
                        Edit report
                    </button>
                @endif
            </x-slot:actions>
        @endif
    </x-portal.page-header>

    @if (session()->has('success'))
        <div class="mb-4 p-3 rounded-lg bg-green-50 text-green-700 border border-green-200 text-sm dark:bg-green-900/20 dark:text-green-300 dark:border-green-900">{{ session('success') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-700 border border-red-200 text-sm dark:bg-red-900/20 dark:text-red-300 dark:border-red-900">{{ session('error') }}</div>
    @endif

    @if (! $editing && $report)

        {{-- ===================== VIEW ===================== --}}
        <div class="bg-white dark:bg-neutral-800 border border-gray-200 dark:border-neutral-700 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 flex flex-wrap justify-between items-start gap-3 border-b border-gray-100 dark:border-neutral-700">
                <h2 class="min-w-0 text-lg font-bold text-[#123524] dark:text-white break-words">{{ $report->title }}</h2>
                <x-portal.status class="shrink-0" :status="$report->statusTone()">{{ $report->statusLabel() }}</x-portal.status>
            </div>
            <div class="px-6 py-6">
                @include('partials.narrative-report-body', ['report' => $report])
            </div>
            @if ($report->status === \App\Models\NarrativeReport::SUBMITTED)
                <div class="px-6 py-3 bg-[#F3F8F5] dark:bg-neutral-900/40 border-t border-gray-100 dark:border-neutral-700 text-xs text-gray-500 dark:text-neutral-400">
                    Waiting for your Program Head to note it. You can still edit it until then.
                </div>
            @endif
        </div>

    @else

        {{-- ===================== FORM ===================== --}}
        @php
            $facilityItem = \App\Support\NarrativeReports::facilityItem($reservation);
            $label = 'block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1';
            $input = 'w-full px-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-neutral-600 bg-white dark:bg-neutral-900 dark:text-neutral-100 focus:outline-none focus:ring-2 focus:ring-[#1C6B45]/40 focus:border-[#1C6B45]';
            $error = 'mt-1 text-xs text-red-600 dark:text-red-400';
        @endphp

        @if ($report?->status === \App\Models\NarrativeReport::RETURNED && $report->review_remarks)
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900/50 dark:bg-red-900/20">
                <p class="text-xs font-semibold uppercase tracking-wide text-red-700 dark:text-red-400">Your Program Head asked for changes</p>
                <p class="mt-1 whitespace-pre-line text-sm text-red-900 dark:text-red-200">{{ $report->review_remarks }}</p>
            </div>
        @endif

        <form wire:submit="save" class="bg-white dark:bg-neutral-800 border border-gray-200 dark:border-neutral-700 rounded-2xl shadow-sm overflow-hidden">

            {{-- Reservation summary (read only) --}}
            <div class="px-6 py-4 bg-[#F3F8F5] dark:bg-neutral-900/40 border-b border-gray-100 dark:border-neutral-700">
                <p class="text-sm font-semibold text-[#123524] dark:text-white">{{ $facilityItem->item_name ?? 'Facility' }}</p>
                <p class="text-xs text-gray-500 dark:text-neutral-400 mt-0.5">
                    @if ($facilityItem)
                        {{ \Carbon\Carbon::parse($facilityItem->request_date)->format('l, M d, Y') }}
                        @if ($facilityItem->start_time && $facilityItem->end_time)
                            · {{ \Carbon\Carbon::parse($facilityItem->start_time)->format('g:i A') }} – {{ \Carbon\Carbon::parse($facilityItem->end_time)->format('g:i A') }}
                        @endif
                    @endif
                    · {{ $reservation->department->department_name ?? '' }}
                </p>
                <p class="text-xs text-gray-500 dark:text-neutral-400 mt-1"><span class="font-medium">Purpose:</span> {{ $reservation->purpose }}</p>
            </div>

            <div class="px-6 py-6 space-y-5">

                <div>
                    <label for="nr-title" class="{{ $label }}">Activity title <span class="text-red-500">*</span></label>
                    <input id="nr-title" type="text" wire:model="title" maxlength="150" class="{{ $input }}" placeholder="e.g. Orientation for first-year IT students">
                    @error('title') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="nr-narrative" class="{{ $label }}">What happened <span class="text-red-500">*</span></label>
                    <p class="text-xs text-gray-500 dark:text-neutral-400 mb-1.5">How the activity went, who took part, and how it turned out.</p>
                    <textarea id="nr-narrative" wire:model="narrative" rows="8" maxlength="5000"
                        x-on:input="$refs.counter.textContent = $event.target.value.length"
                        class="{{ $input }} leading-relaxed"
                        placeholder="The activity started at 1:00 PM with an opening prayer…"></textarea>
                    <div class="flex justify-between">
                        @error('narrative') <p class="{{ $error }}">{{ $message }}</p> @else <span></span> @enderror
                        <p class="mt-1 text-[11px] text-gray-400"><span x-ref="counter">{{ mb_strlen($narrative) }}</span> / 5000</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="nr-attendees" class="{{ $label }}">Number of attendees</label>
                        <input id="nr-attendees" type="number" min="0" wire:model="attendees" class="{{ $input }}" placeholder="e.g. 45">
                        @error('attendees') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <span class="{{ $label }}">How was the facility left? <span class="text-red-500">*</span></span>
                        <div class="flex flex-col gap-1.5 mt-1">
                            @foreach (\App\Models\NarrativeReport::CONDITIONS as $key => $text)
                                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-neutral-300 cursor-pointer">
                                    <input type="radio" wire:model.live="facility_condition" value="{{ $key }}" class="size-4 text-[#1C6B45] focus:ring-[#1C6B45]">
                                    {{ $text }}
                                </label>
                            @endforeach
                        </div>
                        @error('facility_condition') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>

                @if ($facility_condition !== 'good')
                    <div>
                        <label for="nr-condition" class="{{ $label }}">What was the problem? <span class="text-red-500">*</span></label>
                        <textarea id="nr-condition" wire:model="condition_notes" rows="3" maxlength="1000" class="{{ $input }}"
                            placeholder="e.g. One ceiling fan stopped working; two chairs have broken backrests."></textarea>
                        @error('condition_notes') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div>
                    <label for="nr-remarks" class="{{ $label }}">Remarks &amp; suggestions</label>
                    <textarea id="nr-remarks" wire:model="remarks" rows="3" maxlength="2000" class="{{ $input }}"
                        placeholder="Anything the office should know for next time (optional)"></textarea>
                    @error('remarks') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>

                {{-- Photos --}}
                @php $photoCount = count($keptPhotos) + count($newPhotos); @endphp
                <div>
                    <span class="{{ $label }}">Photos <span class="font-normal text-gray-400">(optional, up to {{ \App\Models\NarrativeReport::MAX_PHOTOS }})</span></span>

                    @if ($photoCount)
                        <div class="mt-1.5 mb-3 grid grid-cols-3 sm:grid-cols-5 gap-2">
                            @foreach ($keptPhotos as $i => $path)
                                <div wire:key="kept-{{ $i }}" class="relative aspect-square rounded-lg overflow-hidden ring-1 ring-gray-200 dark:ring-neutral-700">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($path) }}" alt="" class="size-full object-cover">
                                    <button type="button" wire:click="removeKeptPhoto({{ $i }})" aria-label="Remove photo"
                                        class="absolute top-1 right-1 size-6 rounded-full bg-black/60 text-white text-xs hover:bg-red-600 transition">✕</button>
                                </div>
                            @endforeach
                            @foreach ($newPhotos as $i => $photo)
                                <div wire:key="new-{{ $i }}" class="relative aspect-square rounded-lg overflow-hidden ring-1 ring-[#1C6B45]/40">
                                    @if (method_exists($photo, 'isPreviewable') && $photo->isPreviewable())
                                        <img src="{{ $photo->temporaryUrl() }}" alt="" class="size-full object-cover">
                                    @else
                                        <div class="size-full flex items-center justify-center text-[10px] text-gray-400 p-1 text-center">{{ $photo->getClientOriginalName() }}</div>
                                    @endif
                                    <button type="button" wire:click="removeNewPhoto({{ $i }})" aria-label="Remove photo"
                                        class="absolute top-1 right-1 size-6 rounded-full bg-black/60 text-white text-xs hover:bg-red-600 transition">✕</button>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($photoCount < \App\Models\NarrativeReport::MAX_PHOTOS)
                        <label class="mt-1 flex flex-col items-center justify-center gap-1 px-4 py-5 rounded-lg border-2 border-dashed border-gray-300 dark:border-neutral-600 hover:border-[#1C6B45] hover:bg-[#F3F8F5] dark:hover:bg-neutral-900/40 cursor-pointer transition text-center">
                            <svg class="size-6 text-[#1C6B45] dark:text-[#7FBF8E]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" /></svg>
                            <span class="text-sm font-medium text-[#1C6B45] dark:text-[#7FBF8E]">Add photos</span>
                            <span class="text-[11px] text-gray-400">JPG, PNG or WebP · up to 5MB each</span>
                            <input type="file" wire:model="newPhotos" multiple accept="image/jpeg,image/png,image/webp" class="sr-only">
                        </label>
                    @endif
                    <p wire:loading wire:target="newPhotos" class="mt-1 text-xs text-gray-500">Uploading…</p>
                    @error('newPhotos') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    @error('newPhotos.*') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="px-6 py-4 bg-gray-50 dark:bg-neutral-900/40 border-t border-gray-100 dark:border-neutral-700 flex flex-wrap justify-end gap-2">
                @if ($report)
                    <button type="button" wire:click="cancelEditing"
                        class="px-4 py-2 text-sm font-semibold bg-white dark:bg-neutral-800 text-gray-700 dark:text-neutral-200 border border-gray-300 dark:border-neutral-600 rounded-lg hover:bg-gray-50 dark:hover:bg-neutral-700 transition">
                        Cancel
                    </button>
                @endif
                <button type="submit" wire:loading.attr="disabled" wire:target="save,newPhotos"
                    class="px-4 py-2 text-sm font-semibold bg-[#123524] text-white rounded-lg hover:bg-[#0B2418] disabled:opacity-60 transition">
                    <span wire:loading.remove wire:target="save">{{ $report ? ($report->status === \App\Models\NarrativeReport::RETURNED ? 'Resubmit report' : 'Save changes') : 'Submit report' }}</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </button>
            </div>
        </form>
    @endif
</div>
</div>
