<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    /**
     * get the events that the user is attending
     * @return BelongsToMany relations. of the Event models we have!
     */
    public function events()
    {
        // User has 1:M relationship to Event.
        //  bc: User can be attending 1, 2, ..., n amount of events.
        return $this->belongsToMany(Event::class)
            ->withTimestamps(); # attached created_at & updated_at timestamps
    }

    /**
     * get the events created by the organiser
     * @return hasMany of Events
     */
    public function createdEvents()
    {
        # A user (1) can create many events (Many) -- (1:M)
        return $this->hasMany(Event::class, 'created_by');
    }

    /**
     * @return bool True if the user is admin/organiser (is_admin in User's object attributes/). else False.
     */
    public function isAdmin()
    {
        # simple helper bool func to retrieve is_admin value on a user.
        return $this->is_admin;
    }

    /**
     * Events the user is waitlisted for
     */
    public function waitlistedEvents()
    {
        return $this->belongsToMany(Event::class, 'event_user_waitlist')
            ->withPivot('position')
            ->withTimestamps()
            ->orderBy('event_user_waitlist.created_at');
    }
}
