<?php

namespace Tests\Feature;

use App\Mail\AccountCredentialsReset;
use App\Models\Employee;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\PropertyOwner;
use App\Models\ServiceProvider;
use App\Models\Tenant;
use App\Models\User;
use App\Support\IssuedCredentials;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** "Reset & resend credentials" for every kind of account, and who may do it. */
class CredentialResetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $ownerA;
    private User $ownerB;
    private Property $propertyA;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->admin = User::factory()->create(['role' => 'admin']);
        [$this->ownerA, $this->propertyA] = $this->ownerWithProperty('A');
        [$this->ownerB] = $this->ownerWithProperty('B');
    }

    private function ownerWithProperty(string $tag): array
    {
        $user = User::factory()->create(['role' => 'owner']);
        $owner = PropertyOwner::forceCreate(['user_id' => $user->id, 'owner_number' => 'O' . $tag, 'name' => 'Owner ' . $tag, 'status' => 'active', 'created_by' => $this->admin->id]);
        $property = Property::forceCreate(['property_owner_id' => $owner->id, 'property_code' => 'P' . $tag, 'name' => 'Property ' . $tag, 'property_type' => 'residential', 'status' => 'active', 'created_by' => $this->admin->id]);

        return [$user, $property];
    }

    private function employee(?Property $property, ?User $account): Employee
    {
        return Employee::create([
            'employee_number' => Employee::nextNumber(), 'property_id' => $property?->id, 'user_id' => $account?->id, 'full_name' => 'Staff ' . uniqid(),
            'job_title' => 'Staff', 'hire_date' => '2026-01-01', 'base_salary' => 200000, 'currency' => 'RWF',
            'employment_type' => 'permanent', 'annual_leave_days' => 18, 'status' => 'active',
        ]);
    }

    private function assertPasswordWasReset(User $user, string $oldPassword = 'password'): void
    {
        $user->refresh();
        $this->assertFalse(Hash::check($oldPassword, $user->password), 'The old password should no longer work.');

        $mail = null;
        Mail::assertSent(AccountCredentialsReset::class, function (AccountCredentialsReset $m) use ($user, &$mail) {
            return $m->hasTo($user->email) && ($mail = $m);
        });
        $this->assertTrue(Hash::check($mail->password, $user->password), 'The emailed password should work.');
    }

    public function test_admin_can_reset_any_account_from_the_users_page_and_sees_the_details_once(): void
    {
        foreach (['accountant', 'agent', 'technician', 'tenant', 'manager', 'owner', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($this->admin)->post(route('admin.users.resend-credentials', $user))
                ->assertRedirect()
                ->assertSessionHas('success')
                ->assertSessionHas(IssuedCredentials::SESSION_KEY, fn ($issued) => $issued['username'] === $user->email && $issued['emailed']);

            $this->assertPasswordWasReset($user);
        }
    }

    public function test_reset_signs_the_person_out_everywhere(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create(['role' => 'agent', 'remember_token' => 'old-token']);
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $user->id, 'ip_address' => null, 'user_agent' => null, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($this->admin)->post(route('admin.users.resend-credentials', $user));

        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertNotSame('old-token', $user->fresh()->remember_token);
    }

    public function test_admin_cannot_reset_own_credentials_and_non_admins_cannot_use_the_users_page(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.resend-credentials', $this->admin))
            ->assertSessionHasErrors('user');
        Mail::assertNothingSent();

        $victim = User::factory()->create(['role' => 'tenant']);
        $this->actingAs($this->ownerA)->post(route('admin.users.resend-credentials', $victim))->assertForbidden();
        $this->assertTrue(Hash::check('password', $victim->fresh()->password));
    }

    public function test_owner_resets_only_their_own_tenants_and_sees_the_password_only_when_email_fails(): void
    {
        $tenantUser = User::factory()->create(['role' => 'tenant']);
        $tenant = Tenant::forceCreate(['user_id' => $tenantUser->id, 'tenant_number' => 'T1', 'full_name' => 'Tina Tenant', 'email' => $tenantUser->email,
            'phone' => '+250788111111', 'status' => 'active', 'created_by' => $this->ownerA->id]);

        $this->actingAs($this->ownerB)->post(route('property-manager.tenants.resend-credentials', $tenant))->assertNotFound();
        Mail::assertNothingSent();

        $this->actingAs($this->ownerA)->post(route('property-manager.tenants.resend-credentials', $tenant))
            ->assertSessionHas('success')
            ->assertSessionMissing(IssuedCredentials::SESSION_KEY); // emailed, so the owner never sees it
        $this->assertPasswordWasReset($tenantUser);

        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));
        $this->actingAs($this->ownerA)->post(route('property-manager.tenants.resend-credentials', $tenant))
            ->assertSessionHas('error')
            ->assertSessionHas(IssuedCredentials::SESSION_KEY, fn ($issued) => ! $issued['emailed']
                && Hash::check($issued['password'], $tenantUser->fresh()->password));
    }

    public function test_hr_reset_is_limited_to_staff_working_on_the_employers_properties(): void
    {
        // A manager assigned to owner A's property, employed there.
        $managerUser = User::factory()->create(['role' => 'manager']);
        $manager = PropertyManager::forceCreate(['user_id' => $managerUser->id, 'manager_number' => 'M1', 'status' => 'active', 'created_by' => $this->admin->id]);
        $this->propertyA->managerAssignments()->forceCreate(['property_manager_id' => $manager->id, 'start_date' => now()->toDateString(), 'status' => 'active', 'assigned_by' => $this->admin->id]);
        $employed = $this->employee($this->propertyA, $managerUser);

        $this->actingAs($this->ownerB)->post(route('hr.employees.resend-credentials', $employed))->assertForbidden();

        $this->actingAs($this->ownerA)->post(route('hr.employees.resend-credentials', $employed))->assertSessionHas('success');
        $this->assertPasswordWasReset($managerUser);

        // An account linked to the employee that does not work on owner A's properties.
        $outsider = User::factory()->create(['role' => 'accountant']);
        $this->actingAs($this->ownerA)->post(route('hr.employees.resend-credentials', $this->employee($this->propertyA, $outsider)))->assertForbidden();
        $this->assertTrue(Hash::check('password', $outsider->fresh()->password));

        // Admins can reset Terra's own staff.
        $terraStaff = User::factory()->create(['role' => 'accountant']);
        $this->actingAs($this->admin)->post(route('hr.employees.resend-credentials', $this->employee(null, $terraStaff)))->assertSessionHas('success');
        $this->assertPasswordWasReset($terraStaff);

        // No login account: nothing to reset.
        $this->actingAs($this->ownerA)->post(route('hr.employees.resend-credentials', $this->employee($this->propertyA, null)))->assertSessionHas('error');
    }

    public function test_service_provider_login_can_be_reset_by_admin_or_the_staff_member_who_added_it(): void
    {
        $tech = User::factory()->create(['role' => 'technician']);
        $provider = ServiceProvider::forceCreate(['user_id' => $tech->id, 'company_name' => 'Fix It Ltd', 'phone' => '+250788333444', 'email' => $tech->email,
            'categories' => ['plumbing'], 'status' => 'active', 'created_by' => $this->ownerA->id]);

        $this->actingAs($this->ownerB)->post(route('service-providers.resend-credentials', $provider))->assertForbidden();
        $this->assertTrue(Hash::check('password', $tech->fresh()->password));

        $this->actingAs($this->ownerA)->post(route('service-providers.resend-credentials', $provider))->assertSessionHas('success');
        $this->assertPasswordWasReset($tech);
    }

    public function test_buttons_appear_on_the_pages(): void
    {
        $user = User::factory()->create(['role' => 'agent']);
        $this->actingAs($this->admin)->get(route('admin.users.index'))->assertOk()
            ->assertSee(route('admin.users.resend-credentials', $user), false)
            ->assertDontSee(route('admin.users.resend-credentials', $this->admin), false);

        $terraStaff = User::factory()->create(['role' => 'accountant']);
        $employee = $this->employee(null, $terraStaff);
        $this->actingAs($this->admin)->get(route('hr.employees.show', $employee))->assertOk()
            ->assertSee(route('hr.employees.resend-credentials', $employee), false);
    }
}
