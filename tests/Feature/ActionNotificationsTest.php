<?php

namespace Tests\Feature;

use App\Models\AgentCommission;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\PropertyManagerAssignment;
use App\Models\PropertyOwner;
use App\Models\PropertyUserRole;
use App\Models\ServiceProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Toast feedback, the live bell feed, and alerts for actions that affect other people. */
class ActionNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $ownerUser;
    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->ownerUser = User::factory()->create(['role' => 'owner']);
        $owner = PropertyOwner::forceCreate(['user_id' => $this->ownerUser->id, 'owner_number' => 'O1', 'name' => 'Olive Owner', 'status' => 'active', 'created_by' => $this->admin->id]);
        $this->property = Property::forceCreate(['property_owner_id' => $owner->id, 'property_code' => 'P1', 'name' => 'Kacyiru Heights',
            'property_type' => 'residential', 'status' => 'active', 'created_by' => $this->admin->id]);
    }

    private function latestAlert(User $user): ?array
    {
        $data = $user->fresh()->notifications()->latest()->first()?->data;
        $this->travel(1)->seconds(); // keep the next alert strictly newer than this one

        return $data;
    }

    private function employee(?User $account): Employee
    {
        return Employee::create([
            'employee_number' => Employee::nextNumber(), 'property_id' => $this->property->id, 'user_id' => $account?->id, 'full_name' => 'Jean Staff',
            'job_title' => 'Caretaker', 'hire_date' => '2026-01-01', 'base_salary' => 200000, 'currency' => 'RWF',
            'employment_type' => 'permanent', 'annual_leave_days' => 18, 'status' => 'active',
        ]);
    }

    /* ---------------------------- Toasts & feed ---------------------------- */

    public function test_action_feedback_is_handed_to_the_toast_component_once(): void
    {
        $page = $this->actingAs($this->admin)->withSession(['success' => 'Saved the thing.'])->get(route('admin.users.index'))->assertOk();

        $page->assertSee('id="terraFlashData"', false)->assertSee('Saved the thing.');
        // Once in the toast data, once in the no-JavaScript fallback; no duplicate page-level alert.
        $this->assertSame(2, substr_count($page->getContent(), 'Saved the thing.'));
    }

    public function test_feed_returns_unread_count_and_only_notifications_newer_than_since(): void
    {
        // setUp already gave the owner one alert (new property). Only alerts after `since` come back as items.
        $since = now()->toIso8601String();
        $this->travel(1)->seconds();
        app(\App\Services\Notifier::class)->credentialsReset($this->ownerUser);

        $this->actingAs($this->ownerUser)->getJson(route('notifications.feed', ['since' => $since]))
            ->assertOk()
            ->assertJsonPath('unread', 2)
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.title', 'Your password was reset')
            ->assertJsonPath('items.0.tone', 'warning');

        $this->actingAs($this->ownerUser)->getJson(route('notifications.feed'))->assertJsonCount(0, 'items')->assertJsonPath('unread', 2);
        $this->app['auth']->forgetGuards();
        $this->getJson(route('notifications.feed'))->assertUnauthorized();
    }

    /* ----------------------------- Accounts ----------------------------- */

    public function test_role_change_and_credential_reset_notify_the_account_holder(): void
    {
        $user = User::factory()->create(['role' => 'agent']);

        $this->actingAs($this->admin)->patch(route('admin.users.role.update', $user), ['role' => 'accountant']);
        $this->assertSame('Your account role was updated', $this->latestAlert($user)['title']);
        $this->assertStringContainsString('from agent to accountant', $this->latestAlert($user)['message']);

        $this->actingAs($this->admin)->post(route('admin.users.resend-credentials', $user));
        $this->assertSame('account', $this->latestAlert($user)['category']);
        $this->assertSame('Your password was reset', $this->latestAlert($user)['title']);
        $this->assertCount(0, $this->admin->fresh()->notifications, 'The admin who acted is not notified.');
    }

    /* ---------------------- Properties & assignments ---------------------- */

    public function test_owner_hears_about_new_properties_and_managers_but_not_about_their_own_actions(): void
    {
        // The setUp property was created by the admin: the owner is told.
        $this->assertSame('New property added to your portfolio', $this->latestAlert($this->ownerUser)['title']);

        $this->actingAs($this->ownerUser);
        Property::forceCreate(['property_owner_id' => $this->property->property_owner_id, 'property_code' => 'P2', 'name' => 'Own Build',
            'property_type' => 'residential', 'status' => 'active', 'created_by' => $this->ownerUser->id]);
        $this->assertCount(1, $this->ownerUser->fresh()->notifications, 'No alert for a property the owner added themselves.');

        $managerUser = User::factory()->create(['role' => 'manager']);
        $manager = PropertyManager::forceCreate(['user_id' => $managerUser->id, 'manager_number' => 'M1', 'status' => 'active', 'created_by' => $this->admin->id]);
        $this->actingAs($this->admin);
        PropertyManagerAssignment::create(['property_id' => $this->property->id, 'property_manager_id' => $manager->id, 'start_date' => today(), 'status' => 'active', 'assigned_by' => $this->admin->id]);

        $this->assertSame('You were assigned to Kacyiru Heights', $this->latestAlert($managerUser)['title']);
        $this->assertSame('Manager assigned to Kacyiru Heights', $this->latestAlert($this->ownerUser)['title']);
    }

    public function test_agent_hears_about_assignment_and_every_commission_step(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $this->actingAs($this->admin);
        PropertyUserRole::create(['property_id' => $this->property->id, 'user_id' => $agent->id, 'role' => 'agent', 'commission_rate' => 10, 'assigned_by' => $this->admin->id]);
        $this->assertStringContainsString('commission rate is 10%', $this->latestAlert($agent)['message']);

        $commission = AgentCommission::create(['user_id' => $agent->id, 'property_id' => $this->property->id, 'amount' => 50000, 'currency' => 'RWF', 'recorded_by' => $this->admin->id]);
        $this->assertSame('New commission recorded', $this->latestAlert($agent)['title']);

        $commission->update(['status' => 'paid', 'payment_reference' => 'MOMO-1', 'paid_at' => now()]);
        $this->assertSame('Commission paid', $this->latestAlert($agent)['title']);
        $this->assertStringContainsString('RWF 50,000', $this->latestAlert($agent)['message']);
        $this->assertStringContainsString('MOMO-1', $this->latestAlert($agent)['message']);
    }

    public function test_service_provider_hears_when_verified_or_suspended(): void
    {
        $tech = User::factory()->create(['role' => 'technician']);
        $provider = ServiceProvider::forceCreate(['user_id' => $tech->id, 'company_name' => 'Fix It Ltd', 'phone' => '+250788333444', 'email' => $tech->email,
            'categories' => ['plumbing'], 'status' => 'active', 'created_by' => $this->admin->id]);

        $this->actingAs($this->admin)->post(route('service-providers.verify', $provider), ['action' => 'verify']);
        $this->assertSame('Your business is now verified', $this->latestAlert($tech)['title']);

        $this->actingAs($this->admin)->post(route('service-providers.verify', $provider), ['action' => 'suspend']);
        $this->assertSame('danger', $this->latestAlert($tech)['tone']);
    }

    /* ------------------------------ HR ------------------------------ */

    public function test_employee_hears_about_leave_decisions(): void
    {
        $staff = User::factory()->create(['role' => 'accountant']);
        $employee = $this->employee($staff);
        $this->actingAs($this->ownerUser);

        $leave = LeaveRequest::create(['employee_id' => $employee->id, 'type' => array_key_first(LeaveRequest::TYPES), 'start_date' => '2026-12-14',
            'end_date' => '2026-12-16', 'days' => 3, 'status' => 'pending', 'created_by' => $this->ownerUser->id]);
        $this->assertSame('Leave request recorded', $this->latestAlert($staff)['title']);

        $leave->update(['status' => 'approved', 'reviewed_by' => $this->ownerUser->id, 'reviewed_at' => now(), 'decision_note' => 'Enjoy']);
        $this->assertSame('Your leave was approved', $this->latestAlert($staff)['title']);
        $this->assertStringContainsString('14 Dec – 16 Dec 2026', $this->latestAlert($staff)['message']);
        $this->assertStringContainsString('Note: Enjoy', $this->latestAlert($staff)['message']);
    }

    public function test_paid_payroll_notifies_staff_who_can_then_open_only_their_own_paid_payslip(): void
    {
        $staff = User::factory()->create(['role' => 'accountant']);
        $other = User::factory()->create(['role' => 'accountant']);
        $run = PayrollRun::create(['run_number' => 'PR-1', 'property_id' => $this->property->id, 'period' => '2026-11-01', 'currency' => 'RWF', 'status' => 'approved']);
        $mine = Payslip::create(['payroll_run_id' => $run->id, 'employee_id' => $this->employee($staff)->id, 'base_salary' => 200000, 'gross_pay' => 200000, 'net_pay' => 170000]);
        $theirs = Payslip::create(['payroll_run_id' => $run->id, 'employee_id' => $this->employee($other)->id, 'base_salary' => 200000, 'gross_pay' => 200000, 'net_pay' => 170000]);

        $this->actingAs($staff)->get(route('hr.payslips.show', $mine))->assertForbidden(); // not paid yet

        $this->actingAs($this->ownerUser);
        $run->update(['status' => 'paid', 'paid_at' => now()]);

        $alert = $this->latestAlert($staff);
        $this->assertStringStartsWith('Salary paid for', $alert['title']);
        $this->assertStringContainsString('RWF 170,000', $alert['message']);
        $this->assertSame(route('hr.payslips.show', $mine), $alert['url']);

        $this->actingAs($staff)->get(route('hr.payslips.show', $mine))->assertOk();
        $this->actingAs($staff)->get(route('hr.payslips.show', $theirs))->assertForbidden();
    }

    public function test_a_broken_notification_never_breaks_the_action(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $this->mock(\App\Services\Notifier::class)->shouldReceive('commissionEvent')->andThrow(new \RuntimeException('boom'));

        $commission = AgentCommission::create(['user_id' => $agent->id, 'property_id' => $this->property->id, 'amount' => 1000, 'currency' => 'RWF', 'recorded_by' => $this->admin->id]);
        $this->assertTrue($commission->exists);
    }
}
