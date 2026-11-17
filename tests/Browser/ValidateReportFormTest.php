<?php

namespace Tests\Browser;

use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ValidateReportFormTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_empty_form_shows_the_required_field_errors_and_summary(): void
    {
        $user = User::factory()->create();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/reports/create')
                ->press('Submit Report')
                ->waitForText('Please review your entries. 4 required fields are empty.')
                ->assertSee('Region is required.')
                ->assertSee('Category is required.')
                ->assertSee('Description is required.')
                ->assertSee('Detailed address is required.');
        });
    }

    public function test_short_description_shows_the_minimum_length_error(): void
    {
        $user = User::factory()->create();
        $region = Region::factory()->create();
        $category = IssueCategory::factory()->create();

        $this->browse(function (Browser $browser) use ($user, $region, $category) {
            $browser->loginAs($user)
                ->visit('/reports/create')
                ->select('regionId', (string) $region->id)
                ->select('categoryId', (string) $category->id)
                ->type('description', 'No water')
                ->type('address', 'Jl. Dago Asri No. 12')
                ->press('Submit Report')
                ->waitForText('Description must be at least 20 characters.')
                ->assertSee('Please review your entries. 1 field needs correction.');
        });
    }
}
