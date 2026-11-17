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
                    ->waitForText('Report Submitted Successfully');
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
        return $this->createFile('photo.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        ));
    }

    public function test_non_image_file_is_rejected(): void
    {
        $user = User::factory()->create();
        $region = Region::factory()->create();
        $category = IssueCategory::factory()->create();

        $file = $this->createFile('report.gif', base64_decode(
            'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'
        ));

        try {
            $this->browse(function (Browser $browser) use ($user, $region, $category, $file) {
                $browser->loginAs($user)
                    ->visit('/reports/create')
                    ->select('regionId', (string) $region->id)
                    ->select('categoryId', (string) $category->id)
                    ->type('description', 'A pipe is leaking onto the sidewalk.')
                    ->type('address', 'Jl. Dago Asri No. 12')
                    ->attach('photo', $file)
                    ->waitForText('Photo must be a JPG or PNG file.')
                    ->press('Submit Report')
                    ->waitForText('Photo must be a JPG or PNG file.');
            });

            $this->assertDatabaseCount('reports', 0);
        } finally {
            @unlink($file);
        }
    }

    /**
     * Create a temporary file for the file input.
     */
    private function createFile(string $name, string $contents): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'airin-'.uniqid().'-'.$name;

        file_put_contents($path, $contents);

        return $path;
    }
}
