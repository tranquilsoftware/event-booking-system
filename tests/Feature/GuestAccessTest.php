<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestAccessTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function test_a_guest_can_view_the_paginated_list_of_upcoming_events()
    {
        Event::factory()->count(15)->create();

        $response = $this->get('/events');

        $response->assertStatus(200);
        $response->assertViewIs('events.index');
        $response->assertViewHas('events');
        $this->assertCount(10, $response->viewData('events'));
    }

    /** @test */
    public function test_a_guest_can_view_a_specific_event_details_page()
    {
        $event = Event::factory()->create();

        $response = $this->get("/events/{$event->id}");

        $response->assertStatus(200);
        $response->assertViewIs('events.show');
        $response->assertViewHas('event');
    }

    /** @test */
    public function test_a_guest_is_redirected_when_accessing_protected_routes()
    {
        $response = $this->get('/events/create');
        $response->assertRedirect('/login');
    }

    /** @test */
    public function test_a_guest_cannot_see_action_buttons_on_event_details_page()
    {
        $event = Event::factory()->create();

        $response = $this->get("/events/{$event->id}");

        $response->assertStatus(200);
        $response->assertDontSee('Edit');
        $response->assertDontSee('Delete');
        $response->assertDontSee('Book Now');
    }
}
