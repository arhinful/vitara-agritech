<?php

namespace Database\Factories;

use App\Enums\AuditLogStatus;
use App\Enums\AuditLogType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'request_id' => Str::uuid(),
            'ip_address' => fake()->ipv4(),
            'url' => fake()->url(),
            'log_type' => AuditLogType::ACTION,
            'request_payload' => [],
            'metadata' => [],
            'status' => AuditLogStatus::SUCCESS,
            'message' => fake()->sentence(),
        ];
    }
}
