<?php

use App\Mail\MailgunApiTransport;
use App\Services\Account\SecureAccountMailer;
use Illuminate\Http\Client\Request;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

test('Mailgun HTTPS API transport posts RFC2822 MIME payloads over port 443 and hides secrets on failure', function () {
    Http::fake([
        'https://api.mailgun.net/v3/kody.games/messages.mime' => Http::response(['id' => '<test@kody.games>', 'message' => 'Queued.'], 200),
        'https://api.eu.mailgun.net/v3/kody.games/messages.mime' => Http::response(['message' => 'Unauthorized'], 401),
    ]);

    config([
        'mail.mailers.mailgun-api.domain' => 'kody.games',
        'mail.mailers.mailgun-api.secret' => 'key-super-secret-token',
        'mail.mailers.mailgun-api.endpoint' => 'api.mailgun.net',
        'mail.from.address' => 'support@kody.games',
        'mail.from.name' => 'Kody',
        'account.verification.mailer' => 'mailgun-api',
    ]);

    $transport = app('mail.manager')->mailer('mailgun-api')->getSymfonyTransport();
    expect($transport)->toBeInstanceOf(MailgunApiTransport::class)
        ->and((string) $transport)->toBe('mailgun-api://api.mailgun.net/kody.games');

    $mailable = new class extends Mailable
    {
        public function build(): self
        {
            return $this->subject('Verify your Kody account')->html('<p>Code: 123456</p>');
        }
    };

    app(SecureAccountMailer::class)->send('verification', 'learner@example.test', $mailable);

    Http::assertSent(function (Request $request): bool {
        return $request->url() === 'https://api.mailgun.net/v3/kody.games/messages.mime'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('api:key-super-secret-token'))
            && str_contains($request->body(), 'learner@example.test')
            && str_contains($request->body(), 'Verify your Kody account');
    });

    config(['mail.mailers.mailgun-api.endpoint' => 'api.eu.mailgun.net']);
    app('mail.manager')->purge('mailgun-api');

    try {
        Mail::mailer('mailgun-api')->to('learner@example.test')->send($mailable);
        $this->fail('Expected TransportException on Mailgun HTTP 401.');
    } catch (TransportException $exception) {
        expect($exception->getMessage())->toContain('HTTP 401')
            ->and($exception->getMessage())->not->toContain('key-super-secret-token');
    }
});

test('SecureAccountMailer still blocks logging transports while accepting mailgun-api', function () {
    config(['account.verification.mailer' => 'log']);
    $mailable = new class extends Mailable
    {
        public function build(): self
        {
            return $this->subject('Test')->html('<p>Test</p>');
        }
    };

    expect(fn () => app(SecureAccountMailer::class)->send('verification', 'learner@example.test', $mailable))
        ->toThrow(RuntimeException::class, 'non-logging transport');
});

test('setup status recognizes mailgun-api without exposing private API keys and support email is configurable', function () {
    Http::preventStrayRequests();
    config([
        'account.verification.mailer' => 'mailgun-api',
        'mail.mailers.mailgun-api.domain' => 'kody.games',
        'mail.mailers.mailgun-api.secret' => 'PRIVATE_MAILGUN_API_KEY',
        'support.email' => 'support@kody.games',
    ]);

    $this->withoutMockingConsoleOutput();
    expect(Artisan::call('kody:setup-status'))->toBe(0);
    $output = Artisan::output();

    expect($output)->toContain('HTTPS API selected for verification')
        ->and($output)->toContain('Credentials present')
        ->and($output)->not->toContain('PRIVATE_MAILGUN_API_KEY');

    $this->get(route('contact'))->assertOk()->assertSee('support@kody.games');
    $this->get(route('legal.terms'))->assertOk()->assertSee('support@kody.games');
    $this->get(route('legal.privacy'))->assertOk()->assertSee('support@kody.games');
});
