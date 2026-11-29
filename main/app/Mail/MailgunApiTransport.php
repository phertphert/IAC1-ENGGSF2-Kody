<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use SensitiveParameter;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;

class MailgunApiTransport extends AbstractTransport
{
    private readonly string $domain;

    private readonly string $endpoint;

    private readonly int $timeout;

    public function __construct(
        string $domain,
        #[SensitiveParameter] private readonly string $secret,
        string $endpoint = 'api.mailgun.net',
        int $timeout = 10,
    ) {
        parent::__construct();

        $domain = trim($domain);
        $endpoint = preg_replace('#^https?://#i', '', trim($endpoint)) ?? '';
        $endpoint = rtrim($endpoint, '/');

        if ($domain === '' || ! preg_match('/\A[a-z0-9.-]+\z/i', $domain)) {
            throw new InvalidArgumentException('Mailgun API transport requires a valid sending domain.');
        }

        if (trim($this->secret) === '') {
            throw new InvalidArgumentException('Mailgun API transport requires a private API key.');
        }

        if ($endpoint === '' || ! preg_match('/\A[a-z0-9.-]+\z/i', $endpoint)) {
            throw new InvalidArgumentException('Mailgun API transport requires a valid HTTPS API hostname.');
        }

        $this->domain = $domain;
        $this->endpoint = $endpoint;
        $this->timeout = max(1, min(30, $timeout));
    }

    protected function doSend(SentMessage $message): void
    {
        $recipients = array_values(array_map(
            static fn (Address $address): string => $address->getAddress(),
            $message->getEnvelope()->getRecipients(),
        ));

        if ($recipients === []) {
            throw new TransportException('Mailgun API delivery requires at least one recipient.');
        }

        $url = "https://{$this->endpoint}/v3/{$this->domain}/messages.mime";

        $response = Http::withBasicAuth('api', $this->secret)
            ->timeout($this->timeout)
            ->connectTimeout(min(5, $this->timeout))
            ->attach('message', $message->toString(), 'message.mime')
            ->post($url, ['to' => implode(',', $recipients)]);

        if (! $response->successful()) {
            throw new TransportException('Mailgun API delivery failed with HTTP '.$response->status().'.');
        }
    }

    public function __toString(): string
    {
        return "mailgun-api://{$this->endpoint}/{$this->domain}";
    }
}
