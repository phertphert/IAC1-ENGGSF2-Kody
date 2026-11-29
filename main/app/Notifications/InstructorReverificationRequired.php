<?php

namespace App\Notifications;

use Carbon\CarbonImmutable;
use Illuminate\Notifications\Notification;

class InstructorReverificationRequired extends Notification
{
    public function __construct(private readonly ?CarbonImmutable $due) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return 'instructor.reverification_required';
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => 'Update your teaching credentials', 'decision' => $this->due === null
            ? 'Learner access is on hold until staff approves your updated credentials.'
            : 'Updated credentials must be approved before the start of '.$this->due->format('M j, Y').' (UTC) to keep learner access active.'];
    }
}
