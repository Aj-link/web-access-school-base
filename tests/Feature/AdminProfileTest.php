<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBaseData();

        $this->admin = User::role('admin')->firstOrFail();   // password "123123" from PermissionSeeder
    }

    public function test_profile_page_opens_and_is_linked_from_the_menu(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.profile'))
            ->assertOk()
            ->assertSee('My Profile')
            ->assertSee('Change password')
            ->assertSee(route('admin.profile'), false);   // menu link in the header
    }

    public function test_other_roles_cannot_open_the_admin_profile(): void
    {
        $faculty = $this->createUser('faculty', $this->createDepartment());

        $this->actingAs($faculty)->get(route('admin.profile'))->assertForbidden();
    }

    public function test_admin_changes_their_name(): void
    {
        Livewire::actingAs($this->admin)
            ->test('pages::admin.profile')
            ->set('name', 'Maria Santos')
            ->call('saveName')
            ->assertHasNoErrors();

        $this->assertSame('Maria Santos', $this->admin->fresh()->name);
    }

    public function test_email_change_needs_the_current_password(): void
    {
        $page = Livewire::actingAs($this->admin)
            ->test('pages::admin.profile')
            ->set('email', 'spo@csav.edu.ph');

        $page->call('saveEmail')->assertHasErrors('emailPassword');
        $page->set('emailPassword', 'wrong-password')->call('saveEmail')->assertHasErrors('emailPassword');
        $this->assertSame('admin@csav.edu.ph', $this->admin->fresh()->email);

        $page->set('emailPassword', '123123')->call('saveEmail')->assertHasNoErrors();
        $this->assertSame('spo@csav.edu.ph', $this->admin->fresh()->email);
    }

    public function test_email_must_not_belong_to_another_account(): void
    {
        $taken = $this->createUser('faculty', $this->createDepartment(), email: 'taken@csav.edu.ph');

        Livewire::actingAs($this->admin)
            ->test('pages::admin.profile')
            ->set('email', $taken->email)
            ->set('emailPassword', '123123')
            ->call('saveEmail')
            ->assertHasErrors('email');

        $this->assertSame('admin@csav.edu.ph', $this->admin->fresh()->email);
    }
}
