<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth; # native auth lib
use App\Models\Event; # import our event model

/**
 * This is the main CRUD controller for the events!
 * @see web.php
 */
class EventController extends Controller
{

    # requires authentication
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display a listing of the resource.
     * @return main events view, with the returned events populated in the web page
     */
    public function index()
    {
        $events = Event::with('creator', 'attendees', 'waitlist')
            ->paginate(10); # show only ten attendees at a time per page.
        
        # return view with events table
        return view('events.index', compact('events'));
    }

    /**
     * Show the form for creating a new resource.
     * @return go back, and show error message saying they are not an organiser (to create an event)
     */
    public function create()
    {
        $user = Auth::user();
        if (!$user->isAdmin()) {
            return back()->with('error', 'create - you are not an organiser/admin.');
        }

        # use native auth scaffolding
        $this->authorize('create', Event::class);

        # return view with events.create ui form
        return view('events.create');
    }   

    /**
     * Store a newly created resource in storage.
     * @return create a new event with validated params, and redirect back to main events page (index), with the new event populated in
     */
    public function store(Request $request)
    {
        # requires auth to access create route
        $this->authorize('create', Event::class);
        
        # validate attributes before making new Event object
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'event_date' => 'required|date|after:now',
            'location' => 'nullable|string|max:255',
            'max_attendees' => 'required|integer|min:1',
        ]);

        # Check if validation failed (though validate() usually throws exception automatically)
        # rubric: 11 & rubric 12
        if (!$validated) {
            return back()->with('error', 'Invalid event parameters.');
        }

        # create new event with the necessery attributes
        Event::create([
            'name' => $request->name,
            'description' => $request->description,
            'event_date' => $request->event_date,
            'location' => $request->location,
            'max_attendees' => $request->max_attendees,
            'created_by' => Auth::id(),
        ]);

        # redirect user to the main events ui, with the notification that the event was made successfully.
        return redirect()->route('events.index')
            ->with('success', 'Event created successfully!');
    }

    /**
     * Display the specified resource.
     * @return the event information
     */
    public function show(Event $event)
    {
        #show the attendees of event
        $event->load('creator', 'attendees', 'waitlist');
        return view('events.show', compact('event'));
    }

    /**
     * Show the form for editing the specified resource.
     * @return newly edited Event details (show edit event view)
     */
    public function edit(Event $event)
    {

        #first check (excel spreadsheet rubric: 13 says: CANNOT update an event created by another Organiser)
        # make sure made by SAME CREATOR before allowing edit of event model
        if (Auth::id() !== $event->created_by) {
            return back()->with('error', 'edit - you are not the creator/organiser of this event.');
        }

        #requires auth to edit event
        $this->authorize('update', $event);

        # return view of edit ui form
        return view('events.edit', compact('event'));
    }

    /**
     * Update the specified resource in storage.
     * @return update the parameterised Event and redirect back to the individual event page
     */
    public function update(Request $request, Event $event)
    {

        #first check (excel spreadsheet rubric says: CANNOT update an event created by another Organiser)
        # make sure made by SAME CREATOR before allowing edit of event model
        # rubric 13
        if (Auth::id() !== $event->created_by) {
            return back()->with('error', 'update - you are not the creator/organiser of this event.');
        }
                
        # require auth before doing any updateoperations
        $this->authorize('update', $event);
        
        # validate attributes before updating 
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'event_date' => 'required|date',
            'location' => 'nullable|string|max:255',
            'max_attendees' => 'required|integer|min:1',
        ]);

        # post update
        $event->update($request->only([
            'name', 'description', 'event_date', 'location', 'max_attendees'
        ]));

        # redirect user back to default form with updated event attributes
        return redirect()->route('events.show', $event)
            ->with('success', 'Event updated successfully!'); # notify of success
    }

    /**
     * Remove the specified resource from storage.
     * @return remove the event, after validations, then route back to main events page (index) with success msg
     */
    public function destroy(Event $event)
    {
        #first check (excel spreadsheet rubric says: CANNOT update an event created by another Organiser)
        # make sure made by SAME CREATOR before allowing edit of event model
        # rubric 13
        if (Auth::id() !== $event->created_by) {
            return back()->with('error', 'destroy - you are not the creator/organiser of this event.');
        }

        # rubric 15: CANNOT delete an event that has active bookings
        if ($event->attendees()->count() >= 1) {
            return back()->with('error', 'destroy - CANNOT delete an event that has active bookings');
        }

        # auth user before deleting.
        $this->authorize('delete', $event);
        
        # ok to delete
        $event->delete();

        # redirect user back to ui
        return redirect()->route('events.index')
            ->with('success', 'Event deleted successfully!'); # notify user of delete success
    }


    // Rubric 17 rubric 18
    /** Attend and Leave functions (triggered by user hitting ui buttons) 
    *  trigger an action to leave or attend the event. used by UI.
    *  @return attend an event, and notify user of success by a msg
    */
    public function attend(Event $event)
    {
        $user = Auth::user();
        
        # rubric 7
        # validate that they arent already in the event
        if ($event->isAttendedBy($user)) {
            return back()
                ->with('error', 'You are already attending this event.');
        }

        # Check if already on waitlist
        if ($event->isWaitlistedBy($user)) {
            return back()->with('error', 'You are already on the waitlist for this event.');
        }
        
        # if full , add user to waitlist
        if ($event->isFull()) {
            $event->addToWaitlist($user);
            return back()
                ->with('success', 'This event is full, however you are added to the wait list.');
        }

        # attend the user (by using there user object id)
        $event->attendees()->attach($user->id);
        
        # go back, notify user of successful attend
        return back()
            ->with('success', 'Successfully registered for the event!');
    }

    /**
     * Auth that they are in the event they are leaving, then detach the user from that event. (using there id)
     * @return go back, notify success msg that they have left the event.
     */
    public function leave(Event $event)
    {
        $user = Auth::user();

        # Check if attending and remove (this will auto-promote next person from waitlist)
        if ($event->isAttendedBy($user)) {
            $event->removeAttendee($user);
            return back()->with('success', 'Successfully left the event.');
        }
        
        # Check if on waitlist and remove
        if ($event->isWaitlistedBy($user)) {
            $event->waitlist()->detach($user->id);
            $event->reorderWaitlist();
            return back()->with('success', 'Successfully removed from waitlist.');
        }

        return back()->with('error', 'You are not attending or waitlisted for this event.');
    }

    // rubric 6: user can see My Bookings page
    // for view: 'my-bookings'
    /// @return view 'my-bookings' the events a user is attending.
    public function fetchBookings() {
        $user = Auth::user();

        // validate user
        if (!$user) {
            return back()->with('error', 'fetchBOokings - something went wrong');
        }

        // get all the events that a given user has attended to
        $attendingEvents = $user->events()
            ->with('creator', 'attendees')
            ->orderBy('event_date', 'asc')
            ->get();

        // get all the events user is waitlisted for
        $waitlistedEvents = $user->waitlistedEvents()
            ->with('creator', 'attendees', 'waitlist')
            ->orderBy('event_date', 'asc')
            ->get();

        return view('events.my-bookings', compact('attendingEvents', 'waitlistedEvents'));
    }

    /**
     * Show waitlist for a specific event (for organizers only)
     * @return view showing waitlist details
     */
    public function showWaitlist(Event $event)
    {
        # Only creator can view waitlist details
        if (Auth::id() !== $event->created_by) {
            return back()->with('error', 'Only the event organizer can view the waitlist.');
        }

        $event->load('waitlist', 'creator');
        
        return view('events.waitlist', compact('event'));
    }
}
