<?php

namespace App\Policies;

use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class TeamPolicy
{
    use HandlesAuthorization;

    public function before($user, $ability)
    {
        if ($user->admin) {
            return true;
        }
    }

    public function view(User $user, $team)
    {
        return $user->teams()->where('teams.id', $team->id)->exists();
    }

    public function update(User $user, $team)
    {
        return $this->isTeamAdmin($user, $team);
    }

    public function delete(User $user, $team)
    {
        return $this->isTeamAdmin($user, $team);
    }

    public function administrate($user, $team)
    {
        return $team->pivot->admin ?? $this->isTeamAdmin($user, $team);
    }

    private function isTeamAdmin(User $user, $team)
    {
        return $user->teams()
                    ->where('teams.id', $team->id)
                    ->wherePivot('admin', true)
                    ->exists();
    }

    public function create(User $user)
    {
        return false;
    }
}
