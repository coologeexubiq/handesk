<?php

namespace App\Policies;

use App\Task;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class TaskPolicy
{
    use HandlesAuthorization;

    public function before($user, $ability)
    {
        if ($user->admin) {
            return true;
        }
    }

    public function update(User $user, Task $task)
    {
        if ($task->user_id == $user->id) {
            return true;
        }

        return $task->lead && $user->can('update', $task->lead);
    }

    public function delete(User $user, Task $task)
    {
        return $this->update($user, $task);
    }
}
