<?php

namespace Tests\Feature;

use App\Models\Region;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AddTechnicianTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_technician_with_a_region(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => 'admin']);
        $region = Region::firstOrCreate(['name' => 'Semarang'], ['province' => 'Jawa Tengah']);

        $response = $this->actingAs($admin)->post(route('admin.technicians.store'), [
            'name' => 'Alex Technician',
            'email' => 'alex.technician@example.com',
            'province' => 'Jawa Tengah',
            'region_id' => $region->id,
        ]);

        $response->assertRedirect(route('technicians.index'))
            ->assertSessionHas('success', 'Technician added successfully.');

        $technician = Technician::query()->where('email', 'alex.technician@example.com')->firstOrFail();
        $this->assertSame('Alex Technician', $technician->name);
        $this->assertSame($region->id, $technician->region_id);
        $this->assertTrue($technician->is_active);
        $this->assertTrue($technician->is_available);
        $this->assertSame('technician', $technician->user->role);
        $this->assertFalse(Hash::needsRehash($technician->user->password));
    }

    public function test_create_page_has_the_requested_english_form_and_region_options(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => 'admin']);
        Region::firstOrCreate(['name' => 'Semarang'], ['province' => 'Jawa Tengah']);

        $this->actingAs($admin)
            ->get(route('admin.technicians.create'))
            ->assertOk()
            ->assertSee('Add a technician')
            ->assertSee('Technician Details')
            ->assertSee('Jawa Tengah')
            ->assertSee('Semarang')
            ->assertSee("Use the technician's full name.", false)
            ->assertDontSee('Confirm password');
    }

    public function test_empty_required_fields_show_the_requested_messages(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->followingRedirects()
            ->actingAs($admin)
            ->from(route('admin.technicians.create'))
            ->post(route('admin.technicians.store'), []);

        $response->assertOk()
            ->assertSee('Full name is required.')
            ->assertSee('E-mail is required.')
            ->assertSee('Select a province.')
            ->assertSee('Select an assigned region.')
            ->assertSee('Review the highlighted fields before adding this technician.');
    }

    public function test_invalid_email_shows_the_requested_message(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->from(route('admin.technicians.create'))
            ->post(route('admin.technicians.store'), [
                'name' => 'Alex Technician',
                'email' => 'invalid-email',
                'province' => 'Jawa Tengah',
                'region_id' => Region::firstOrCreate(['name' => 'Semarang'], ['province' => 'Jawa Tengah'])->id,
            ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertSame('Enter a valid e-mail address.', session('errors')->getBag('default')->first('email'));
    }

    public function test_city_must_belong_to_the_selected_province(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $semarang = Region::query()->where('name', 'Semarang')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('admin.technicians.store'), [
            'name' => 'Alex Technician',
            'email' => 'alex.technician@example.com',
            'province' => 'Jawa Barat',
            'region_id' => $semarang->id,
        ]);

        $response->assertSessionHasErrors('region_id');
        $this->assertDatabaseMissing('users', ['email' => 'alex.technician@example.com']);
    }

    public function test_duplicate_email_shows_the_requested_message(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $existingUser = User::factory()->create([
            'name' => 'Existing Technician',
            'email' => 'existing.technician@example.com',
            'role' => 'technician',
        ]);
        $region = Region::firstOrCreate(['name' => 'Semarang'], ['province' => 'Jawa Tengah']);
        Technician::create([
            'user_id' => $existingUser->id,
            'name' => $existingUser->name,
            'email' => $existingUser->email,
            'region_id' => $region->id,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.technicians.create'))
            ->post(route('admin.technicians.store'), [
                'name' => 'Alex Technician',
                'email' => $existingUser->email,
                'province' => 'Jawa Tengah',
                'region_id' => $region->id,
            ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertSame(
            'This e-mail is already in use. Enter a different e-mail.',
            session('errors')->getBag('default')->first('email'),
        );
    }

    public function test_non_admin_cannot_access_the_create_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->get(route('admin.technicians.create'))
            ->assertForbidden();
    }
}
