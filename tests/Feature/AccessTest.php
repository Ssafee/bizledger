<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_land_in_their_own_area_after_login(): void
    {
        $owner = $this->owner($this->company());
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->post('/login', ['email' => $owner->email, 'password' => 'password'])->assertRedirect('/home');
        $this->get('/home')->assertRedirect('/app/dashboard');
        $this->get('/app/dashboard')->assertOk();
        $this->get('/admin/dashboard')->assertForbidden();
        $this->get('/admin/companies')->assertForbidden();
        $this->post('/logout');

        $admin = $this->admin();
        $this->post('/login', ['email' => $admin->email, 'password' => 'password']);
        $this->get('/home')->assertRedirect('/admin/dashboard');
        $this->get('/app/dashboard')->assertForbidden();
    }

    public function test_login_is_rate_limited(): void
    {
        $owner = $this->owner($this->company());
        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => $owner->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $owner->email, 'password' => 'password'])->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_suspended_company_users_are_locked_out(): void
    {
        $company = $this->company();
        $owner = $this->owner($company);
        $this->actingAs($owner)->get('/app/dashboard')->assertOk();

        $this->actingAs($this->admin())->patch("/admin/companies/{$company->id}/status", ['status' => 'suspended'])->assertRedirect();
        $this->assertSame('suspended', $company->fresh()->status);

        $this->actingAs($owner)->get('/app/dashboard')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['email' => $owner->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_super_admin_creates_a_company_whose_owner_must_change_password(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/companies/create')->assertOk();
        $this->post('/admin/companies', [
            'name' => 'New Store', 'owner_name' => 'Owner', 'owner_email' => 'New@Store.test', 'access' => 'password', 'owner_password' => 'Temp12345',
        ])->assertSessionHasNoErrors();
        $company = Company::where('name', 'New Store')->firstOrFail();
        foreach (['', "/{$company->id}", "/{$company->id}/edit"] as $path) {
            $this->get('/admin/companies'.$path)->assertOk()->assertSee('New Store');
        }
        $this->put("/admin/companies/{$company->id}", ['name' => 'Renamed', 'owner_name' => 'Owner', 'owner_email' => 'new@store.test'])->assertSessionHasNoErrors();
        $this->assertSame('Renamed', $company->fresh()->name);
        $this->post('/logout');

        $this->post('/login', ['email' => 'new@store.test', 'password' => 'Temp12345']);
        $this->get('/app/dashboard')->assertRedirect('/app/account');
        $this->get('/app/account')->assertOk();
        $this->put('/user/password', ['current_password' => 'Temp12345', 'password' => 'Better12345', 'password_confirmation' => 'Better12345'])->assertSessionHasNoErrors();
        $this->get('/app/dashboard')->assertOk();
    }

    public function test_invited_owner_gets_a_link_and_can_set_a_password(): void
    {
        Notification::fake();
        $this->actingAs($this->admin())->post('/admin/companies', ['name' => 'Invited', 'owner_name' => 'O', 'owner_email' => 'o@invited.test', 'access' => 'invite'])->assertSessionHasNoErrors();
        $this->post('/logout');
        $owner = User::where('email', 'o@invited.test')->first();
        Notification::assertSentTo($owner, ResetPassword::class, function ($n) use ($owner) {
            $this->get("/reset-password/{$n->token}?email={$owner->email}")->assertOk();
            $this->post('/reset-password', ['token' => $n->token, 'email' => $owner->email, 'password' => 'Chosen12345', 'password_confirmation' => 'Chosen12345'])->assertSessionHasNoErrors();

            return true;
        });
        $this->assertTrue(Hash::check('Chosen12345', $owner->fresh()->password));
    }

    public function test_forgot_password_does_not_reveal_who_has_an_account(): void
    {
        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => 'nobody@example.test'])->assertSessionHasNoErrors()->assertSessionHas('status');
    }

    public function test_is_super_admin_cannot_be_mass_assigned_and_registration_is_closed(): void
    {
        $owner = $this->owner($this->company());
        $this->actingAs($owner)->put('/user/profile-information', ['name' => 'X', 'email' => $owner->email, 'is_super_admin' => 1]);
        $this->assertFalse($owner->fresh()->is_super_admin);
        $this->get('/register')->assertNotFound();
    }

    public function test_staff_cannot_change_company_settings(): void
    {
        $company = $this->company();
        $staff = User::factory()->create();
        $company->users()->attach($staff, ['role' => 'staff']);
        $this->actingAs($staff)->get('/app/invoices')->assertOk();
        $this->get('/app/settings')->assertForbidden();
        $this->put('/app/settings', ['invoice_prefix' => 'X'])->assertForbidden();
        $this->put('/app/invoice-templates', ['default_invoice_template' => 'bold'])->assertForbidden();
    }
}
