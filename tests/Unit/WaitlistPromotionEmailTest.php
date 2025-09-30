<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use App\Mail\WaitlistPromotionMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WaitlistPromotionEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_sent_when_user_promoted_from_waitlist()
    {
        Mail::fake();

        // Create event with capacity of 2
        $event = Event::factory()->create(['max_attendees' => 2]);

        // Fill event with 2 users
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $event->attendees()->attach($user1->id);
        $event->attendees()->attach($user2->id);

        // Add user to waitlist
        $waitlistUser = User::factory()->create();
        $event->waitlist()->attach($waitlistUser->id, ['position' => 1]);

        // Verify event is full and user is on waitlist
        $this->assertTrue($event->isFull());
        $this->assertTrue($event->isWaitlistedBy($waitlistUser));

        // User1 leaves, triggering promotion
        $this->actingAs($user1);
        $response = $this->post(route('events.leave', $event));

        // Assert email was sent
        Mail::assertSent(WaitlistPromotionMail::class, function ($mail) use ($waitlistUser, $event) {
            return $mail->hasTo($waitlistUser->email) &&
                   $mail->user->id === $waitlistUser->id &&
                   $mail->event->id === $event->id;
        });

        // Verify user was promoted
        $event = $event->fresh();
        $this->assertTrue($event->isAttendedBy($waitlistUser));
        $this->assertFalse($event->isWaitlistedBy($waitlistUser));
    }

    public function test_email_contains_correct_event_details()
    {
        // Create mailable instance
        $user = User::factory()->create(['name' => 'John Doe', 'email' => 'john@example.com']);
        $event = Event::factory()->create([
            'name' => 'Test Event',
            'location' => 'Test Location',
        ]);

        $mailable = new WaitlistPromotionMail($user, $event);

        // Assert mailable has correct recipient
        $mailable->assertTo($user->email);

        // Assert mailable has correct subject
        $mailable->assertHasSubject('Great News! You\'ve been promoted from the waitlist');

        // Assert email contains user name and event details
        $mailable->assertSeeInHtml('John Doe');
        $mailable->assertSeeInHtml('Test Event');
        $mailable->assertSeeInHtml('Test Location');
        $mailable->assertSeeInHtml('You\'ve been promoted from the waitlist');
    }

    public function test_no_email_sent_if_no_one_on_waitlist()
    {
        Mail::fake();

        // Create event with capacity
        $event = Event::factory()->create(['max_attendees' => 2]);

        // Add one user
        $user1 = User::factory()->create();
        $event->attendees()->attach($user1->id);

        // User leaves (no one on waitlist)
        $this->actingAs($user1);
        $response = $this->post(route('events.leave', $event));

        // Assert no email was sent
        Mail::assertNotSent(WaitlistPromotionMail::class);
    }

    public function test_correct_user_promoted_when_multiple_on_waitlist()
    {
        Mail::fake();

        // Create event with capacity of 1
        $event = Event::factory()->create(['max_attendees' => 1]);

        // Fill event
        $user1 = User::factory()->create();
        $event->attendees()->attach($user1->id);

        // Add 3 users to waitlist (in order)
        $waitlistUser1 = User::factory()->create();
        $waitlistUser2 = User::factory()->create();
        $waitlistUser3 = User::factory()->create();
        
        $event->waitlist()->attach($waitlistUser1->id, ['position' => 1]);
        sleep(1); // Ensure different timestamps
        $event->waitlist()->attach($waitlistUser2->id, ['position' => 2]);
        sleep(1);
        $event->waitlist()->attach($waitlistUser3->id, ['position' => 3]);

        // User1 leaves
        $this->actingAs($user1);
        $this->post(route('events.leave', $event));

        // Assert email sent to FIRST waitlist user only
        Mail::assertSent(WaitlistPromotionMail::class, function ($mail) use ($waitlistUser1) {
            return $mail->hasTo($waitlistUser1->email);
        });

        // Assert only 1 email sent
        Mail::assertSentTimes(WaitlistPromotionMail::class, 1);

        // Verify first user promoted, others still on waitlist
        $event = $event->fresh();
        $this->assertTrue($event->isAttendedBy($waitlistUser1));
        $this->assertTrue($event->isWaitlistedBy($waitlistUser2));
        $this->assertTrue($event->isWaitlistedBy($waitlistUser3));
    }

    public function test_email_sent_via_controller_leave_method()
    {
        Mail::fake();

        $event = Event::factory()->create(['max_attendees' => 1]);
        
        $attendee = User::factory()->create();
        $event->attendees()->attach($attendee->id);
        
        $waitlistUser = User::factory()->create();
        $event->waitlist()->attach($waitlistUser->id, ['position' => 1]);

        // Use controller method to leave
        $this->actingAs($attendee);
        $response = $this->post(route('events.leave', $event));

        $response->assertSessionHas('success');
        
        Mail::assertSent(WaitlistPromotionMail::class);
    }
}