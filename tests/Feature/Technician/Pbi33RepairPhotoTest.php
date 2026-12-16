<?php

namespace Tests\Feature\Technician;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * PBI-33: As a technician, I want to upload a photo as proof of repair,
 * so that the completed repair can be verified.
 */
class Pbi33RepairPhotoTest extends TestCase
{
    use RefreshDatabase;

    private User $technician;

    private Report $report;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->technician = User::factory()->create(['role' => 'technician']);
        $this->report = Report::factory()->create([
            'technician_id' => $this->technician->id,
            'status' => ReportStatus::InProgress,
        ]);
    }

    public function test_tc33_01_upload_area_is_shown_with_rules(): void
    {
        $this->actingAs($this->technician)
            ->get(route('technician.tasks.complete', $this->report))
            ->assertOk()
            ->assertSee('Repair proof photo *')
            ->assertSee('Choose proof photo')
            ->assertSee('JPG or PNG • Max 10 MB per photo.');
    }

    public function test_tc33_02_jpg_photo_is_stored_privately_with_its_original_name(): void
    {
        $this->submit(UploadedFile::fake()->image('pipe-repair.jpg', 800, 600)->size(2048))
            ->assertHasNoErrors();

        $report = $this->report->fresh();

        $this->assertStringStartsWith('repairs/', $report->repair_photo_path);
        $this->assertSame('pipe-repair.jpg', $report->repair_photo_name);
        Storage::disk('local')->assertExists($report->repair_photo_path);
    }

    public function test_tc33_03_png_photo_is_accepted(): void
    {
        $this->submit(UploadedFile::fake()->image('proof.png'))->assertHasNoErrors();

        $this->assertNotNull($this->report->fresh()->repair_photo_path);
    }

    public function test_tc33_04_photo_of_exactly_10_mb_is_accepted(): void
    {
        $this->submit(UploadedFile::fake()->image('proof.jpg')->size(10240))->assertHasNoErrors();

        $this->assertNotNull($this->report->fresh()->repair_photo_path);
    }

    public function test_tc33_05_photo_is_required(): void
    {
        $this->actingAs($this->technician);

        Livewire::test('pages::technician.tasks.complete', ['report' => $this->report])
            ->set('notes', 'The pipe has been replaced.')
            ->call('complete')
            ->assertHasErrors(['photo' => 'required'])
            ->assertSee('A proof photo of the repair is required.')
            ->assertSee('Fill in the notes and upload a valid photo to continue.');

        $this->assertNotRecorded();
    }

    public function test_tc33_06_valid_photo_shows_a_preview_with_actions(): void
    {
        $this->actingAs($this->technician);

        Livewire::test('pages::technician.tasks.complete', ['report' => $this->report])
            ->set('photo', UploadedFile::fake()->image('pipe-repair.jpg'))
            ->assertHasNoErrors()
            ->assertSee('pipe-repair.jpg')
            ->assertSee('Uploaded successfully')
            ->assertSee('View photo')
            ->assertSee('Replace photo');
    }

    public function test_tc33_07_unsupported_format_is_rejected_with_a_reason(): void
    {
        $this->actingAs($this->technician);

        Livewire::test('pages::technician.tasks.complete', ['report' => $this->report])
            ->set('photo', UploadedFile::fake()->create('proof.gif', 100, 'image/gif'))
            ->assertSet('photo', null)
            ->assertSet('rejectedPhoto.name', 'proof.gif')
            ->assertSee('Upload failed. Unsupported format, use JPG or PNG.')
            ->assertSee('Try again / choose another photo');
    }

    public function test_tc33_08_photo_larger_than_10_mb_is_rejected(): void
    {
        $this->actingAs($this->technician);

        Livewire::test('pages::technician.tasks.complete', ['report' => $this->report])
            ->set('photo', UploadedFile::fake()->image('large.jpg')->size(10241))
            ->assertSet('photo', null)
            ->assertSee('Upload failed. File is larger than 10 MB.');
    }

    public function test_tc33_09_non_image_file_renamed_to_jpg_is_rejected(): void
    {
        $this->actingAs($this->technician);

        Livewire::test('pages::technician.tasks.complete', ['report' => $this->report])
            ->set('photo', UploadedFile::fake()->create('fake.jpg', 50, 'application/pdf'))
            ->assertSet('photo', null)
            ->assertSee('Upload failed. The file is not a valid image.');
    }

    public function test_tc33_10_file_refused_by_the_browser_shows_name_size_and_reason(): void
    {
        $this->actingAs($this->technician);

        Livewire::test('pages::technician.tasks.complete', ['report' => $this->report])
            ->call('rejectPhoto', 'repair-proof.heic', 13002342)
            ->assertSee('repair-proof.heic • 12.4 MB')
            ->assertSee('Upload failed. Unsupported format and larger than 10 MB.');
    }

    public function test_tc33_11_choosing_a_valid_photo_after_a_rejection_clears_it(): void
    {
        $this->actingAs($this->technician);

        Livewire::test('pages::technician.tasks.complete', ['report' => $this->report])
            ->call('rejectPhoto', 'repair-proof.heic', 1000)
            ->set('photo', UploadedFile::fake()->image('proof.jpg'))
            ->assertSet('rejectedPhoto', null)
            ->assertDontSee('Upload failed.');
    }

    public function test_tc33_12_chosen_photo_can_be_removed(): void
    {
        $this->actingAs($this->technician);

        Livewire::test('pages::technician.tasks.complete', ['report' => $this->report])
            ->set('photo', UploadedFile::fake()->image('proof.jpg'))
            ->call('removePhoto')
            ->assertSet('photo', null)
            ->assertSee('Choose proof photo');
    }

    public function test_tc33_13_result_page_shows_the_saved_photo(): void
    {
        $this->submit(UploadedFile::fake()->image('pipe-repair.jpg'))->assertHasNoErrors();

        $this->get(route('technician.tasks.completed', $this->report))
            ->assertOk()
            ->assertSee('pipe-repair.jpg')
            ->assertSee('Uploaded successfully')
            ->assertSee(route('reports.repair-photo', $this->report), escape: false);
    }

    public function test_tc33_14_assigned_technician_can_open_the_photo(): void
    {
        $this->submit(UploadedFile::fake()->image('pipe-repair.jpg'))->assertHasNoErrors();

        $this->get(route('reports.repair-photo', $this->report))->assertOk();
    }

    public function test_tc33_15_other_technicians_cannot_open_the_photo(): void
    {
        $this->submit(UploadedFile::fake()->image('pipe-repair.jpg'))->assertHasNoErrors();

        $this->actingAs(User::factory()->create(['role' => 'technician']))
            ->get(route('reports.repair-photo', $this->report))
            ->assertForbidden();
    }

    public function test_tc33_16_reporting_resident_and_office_can_open_the_photo_for_verification(): void
    {
        $this->submit(UploadedFile::fake()->image('pipe-repair.jpg'))->assertHasNoErrors();

        $viewers = [
            $this->report->resident,
            User::factory()->create(['role' => 'officer']),
            User::factory()->create(['role' => 'admin']),
        ];

        foreach ($viewers as $viewer) {
            $this->actingAs($viewer)
                ->get(route('reports.repair-photo', $this->report))
                ->assertOk();
        }
    }

    public function test_tc33_17_missing_photo_returns_not_found(): void
    {
        $this->actingAs($this->technician)
            ->get(route('reports.repair-photo', $this->report))
            ->assertNotFound();
    }

    public function test_tc33_18_no_photo_is_kept_when_the_task_changed_before_submitting(): void
    {
        $this->actingAs($this->technician);

        $page = Livewire::test('pages::technician.tasks.complete', ['report' => $this->report])
            ->set('notes', 'The pipe has been replaced.')
            ->set('photo', UploadedFile::fake()->image('proof.jpg'));

        // The office postpones the task while the technician is still on the page.
        $this->report->update(['status' => ReportStatus::Postponed->value]);

        $page->call('complete')->assertForbidden();

        $this->assertSame([], Storage::disk('local')->allFiles('repairs'));
        $this->assertNull($this->report->fresh()->repair_photo_path);
    }

    private function submit(UploadedFile $photo)
    {
        $this->actingAs($this->technician);

        return Livewire::test('pages::technician.tasks.complete', ['report' => $this->report])
            ->set('notes', 'The pipe has been replaced.')
            ->set('photo', $photo)
            ->call('complete');
    }

    private function assertNotRecorded(): void
    {
        $report = $this->report->fresh();

        $this->assertSame(ReportStatus::InProgress, $report->status);
        $this->assertNull($report->repair_photo_path);
        $this->assertSame([], Storage::disk('local')->allFiles('repairs'));
    }
}
