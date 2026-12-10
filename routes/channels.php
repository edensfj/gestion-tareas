<?php

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', fn (User $user, int $id): bool => $user->id === $id);

Broadcast::channel('users', fn (User $user): bool => $user->isAdmin());

Broadcast::channel('projects.{project}', fn (User $user, Project $project): bool => $user->isAdmin()
    || $project->tasks()->where('assigned_to', $user->id)->exists());
