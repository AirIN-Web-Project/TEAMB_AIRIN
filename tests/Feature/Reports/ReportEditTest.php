<?php

namespace Tests\Feature\Reports;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ReportEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_sees_the_form_filled_with_the_report(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create([
            'address' => 'Jl. Melati No. 18',
            'description' => 'No water since morning.',
        ]);

        $this->actingAs($user)
            ->get(route('reports.edit', $report))
            ->assertOk()
            ->assertSee('Update Report Details')
            ->assertSee('Jl. Melati No. 18')
            ->assertSee('No water since morning.');
    }

    public function test_resident_can_update_a_pending_report(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create([
            'ticket_number' => 'AIR-261011-018',
            'created_at' => '2026-10-11 01:15:00',
        ]);
        $region = Region::factory()->create();
        $category = IssueCategory::factory()->create();

        $this->actingAs($user);

        Livewire::test('pages::reports.edit', ['report' => $report])
            ->set('regionId', (string) $region->id)
            ->set('categoryId', (string) $category->id)
            ->set('address', '  Jl. Mawar No. 5  ')
            ->set('description', 'The pipe in front of the gate is leaking.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('reports.show', $report));

        $report->refresh();

        $this->assertSame($region->id, $report->region_id);
        $this->assertSame($category->id, $report->category_id);
        $this->assertSame('Jl. Mawar No. 5', $report->address);
        $this->assertSame('The pipe in front of the gate is leaking.', $report->description);
        $this->assertSame('AIR-261011-018', $report->ticket_number);
        $this->assertSame('2026-10-11 01:15:00', $report->created_at->toDateTimeString());
        $this->assertSame(ReportStatus::Pending, $report->status);
        $this->assertSame('Your changes have been saved.', session('report-notice.text'));
    }

    public function test_required_fields_are_validated(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create();

        $this->actingAs($user);

        Livewire::test('pages::reports.edit', ['report' => $report])
            ->set('regionId', '')
            ->set('categoryId', '')
            ->set('address', '   ')
            ->set('description', '')
            ->call('save')
            ->assertHasErrors(['regionId' => 'required', 'categoryId' => 'required', 'address' => 'required', 'description' => 'required']);
    }

    public function test_address_longer_than_255_characters_is_rejected(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create();

        $this->actingAs($user);

        Livewire::test('pages::reports.edit', ['report' => $report])
            ->set('address', str_repeat('a', 256))
            ->call('save')
            ->assertHasErrors(['address' => 'max']);
    }

    public function test_unknown_region_and_inactive_category_are_rejected(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create();
        $inactive = IssueCategory::factory()->create(['is_active' => false, 'name' => 'Old Category']);

        $this->actingAs($user);

        Livewire::test('pages::reports.edit', ['report' => $report])
            ->assertDontSee('Old Category')
            ->set('regionId', '999999')
            ->set('categoryId', (string) $inactive->id)
            ->call('save')
            ->assertHasErrors(['regionId' => 'in', 'categoryId' => 'in']);
    }

    public function test_current_category_stays_selectable_after_it_is_deactivated(): void
    {
        $user = User::factory()->create();
        $category = IssueCategory::factory()->create(['is_active' => false, 'name' => 'Old Category']);
        $report = Report::factory()->for($user, 'resident')->for($category, 'category')->create();

        $this->actingAs($user);

        Livewire::test('pages::reports.edit', ['report' => $report])
            ->assertSee('Old Category')
            ->call('save')
            ->assertHasNoErrors();
    }

    public function test_resident_can_replace_the_photo(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $oldPath = UploadedFile::fake()->image('old.jpg')->store('reports', 'local');
        $report = Report::factory()->for($user, 'resident')->create(['photo_path' => $oldPath]);

        $this->actingAs($user);

        Livewire::test('pages::reports.edit', ['report' => $report])
            ->set('photo', UploadedFile::fake()->image('tap.png')->size(1024))
            ->call('save')
            ->assertHasNoErrors();

        $newPath = $report->fresh()->photo_path;

        $this->assertNotSame($oldPath, $newPath);
        $this->assertStringStartsWith('reports/', $newPath);
        Storage::disk('local')->assertExists($newPath);
        Storage::disk('local')->assertMissing($oldPath);
    }

    public function test_photo_is_kept_when_no_new_one_is_chosen(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $path = UploadedFile::fake()->image('old.jpg')->store('reports', 'local');
        $report = Report::factory()->for($user, 'resident')->create(['photo_path' => $path]);

        $this->actingAs($user);

        Livewire::test('pages::reports.edit', ['report' => $report])
            ->set('address', 'Jl. Mawar No. 5')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($path, $report->fresh()->photo_path);
        Storage::disk('local')->assertExists($path);
    }

    public function test_photo_must_be_a_jpg_or_png_of_at_most_5_mb(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create();

        $this->actingAs($user);

        Livewire::test('pages::reports.edit', ['report' => $report])
            ->set('photo', UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'))
            ->assertHasErrors(['photo'])
            ->set('photo', UploadedFile::fake()->image('big.jpg')->size(5 * 1024 + 1))
            ->assertHasErrors(['photo' => 'max'])
            ->set('photo', UploadedFile::fake()->image('ok.jpg')->size(5 * 1024))
            ->assertHasNoErrors(['photo']);
    }

    public function test_verified_report_redirects_back_to_the_details_page(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create(['status' => ReportStatus::Assigned]);

        $this->actingAs($user);

        Livewire::test('pages::reports.edit', ['report' => $report])
            ->assertRedirect(route('reports.show', $report));

        $this->assertSame('This report has already been verified, so it can no longer be edited.', session('report-notice.text'));
    }

    public function test_other_residents_cannot_open_the_edit_page(): void
    {
        $report = Report::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('reports.edit', $report))
            ->assertForbidden();
    }

    public function test_changes_are_not_saved_when_the_report_was_verified_meanwhile(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create(['address' => 'Jl. Melati No. 18']);

        $this->actingAs($user);

        $page = Livewire::test('pages::reports.edit', ['report' => $report]);

        $report->update(['status' => ReportStatus::Accepted]);

        $page->set('address', 'Jl. Mawar No. 5')
            ->call('save')
            ->assertRedirect(route('reports.show', $report));

        $this->assertSame('Jl. Melati No. 18', $report->fresh()->address);
        $this->assertSame('warning', session('report-notice.type'));
    }
}
