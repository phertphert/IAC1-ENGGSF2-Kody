<?php

use App\Services\Transactions\Xendit\Client;
use App\Services\Transactions\Xendit\Readiness;
use Illuminate\Support\Facades\DB;

it('allows sandbox checkout only on a dedicated local database with a development key and live flags off', function () {
    $this->app->detectEnvironment(fn () => 'local');
    config([
        'app.url' => 'http://127.0.0.1:8015',
        'database.default' => 'pgsql',
        'database.connections.pgsql.url' => null,
        'database.connections.pgsql.host' => '127.0.0.1',
        'database.connections.pgsql.port' => '55439',
        'database.connections.pgsql.database' => 'kody_xendit_sandbox',
        'queue.default' => 'database',
        'queue.connections.database.connection' => null,
        'xendit.sandbox_enabled' => true,
        'xendit.sandbox_return_url' => 'https://sandbox.example.test/done',
        'xendit.enabled' => false,
        'xendit.contract_verified' => false,
        'xendit.secret_key' => 'xnd_development_fake_for_tests',
        'xendit.callback_token' => str_repeat('test-token', 4),
        'xendit.business_id' => 'test-merchant',
    ]);
    DB::purge('pgsql');
    $gate = app(Readiness::class);
    expect($gate->sandboxAvailable())->toBeTrue()->and($gate->available())->toBeFalse();

    $client = app(Client::class);
    $mockCheckout = 'https://ewallet-mock-connector.xendit.co/checkout';
    expect($client->checkout($mockCheckout))->toBe($mockCheckout);
    foreach (['http://ewallet-mock-connector.xendit.co/checkout', 'https://ewallet-mock-connector.xendit.co.example.test/checkout'] as $url) {
        expect(fn () => $client->checkout($url))->toThrow(RuntimeException::class, 'Unsupported provider checkout destination.');
    }

    foreach ([
        'database.connections.pgsql.database' => 'kody_test',
        'database.connections.pgsql.port' => 5432,
        'database.connections.pgsql.host' => 'production.example.test',
        'queue.connections.database.connection' => 'financial_live',
        'queue.default' => 'sync',
        'xendit.secret_key' => 'xnd_production_fake_for_tests',
        'xendit.enabled' => true,
        'xendit.contract_verified' => true,
        'xendit.sandbox_return_url' => 'http://sandbox.example.test/done',
    ] as $key => $value) {
        $original = config($key);
        config([$key => $value]);
        DB::purge('pgsql');
        expect($gate->checkoutAvailable())->toBeFalse($key);
        config([$key => $original]);
    }
    $this->app->detectEnvironment(fn () => 'production');
    expect($gate->checkoutAvailable())->toBeFalse();
    expect(fn () => $client->checkout($mockCheckout))->toThrow(RuntimeException::class, 'Unsupported provider checkout destination.');
});

it('requires the hosted demo project identity, TLS, same-origin return, and a durable marker', function () {
    $this->app->detectEnvironment(fn () => 'production');
    $ref = str_repeat('k', 20);
    config([
        'app.url' => 'https://kody.example.test',
        'database.default' => 'pgsql',
        'database.connections.pgsql.url' => null,
        'database.connections.pgsql.host' => 'aws-0-ap-southeast-1.pooler.supabase.com',
        'database.connections.pgsql.port' => '5432',
        'database.connections.pgsql.database' => 'postgres',
        'database.connections.pgsql.username' => 'postgres.'.$ref,
        'database.connections.pgsql.sslmode' => 'verify-full',
        'queue.default' => 'database',
        'queue.connections.database.connection' => null,
        'xendit.presentation_project_ref' => $ref,
        'xendit.sandbox_enabled' => true,
        'xendit.sandbox_return_url' => 'https://kody.example.test/wallet',
        'xendit.enabled' => false,
        'xendit.contract_verified' => false,
        'xendit.secret_key' => 'xnd_development_fake_for_tests',
        'xendit.callback_token' => str_repeat('test-token', 4),
        'xendit.business_id' => 'test-merchant',
    ]);
    DB::purge('pgsql');
    $gate = Mockery::mock(Readiness::class)->makePartial();
    $gate->shouldReceive('presentationDatabaseMarked')->once()->andReturnFalse();
    expect($gate->presentationTarget())->toBeTrue()->and($gate->checkoutAvailable())->toBeFalse();

    $marked = Mockery::mock(Readiness::class)->makePartial();
    $marked->shouldReceive('presentationDatabaseMarked')->once()->andReturnTrue();
    expect($marked->checkoutAvailable())->toBeTrue()->and($marked->available())->toBeFalse();
    config(['xendit.sandbox_return_url' => 'https://elsewhere.example.test/wallet']);
    expect($marked->checkoutAvailable())->toBeFalse();
    config(['database.connections.pgsql.sslmode' => 'require']);
    DB::purge('pgsql');
    expect($marked->presentationTarget())->toBeFalse();
    config(['database.connections.pgsql.sslmode' => 'verify-full', 'database.connections.pgsql.username' => 'postgres.'.str_repeat('a', 20)]);
    DB::purge('pgsql');
    expect($marked->presentationTarget())->toBeFalse();
});
