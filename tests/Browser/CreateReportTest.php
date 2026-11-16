<?php

namespace Tests\Browser;

use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class CreateReportTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_resident_can_submit_a_report(): void
    {
        $user = User::factory()->create();
        $region = Region::factory()->create(['name' => 'Dago']);
        $category = IssueCategory::factory()->create(['name' => 'No Water Supply']);

        $this->browse(function (Browser $browser) use ($user, $region, $category) {
            $browser->loginAs($user)
                ->visit('/reports/create')
                ->assertSee('Create Water Disruption Report')
                ->select('regionId', (string) $region->id)
                ->select('categoryId', (string) $category->id)
                ->type('description', 'No water since this morning; all of RW 03 is affected.')
                ->type('address', 'Jl. Dago Asri No. 12, near the guard post')
                ->press('Submit Report')
                ->waitForText('Report submitted successfully.')
                ->assertPathIs('/reports/create');
        });

        $this->assertDatabaseHas('reports', [
            'resident_id' => $user->id,
            'region_id' => $region->id,
            'category_id' => $category->id,
            'description' => 'No water since this morning; all of RW 03 is affected.',
            'address' => 'Jl. Dago Asri No. 12, near the guard post',
            'photo_path' => null,
            'status' => 'pending',
        ]);
    }

    public function test_required_fields_are_validated(): void
    {
        $user = User::factory()->create();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/reports/create')
                ->press('Submit Report')
                ->waitForText('Region is required.')
                ->assertSee('Category is required.')
                ->assertSee('Description is required.')
                ->assertSee('Detailed address is required.');
        });
    }

    public function test_guest_is_redirected_to_the_login_page(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/reports/create')
                ->waitForLocation('/login')
                ->assertPathIs('/login');
        });
    }
}
