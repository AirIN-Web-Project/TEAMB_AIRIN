<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
    }

    public function test_quick_login_credentials_are_only_rendered_in_local_environment(): void
    {
        $this->app['env'] = 'local';

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Quick Login (Development Only)')
            ->assertSee('admin@airin.id')
            ->assertSee('budi@airin.id')
            ->assertSee('test@example.com')
            ->assertSee('Password: password');

        $this->app['env'] = 'production';

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Quick Login (Development Only)')
            ->assertDontSee('budi@airin.id')
            ->assertDontSee('test@example.com')
            ->assertDontSee('Default credentials:')
            ->assertDontSee('Password: password');
    }

    public function test_residents_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('resident.home', absolute: false));

        $this->assertAuthenticated();
    }

    public function test_admins_are_sent_to_the_admin_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post(route('login.attempt'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.regions.index', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $response = $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_deactivated_users_can_not_authenticate(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
