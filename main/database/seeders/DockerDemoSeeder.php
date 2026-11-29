<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use App\Services\Administration\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Throwable;

class DockerDemoSeeder extends LocalShowcaseSeeder
{
    private const ACCOUNTS = [
        'learner1' => Role::Learner,
        'learner2' => Role::Learner,
        'learner3' => Role::Learner,
        'contributor' => Role::Contributor,
        'instructor' => Role::Instructor,
        'moderator' => Role::Moderator,
        'administrator' => Role::Administrator,
    ];

    public function run(): void
    {
        if (! app()->environment('demo') || DB::connection()->getDriverName() !== 'pgsql'
            || DB::connection()->getDatabaseName() !== 'kody_demo' || DB::scalar('SELECT current_database()') !== 'kody_demo'
            || config('judge0.enabled') || config('services.google.enabled') || config('xendit.enabled')
            || config('xendit.sandbox_enabled') || config('mail.default') !== 'array') {
            throw new RuntimeException('Docker demo seeding requires the isolated kody_demo environment with external services disabled.');
        }

        $path = config('demo.accounts_file');
        $contents = is_string($path) && is_readable($path) ? @file_get_contents($path, length: 8193) : false;
        $accounts = is_string($contents) && strlen($contents) <= 8192 ? json_decode($contents, true) : null;
        if (! is_array($accounts) || array_diff_key(self::ACCOUNTS, $accounts) || array_diff_key($accounts, self::ACCOUNTS)) {
            throw new RuntimeException('Provide exactly the seven entries from the Docker demo accounts template.');
        }
        $emails = $passwords = [];
        foreach (self::ACCOUNTS as $slot => $role) {
            $email = $accounts[$slot]['email'] ?? null;
            $password = $accounts[$slot]['password'] ?? null;
            if (! is_string($email) || strlen($email) > 100 || ! filter_var($email, FILTER_VALIDATE_EMAIL)
                || ! is_string($password) || strlen($password) < 16 || strlen($password) > 72 || trim($password) !== $password || preg_match('/[\x00-\x1F\x7F]/', $password)) {
                throw new RuntimeException("Set a valid email and a 16–72 byte password for demo slot {$slot}.");
            }
            $emails[$slot] = strtolower($email);
            $passwords[$slot] = $password;
        }
        if (count(array_unique($emails)) !== count(self::ACCOUNTS) || count(array_unique($passwords)) !== count(self::ACCOUNTS)) {
            throw new RuntimeException('Demo emails and passwords must be distinct.');
        }

        try {
            $created = DB::transaction(function () use ($emails, $passwords): bool {
                DB::select("SELECT pg_advisory_xact_lock(hashtext('kody_docker_demo_seed'))");
                if (DB::table('audit_events')->where('event', 'demo.provisioned')->exists()) {
                    $users = User::whereIn('email', $emails)->get()->keyBy('email');
                    foreach (self::ACCOUNTS as $slot => $role) {
                        $user = $users->get($emails[$slot]);
                        if ($user === null || $user->username !== 'demo_'.$slot || $user->account_role !== $role
                            || ! Hash::check($passwords[$slot], $user->password)) {
                            throw new RuntimeException('Demo account settings differ.');
                        }
                    }

                    return false;
                }
                if (User::exists()) {
                    throw new RuntimeException('Demo seeding requires an empty account database.');
                }
                foreach (self::ACCOUNTS as $slot => $role) {
                    $user = new User;
                    $user->forceFill([
                        'email' => $emails[$slot], 'username' => 'demo_'.$slot, 'password' => $passwords[$slot],
                        'first_name' => 'Demo', 'last_name' => ucfirst($slot), 'name' => 'Demo '.ucfirst($slot),
                        'account_role' => $role, 'account_status' => AccountStatus::Active, 'email_verified_at' => now(),
                    ])->save();
                }
                $this->call(TowerLevelSeeder::class);
                $this->publish($emails['instructor'], $emails['moderator']);
                app(AuditRecorder::class)->record(null, null, 'demo.provisioned', 'demo', 'docker');

                return true;
            });
        } catch (Throwable) {
            // Do not expose database bindings, passwords, or their hashes in command output.
            throw new RuntimeException('Demo setup could not complete. Check database isolation and credential settings. Existing accounts were not modified.');
        }

        $this->command?->info($created ? 'Demo ready: seven accounts, Tower, courses and modules.' : 'Demo already provisioned; no changes made.');
    }
}
