<?php

use App\Models\NarrativeReport;
use App\Models\Request as ResourceRequest;
use App\Support\NarrativeReports;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * ✅ Faculty: write / view / revise the narrative report of one of MY facility reservations.
 *    Can be written once the approved reservation has ended; editable until the Program Head notes it.
 */
new #[Layout('layouts.student-faculty')] class extends Component
{
    use WithFileUploads;

    public ResourceRequest $reservation;
    public ?NarrativeReport $report = null;

    public bool $editing = false;

    // Form
    public string $title             = '';
    public string $narrative         = '';
    public $attendees                = '';
    public string $facility_condition = 'good';
    public string $condition_notes   = '';
    public string $remarks           = '';

    /** Photos already saved that the user keeps (storage paths). */
    public array $keptPhotos = [];
    /** New uploads. */
    public array $newPhotos = [];

    public function mount(int $id): void
    {
        abort_unless(auth()->user()->can('reports.view-own'), 403);

        $this->reservation = ResourceRequest::where('user_id', Auth::id())
            ->with(['items', 'user', 'department'])
            ->findOrFail($id);

        $this->report = $this->loadReport();

        if (! $this->report) {
            if (! NarrativeReports::isReportable($this->reservation)) {
                session()->flash('error', 'A narrative report can be written once your approved reservation has ended.');
                $this->redirect(route('portal.view-material-reservation', $id), navigate: true);
                return;
            }

            $this->title   = \Illuminate\Support\Str::limit((string) $this->reservation->purpose, 120, '');
            $this->editing = true;
            return;
        }

        // ✅ Returned for revision → open straight in the form
        if ($this->report->status === NarrativeReport::RETURNED) {
            $this->startEditing();
        }
    }

    protected function loadReport(): ?NarrativeReport
    {
        return NarrativeReport::with(['reviewer', 'user', 'department', 'request.items'])
            ->where('request_id', $this->reservation->id)
            ->first();
    }

    public function startEditing(): void
    {
        if (! $this->report || ! $this->report->isEditable()) {
            return;
        }

        $this->title              = $this->report->title;
        $this->narrative          = $this->report->narrative;
        $this->attendees          = $this->report->attendees ?? '';
        $this->facility_condition = $this->report->facility_condition;
        $this->condition_notes    = (string) $this->report->condition_notes;
        $this->remarks            = (string) $this->report->remarks;
        $this->keptPhotos         = $this->report->photos ?? [];
        $this->newPhotos          = [];
        $this->editing            = true;
    }

    public function cancelEditing(): void
    {
        $this->resetValidation();
        $this->newPhotos = [];
        $this->editing   = false;
    }

    public function removeKeptPhoto(int $index): void
    {
        unset($this->keptPhotos[$index]);
        $this->keptPhotos = array_values($this->keptPhotos);
    }

    public function removeNewPhoto(int $index): void
    {
        unset($this->newPhotos[$index]);
        $this->newPhotos = array_values($this->newPhotos);
    }

    protected function rules(): array
    {
        return [
            'title'              => 'required|string|min:3|max:150',
            'narrative'          => 'required|string|min:50|max:5000',
            'attendees'          => 'nullable|integer|min:0|max:100000',
            'facility_condition' => 'required|in:' . implode(',', array_keys(NarrativeReport::CONDITIONS)),
            'condition_notes'    => 'required_unless:facility_condition,good|nullable|string|max:1000',
            'remarks'            => 'nullable|string|max:2000',
            'newPhotos'          => 'array',
            'newPhotos.*'        => 'image|mimes:jpg,jpeg,png,webp|max:5120',
        ];
    }

    protected function messages(): array
    {
        return [
            'narrative.min'                   => 'Please write at least a few sentences (50 characters) about what happened.',
            'condition_notes.required_unless' => 'Please describe the problem with the facility.',
            'newPhotos.*.image'               => 'Only photos can be attached.',
            'newPhotos.*.mimes'               => 'Photos must be JPG, PNG or WebP.',
            'newPhotos.*.max'                 => 'Each photo must be 5MB or smaller.',
        ];
    }

    public function updatedNewPhotos(): void
    {
        $this->validateOnly('newPhotos.*');
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('reports.view-own'), 403);

        $this->attendees = $this->attendees === '' ? null : $this->attendees;
        $data = $this->validate();

        if ($this->report && ! $this->report->isEditable()) {
            session()->flash('error', 'This report was already noted by your Program Head and can no longer be changed.');
            $this->editing = false;
            return;
        }

        if (! $this->report && ! NarrativeReports::isReportable($this->reservation->fresh())) {
            session()->flash('error', 'This reservation can no longer get a narrative report.');
            return;
        }

        if (count($this->keptPhotos) + count($this->newPhotos) > NarrativeReport::MAX_PHOTOS) {
            $this->addError('newPhotos', 'You can attach up to ' . NarrativeReport::MAX_PHOTOS . ' photos.');
            return;
        }

        // Only keep paths that really belonged to this report
        $kept = array_values(array_intersect($this->keptPhotos, $this->report?->photos ?? []));

        $stored = [];
        foreach ($this->newPhotos as $photo) {
            $stored[] = $photo->store('narrative-reports/' . $this->reservation->id, 'public');
        }

        $wasReturned = $this->report?->status === NarrativeReport::RETURNED;
        $isNew       = ! $this->report;
        $removed     = array_diff($this->report?->photos ?? [], $kept);

        DB::transaction(function () use ($data, $kept, $stored) {
            $values = [
                'title'              => trim($data['title']),
                'narrative'          => trim($data['narrative']),
                'attendees'          => $data['attendees'],
                'facility_condition' => $data['facility_condition'],
                'condition_notes'    => $data['facility_condition'] === 'good' ? null : trim((string) $data['condition_notes']),
                'remarks'            => trim((string) $data['remarks']) ?: null,
                'photos'             => array_values(array_merge($kept, $stored)),
                'status'             => NarrativeReport::SUBMITTED,
                'submitted_at'       => now(),
                'reviewed_by'        => null,
                'reviewed_at'        => null,
                'review_remarks'     => null,
            ];

            if ($this->report) {
                $this->report->update($values);
            } else {
                $this->report = NarrativeReport::create($values + [
                    'request_id'    => $this->reservation->id,
                    'user_id'       => Auth::id(),
                    'department_id' => $this->reservation->department_id ?? Auth::user()->department_id,
                ]);
            }
        });

        if ($removed) {
            Storage::disk('public')->delete(array_values($removed));
        }

        // Tell the Program Head when it's new, or a revision they asked for
        if ($isNew || $wasReturned) {
            NarrativeReports::notifySubmitted($this->report, again: $wasReturned);
        }

        $this->report    = $this->loadReport();
        $this->newPhotos = [];
        $this->editing   = false;

        session()->flash('success', $isNew
            ? 'Narrative report submitted. Your Program Head was told.'
            : ($wasReturned ? 'Revised report sent back to your Program Head.' : 'Report updated.'));
    }
};
