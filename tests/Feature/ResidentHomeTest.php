<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResidentHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_residents_can_view_the_resident_home_page(): void
    {
        $resident = User::factory()->create();

        $response = $this->actingAs($resident)->get(route('resident.home'));

        $response
            ->assertOk()
            ->assertSee($resident->name)
            ->assertSee(route('reports.create'), escape: false);
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('resident.home'))->assertRedirect(route('login'));
    }

    public function test_non_resident_users_are_forbidden(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('resident.home'))
            ->assertForbidden();
    }
}
