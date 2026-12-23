<?php

namespace Tests\Feature;

use App\Models\Region;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TechnicianManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_regions_use_indonesian_locations(): void
    {
        $this->assertDatabaseHas('regions', ['name' => 'Semarang', 'province' => 'Jawa Tengah']);
        $this->assertDatabaseHas('regions', ['name' => 'Surakarta', 'province' => 'Jawa Tengah']);
        $this->assertDatabaseHas('regions', ['name' => 'Bandung', 'province' => 'Jawa Barat']);
    }

    public function test_admin_can_filter_edit_and_deactivate_a_technician_from_the_roster(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $region = Region::firstOrCreate(['name' => 'Semarang'], ['province' => 'Jawa Tengah']);
        $otherRegion = Region::firstOrCreate(['name' => 'Surakarta'], ['province' => 'Jawa Tengah']);

        $technicianUser = User::factory()->create([
            'name' => 'Avery Technician',
            'email' => 'avery@example.com',
        ]);
        $technician = Technician::create([
            'user_id' => $technicianUser->id,
            'name' => $technicianUser->name,
            'email' => $technicianUser->email,
            'region_id' => $region->id,
            'availability' => 'available',
            'is_active' => true,
        ]);

        $otherUser = User::factory()->create([
            'name' => 'Jordan Technician',
            'email' => 'jordan@example.com',
        ]);
        Technician::create([
            'user_id' => $otherUser->id,
            'name' => $otherUser->name,
            'email' => $otherUser->email,
            'region_id' => $otherRegion->id,
            'availability' => 'unavailable',
            'is_active' => true,
        ]);

        Livewire::test('pages::technicians.index')
            ->assertSee('Manage Technicians')
            ->assertSee('Technician Roster')
            ->assertSee('Semarang, Jawa Tengah')
            ->set('filterRegion', (string) $region->id)
            ->set('filterStatus', 'active')
            ->call('applyFilters')
            ->assertSee('Avery Technician')
            ->assertDontSee('Jordan Technician');

        $this->get(route('technicians.edit', $technician))
            ->assertOk()
            ->assertSee('Edit region & availability')
            ->assertSee('Avery Technician')
            ->assertSee('Available technicians can be selected for new assignments.');

        Livewire::test('pages::technicians.edit', ['technician' => $technician])
            ->set('province', 'Jawa Tengah')
            ->set('regionId', (string) $otherRegion->id)
            ->set('availability', 'unavailable')
            ->call('save')
            ->assertRedirect(route('technicians.index'))
            ->assertHasNoErrors();

        $this->assertDatabaseHas('technicians', [
            'id' => $technician->id,
            'region_id' => $otherRegion->id,
            'availability' => 'unavailable',
        ]);

        Livewire::test('pages::technicians.index')
            ->call('showDeactivationConfirmation', $technician->id)
            ->assertDispatched('modal-show')
            ->assertSee('Deactivate this technician?')
            ->assertSee('Avery Technician will no longer be able to log in or be selected for new assignments.')
            ->assertSee('Avery Technician • Surakarta, Jawa Tengah')
            ->assertSee('avery@example.com')
            ->assertSee('The account will be marked Inactive. Technician details and past report history will be retained.')
            ->call('deactivate')
            ->assertSee('0 available for assignment')
            ->assertSee('Inactive')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('technicians', [
            'id' => $technician->id,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $technicianUser->id,
            'is_active' => false,
        ]);
    }
}
