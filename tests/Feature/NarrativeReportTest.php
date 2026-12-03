<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\NarrativeReport;
use App\Models\Notification;
use App\Models\Request as ResourceRequest;
use App\Models\RequestItem;
use App\Models\RequestType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class NarrativeReportTest extends TestCase
{
    use RefreshDatabase;

    private Department $dept;
    private User $faculty;
    private User $programHead;

    private string $narrative = 'The orientation started at 9:00 AM with an opening prayer. Forty students attended and the program ended on time.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBaseData();

        $this->dept        = $this->createDepartment();
        $this->faculty     = $this->createUser('faculty', $this->dept);
        $this->programHead = $this->createUser('program head', $this->dept);

        // Reports are asked for reservations from this date on
        config(['app.narrative_reports_from' => now()->subMonth()->toDateString()]);
    }

    public function test_reservations_before_the_start_date_never_need_a_report(): void
    {
        config(['app.narrative_reports_from' => now()->subDays(2)->toDateString()]);

        $old = $this->reservation(now()->subDays(5)->toDateString());
        $new = $this->reservation(now()->subDay()->toDateString());

        $this->assertFalse(\App\Support\NarrativeReports::isReportable($old));
        $this->assertTrue(\App\Support\NarrativeReports::isReportable($new));
        $this->assertSame([$new->id], \App\Support\NarrativeReports::dueFor($this->faculty)->pluck('id')->all());

        Livewire::actingAs($this->faculty)
            ->test('pages::student-faculty.reservation.narrative-report', ['id' => $old->id])
            ->assertRedirect(route('portal.view-material-reservation', $old->id));

        Livewire::actingAs($this->programHead)
            ->test('pages::coordinator.narrative-reports.list')
            ->assertSet('counts.missing', 1);
    }

    private function reservation(string $date, string $status = 'approved', ?User $owner = null): ResourceRequest
    {
        $owner ??= $this->faculty;

        $request = ResourceRequest::create([
            'user_id'         => $owner->id,
            'department_id'   => $owner->department_id,
            'request_type_id' => RequestType::FACILITY,
            'purpose'         => 'IT freshmen orientation',
            'status'          => $status,
        ]);

        RequestItem::create([
            'request_id'   => $request->id,
            'resource_id'  => null,
            'item_name'    => 'AVR',
            'quantity'     => 1,
            'request_date' => $date,
            'start_time'   => '09:00',
            'end_time'     => '11:00',
        ]);

        return $request;
    }

    private function submitReport(ResourceRequest $request)
    {
        return Livewire::actingAs($this->faculty)
            ->test('pages::student-faculty.reservation.narrative-report', ['id' => $request->id])
            ->set('title', 'IT Freshmen Orientation')
            ->set('narrative', $this->narrative)
            ->set('attendees', 40)
            ->set('facility_condition', 'good')
            ->call('save');
    }

    public function test_faculty_submits_report_after_reservation_ended_and_program_head_is_told(): void
    {
        $request = $this->reservation(now()->subDay()->toDateString());

        $this->submitReport($request)->assertHasNoErrors();

        $report = NarrativeReport::where('request_id', $request->id)->firstOrFail();
        $this->assertSame(NarrativeReport::SUBMITTED, $report->status);
        $this->assertSame(40, $report->attendees);
        $this->assertSame($this->dept->id, $report->department_id);

        $this->assertDatabaseHas('notifications', [
            'user_id'    => $this->programHead->id,
            'request_id' => $request->id,
            'type'       => 'Report',
        ]);
    }

    public function test_cannot_write_report_before_the_reservation_ends(): void
    {
        $request = $this->reservation(now()->addDays(3)->toDateString());

        Livewire::actingAs($this->faculty)
            ->test('pages::student-faculty.reservation.narrative-report', ['id' => $request->id])
            ->assertRedirect(route('portal.view-material-reservation', $request->id));

        $this->assertDatabaseCount('narrative_reports', 0);
    }

    public function test_cannot_write_report_for_a_rejected_reservation(): void
    {
        $request = $this->reservation(now()->subDay()->toDateString(), 'rejected');

        Livewire::actingAs($this->faculty)
            ->test('pages::student-faculty.reservation.narrative-report', ['id' => $request->id])
            ->assertRedirect();

        $this->assertDatabaseCount('narrative_reports', 0);
    }

    public function test_cannot_open_another_faculty_members_reservation(): void
    {
        $request = $this->reservation(now()->subDay()->toDateString());
        $other   = $this->createUser('faculty', $this->dept);

        $this->actingAs($other)
            ->get(route('portal.narrative-report', $request->id))
            ->assertNotFound();
    }

    public function test_short_narrative_and_missing_damage_notes_are_rejected(): void
    {
        $request = $this->reservation(now()->subDay()->toDateString());

        Livewire::actingAs($this->faculty)
            ->test('pages::student-faculty.reservation.narrative-report', ['id' => $request->id])
            ->set('title', 'Orientation')
            ->set('narrative', 'Went well.')
            ->set('facility_condition', 'damaged')
            ->set('condition_notes', '')
            ->call('save')
            ->assertHasErrors(['narrative', 'condition_notes']);

        $this->assertDatabaseCount('narrative_reports', 0);
    }

    public function test_photos_are_saved_with_the_report(): void
    {
        Storage::fake('public');
        $request = $this->reservation(now()->subDay()->toDateString());

        Livewire::actingAs($this->faculty)
            ->test('pages::student-faculty.reservation.narrative-report', ['id' => $request->id])
            ->set('title', 'IT Freshmen Orientation')
            ->set('narrative', $this->narrative)
            ->set('newPhotos', [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')])
            ->call('save')
            ->assertHasNoErrors();

        $report = NarrativeReport::firstOrFail();
        $this->assertCount(2, $report->photos);
        foreach ($report->photos as $path) {
            Storage::disk('public')->assertExists($path);
        }
    }

    public function test_program_head_notes_report_and_faculty_can_no_longer_edit(): void
    {
        $request = $this->reservation(now()->subDay()->toDateString());
        $this->submitReport($request);
        $report = NarrativeReport::firstOrFail();

        Livewire::actingAs($this->programHead)
            ->test('pages::coordinator.narrative-reports.show', ['id' => $report->id])
            ->set('reviewRemarks', 'Well done.')
            ->call('note')
            ->assertHasNoErrors();

        $report->refresh();
        $this->assertSame(NarrativeReport::NOTED, $report->status);
        $this->assertSame($this->programHead->id, $report->reviewed_by);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->faculty->id, 'type' => 'Report']);

        // Faculty tries to change it anyway
        Livewire::actingAs($this->faculty)
            ->test('pages::student-faculty.reservation.narrative-report', ['id' => $request->id])
            ->set('editing', true)
            ->set('title', 'Changed title')
            ->set('narrative', $this->narrative)
            ->call('save');

        $this->assertSame('IT Freshmen Orientation', $report->fresh()->title);
    }

    public function test_admin_notes_after_program_head_and_name_shows_on_printout(): void
    {
        $request = $this->reservation(now()->subDay()->toDateString());
        $this->submitReport($request);
        $report = NarrativeReport::firstOrFail();
        $admin  = User::role('admin')->first();

        // Not yet: the Program Head has to note it first
        Livewire::actingAs($admin)
            ->test('pages::admin.narrative-reports.show', ['id' => $report->id])
            ->assertDontSee('✓ Note report')
            ->call('note');
        $this->assertNull($report->fresh()->admin_noted_at);

        Livewire::actingAs($this->programHead)
            ->test('pages::coordinator.narrative-reports.show', ['id' => $report->id])
            ->call('note');

        Livewire::actingAs($admin)
            ->test('pages::admin.narrative-reports.show', ['id' => $report->id])
            ->assertSee('✓ Note report')
            ->call('note')
            ->assertSee('(Admin)');

        $report->refresh();
        $this->assertSame($admin->id, $report->admin_noted_by);
        $this->assertNotNull($report->admin_noted_at);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->faculty->id, 'message' => "{$admin->name} (Admin) noted your narrative report \"{$report->title}\"."]);

        // Printout: both names on the signature lines
        $this->actingAs($admin)->get(route('narrative-report.print', $report->id))
            ->assertOk()
            ->assertSee($this->programHead->name)
            ->assertSee($admin->name)
            ->assertSee('Ready to print.');
    }

    public function test_reservation_that_ended_today_moves_to_past_tab(): void
    {
        \Illuminate\Support\Carbon::setTestNow(today()->setTime(12, 0));   // the 9:00 – 11:00 booking is over

        try {
            $this->reservation(today()->toDateString());

            $page = Livewire::actingAs($this->faculty)->test('pages::student-faculty.reservation.view-reservation');
            $this->assertSame(['upcoming' => 0, 'past' => 1, 'closed' => 0], $page->instance()->counts());

            \Illuminate\Support\Carbon::setTestNow(today()->setTime(10, 0));  // still happening → Upcoming
            $page = Livewire::actingAs($this->faculty)->test('pages::student-faculty.reservation.view-reservation');
            $this->assertSame(['upcoming' => 1, 'past' => 0, 'closed' => 0], $page->instance()->counts());
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
    }

    public function test_return_needs_a_reason_and_faculty_can_resubmit(): void
    {
        $request = $this->reservation(now()->subDay()->toDateString());
        $this->submitReport($request);
        $report = NarrativeReport::firstOrFail();

        $page = Livewire::actingAs($this->programHead)
            ->test('pages::coordinator.narrative-reports.show', ['id' => $report->id]);

        $page->call('returnForRevision')->assertHasErrors('reviewRemarks');
        $this->assertSame(NarrativeReport::SUBMITTED, $report->fresh()->status);

        $page->set('reviewRemarks', 'Please add photos of the room.')->call('returnForRevision')->assertHasNoErrors();
        $this->assertSame(NarrativeReport::RETURNED, $report->fresh()->status);

        // Faculty opens it — straight into the form — and resubmits
        Livewire::actingAs($this->faculty)
            ->test('pages::student-faculty.reservation.narrative-report', ['id' => $request->id])
            ->assertSet('editing', true)
            ->set('remarks', 'Added more details.')
            ->call('save')
            ->assertHasNoErrors();

        $report->refresh();
        $this->assertSame(NarrativeReport::SUBMITTED, $report->status);
        $this->assertNull($report->review_remarks);
        $this->assertTrue(
            Notification::where('user_id', $this->programHead->id)->where('message', 'like', '%resubmitted%')->exists()
        );
    }

    public function test_program_head_of_another_department_cannot_see_or_review(): void
    {
        $request = $this->reservation(now()->subDay()->toDateString());
        $this->submitReport($request);
        $report = NarrativeReport::firstOrFail();

        $otherHead = $this->createUser('program head', $this->createDepartment('Engineering'));

        $this->actingAs($otherHead)
            ->get(route('coordinator.narrative-reports.show', $report->id))
            ->assertForbidden();

        $this->actingAs($otherHead)
            ->get(route('narrative-report.print', $report->id))
            ->assertForbidden();
    }

    public function test_lists_show_reports_and_missing_reservations(): void
    {
        $withReport    = $this->reservation(now()->subDays(2)->toDateString());
        $withoutReport = $this->reservation(now()->subDay()->toDateString());
        $this->submitReport($withReport);

        Livewire::actingAs($this->programHead)
            ->test('pages::coordinator.narrative-reports.list')
            ->assertSee('IT Freshmen Orientation')
            ->assertSet('counts.missing', 1)
            ->set('tab', 'missing')
            ->assertSee('No report yet');

        $admin = User::role('admin')->first();
        Livewire::actingAs($admin)
            ->test('pages::admin.narrative-reports.list')
            ->assertSee('IT Freshmen Orientation')
            ->set('department', (string) $this->dept->id)
            ->assertSee('IT Freshmen Orientation');
    }

    public function test_pages_render_for_each_role(): void
    {
        $request = $this->reservation(now()->subDay()->toDateString());
        $this->submitReport($request);
        $report = NarrativeReport::firstOrFail();
        $admin  = User::role('admin')->first();

        $this->actingAs($this->faculty)->get(route('portal.reservation', ['tab' => 'past']))->assertOk()->assertSee('Report sent');
        $this->actingAs($this->faculty)->get(route('portal.view-material-reservation', $request->id))->assertOk()->assertSee('View narrative report');
        $this->actingAs($this->faculty)->get(route('portal.narrative-report', $request->id))->assertOk()->assertSee('IT Freshmen Orientation');
        $this->actingAs($this->faculty)->get(route('narrative-report.print', $report->id))->assertOk()->assertSee('Narrative Report');

        $this->actingAs($this->programHead)->get(route('coordinator.narrative-reports'))->assertOk()->assertSee('Narrative Reports');
        $this->actingAs($this->programHead)->get(route('coordinator.narrative-reports.show', $report->id))->assertOk()->assertSee('Note report');

        $this->actingAs($admin)->get(route('admin.narrative-reports'))->assertOk();
        $this->actingAs($admin)->get(route('admin.narrative-reports.show', $report->id))->assertOk()->assertSee('IT Freshmen Orientation');

        // Faculty can't open the Program Head / Admin pages
        $this->actingAs($this->faculty)->get(route('admin.narrative-reports'))->assertForbidden();
    }

    public function test_due_reservation_shows_write_report_button(): void
    {
        $this->reservation(now()->subDay()->toDateString());

        $this->actingAs($this->faculty)
            ->get(route('portal.reservation', ['tab' => 'past']))
            ->assertOk()
            ->assertSee('Write report')
            ->assertSee('1 reservation needs');
    }
}
