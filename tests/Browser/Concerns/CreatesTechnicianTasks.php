<?php

namespace Tests\Browser\Concerns;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Shared setup for the technician task browser tests (PBI-32 to PBI-34).
 */
trait CreatesTechnicianTasks
{
    /**
     * Create a technician with one task in progress.
     *
     * @return array{0: User, 1: Report}
     */
    protected function createTask(array $attributes = []): array
    {
        $technician = User::factory()->create(['role' => 'technician', 'name' => 'Andi']);

        $report = Report::factory()->create([
            'technician_id' => $technician->id,
            'status' => ReportStatus::InProgress,
            'priority' => 'urgent',
            ...$attributes,
        ]);

        return [$technician, $report];
    }

    /**
     * Create a small valid PNG file for the file input.
     */
    protected function createPng(string $name): string
    {
        return $this->createTempFile($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        ));
    }

    protected function createTempFile(string $name, string $contents): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'airin-'.uniqid().'-'.$name;

        file_put_contents($path, $contents);

        return $path;
    }

    /**
     * Remove proof photos stored by the browser test.
     */
    protected function deleteRepairPhotos(): void
    {
        foreach (Report::whereNotNull('repair_photo_path')->pluck('repair_photo_path') as $path) {
            Storage::disk('local')->delete($path);
        }
    }
}
