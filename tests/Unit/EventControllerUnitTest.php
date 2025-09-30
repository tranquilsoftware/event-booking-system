<?php

namespace Tests\Unit;

use App\Http\Controllers\EventController;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;
use Mockery;
use Carbon\Carbon;

class EventControllerUnitTest extends TestCase
{
    use RefreshDatabase;

    protected $controller;
    protected $user;
    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->controller = new EventController();
        $this->user = User::factory()->create();
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_index_returns_paginated_events_with_relationships()
    {
        // Create test events
        Event::factory()->count(15)->create();
        
        $this->actingAs($this->user);
        
        $response = $this->controller->index();
        
        $this->assertEquals('events.index', $response->getName());
        $this->assertArrayHasKey('events', $response->getData());
        
        $events = $response->getData()['events'];
        $this->assertEquals(10, $events->perPage());
    }

    public function test_create_redirects_non_admin_with_error()
    {
        $this->actingAs($this->user);
        
        $response = $this->controller->create();
        
        $this->assertEquals(302, $response->getStatusCode());
    }

    public function test_create_returns_view_for_admin()
    {
        $this->actingAs($this->admin);
        
        // Mock the authorize method to prevent policy issues in unit test
        $controller = Mockery::mock(EventController::class)->makePartial();
        $controller->shouldReceive('authorize')->once();
        
        $response = $controller->create();
        
        $this->assertEquals('events.create', $response->getName());
    }

