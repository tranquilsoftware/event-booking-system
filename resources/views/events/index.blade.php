@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    
                    <h4>Events</h4>

                    @if(auth()->user()->isAdmin())
                        <div class="admin-controls">
                            <span class="badge bg-danger me-2">Admin Mode</span>
                            <a href="{{ route('events.create') }}" class="btn btn-success">
                                <i class="fas fa-plus"></i> Create New Event
                            </a>
                        </div>
                    @endif

                </div>

                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <div class="row">
                        @forelse($events as $event)
                            <div class="col-md-6 mb-4">
                                <div class="card">
                                    <div class="card-body">
                                        {{-- Card header with title and buttons --}}
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <h5 class="card-title mb-0">{{ $event->name }}</h5>
                                            
                                            {{-- Action buttons in top right --}}
                                            <div class="d-flex gap-1 flex-shrink-0">
                                                <a href="{{ route('events.show', $event) }}" class="btn btn-info btn-sm">View</a>
                                                
                                                @can('update', $event)
                                                    <a href="{{ route('events.edit', $event) }}" class="btn btn-warning btn-sm">Edit</a>
                                                @endcan
                                                
                                                @can('delete', $event)
                                                    <form action="{{ route('events.destroy', $event) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger btn-sm" 
                                                                onclick="return confirm('Are you sure?')">Delete</button>
                                                    </form>
                                                @endcan
                                            </div>
                                        </div>
                                        
                                        {{-- Card content --}}
                                        <p class="card-text">{{ Str::limit($event->description, 100) }}</p>
                                        <p class="text-muted">
                                            <strong>Date:</strong> {{ $event->event_date->format('M d, Y H:i') }}<br>
                                            <strong>Location:</strong> {{ $event->location }}<br>
                                            <strong>Attendees:</strong> {{ $event->attendees->count() }}/{{ $event->max_attendees }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <p class="text-center">No events found.</p>
                            </div>
                        @endforelse
                    </div>
                    
                    {{ $events->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection