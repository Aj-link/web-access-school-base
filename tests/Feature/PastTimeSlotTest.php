<?php

namespace Tests\Feature;

use App\Support\TimeSlots;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * ✅ A facility request cannot start at a time that has already passed today
 *    (e.g. 7:00 – 9:00 AM when it is now 10:00 AM).
 */
class PastTimeSlotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBaseData();
        Carbon::setTestNow(today()->setTime(10, 0)); // "now" is 10:00 AM today
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function facultyForm(string $date, string $start, string $end)
    {
        $dept    = $this->createDepartment();
        $faculty = $this->createUser('faculty', $dept);
        $this->createFacility('Computer Laboratory 1');

        return Livewire::actingAs($faculty)
            ->test('pages::student-faculty.reservation.create-reservation')
            ->set('facility_name', 'Computer Laboratory 1')
            ->set('used_date', $date)
            ->set('start_time', $start)
            ->set('end_time', $end)
            ->set('purpose', 'Laboratory class for testing')
            ->call('submit');
    }

    public function test_is_past_helper(): void
    {
        $today = today()->toDateString();

        $this->assertTrue(TimeSlots::isPast($today, '07:00'));
        $this->assertTrue(TimeSlots::isPast($today, '10:00'));   // starting right now counts as started
        $this->assertFalse(TimeSlots::isPast($today, '10:30'));
        $this->assertFalse(TimeSlots::isPast(today()->addDay()->toDateString(), '07:00'));
        $this->assertSame('10:30', TimeSlots::firstOpenStart($today));
    }

    public function test_faculty_cannot_request_a_time_that_already_passed_today(): void
    {
        $this->facultyForm(today()->toDateString(), '07:00', '09:00')->assertHasErrors('start_time');
        $this->assertDatabaseMissing('request_items', ['item_name' => 'Computer Laboratory 1']);
    }

    public function test_faculty_can_request_a_later_time_today(): void
    {
        $this->facultyForm(today()->toDateString(), '11:00', '12:00')->assertHasNoErrors('start_time');
    }

    public function test_faculty_can_request_early_time_on_another_day(): void
    {
        $this->facultyForm(today()->addDay()->toDateString(), '07:00', '09:00')->assertHasNoErrors('start_time');
    }

    public function test_picker_marks_passed_times_and_default_moves_ahead(): void
    {
        $dept    = $this->createDepartment();
        $faculty = $this->createUser('faculty', $dept);

        Livewire::actingAs($faculty)
            ->test('pages::student-faculty.reservation.create-reservation')
            ->assertSet('start_time', '10:30')              // 9:00 default already passed
            ->assertSee('7:00 AM — passed')
            ->assertDontSee('10:30 AM — passed');
    }

    public function test_program_head_cannot_request_a_time_that_already_passed_today(): void
    {
        $dept        = $this->createDepartment();
        $programHead = $this->createUser('program head', $dept);
        $this->createFacility('Computer Laboratory 1');

        Livewire::actingAs($programHead)
            ->test('pages::coordinator.request-to-admin.create-request')
            ->set('request_type_id', 1)
            ->set('facility_name', 'Computer Laboratory 1')
            ->set('request_date', today()->toDateString())
            ->set('start_time', '07:00')
            ->set('end_time', '09:00')
            ->set('purpose', 'Department meeting for testing')
            ->call('submit')
            ->assertHasErrors('start_time');
    }
}
