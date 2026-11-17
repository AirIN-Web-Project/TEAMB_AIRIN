<?php

namespace Tests\Feature\Reports;

use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AttachReportPhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
    }

    public function test_resident_can_attach_a_photo_to_a_report(): void
    {
        $user = User::factory()->create();
        $region = Region::factory()->create();
        $category = IssueCategory::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::reports.create')
            ->set('regionId', (string) $region->id)
            ->set('categoryId', (string) $category->id)
            ->set('description', 'A pipe is leaking onto the sidewalk.')
            ->set('address', 'Jl. Dago Asri No. 12')
            ->set('photo', UploadedFile::fake()->image('pipe-leak.jpg', 800, 600)->size(1024))
            ->call('save')
            ->assertHasNoErrors();

        $report = Report::query()->sole();

        $this->assertNotNull($report->photo_path);
        $this->assertStringStartsWith('report-photos/', $report->photo_path);
        Storage::disk('public')->assertExists($report->photo_path);
    }

    public function test_photo_is_optional(): void
    {
        $user = User::factory()->create();
        $region = Region::factory()->create();
        $category = IssueCategory::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::reports.create')
            ->set('regionId', (string) $region->id)
            ->set('categoryId', (string) $category->id)
            ->set('description', 'A pipe is leaking onto the sidewalk.')
            ->set('address', 'Jl. Dago Asri No. 12')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull(Report::query()->sole()->photo_path);
    }

    public function test_photo_must_be_a_jpg_or_png(): void
    {
        $component = Livewire::actingAs(User::factory()->create())
            ->test('pages::reports.create')
            ->set('photo', UploadedFile::fake()->create('report.gif', 100, 'image/gif'))
            ->assertHasErrors('photo');

        $this->assertSame('Photo must be a JPG or PNG file.', $component->errors()->first('photo'));
    }

    public function test_photo_must_not_be_larger_than_5_mb(): void
    {
        $component = Livewire::actingAs(User::factory()->create())
            ->test('pages::reports.create')
            ->set('photo', UploadedFile::fake()->image('large.jpg')->size(5121))
            ->assertHasErrors('photo');

        $this->assertSame('Photo exceeds 5 MB. Choose another photo.', $component->errors()->first('photo'));
    }
}
