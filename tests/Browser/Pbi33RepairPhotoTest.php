<?php

namespace Tests\Browser;

use App\Enums\ReportStatus;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\CreatesTechnicianTasks;
use Tests\DuskTestCase;

/**
 * PBI-33: As a technician, I want to upload a photo as proof of repair,
 * so that the completed repair can be verified.
 */
class Pbi33RepairPhotoTest extends DuskTestCase
{
    use CreatesTechnicianTasks, DatabaseMigrations;

    public function test_tc33_01_technician_uploads_a_proof_photo(): void
    {
        [$technician, $report] = $this->createTask();
        $photo = $this->createPng('pipe-repair.png');

        try {
            $this->browse(function (Browser $browser) use ($technician, $report, $photo) {
                $browser->loginAs($technician)
                    ->visit("/technician/tasks/{$report->id}/complete")
                    ->assertSee('JPG or PNG • Max 10 MB per photo.')
                    ->attach('input[type=file]', $photo)
                    ->waitForText('Uploaded successfully')
                    ->assertSee(basename($photo))
                    ->assertSee('View photo')
                    ->assertSee('Replace photo')
                    ->type('notes', 'The pipe joint was replaced.')
                    ->press('Complete task')
                    ->waitForText('Repair recorded successfully')
                    ->assertSee(basename($photo))
                    ->assertSee('View photo');
            });

            $report->refresh();

            $this->assertSame(basename($photo), $report->repair_photo_name);
            $this->assertTrue(Storage::disk('local')->exists($report->repair_photo_path));
        } finally {
            @unlink($photo);
            $this->deleteRepairPhotos();
        }
    }

    public function test_tc33_02_missing_photo_shows_an_error(): void
    {
        [$technician, $report] = $this->createTask();

        $this->browse(function (Browser $browser) use ($technician, $report) {
            $browser->loginAs($technician)
                ->visit("/technician/tasks/{$report->id}/complete")
                ->type('notes', 'The pipe joint was replaced.')
                ->press('Complete task')
                ->waitForText('A proof photo of the repair is required.')
                ->assertSee('Fill in the notes and upload a valid photo to continue.');
            
        });

        $this->assertSame(ReportStatus::InProgress, $report->fresh()->status);
    }

    public function test_tc33_03_unsupported_format_is_rejected(): void
    {
        [$technician, $report] = $this->createTask();
        $file = $this->createTempFile('proof.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));

        try {
            $this->browse(function (Browser $browser) use ($technician, $report, $file) {
                $browser->loginAs($technician)
                    ->visit("/technician/tasks/{$report->id}/complete")
                    ->attach('input[type=file]', $file)
                    ->waitForText('Upload failed. Unsupported format, use JPG or PNG.')
                    ->assertSee(basename($file))
                    ->assertSee('Try again / choose another photo');
            });
        } finally {
            @unlink($file);
        }
    }

    public function test_tc33_04_photo_larger_than_10_mb_is_rejected(): void
    {
        [$technician, $report] = $this->createTask();
        $file = $this->createTempFile('large.jpg', str_repeat('0', 11 * 1024 * 1024));

        try {
            $this->browse(function (Browser $browser) use ($technician, $report, $file) {
                $browser->loginAs($technician)
                    ->visit("/technician/tasks/{$report->id}/complete")
                    ->attach('input[type=file]', $file)
                    ->waitForText('Upload failed. File is larger than 10 MB.')
                    ->assertSee('11.0 MB');
            });
        } finally {
            @unlink($file);
        }
    }

    public function test_tc33_05_valid_photo_replaces_a_rejected_one(): void
    {
        [$technician, $report] = $this->createTask();
        $bad = $this->createTempFile('proof.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));
        $good = $this->createPng('proof.png');

        try {
            $this->browse(function (Browser $browser) use ($technician, $report, $bad, $good) {
                $browser->loginAs($technician)
                    ->visit("/technician/tasks/{$report->id}/complete")
                    ->attach('input[type=file]', $bad)
                    ->waitForText('Upload failed.')
                    ->attach('input[type=file]', $good)
                    ->waitForText('Uploaded successfully')
                    ->assertDontSee('Upload failed.');
            });
        } finally {
            @unlink($bad);
            @unlink($good);
        }
    }
}
