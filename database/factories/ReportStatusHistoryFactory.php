<?php

namespace Database\Factories;

use App\Models\Report;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\ReportStatusHistory>
 */
class ReportStatusHistoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'report_id' => Report::factory(),
            'from_status' => null,
            'to_status' => 'pending',
            'notes' => 'Laporan dibuat.',
        ];
    }
}
