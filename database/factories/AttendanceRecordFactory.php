<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AttendanceRecord>
 */
class AttendanceRecordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $date = fake()->dateTimeBetween('-1 month', '-1 day')->format('Y-m-d');

        return [
            'user_id'   => User::factory(),
            'date_in'   => $date,
            'date_out'  => $date,
            'clock_in'  => '09:00:00',
            'clock_out' => '18:00:00',
            'comment'   => fake()->optional(0.3)->realText(20),
        ];
    }
}