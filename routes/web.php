<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EventController;

Route::get('/', function () {
    // return view('welcome');
    return redirect()->route('events.index');
});

Auth::routes();

# CRUD routes that need middleware authentication
Route::middleware('auth')->group(function ()
{

    # Adds all the required CRUD calls
    // GET:
    // /events (default index)
    // /events/create
    // /events/{event} (shows event)
    // /events/{event}/edit (edit ADMIN page)

    // PUT:
    // /events/{event} (update ADMIN put)

    // POST:
    // /events (store new event- ADMIN only)
    Route::resource('events', EventController::class);


    // add route for ~/my-bookings
    Route::get('/my-bookings', [EventController::class, 'fetchBookings'])
        ->name('events.my-bookings');

    // add route for ~/attend
    Route::post('events/{event}/attend', [EventController::class, 'attend'])
        ->name('events.attend');
        
    // add route for /leave event
    Route::delete('events/{event}/leave', [EventController::class, 'leave'])
        ->name('events.leave');

    // route for a waitlist on a given event param
    Route::get('/events/{event}/waitlist', [EventController::class, 'showWaitlist'])
        ->name('events.waitlist');

});