<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendeeActionsTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function test_a_user_can_successfully_register_as_an_attendee()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'attendee@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => true,
        ]);

        $response->assertRedirect('/home');
        $this->assertDatabaseHas('users', ['email' => 'attendee@example.com']);
    }

    /** @test */
    public function test_a_registered_attendee_can_log_in_and_log_out()
    {
        $user = User::factory()->create(['password' => bcrypt('password')]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');
        $this->assertGuest();
    }

    /** @test */
    public function test_a_logged_in_attendee_can_book_an_available_upcoming_event()
    {
        $user = User::factory()->create();
        $event = Event::factory()->create(['capacity' => 10]);

        $this->actingAs($user)->post("/events/{$event->id}/attend");

        $this->assertDatabaseHas('event_user', [
            'user_id' => $user->id,
            'event_id' => $event->id,
        ]);
    }

    /** @test */
    public function test_after_booking_an_attendee_can_see_the_event_on_their_bookings_page()
    {
        $user = User::factory()->create();
        $event = Event::factory()->create();

        $user->attendingEvents()->attach($event->id);

        $response = $this->actingAs($user)->get('/my-bookings');

        $response->assertStatus(200);
        $response->assertSee($event->title);
    }

    /** @test */
    public function test_an_attendee_cannot_book_the_same_event_more_than_once()
    {
        $user = User::factory()->create();
        $event = Event::factory()->create();

        $user->attendingEvents()->attach($event->id);

        $response = $this->actingAs($user)->post("/events/{$event->id}/attend");

        $response->assertSessionHas('error');
        $this->assertCount(1, $user->fresh()->attendingEvents);
    }

    /** @test */
    public function test_an_attendee_cannot_book_a_full_event()
    {
        $event = Event::factory()->create(['capacity' => 1]);
        $existing = User::factory()->create();
        $event->attendingEvents()->attach($existing->id);

        $newUser = User::factory()->create();

        $response = $this->actingAs($newUser)->post("/events/{$event->id}/attend");

        $response->assertSessionHas('error');
        $this->assertFalse($newUser->fresh()->attendingEvents->contains($event));
    }

    /** @test */
    public function test_an_attendee_cannot_see_edit_or_delete_buttons_on_any_event_page()
    {
        $user = User::factory()->create();
        $event = Event::factory()->create();

        $response = $this->actingAs($user)->get("/events/{$event->id}");

        $response->assertStatus(200);
        $response->assertDontSee('Edit');
        $response->assertDontSee('Delete');
    }
}
