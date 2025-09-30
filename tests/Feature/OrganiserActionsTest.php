<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganiserActionsTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function test_an_organiser_can_log_in_and_view_their_specific_dashboard()
    {
        $organiser = User::factory()->create(['role' => 'organiser', 'password' => bcrypt('password')]);

        $this->post('/login', ['email' => $organiser->email, 'password' => 'password']);
        $response = $this->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('My Events');
    }

    /** @test */
    public function test_an_organiser_can_successfully_create_an_event_with_valid_data()
    {
        $organiser = User::factory()->create(['role' => 'organiser']);

        $response = $this->actingAs($organiser)->post('/events', [
            'title' => 'New Event',
            'description' => 'Event description',
            'date' => now()->addDays(10)->toDateString(),
            'capacity' => 50,
        ]);

        $response->assertRedirect('/events');
        $this->assertDatabaseHas('events', ['title' => 'New Event']);
    }

    /** @test */
    public function test_an_organiser_receives_validation_errors_for_invalid_event_data()
    {
        $organiser = User::factory()->create(['role' => 'organiser']);

        $response = $this->actingAs($organiser)->post('/events', [
            'title' => '',
            'description' => '',
            'date' => 'not-a-date',
            'capacity' => -1,
        ]);

        $response->assertSessionHasErrors(['title', 'description', 'date', 'capacity']);
    }

    /** @test */
    public function test_an_organiser_can_successfully_update_an_event_they_own()
    {
        $organiser = User::factory()->create(['role' => 'organiser']);
        $event = Event::factory()->create(['creator_id' => $organiser->id]);

        $response = $this->actingAs($organiser)->put("/events/{$event->id}", [
            'title' => 'Updated Event',
            'description' => $event->description,
            'date' => $event->date->toDateString(),
            'capacity' => $event->capacity,
        ]);

        $response->assertRedirect("/events/{$event->id}");
        $this->assertDatabaseHas('events', ['id' => $event->id, 'title' => 'Updated Event']);
    }

    /** @test */
    public function test_an_organiser_cannot_update_an_event_created_by_another_organiser()
    {
        $organiser = User::factory()->create(['role' => 'organiser']);
        $otherEvent = Event::factory()->create();

        $response = $this->actingAs($organiser)->put("/events/{$otherEvent->id}", [
            'title' => 'Hack Update',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('events', ['id' => $otherEvent->id, 'title' => 'Hack Update']);
    }

    /** @test */
    public function test_an_organiser_can_delete_an_event_they_own_that_has_no_bookings()
    {
        $organiser = User::factory()->create(['role' => 'organiser']);
        $event = Event::factory()->create(['creator_id' => $organiser->id]);

        $response = $this->actingAs($organiser)->delete("/events/{$event->id}");

        $response->assertRedirect('/events');
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    /** @test */
    public function test_an_organiser_cannot_delete_an_event_that_has_active_bookings()
    {
        $organiser = User::factory()->create(['role' => 'organiser']);
        $event = Event::factory()->create(['creator_id' => $organiser->id]);

        $attendee = User::factory()->create();
        $event->attendingEvents()->attach($attendee->id);

        $response = $this->actingAs($organiser)->delete("/events/{$event->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('events', ['id' => $event->id]);
    }
}
