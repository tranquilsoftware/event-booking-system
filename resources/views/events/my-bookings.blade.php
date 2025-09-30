@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4>My Event Bookings</h4>
                </div>

                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <div class="row">
                        @forelse($attendingEvents as $event)
                            <div class="col-md-6 mb-4">
                                <div class="card">
                                    <div class="card-body">
                                        {{-- Card header with title and buttons --}}
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <h5 class="card-title mb-0">{{ $event->name }}</h5>
                                            
                                            {{-- Action buttons in top right --}}
                                            <div class="d-flex gap-1 flex-shrink-0">
                                                <a href="{{ route('events.show', $event) }}" class="btn btn-info btn-sm">View</a>
                                                
                                                {{-- Leave event button --}}
                                                <form action="{{ route('events.leave', $event) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-warning btn-sm" 
                                                            onclick="return confirm('Are you sure you want to leave this event?')">
                                                        Leave
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                        
                                        {{-- Card content --}}
                                        <p class="card-text">{{ Str::limit($event->description, 100) }}</p>
                                        <p class="text-muted">
                                            <strong>Date:</strong> {{ $event->event_date->format('M d, Y H:i') }}<br>
                                            <strong>Location:</strong> {{ $event->location }}<br>
                                            <strong>Attendees:</strong> {{ $event->attendees->count() }}/{{ $event->max_attendees }}<br>
                                            <strong>Organizer:</strong> {{ $event->creator->name }}
                                        </p>
                                        
                                        {{-- Booking status badge --}}
                                        <span class="badge bg-success">Attending</span>
                                        
                                        {{-- Show booking date if available --}}
                                        @if($event->pivot && $event->pivot->created_at)
                                            <small class="text-muted d-block mt-2">
                                                Booked on: {{ $event->pivot->created_at->format('M d, Y') }}
                                            </small>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <div class="text-center py-5">
                                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No bookings found</h5>
                                    <p class="text-muted">You haven't booked any events yet.</p>
                                    <a href="{{ route('events.index') }}" class="btn btn-primary">
                                        Browse Events
                                    </a>
                                </div>
                            </div>
                        @endforelse

                        {{-- Waitlisted Events Section --}}
    <h3 class="mt-5 mb-3">Your Waitlisted Events</h3>
    <div class="row">
        @forelse($waitlistedEvents as $event)
            <div class="col-md-6 mb-4">
                <div class="card border-warning">
                    <div class="card-body">
                        {{-- Card header with title and buttons --}}
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h5 class="card-title mb-0">{{ $event->name }}</h5>
                            
                            {{-- Action buttons in top right --}}
                            <div class="d-flex gap-1 flex-shrink-0">
                                <a href="{{ route('events.show', $event) }}" class="btn btn-info btn-sm">View</a>
                                
                                {{-- Leave waitlist button --}}
                                <form action="{{ route('events.leave', $event) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-warning btn-sm" 
                                            onclick="return confirm('Are you sure you want to leave the waitlist?')">
                                        Leave Waitlist
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        {{-- Card content --}}
                        <p class="card-text">{{ Str::limit($event->description, 100) }}</p>
                        <p class="text-muted">
                            <strong>Date:</strong> {{ $event->event_date->format('M d, Y H:i') }}<br>
                            <strong>Location:</strong> {{ $event->location }}<br>
                            <strong>Attendees:</strong> {{ $event->attendees->count() }}/{{ $event->max_attendees }} (Full)<br>
                            <strong>Organizer:</strong> {{ $event->creator->name }}<br>
                            <strong>Waitlist:</strong> {{ $event->waitlist->count() }} people waiting
                        </p>
                        
                        {{-- Waitlist status badges --}}
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-warning text-dark">
                                <i class="fas fa-clock"></i> Waitlist Position: #{{ $event->pivot->position }}
                            </span>
                        </div>
                        
                        {{-- Show waitlist join date --}}
                        @if($event->pivot && $event->pivot->created_at)
                            <small class="text-muted d-block mt-2">
                                Joined waitlist on: {{ $event->pivot->created_at->format('M d, Y') }}
                            </small>
                        @endif
                        
                        {{-- Info message --}}
                        <div class="alert alert-info mt-3 mb-0">
                            <small>
                                <i class="fas fa-info-circle"></i> 
                                You'll be automatically promoted when a spot opens up.
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="text-center py-5">
                    <i class="fas fa-hourglass-half fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No waitlisted events</h5>
                    <p class="text-muted">You're not on any waitlists at the moment.</p>
                </div>
            </div>
        @endforelse
    </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection