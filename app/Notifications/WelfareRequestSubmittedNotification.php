<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelfareRequestSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly int $welfareRequestId, public readonly string $membershipNumber) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Confidential SFYC welfare request')->greeting('SFYC welfare notification')->line('A confidential welfare request has been submitted by member '.$this->membershipNumber.'.')->action('Open admin panel', url('/admin'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return ['type' => 'welfare_request_submitted', 'welfare_request_id' => $this->welfareRequestId, 'membership_number' => $this->membershipNumber, 'message' => 'A confidential welfare request has been submitted.'];
    }
}
