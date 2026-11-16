<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_redirects_to_the_create_report_page(): void
    {
        $response = $this->get(route('home'));

        $response->assertRedirect(route('reports.create'));
    }
}
