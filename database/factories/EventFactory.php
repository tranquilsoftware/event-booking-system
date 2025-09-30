<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->sentence(3),
            'description' => $this->faker->paragraph(),
            'event_date' => Carbon::now()->addDays(rand(1, 30)),
            'location' => $this->faker->city(),
            'max_attendees' => $this->faker->numberBetween(5, 200),
            'created_by' => User::factory(), // links event creator to a real user
        ];
    }
}