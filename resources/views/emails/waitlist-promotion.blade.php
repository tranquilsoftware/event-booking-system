@component('mail::message')
# Waitlist no more! Congratulations {{ $user->name }}!

You've been promoted from the waitlist for **{{ $event->name }}**!

A spot has opened up and you're now confirmed to attend.

## Event Details:
- **Date:** {{ $event->event_date->format('l, F j, Y \a\t g:i A') }}
- **Location:** {{ $event->location }}

@component('mail::button', ['url' => route('events.show', $event)])
View Event Details
@endcomponent

We look forward to seeing you there!

Thanks,<br>
{{ config('app.name') }}
@endcomponent