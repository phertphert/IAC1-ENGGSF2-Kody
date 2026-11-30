<?php

namespace App\Services\Transactions\Xendit;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Readiness
{
    public const PRESENTATION_MARKER = 'payments.presentation_database';

    public function available(): bool
    {
        return config('xendit.sandbox_enabled') !== true
            && ! str_starts_with((string) config('xendit.secret_key'), 'xnd_development_')
            && config('xendit.enabled') === true && config('xendit.contract_verified') === true
            && config('operations.staging_verified') === true && config('operations.budget_enforced') === true
            && is_string(config('operations.operations_owner')) && trim(config('operations.operations_owner')) !== ''
            && is_string(config('operations.backup_responder')) && trim(config('operations.backup_responder')) !== ''
            && is_string(config('xendit.secret_key')) && strlen(config('xendit.secret_key')) >= 20
            && is_string(config('xendit.callback_token')) && strlen(config('xendit.callback_token')) >= 20
            && is_string(config('xendit.business_id')) && config('xendit.business_id') !== ''
            && filter_var(config('app.url'), FILTER_VALIDATE_URL) && str_starts_with(config('app.url'), 'https://')
            && is_int(config('xendit.payment_fee_basis_points')) && config('xendit.payment_fee_basis_points') >= 0
            && config('xendit.payment_fee_basis_points') <= 1000
            && is_int(config('xendit.payment_fee_fixed_minor')) && config('xendit.payment_fee_fixed_minor') >= 0
            && is_int(config('xendit.payout_fee_minor')) && config('xendit.payout_fee_minor') >= 0
            && is_int(config('xendit.refund_fee_minor')) && config('xendit.refund_fee_minor') >= 0
            && (config('queue.connections.database.connection') ?? config('database.default')) === config('database.default')
            && config('xendit.presentation_project_ref') === null
            && Schema::hasTable('audit_events') && ! $this->presentationDatabaseMarked();
    }

    public function checkoutAvailable(): bool
    {
        return $this->sandboxAvailable() || $this->available();
    }

    public function sandboxAvailable(): bool
    {
        if (config('xendit.sandbox_enabled') !== true
            || config('database.default') !== 'pgsql'
            || config('xendit.enabled') !== false || config('xendit.contract_verified') !== false) {
            return false;
        }

        $database = DB::connection('pgsql')->getConfig();
        $key = config('xendit.secret_key');
        $token = config('xendit.callback_token');
        $merchant = config('xendit.business_id');
        $returnUrl = config('xendit.sandbox_return_url');
        $localHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        $localSandbox = app()->environment('local') && empty($database['url']) && ! isset($database['read']) && ! isset($database['write'])
            && in_array($database['host'] ?? null, ['127.0.0.1', 'localhost'], true)
            && ($database['database'] ?? null) === 'kody_xendit_sandbox'
            && is_numeric($database['port'] ?? null) && (int) $database['port'] > 0 && (int) $database['port'] !== 5432
            && in_array($localHost, ['127.0.0.1', 'localhost'], true);

        if (config('queue.default') !== 'database'
            || (config('queue.connections.database.connection') ?? 'pgsql') !== 'pgsql'
            || ! is_string($key) || strlen($key) < 20 || ! str_starts_with($key, 'xnd_development_')
            || ! is_string($token) || strlen($token) < 20
            || ! is_string($merchant) || trim($merchant) === ''
            || ! is_string($returnUrl) || ! filter_var($returnUrl, FILTER_VALIDATE_URL)
            || ! str_starts_with($returnUrl, 'https://')) {
            return false;
        }

        return $localSandbox || ($this->presentationTarget()
            && $returnUrl === rtrim(config('app.url'), '/').'/wallet'
            && $this->presentationDatabaseMarked());
    }

    public function presentationTarget(): bool
    {
        $ref = config('xendit.presentation_project_ref');
        if (! app()->environment('production') || config('database.default') !== 'pgsql'
            || config('xendit.enabled') !== false || config('xendit.contract_verified') !== false
            || ! is_string($ref) || ! preg_match('/\A[a-z0-9]{20}\z/', $ref)
            || ! filter_var(config('app.url'), FILTER_VALIDATE_URL) || ! str_starts_with(config('app.url'), 'https://')) {
            return false;
        }

        $database = DB::connection('pgsql')->getConfig();

        return empty($database['url']) && ! isset($database['read']) && ! isset($database['write'])
            && preg_match('/\A[a-z0-9.-]+\.pooler\.supabase\.com\z/', (string) ($database['host'] ?? '')) === 1
            && ($database['username'] ?? null) === 'postgres.'.$ref
            && ($database['database'] ?? null) === 'postgres'
            && (string) ($database['port'] ?? '') === '5432'
            && ($database['sslmode'] ?? null) === 'verify-full';
    }

    public function presentationDatabaseMarked(): bool
    {
        return Schema::hasTable('audit_events') && DB::table('audit_events')
            ->where('event', self::PRESENTATION_MARKER)->where('subject_type', 'deployment')
            ->where('subject_id', 'xendit-test-mode')->exists();
    }

    public function fee(int $gross): int
    {
        abort_unless($this->available(), 503, 'Payments are not available yet.');

        // Contract configuration includes VAT and per-attempt processing costs.
        return intdiv($gross * config('xendit.payment_fee_basis_points') + 9999, 10000) + config('xendit.payment_fee_fixed_minor');
    }
}
