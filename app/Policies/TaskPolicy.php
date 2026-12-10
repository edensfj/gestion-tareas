<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Task $task): bool
    {
        return $this->managesTask($user, $task);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Task $task): bool
    {
        return $this->managesTask($user, $task);
    }

    public function changeStatus(User $user, Task $task): bool
    {
        return $this->managesTask($user, $task);
    }

    public function comment(User $user, Task $task): bool
    {
        return $this->managesTask($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->isAdmin();
    }

    private function managesTask(User $user, Task $task): bool
    {
        return $user->isAdmin() || $task->assigned_to === $user->id;
    }
}
