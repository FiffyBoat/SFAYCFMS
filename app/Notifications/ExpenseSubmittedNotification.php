<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ExpenseSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly int $expenseId, public readonly string $description) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('SFYC expense awaiting approval')->greeting('SFYC finance notification')->line('A new expense has been submitted for approval.')->line($this->description)->action('Open admin panel', url('/admin'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return ['type' => 'expense_submitted', 'expense_id' => $this->expenseId, 'description' => $this->description, 'message' => 'A new expense is awaiting approval.'];
    }
}
