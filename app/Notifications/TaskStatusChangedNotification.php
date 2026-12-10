<?php

namespace App\Notifications;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskStatusChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Task $task,
        public TaskStatus $from,
        public TaskStatus $to,
        public ?User $changedBy = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Tarea #{$this->task->id}: {$this->to->label()}")
            ->greeting("Hola {$notifiable->name},")
            ->line("La tarea \"{$this->task->title}\" cambió de \"{$this->from->label()}\" a \"{$this->to->label()}\".")
            ->line('Proyecto: '.($this->task->project?->name ?? 'Sin proyecto'))
            ->line('Cambio realizado por: '.($this->changedBy?->name ?? 'Sistema'))
            ->action('Ver tarea', rtrim(config('app.url'), '/')."/proyectos/{$this->task->project_id}?tarea={$this->task->id}");
    }
}
