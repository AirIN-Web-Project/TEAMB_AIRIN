<?php

namespace Tests\Feature\Reports;

use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ValidateReportFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_empty_form_shows_the_required_field_messages_and_summary(): void
    {
        $component = Livewire::actingAs(User::factory()->create())
            ->test('pages::reports.create')
            ->call('save')
            ->assertHasErrors([
                'regionId' => 'required',
                'categoryId' => 'required',
                'description' => 'required',
                'address' => 'required',
            ]);

        $this->assertSame('Region is required.', $component->errors()->first('regionId'));
        $this->assertSame('Category is required.', $component->errors()->first('categoryId'));
        $this->assertSame('Description is required.', $component->errors()->first('description'));
        $this->assertSame('Detailed address is required.', $component->errors()->first('address'));

        $component->assertSee('Please review your entries. 4 required fields are empty.');
    }

    public function test_description_must_be_at_least_20_characters(): void
    {
        $user = User::factory()->create();
        $region = Region::factory()->create();
        $category = IssueCategory::factory()->create();

        $component = Livewire::actingAs($user)
            ->test('pages::reports.create')
            ->set('regionId', (string) $region->id)
            ->set('categoryId', (string) $category->id)
            ->set('description', 'No water')
            ->set('address', 'Jl. Dago Asri No. 12')
            ->assertHasErrors('description');

        $this->assertSame('Description must be at least 20 characters.', $component->errors()->first('description'));

        $component->call('save')
            ->assertHasErrors(['description' => 'min'])
            ->assertSee('Please review your entries. 1 field needs correction.');
    }

    public function test_a_field_is_validated_when_the_resident_leaves_it(): void
    {
        $component = Livewire::actingAs(User::factory()->create())
            ->test('pages::reports.create')
            ->set('address', 'Jl. Dago Asri No. 12')
            ->assertHasNoErrors()
            ->set('address', '')
            ->assertHasErrors('address');

        $this->assertSame('Detailed address is required.', $component->errors()->first('address'));
    }

    public function test_description_and_address_have_maximum_lengths(): void
    {
        $component = Livewire::actingAs(User::factory()->create())
            ->test('pages::reports.create')
            ->set('description', str_repeat('a', 2001))
            ->assertHasErrors('description');

        $this->assertSame('Description must not exceed 2000 characters.', $component->errors()->first('description'));

        $component = Livewire::actingAs(User::factory()->create())
            ->test('pages::reports.create')
            ->set('address', str_repeat('a', 256))
            ->assertHasErrors('address');

        $this->assertSame('Detailed address must not exceed 255 characters.', $component->errors()->first('address'));
    }
}
