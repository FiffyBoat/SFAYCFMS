<?php

namespace App\Notifications;

use App\Models\Member;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DuesOverdueReminderNotification extends Notification
{
    use Queueable;

    /**
     * @param  array{overdue_balance: float, overdue_count: int, items: array<int, array{label: string, balance: float}>}  $summary
     */
    public function __construct(
        private readonly Member $member,
        private readonly array $summary,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('SFYC Choir Dues & Levy Reminder — '.$this->member->membership_no)
            ->greeting("Dear {$this->member->first_name} {$this->member->last_name},")
            ->line('This is a friendly reminder regarding your outstanding choir dues/levy balance with the St. Francis of Assisi Youth Choir (SFYC).')
            ->line('**Total overdue balance:** GH₵ '.number_format($this->summary['overdue_balance'], 2)." ({$this->summary['overdue_count']} item(s))");

        foreach (array_slice($this->summary['items'], 0, 8) as $item) {
            $mail->line('• '.$item['label'].': GH₵ '.number_format($item['balance'], 2));
        }

        if (count($this->summary['items']) > 8) {
            $mail->line('• ...and '.(count($this->summary['items']) - 8).' additional assessment(s).');
        }

        return $mail
            ->action('View My Choir Account', url('/portal'))
            ->line('Please contact the Financial Secretary / Treasurer after making your Mobile Money or cash payment so your receipt can be verified.')
            ->salutation('Blessings, SFYC Finance Team');
    }
}
