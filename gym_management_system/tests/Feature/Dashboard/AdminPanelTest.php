<?php

namespace Tests\Feature\Dashboard;

use App\Livewire\Dashboard\MembershipApplicationsIndex;
use App\Livewire\Dashboard\MembersIndex;
use App\Livewire\Dashboard\PricingPlansIndex;
use App\Livewire\Dashboard\ProgramsIndex;
use App\Livewire\Dashboard\StaffIndex;
use App\Models\MembershipApplication;
use App\Models\Permission;
use App\Models\PricingPlan;
use App\Models\Program;
use App\Models\ProgramLevel;
use App\Models\ProgramTag;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_routes_require_authentication(): void
    {
        $routes = [
            '/dashboard',
            '/dashboard/analytics',
            '/dashboard/members',
            '/dashboard/staff',
            '/dashboard/programs',
            '/dashboard/pricing-plans',
            '/dashboard/membership-applications',
            '/dashboard/finance/overview',
            '/dashboard/finance/reports',
            '/dashboard/finance/profit-loss',
            '/dashboard/finance/transactions',
            '/dashboard/finance/budgets',
            '/dashboard/settings',
            '/dashboard/help',
            '/dashboard/roles',
        ];

        foreach ($routes as $route) {
            $this->get($route)->assertRedirect('/login');
        }
    }

    public function test_admin_can_access_all_admin_panel_pages(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'role' => 'Admin',
        ]);

        $this->actingAs($user);

        $routes = [
            '/admin',
            '/admin/analytics',
            '/admin/members',
            '/admin/staff',
            '/admin/programs',
            '/admin/program-taxonomy',
            '/admin/pricing-plans',
            '/admin/membership-applications',
            '/admin/finance/overview',
            '/admin/finance/reports',
            '/admin/finance/profit-loss',
            '/admin/finance/transactions',
            '/admin/finance/budgets',
            '/admin/settings',
            '/admin/help',
            '/admin/roles',
        ];

        foreach ($routes as $route) {
            $this->get($route)->assertOk();
        }
    }

    public function test_members_can_be_created_and_listed(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test(MembersIndex::class)
            ->set('name', 'Test Member')
            ->set('email', 'member@example.com')
            ->set('phone', '9800000001')
            ->set('plan', 'Premium')
            ->set('status', 'Active')
            ->call('createMember')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('members', [
            'name' => 'Test Member',
            'email' => 'member@example.com',
            'plan' => 'Premium',
            'status' => 'Active',
        ]);

        $this->get('/admin/members')->assertSee('Test Member');
    }

    public function test_staff_can_be_created_and_listed(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test(StaffIndex::class)
            ->set('name', 'Test Staff')
            ->set('email', 'staff@example.com')
            ->set('phone', '9800000002')
            ->set('role', 'Trainer')
            ->set('status', 'Active')
            ->call('createStaff')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('staff', [
            'name' => 'Test Staff',
            'email' => 'staff@example.com',
            'role' => 'Trainer',
        ]);

        $this->get('/admin/staff')->assertSee('Test Staff');
    }

    public function test_staff_can_be_updated_and_deleted(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test(StaffIndex::class)
            ->set('name', 'Original Staff')
            ->set('email', 'original.staff@example.com')
            ->set('phone', '9800000008')
            ->set('role', 'Trainer')
            ->set('status', 'Active')
            ->call('createStaff')
            ->assertHasNoErrors();

        $staff = \App\Models\Staff::query()->firstOrFail();

        Livewire::test(StaffIndex::class)
            ->call('editStaff', $staff->id)
            ->set('name', 'Updated Staff')
            ->set('email', 'updated.staff@example.com')
            ->set('phone', '9800000010')
            ->set('role', 'Manager')
            ->set('status', 'Inactive')
            ->call('updateStaff')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('staff', [
            'id' => $staff->id,
            'name' => 'Updated Staff',
            'email' => 'updated.staff@example.com',
            'phone' => '9800000010',
            'role' => 'Manager',
            'status' => 'Inactive',
        ]);

        Livewire::test(StaffIndex::class)
            ->call('deleteStaff', $staff->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('staff', [
            'id' => $staff->id,
        ]);
    }

    public function test_program_can_be_created_updated_and_deleted(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test(ProgramsIndex::class)
            ->set('name', 'Morning Yoga')
            ->set('slug', 'morning-yoga')
            ->set('description', 'A flexibility and mobility focused class.')
            ->set('schedule_days', ['Monday', 'Wednesday', 'Friday'])
            ->set('duration_time', '60 mins')
            ->set('capacity', 24)
            ->set('is_active', true)
            ->call('createProgram')
            ->assertHasNoErrors();

        $program = Program::query()->firstOrFail();

        Livewire::test(ProgramsIndex::class)
            ->call('editProgram', $program->id)
            ->set('name', 'Morning Yoga Advanced')
            ->set('slug', 'morning-yoga-advanced')
            ->set('capacity', 30)
            ->set('is_active', false)
            ->call('updateProgram')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('programs', [
            'id' => $program->id,
            'name' => 'Morning Yoga Advanced',
            'slug' => 'morning-yoga-advanced',
            'capacity' => 30,
            'is_active' => 0,
        ]);

        Livewire::test(ProgramsIndex::class)
            ->call('deleteProgram', $program->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('programs', [
            'id' => $program->id,
        ]);
    }

    public function test_program_levels_and_tags_can_be_managed_from_programs_page(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test(ProgramsIndex::class)
            ->set('level_name', 'Beginner')
            ->set('level_slug', 'beginner')
            ->set('level_is_active', true)
            ->call('saveLevel')
            ->assertHasNoErrors();

        $level = ProgramLevel::query()->firstOrFail();

        Livewire::test(ProgramsIndex::class)
            ->call('editLevel', $level->id)
            ->set('level_name', 'Beginner Plus')
            ->set('level_slug', 'beginner-plus')
            ->set('level_is_active', false)
            ->call('saveLevel')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('program_levels', [
            'id' => $level->id,
            'name' => 'Beginner Plus',
            'slug' => 'beginner-plus',
            'is_active' => 0,
        ]);

        Livewire::test(ProgramsIndex::class)
            ->set('tag_name', 'Mobility')
            ->set('tag_slug', 'mobility')
            ->set('tag_is_active', true)
            ->call('saveTag')
            ->assertHasNoErrors();

        $tag = ProgramTag::query()->firstOrFail();

        Livewire::test(ProgramsIndex::class)
            ->call('editTag', $tag->id)
            ->set('tag_name', 'Mobility Pro')
            ->set('tag_slug', 'mobility-pro')
            ->set('tag_is_active', false)
            ->call('saveTag')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('program_tags', [
            'id' => $tag->id,
            'name' => 'Mobility Pro',
            'slug' => 'mobility-pro',
            'is_active' => 0,
        ]);

        Livewire::test(ProgramsIndex::class)
            ->call('deleteLevel', $level->id)
            ->call('deleteTag', $tag->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('program_levels', [
            'id' => $level->id,
        ]);

        $this->assertDatabaseMissing('program_tags', [
            'id' => $tag->id,
        ]);
    }

    public function test_pricing_plan_can_be_created_updated_and_deleted(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test(PricingPlansIndex::class)
            ->set('name', 'Gold Plan')
            ->set('slug', 'gold-plan')
            ->set('price', '75.00')
            ->set('billing_cycle', 'monthly')
            ->set('featuresText', "Unlimited classes\n2 personal sessions")
            ->set('is_popular', true)
            ->set('is_active', true)
            ->call('createPricingPlan')
            ->assertHasNoErrors();

        $pricingPlan = PricingPlan::query()->firstOrFail();

        Livewire::test(PricingPlansIndex::class)
            ->call('editPricingPlan', $pricingPlan->id)
            ->set('name', 'Gold Plus Plan')
            ->set('slug', 'gold-plus-plan')
            ->set('price', '89.99')
            ->set('billing_cycle', 'yearly')
            ->set('featuresText', "Unlimited classes\nNutrition consultation")
            ->set('is_popular', false)
            ->set('is_active', false)
            ->call('updatePricingPlan')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('pricing_plans', [
            'id' => $pricingPlan->id,
            'name' => 'Gold Plus Plan',
            'slug' => 'gold-plus-plan',
            'billing_cycle' => 'yearly',
            'is_popular' => 0,
            'is_active' => 0,
        ]);

        Livewire::test(PricingPlansIndex::class)
            ->call('deletePricingPlan', $pricingPlan->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('pricing_plans', [
            'id' => $pricingPlan->id,
        ]);
    }

    public function test_membership_application_can_be_approved_and_rejected(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $pendingApplication = MembershipApplication::factory()->create([
            'status' => 'Pending',
            'name' => 'Pending Applicant',
        ]);

        $pendingApplicationToReject = MembershipApplication::factory()->create([
            'status' => 'Pending',
            'name' => 'Reject Applicant',
        ]);

        $this->actingAs($user);

        Livewire::test(MembershipApplicationsIndex::class)
            ->call('approve', $pendingApplication->id)
            ->assertHasNoErrors();

        Livewire::test(MembershipApplicationsIndex::class)
            ->call('reject', $pendingApplicationToReject->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('membership_applications', [
            'id' => $pendingApplication->id,
            'status' => 'Approved',
            'reviewed_by' => $user->id,
        ]);

        $this->assertDatabaseHas('membership_applications', [
            'id' => $pendingApplicationToReject->id,
            'status' => 'Rejected',
            'reviewed_by' => $user->id,
        ]);
    }

    public function test_user_without_permissions_cannot_access_admin_panel(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'role' => 'Member',
        ]);

        $this->actingAs($user);

        $this->get('/admin')->assertForbidden();
        $this->get('/admin/members')->assertForbidden();
    }

    public function test_user_with_assigned_role_permissions_can_access_allowed_page(): void
    {
        $permission = Permission::query()->create([
            'module' => 'members',
            'action' => 'view',
            'key' => 'members.view',
            'label' => 'Members - View',
        ]);

        $role = Role::query()->create([
            'name' => 'Manager',
            'slug' => 'manager',
            'description' => 'Manager role',
            'is_system' => false,
        ]);

        $role->permissions()->sync([$permission->id]);

        /** @var User $user */
        $user = User::factory()->create([
            'role' => 'Manager',
        ]);

        $user->roles()->sync([$role->id]);

        $this->actingAs($user);

        $this->get('/admin/members')->assertOk();
        $this->get('/admin/settings')->assertForbidden();
    }
}
