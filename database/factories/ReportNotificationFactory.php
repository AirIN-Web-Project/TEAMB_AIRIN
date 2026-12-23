<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\ReportNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportNotification>
 */
class ReportNotificationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => 'resident']),
            'report_id' => Report::factory(),
            'title' => 'Accepted',
            'message' => 'Your report status changed.',
            'read_at' => null,
        ];
    }
}
