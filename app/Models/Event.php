<?php
namespace App\Models;

use Illuminate\Support\Facades\Mail; // email user in promoteFromWaitlist()
use App\Mail\WaitlistPromotionMail; // our email function
use App\Models\Log; 

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Event extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'name',
        'description',
        'event_date',
        'location',
        'max_attendees',
        'created_by',
    ];
    
    protected $casts = [
        'event_date' => 'datetime',
    ];
    
    /**
     * Return all users attending to a particular event
     * (1:M) relationship
     */
    public function attendees()
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }
    
    /**
     * Users on the waitlist for this event
     */
    public function waitlist()
    {
        return $this->belongsToMany(User::class, 'event_user_waitlist')
            ->withPivot('position')
            ->withTimestamps()
            ->orderBy('event_user_waitlist.created_at');
    }
    
    /**
     * @return the user who created it
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    
    /**
     * @return n amount of spots available
     */
    public function availableSpots()
    {
        return $this->max_attendees - $this->attendees()->count();
    }
    
    /**
     * @return if event is full (no more spots available)
     */  
    public function isFull()
    {
        return $this->availableSpots() <= 0;
    }
    
    /**
     * @return bool of if the user is already inside of the event
     */
    public function isAttendedBy($user)
    {
        return $this->attendees()->where('user_id', $user->id)->exists();
    }
    
    /**
     * Check if user is on waitlist
     */
    public function isWaitlistedBy($user)
    {
        return $this->waitlist()->where('user_id', $user->id)->exists();
    }
    
    /**
     * Add user to waitlist
     */
    public function addToWaitlist($user)
    {
        if (!$this->isWaitlistedBy($user) && !$this->isAttendedBy($user)) {
            $position = $this->waitlist()->count() + 1;
            $this->waitlist()->attach($user->id, ['position' => $position]);
            return true;
        }
        return false;
    }
    
    /**
     * Remove user from attendees and promote next person from waitlist
     */
    public function removeAttendee($user)
    {
        if ($this->isAttendedBy($user)) {
            $this->attendees()->detach($user->id);
            
            // Automatically promote next person from waitlist
            $this->promoteFromWaitlist();
            return true;
        }
        return false;
    }
    
    /**
     * Promote the next person in queue from waitlist to attendees
     */
    protected function promoteFromWaitlist()
    {
        if (!$this->isFull() && $this->waitlist()->count() > 0) {
            $nextUser = $this->waitlist()->orderBy('event_user_waitlist.created_at')->first();
            
            if ($nextUser) {
                // Remove from waitlist
                $this->waitlist()->detach($nextUser->id);
                
                // Add to attendees
                $this->attendees()->attach($nextUser->id);
                
                // Update positions for remaining waitlist
                $this->reorderWaitlist();
                
                // https://laravel.com/docs/12.x/mail
                // Send user email using Laravel built in Email library
                Mail::to($nextUser->email)->send(
                    new WaitlistPromotionMail( // use our waitlist promotion mail object
                        $nextUser, $this)
                );

                // Log::info('email sent to user, email: ' . $nextUser->email . ' for waitlist promotion.');
            }
        }
    }
    
    /**
     * Reorder waitlist positions after someone is removed
     */
    public function reorderWaitlist()
    {
        $waitlistUsers = $this->waitlist()->orderBy('event_user_waitlist.created_at')->get();
        
        foreach ($waitlistUsers as $index => $user) {
            $this->waitlist()->updateExistingPivot($user->id, [
                'position' => $index + 1
            ]);
        }
    }
    
    /**
     * Get waitlist position for a user
     */
    public function getWaitlistPosition($user)
    {
        $waitlistUser = $this->waitlist()->where('user_id', $user->id)->first();
        return $waitlistUser ? $waitlistUser->pivot->position : null;
    }
}