@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4>{{ $event->name }}</h4>

                    <!-- javascript back, as this show view can be accessed from /events and /my-bookings  -->
                    <a href="javascript:history.back()" class="btn btn-secondary">
                        Back
                    </a>
                </div>

                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <div class="mb-4">
                        <h5>Event Details</h5>
                        <p><strong>Description:</strong> {{ $event->description ?: 'No description provided.' }}</p>
                        <p><strong>Date & Time:</strong> {{ $event->event_date->format('F j, Y \a\t g:i A') }}</p>
                        <p><strong>Location:</strong> {{ $event->location ?: 'Location TBD' }}</p>
                        <p><strong>Created by:</strong> {{ $event->creator->name }}</p>
                        <p><strong>Available Spots:</strong> {{ $event->availableSpots() }} / {{ $event->max_attendees }}</p>
                    </div>

                    <div class="mb-4">
                        
                    @if($event->isAttendedBy(auth()->user()))
                        {{-- User is already attending --}}
                        <form action="{{ route('events.leave', $event) }}" method="POST" class="d-inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-warning">Leave Event</button>
                        </form>
                    @elseif($event->isWaitlistedBy(auth()->user()))
                        {{-- User is on waitlist --}}
                        <form action="{{ route('events.leave', $event) }}" method="POST" class="d-inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-warning">
                                On Waitlist (Position: {{ $event->getWaitlistPosition(auth()->user()) }}) - Click to Leave
                            </button>
                        </form>
                    @elseif($event->isFull())
                        {{-- Event is full, can join waitlist --}}
                        <form action="{{ route('events.attend', $event) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-secondary">Join Waitlist (Event Full)</button>
                        </form>
                    @else
                        {{-- Event has space, can attend --}}
                        <form action="{{ route('events.attend', $event) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success">Attend Event</button>
                        </form>
                    @endif
                                        
                        @can('update', $event)
                            <a href="{{ route('events.edit', $event) }}" class="btn btn-warning justify-center">Edit Event</a>
                        @endcan
                    </div>
                    @auth
                            @if($event->isAttendedBy(auth()->user()))
                                <span class="badge bg-success">You're Attending</span>
                            @elseif($event->isWaitlistedBy(auth()->user()))
                                <span class="badge bg-warning">Waitlisted (Position: {{ $event->getWaitlistPosition(auth()->user()) }})</span>
                            @endif
                        @endauth
                    <div class="mb-4">

                    {{-- Existing attendee list --}}
                    @if($event->attendees->count() > 0)
                        <h3>Attendees:</h3>
                        <ul>


                            <ul class="list-group">
                            @foreach($event->attendees as $attendee)
                                        <li class="list-group-item">{{ $attendee->name }}</li>
                            @endforeach
                            </ul>
                            @else
                                <p class="text-muted">No attendees yet.</p>
                            @endif
                        </ul>


                    {{-- Show waitlist if admin/creator --}}
                    @auth
                        @if(auth()->id() === $event->created_by)
                            @if($event->waitlist->count() > 0)
                                <h3>Waitlist:</h3>
                                <ul>
                                    @foreach($event->waitlist as $waitlisted)
                                        <li>
                                            {{ $waitlisted->name }} 
                                            (Position: {{ $waitlisted->pivot->position }})
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p>No one on the waitlist.</p>
                            @endif
                        @endif
                    @endauth


                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection