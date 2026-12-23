<?php

namespace Tests\Feature\Sprint2;

use App\Models\Report;
use PhpOffice\PhpSpreadsheet\IOFactory;

class PBI46RecapExportTest extends SprintTwoFeatureTestCase
{
    public function test_admin_can_download_a_pdf_recap_for_the_active_filters(): void
    {
        $region = $this->recapRegion();
        $category = $this->recapCategory();
        Report::factory()->create([
            'region_id' => $region->id,
            'category_id' => $category->id,
            'title' => 'PDF filtered report',
        ]);
        Report::factory()->create(['title' => 'PDF excluded report']);

        $response = $this->actingAs($this->account('admin'))->get(route('admin.recap.pdf', [
            'region_id' => $region->id,
            'category_id' => $category->id,
        ]));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_pdf_handler_passes_the_filtered_records_and_summary_to_the_template(): void
    {
        $region = $this->recapRegion();
        $category = $this->recapCategory();
        Report::factory()->create([
            'region_id' => $region->id,
            'category_id' => $category->id,
            'title' => 'Included PDF record',
        ]);
        Report::factory()->create(['title' => 'Excluded PDF record']);

        $pdf = \Mockery::mock();
        $pdf->shouldReceive('loadView')->once()->with('admin.recap.pdf', \Mockery::on(
            fn (array $data): bool => $data['reports']->pluck('title')->all() === ['Included PDF record']
                && $data['summary']['total'] === 1
                && $data['filterLabels']['region'] === $region->name
                && $data['filterLabels']['category'] === $category->name,
        ))->andReturnSelf();
        $pdf->shouldReceive('setPaper')->once()->with('a4', 'landscape')->andReturnSelf();
        $pdf->shouldReceive('download')->once()->andReturn(response('PDF test response', 200, ['Content-Type' => 'application/pdf']));
        $this->app->instance('dompdf.wrapper', $pdf);

        $this->actingAs($this->account('admin'))->get(route('admin.recap.pdf', [
            'region_id' => $region->id,
            'category_id' => $category->id,
        ]))->assertOk()->assertSee('PDF test response');
    }

    public function test_admin_can_download_an_excel_recap_with_filtered_rows_and_headings(): void
    {
        $region = $this->recapRegion();
        $category = $this->recapCategory();
        Report::factory()->create([
            'region_id' => $region->id,
            'category_id' => $category->id,
            'ticket_number' => 'EXCEL-FILTERED-001',
            'title' => 'Excel filtered report',
        ]);
        Report::factory()->create(['ticket_number' => 'EXCEL-EXCLUDED-002', 'title' => 'Excel excluded report']);

        $response = $this->actingAs($this->account('admin'))->get(route('admin.recap.excel', [
            'region_id' => $region->id,
            'category_id' => $category->id,
        ]));
        $response->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $temporaryFile = tempnam(sys_get_temp_dir(), 'airin-recap-');
        try {
            file_put_contents($temporaryFile, $response->streamedContent());
            $sheet = IOFactory::load($temporaryFile)->getActiveSheet()->toArray();
        } finally {
            @unlink($temporaryFile);
        }

        $rows = array_map(static fn (array $row): string => implode('|', array_map('strval', $row)), $sheet);
        $workbookText = implode("\n", $rows);
        $this->assertStringContainsString('AirIN Periodic Report Recap', $workbookText);
        $this->assertStringContainsString($region->name, $workbookText);
        $this->assertStringContainsString($category->name, $workbookText);
        $this->assertStringContainsString('Ticket|Title|Reported at|Region|Category|Address|Status', $workbookText);
        $this->assertStringContainsString('EXCEL-FILTERED-001', $workbookText);
        $this->assertStringNotContainsString('EXCEL-EXCLUDED-002', $workbookText);
    }

    public function test_non_admin_users_cannot_download_either_recap_export(): void
    {
        $resident = $this->account('resident');

        $this->actingAs($resident)->get(route('admin.recap.pdf'))->assertForbidden();
        $this->get(route('admin.recap.excel'))->assertForbidden();
    }
}
