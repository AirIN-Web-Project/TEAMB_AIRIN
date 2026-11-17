<?php

namespace Tests\Browser;

use App\Models\Region;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AddTechnicianTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_admin_can_add_a_technician(): void
    {
        $admin = $this->createAdmin();
        $region = $this->createRegion();

        $this->browse(function (Browser $browser) use ($admin, $region): void {
            $browser->loginAs($admin)
                ->visitRoute('admin.technicians.create')
                ->type('name', 'Alex Technician')
                ->type('email', 'alex.technician@example.com')
                ->select('province', $region->province)
                ->waitUntilEnabled('#region_id')
                ->select('region_id', (string) $region->id)
                ->press('Add Technician')
                ->waitForRoute('technicians.index')
                ->assertSee('Technician added successfully.');
        });

        $this->assertDatabaseHas('technicians', [
            'name' => 'Alex Technician',
            'email' => 'alex.technician@example.com',
            'region_id' => $region->id,
            'is_active' => true,
            'is_available' => true,
        ]);
    }

    public function test_city_options_follow_the_selected_province(): void
    {
        $admin = $this->createAdmin();
        $semarang = Region::query()->where('name', 'Semarang')->firstOrFail();
        $bandung = Region::query()->where('name', 'Bandung')->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin, $semarang, $bandung): void {
            $browser->loginAs($admin)
                ->visitRoute('admin.technicians.create')
                ->assertDisabled('region_id')
                ->select('province', 'Jawa Tengah')
                ->assertEnabled('region_id')
                ->assertScript("document.querySelector('#region_id option[value=\"{$semarang->id}\"]').hidden", false)
                ->assertScript("document.querySelector('#region_id option[value=\"{$bandung->id}\"]').hidden", true)
                ->select('region_id', (string) $semarang->id)
                ->select('province', 'Jawa Barat')
                ->assertScript("document.querySelector('#region_id option[value=\"{$semarang->id}\"]').hidden", true)
                ->assertScript("document.querySelector('#region_id option[value=\"{$bandung->id}\"]').hidden", false)
                ->assertScript("document.querySelector('#region_id').value", '');
        });
    }

    public function test_empty_full_name_shows_the_required_error(): void
    {
        $this->assertValidationMessage([
            'province' => 'Jawa Tengah',
            'email' => 'alex.technician@example.com',
            'region_id' => $this->createRegion()->id,
        ], 'Full name is required.');
    }

    public function test_empty_email_shows_the_required_error(): void
    {
        $this->assertValidationMessage([
            'province' => 'Jawa Tengah',
            'name' => 'Alex Technician',
            'region_id' => $this->createRegion()->id,
        ], 'E-mail is required.');
    }

    public function test_invalid_email_shows_the_format_error(): void
    {
        $this->assertValidationMessage([
            'province' => 'Jawa Tengah',
            'name' => 'Alex Technician',
            'email' => 'invalid-email',
            'region_id' => $this->createRegion()->id,
        ], 'Enter a valid e-mail address.');
    }

    public function test_duplicate_email_shows_the_unique_error(): void
    {
        $region = $this->createRegion();
        $user = User::factory()->create([
            'name' => 'Existing Technician',
            'email' => 'existing.technician@example.com',
            'role' => 'technician',
        ]);

        Technician::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'region_id' => $region->id,
            'is_active' => true,
            'is_available' => true,
        ]);

        $this->assertValidationMessage([
            'province' => 'Jawa Tengah',
            'name' => 'Alex Technician',
            'email' => $user->email,
            'region_id' => $region->id,
        ], 'This e-mail is already in use. Enter a different e-mail.');
    }

    public function test_missing_region_shows_the_required_error(): void
    {
        $this->assertValidationMessage([
            'province' => 'Jawa Tengah',
            'name' => 'Alex Technician',
            'email' => 'alex.technician@example.com',
        ], 'Select an assigned region.');
    }

    public function test_non_admin_cannot_access_the_add_page(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->browse(function (Browser $browser) use ($user): void {
            $browser->loginAs($user)
                ->visitRoute('admin.technicians.create')
                ->assertSee('403');
        });
    }

    /**
     * @param  array<string, int|string>  $fields
     */
    private function assertValidationMessage(array $fields, string $message): void
    {
        $admin = $this->createAdmin();

        $this->browse(function (Browser $browser) use ($admin, $fields, $message): void {
            $browser->loginAs($admin)->visitRoute('admin.technicians.create');

            foreach ($fields as $field => $value) {
                if ($field === 'province') {
                    $browser->select($field, (string) $value)
                        ->waitUntilEnabled('#region_id');
                } elseif ($field === 'region_id') {
                    $browser->select($field, (string) $value);
                } else {
                    $browser->type($field, (string) $value);
                }
            }

            $browser->press('Add Technician')
                ->waitForText($message)
                ->assertSee($message)
                ->assertSee('Review the highlighted fields before adding this technician.');
        });
    }

    private function createAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function createRegion(): Region
    {
        return Region::create([
            'name' => fake()->unique()->city(),
            'province' => 'Jawa Tengah',
        ]);
    }
}
