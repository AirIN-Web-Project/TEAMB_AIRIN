<?php

namespace Tests\Browser;

use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AttachReportPhotoTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_resident_can_attach_a_photo_to_a_report(): void
    {
        $user = User::factory()->create();
        $region = Region::factory()->create();
        $category = IssueCategory::factory()->create();

        $photo = $this->createPhotoFile();

        try {
            $this->browse(function (Browser $browser) use ($user, $region, $category, $photo) {
                $browser->loginAs($user)
                    ->visit('/reports/create')
                    ->select('regionId', (string) $region->id)
                    ->select('categoryId', (string) $category->id)
                    ->type('description', 'A pipe is leaking onto the sidewalk.')
                    ->type('address', 'Jl. Dago Asri No. 12')
                    ->attach('photo', $photo)
                    ->waitForText(basename($photo))
                    ->press('Submit Report')
                    ->waitForText('Report submitted successfully.');
            });

            $report = Report::query()->sole();

            $this->assertNotNull($report->photo_path);
            $this->assertStringStartsWith('report-photos/', $report->photo_path);
            Storage::disk('public')->assertExists($report->photo_path);

            Storage::disk('public')->delete($report->photo_path);
        } finally {
            @unlink($photo);
        }
    }

    /**
     * Create a small PNG file for the file input.
     */
    private function createPhotoFile(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'airin-photo').'.png';

        file_put_contents($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        ));

        return $path;
    }
}