    public function test_store_creates_event_with_valid_data()
    {
        $this->actingAs($this->admin);
        
        $request = Request::create('/events', 'POST', [
            'name' => 'Test Event',
            'description' => 'Test Description',
            'event_date' => Carbon::now()->addDays(7)->format('Y-m-d H:i:s'),
            'location' => 'Test Location',
            'max_attendees' => 50,
        ]);
        
        // Mock the controller to skip authorization
        $controller = Mockery::mock(EventController::class)->makePartial();
        $controller->shouldReceive('authorize')->once();
        
        $response = $controller->store($request);
        
        $this->assertEquals(302, $response->getStatusCode());
        $this->assertDatabaseHas('events', [
            'name' => 'Test Event',
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_show_loads_event_with_relationships()
    {
        $event = Event::factory()->create();
        
        $this->actingAs($this->user);
        
        $response = $this->controller->show($event);
        
        $this->assertEquals('events.show', $response->getName());
        $this->assertArrayHasKey('event', $response->getData());
        
        $eventData = $response->getData()['event'];
        $this->assertEquals($event->id, $eventData->id);
    }

    public function test_edit_denies_access_to_non_creator()
    {
        $otherUser = User::factory()->create();
        $event = Event::factory()->create(['created_by' => $otherUser->id]);
        
        $this->actingAs($this->user);
        
        $response = $this->controller->edit($event);
        
        $this->assertEquals(302, $response->getStatusCode());
    }

    public function test_edit_allows_access_to_creator()
    {
        $event = Event::factory()->create(['created_by' => $this->user->id]);
        
        $this->actingAs($this->user);
        
        // Mock authorization
        $controller = Mockery::mock(EventController::class)->makePartial();
        $controller->shouldReceive('authorize')->once();
        
        $response = $controller->edit($event);
        
        $this->assertEquals('events.edit', $response->getName());
    }

    public function test_update_denies_access_to_non_creator()
    {
        $otherUser = User::factory()->create();
        $event = Event::factory()->create(['created_by' => $otherUser->id]);
        
        $this->actingAs($this->user);
        
        $request = Request::create('/events/' . $event->id, 'PUT', [
            'name' => 'Updated Event',
            'event_date' => Carbon::now()->addDays(5)->format('Y-m-d H:i:s'),
            'max_attendees' => 30,
        ]);
        
        $response = $this->controller->update($request, $event);
        
        $this->assertEquals(302, $response->getStatusCode());
    }

    public function test_update_allows_creator_to_modify_event()
    {
        $event = Event::factory()->create(['created_by' => $this->user->id]);
        
        $this->actingAs($this->user);
        
        $request = Request::create('/events/' . $event->id, 'PUT', [
            'name' => 'Updated Event',
            'description' => 'Updated Description',
            'event_date' => Carbon::now()->addDays(5)->format('Y-m-d H:i:s'),
            'location' => 'Updated Location',
            'max_attendees' => 30,
        ]);
        
        // Mock authorization
        $controller = Mockery::mock(EventController::class)->makePartial();
        $controller->shouldReceive('authorize')->once();
        
        $response = $controller->update($request, $event);
        
        $this->assertEquals(302, $response->getStatusCode());
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'name' => 'Updated Event',
        ]);
    }

    public function test_destroy_denies_access_to_non_creator()
    {
        $otherUser = User::factory()->create();
        $event = Event::factory()->create(['created_by' => $otherUser->id]);
        
        $this->actingAs($this->user);
        
        $response = $this->controller->destroy($event);
        
        $this->assertEquals(302, $response->getStatusCode());
    }

    public function test_destroy_prevents_deletion_with_active_bookings()
    {
        $event = Event::factory()->create(['created_by' => $this->user->id]);
        $attendee = User::factory()->create();
        $event->attendees()->attach($attendee->id);
        
        $this->actingAs($this->user);
        
        $response = $this->controller->destroy($event);
        
        $this->assertEquals(302, $response->getStatusCode());
        $this->assertDatabaseHas('events', ['id' => $event->id]);
    }

    public function test_destroy_allows_deletion_without_bookings()
    {
        $event = Event::factory()->create(['created_by' => $this->user->id]);
        
        $this->actingAs($this->user);
        
        // Mock authorization
        $controller = Mockery::mock(EventController::class)->makePartial();
        $controller->shouldReceive('authorize')->once();
        
        $response = $controller->destroy($event);
        
        $this->assertEquals(302, $response->getStatusCode());
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    // ===== UPDATED ATTEND TESTS WITH WAITLIST =====

    public function test_attend_prevents_duplicate_attendance()
    {
        $event = Event::factory()->create(['max_attendees' => 10]);
        $event->attendees()->attach($this->user->id);
        
        $this->actingAs($this->user);
        
        $response = $this->controller->attend($event);
        
        $this->assertEquals(302, $response->getStatusCode());
    }

    public function test_attend_adds_to_waitlist_when_event_is_full()
    {
        $event = Event::factory()->create(['max_attendees' => 2]);
        
        // Fill the event
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $event->attendees()->attach($user1->id);
        $event->attendees()->attach($user2->id);
        
        $this->actingAs($this->user);
        
        $response = $this->controller->attend($event);
        
        $this->assertEquals(302, $response->getStatusCode());
        
        // Check user is on waitlist
        $this->assertTrue($event->fresh()->waitlist->contains($this->user));
        $this->assertFalse($event->fresh()->attendees->contains($this->user));
    }

    public function test_attend_prevents_duplicate_waitlist_entry()
    {
        $event = Event::factory()->create(['max_attendees' => 1]);
        
        // Fill event
        $user1 = User::factory()->create();
        $event->attendees()->attach($user1->id);
        
        // Add user to waitlist
        $event->waitlist()->attach($this->user->id, ['position' => 1]);
        
        $this->actingAs($this->user);
        
        $response = $this->controller->attend($event);
        
        $this->assertEquals(302, $response->getStatusCode());
        
        // Check user is still only on waitlist once
        $this->assertEquals(1, $event->fresh()->waitlist()->where('user_id', $this->user->id)->count());
    }

    public function test_attend_successfully_adds_user_to_event()
    {
        $event = Event::factory()->create(['max_attendees' => 10]);
        
        $this->actingAs($this->user);
        
        $response = $this->controller->attend($event);
        
        $this->assertEquals(302, $response->getStatusCode());
        $this->assertTrue($event->fresh()->attendees->contains($this->user));
    }

    // ===== UPDATED LEAVE TESTS WITH WAITLIST =====

    public function test_leave_prevents_leaving_non_attended_event()
    {
        $event = Event::factory()->create();
        
        $this->actingAs($this->user);
        
        $response = $this->controller->leave($event);
        
        $this->assertEquals(302, $response->getStatusCode());
    }

    public function test_leave_successfully_removes_user_from_event()
    {
        $event = Event::factory()->create();
        $event->attendees()->attach($this->user->id);
        
        $this->actingAs($this->user);
        
        $response = $this->controller->leave($event);
        
        $this->assertEquals(302, $response->getStatusCode());
        $this->assertFalse($event->fresh()->attendees->contains($this->user));
    }

    public function test_leave_removes_user_from_waitlist()
    {
        $event = Event::factory()->create(['max_attendees' => 1]);
        
        // Fill event
        $user1 = User::factory()->create();
        $event->attendees()->attach($user1->id);
        
        // Add user to waitlist
        $event->waitlist()->attach($this->user->id, ['position' => 1]);
        
        $this->actingAs($this->user);
        
        $response = $this->controller->leave($event);
        
        $this->assertEquals(302, $response->getStatusCode());
        $this->assertFalse($event->fresh()->waitlist->contains($this->user));
    }

    public function test_leave_promotes_next_user_from_waitlist()
    {
        $event = Event::factory()->create(['max_attendees' => 2]);
        
        // Fill event
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $event->attendees()->attach($user1->id);
        $event->attendees()->attach($user2->id);
        
        // Add users to waitlist
        $waitlistUser1 = User::factory()->create();
        $waitlistUser2 = User::factory()->create();
        $event->waitlist()->attach($waitlistUser1->id, ['position' => 1]);
        $event->waitlist()->attach($waitlistUser2->id, ['position' => 2]);
        
        $this->actingAs($user1);
        
        // User1 leaves
        $response = $this->controller->leave($event);
        
        $this->assertEquals(302, $response->getStatusCode());
        
        // Check user1 is removed
        $this->assertFalse($event->fresh()->attendees->contains($user1));
        
        // Check waitlistUser1 is promoted to attendee
        $this->assertTrue($event->fresh()->attendees->contains($waitlistUser1));
        $this->assertFalse($event->fresh()->waitlist->contains($waitlistUser1));
        
        // Check waitlistUser2 is still on waitlist
        $this->assertTrue($event->fresh()->waitlist->contains($waitlistUser2));
    }

    // ===== NEW WAITLIST-SPECIFIC TESTS =====

    public function test_waitlist_position_is_tracked_correctly()
    {
        $event = Event::factory()->create(['max_attendees' => 1]);
        
        // Fill event
        $user1 = User::factory()->create();
        $event->attendees()->attach($user1->id);
        
        // Add users to waitlist
        $waitlistUser1 = User::factory()->create();
        $waitlistUser2 = User::factory()->create();
        
        $this->actingAs($waitlistUser1);
        $this->controller->attend($event);
        
        $this->actingAs($waitlistUser2);
        $this->controller->attend($event);
        
        // Check positions
        $event = $event->fresh();
        $position1 = $event->waitlist()->where('user_id', $waitlistUser1->id)->first()->pivot->position;
        $position2 = $event->waitlist()->where('user_id', $waitlistUser2->id)->first()->pivot->position;
        
        $this->assertEquals(1, $position1);
        $this->assertEquals(2, $position2);
    }

    public function test_fetch_bookings_returns_user_events_and_waitlisted_events()
    {
        $this->actingAs($this->user);
        
        // Create events the user is attending
        $event1 = Event::factory()->create();
        $event2 = Event::factory()->create();
        $event1->attendees()->attach($this->user->id);
        $event2->attendees()->attach($this->user->id);
        
        // Create event user is waitlisted for
        $event3 = Event::factory()->create(['max_attendees' => 1]);
        $otherUser = User::factory()->create();
        $event3->attendees()->attach($otherUser->id);
        $event3->waitlist()->attach($this->user->id, ['position' => 1]);
        
        // Create event user is not attending
        $event4 = Event::factory()->create();
        
        $response = $this->controller->fetchBookings();
        
        $this->assertEquals('events.my-bookings', $response->getName());
        $this->assertArrayHasKey('attendingEvents', $response->getData());
        $this->assertArrayHasKey('waitlistedEvents', $response->getData());
        
        $attendingEvents = $response->getData()['attendingEvents'];
        $waitlistedEvents = $response->getData()['waitlistedEvents'];
        
        $this->assertCount(2, $attendingEvents);
        $this->assertCount(1, $waitlistedEvents);
    }

    public function test_show_waitlist_denies_access_to_non_creator()
    {
        $otherUser = User::factory()->create(['is_admin' => true]);
        $event = Event::factory()->create(['created_by' => $otherUser->id]);
        
        $this->actingAs($this->user);
        
        $response = $this->controller->showWaitlist($event);
        
        $this->assertEquals(302, $response->getStatusCode());
    }

    public function test_show_waitlist_allows_access_to_creator()
    {
        $event = Event::factory()->create(['created_by' => $this->admin->id]);
        
        // Add users to waitlist
        $waitlistUser1 = User::factory()->create();
        $waitlistUser2 = User::factory()->create();
        $event->waitlist()->attach($waitlistUser1->id, ['position' => 1]);
        $event->waitlist()->attach($waitlistUser2->id, ['position' => 2]);
        
        $this->actingAs($this->admin);
        
        $response = $this->controller->showWaitlist($event);
        
        $this->assertEquals('events.waitlist', $response->getName());
        $this->assertArrayHasKey('event', $response->getData());
        
        $eventData = $response->getData()['event'];
        $this->assertCount(2, $eventData->waitlist);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}