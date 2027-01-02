<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

/**
 * HTTPS API transport for transactional email providers (Brevo / Resend) so
 * password reset emails deliver reliably on Render without outbound SMTP ports.
 */
class ApiMailTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $provider,
        private readonly string $apiKey,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (trim($this->apiKey) === '') {
            throw new TransportException("Missing API key for mail provider [{$this->provider}].");
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $from = $email->getFrom()[0] ?? $message->getEnvelope()->getSender();
        $to = $email->getTo();

        if ($to === []) {
            throw new TransportException('Cannot send email without at least one recipient.');
        }

        $subject = (string) $email->getSubject();
        $html = $email->getHtmlBody();
        $text = $email->getTextBody();

        if ($this->provider === 'brevo') {
            $payload = array_filter([
                'sender' => array_filter([
                    'email' => $from->getAddress(),
                    'name' => $from->getName() ?: null,
                ]),
                'to' => array_map(
                    fn (Address $address): array => array_filter([
                        'email' => $address->getAddress(),
                        'name' => $address->getName() ?: null,
                    ]),
                    $to,
                ),
                'subject' => $subject,
                'htmlContent' => is_string($html) ? $html : null,
                'textContent' => is_string($text) ? $text : null,
            ]);

            $response = Http::acceptJson()
                ->timeout(15)
                ->withHeaders(['api-key' => $this->apiKey])
                ->post('https://api.brevo.com/v3/smtp/email', $payload);
        } elseif ($this->provider === 'resend') {
            $payload = array_filter([
                'from' => $from->toString(),
                'to' => array_map(fn (Address $address): string => $address->toString(), $to),
                'subject' => $subject,
                'html' => is_string($html) ? $html : null,
                'text' => is_string($text) ? $text : null,
            ]);

            $response = Http::acceptJson()
                ->timeout(15)
                ->withToken($this->apiKey)
                ->post('https://api.resend.com/emails', $payload);
        } else {
            throw new TransportException("Unsupported HTTP mail provider [{$this->provider}].");
        }

        if ($response->failed()) {
            throw new TransportException(
                sprintf('Mail provider [%s] rejected request (%d): %s', $this->provider, $response->status(), $response->body()),
            );
        }
    }

    public function __toString(): string
    {
        return $this->provider;
    }
}
