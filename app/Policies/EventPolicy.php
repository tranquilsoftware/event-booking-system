<?php

namespace App\Policies;

# include our models
use App\Models\Event;
use App\Models\User;

use Illuminate\Auth\Access\Response;

class EventPolicy
{
    public function create(User $user)
    {
        # to create, actioning user must be an admin, validate that.
        return $user->isAdmin();
    }

    public function update(User $user, Event $event)
    {
        # validate that user who doing update action is admin,
        #  and that the user's id was the event creator (compare object id)
        return $user->isAdmin() || $user->id === $event->created_by;
    }

    public function delete(User $user, Event $event)
    {
        # validate that user who doing delete action is admin,
        #  and that the user's id was the event creator (compare object id)
        return $user->isAdmin() || $user->id === $event->created_by;
    }
}
