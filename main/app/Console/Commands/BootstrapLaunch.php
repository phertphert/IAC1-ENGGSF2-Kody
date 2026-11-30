<?php

namespace App\Console\Commands;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use App\Services\Account\PrivateFileRemoval;
use App\Services\Administration\AuditRecorder;
use App\Services\Administration\FaqManagement;
use App\Services\Challenges\ChallengePublishing;
use App\Services\Content\CoursePublishing;
use App\Services\Content\CreatorExamples;
use App\Services\Content\ModulePublishing;
use App\Support\AccountPasswords;
use Database\Seeders\TowerLevelSeeder;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class BootstrapLaunch extends Command
{
    protected $signature = 'kody:bootstrap-launch
        {--admin-email= : Administrator email (falls back to KODY_BOOTSTRAP_ADMIN_EMAIL)}
        {--admin-username= : Administrator username, 6-30 characters (falls back to KODY_BOOTSTRAP_ADMIN_USERNAME)}
        {--first-name=Kody : Optional private first name for the Administrator}
        {--last-name=Administrator : Optional private last name for the Administrator}
        {--with-catalog : Also seed curated starter courses, modules, challenges, and FAQs}
        {--curator-email=curriculum@kody.games : Dedicated editorial Instructor email for starter catalog}
        {--curator-username=kody_curriculum : Dedicated editorial Instructor username for starter catalog}';

    protected $description = 'Audited, idempotent production bootstrap: first Administrator, 80 Tower floors, and optional starter catalog';

    public function handle(AuditRecorder $audit): int
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->error('Production launch bootstrap requires a PostgreSQL database.');

            return self::FAILURE;
        }

        $emailInput = (string) ($this->option('admin-email') ?: env('KODY_BOOTSTRAP_ADMIN_EMAIL', ''));
        $usernameInput = (string) ($this->option('admin-username') ?: env('KODY_BOOTSTRAP_ADMIN_USERNAME', ''));
        if ($emailInput === '' && $this->input->isInteractive()) {
            $emailInput = (string) $this->ask('Administrator email address');
        }
        if ($usernameInput === '' && $this->input->isInteractive()) {
            $usernameInput = (string) $this->ask('Administrator username (6-30 characters)', 'kody_admin');
        }

        $email = mb_strtolower(trim($emailInput));
        $username = trim($usernameInput);
        $firstName = trim((string) $this->option('first-name'));
        $lastName = trim((string) $this->option('last-name'));

        try {
            $data = Validator::make([
                'email' => $email,
                'username' => $username,
                'first_name' => $firstName,
                'last_name' => $lastName,
            ], [
                'email' => ['required', 'string', 'email', 'max:100'],
                'username' => ['required', 'string', 'min:6', 'max:30', 'regex:/\A[A-Za-z0-9_.-]+\z/'],
                'first_name' => ['required', 'string', 'max:50', 'regex:/\A[\p{L}\s\'-]+\z/u'],
                'last_name' => ['required', 'string', 'max:50', 'regex:/\A[\p{L}\s\'-]+\z/u'],
            ])->validate();

            $existingAdmin = User::query()
                ->where('email', $data['email'])
                ->orWhere('username', $data['username'])
                ->get();

            $password = null;
            if ($existingAdmin->isEmpty()) {
                $envPassword = env('KODY_BOOTSTRAP_ADMIN_PASSWORD');
                if (is_string($envPassword) && $envPassword !== '') {
                    $password = $envPassword;
                    $confirmation = $envPassword;
                } elseif ($this->input->isInteractive()) {
                    $password = (string) $this->secret('Administrator password (12-32 characters, upper, lower, number, symbol)');
                    $confirmation = (string) $this->secret('Confirm Administrator password');
                } else {
                    $this->error('Set KODY_BOOTSTRAP_ADMIN_PASSWORD or run interactively to supply the initial Administrator password.');

                    return self::FAILURE;
                }

                Validator::make(
                    ['password' => $password, 'password_confirmation' => $confirmation],
                    ['password' => AccountPasswords::rules()],
                )->validate();
            }

            $adminCreated = false;
            $admin = DB::transaction(function () use ($data, $password, $audit, &$adminCreated): User {
                DB::select("SELECT pg_advisory_xact_lock(hashtext('kody_production_bootstrap'))");
                $matches = User::query()
                    ->where('email', $data['email'])
                    ->orWhere('username', $data['username'])
                    ->lockForUpdate()
                    ->get();

                if ($matches->isNotEmpty()) {
                    if ($matches->count() !== 1) {
                        throw new RuntimeException('Email and username belong to different existing accounts; no changes were made.');
                    }
                    $existing = $matches->sole();
                    if ($existing->email !== $data['email']
                        || $existing->username !== $data['username']
                        || $existing->account_role !== Role::Administrator
                        || $existing->account_status !== AccountStatus::Active
                        || $existing->email_verified_at === null) {
                        throw new RuntimeException('That email or username conflicts with an existing non-Administrator or inactive account; no changes were made.');
                    }

                    return $existing;
                }

                $user = new User($data + [
                    'name' => $data['first_name'].' '.$data['last_name'],
                    'password' => $password,
                ]);
                $user->forceFill([
                    'account_role' => Role::Administrator,
                    'account_status' => AccountStatus::Active,
                    'email_verified_at' => now(),
                ])->save();

                $audit->record(null, $user->id, 'production_administrator_bootstrapped', 'User', (string) $user->id, [
                    'source' => 'console',
                    'environment' => app()->environment(),
                ]);
                $adminCreated = true;

                return $user;
            });

            app(TowerLevelSeeder::class)->run();

            $catalogSummary = null;
            if ((bool) $this->option('with-catalog')) {
                $curatorEmail = mb_strtolower(trim((string) $this->option('curator-email')));
                $curatorUsername = trim((string) $this->option('curator-username'));

                Validator::make([
                    'curator_email' => $curatorEmail,
                    'curator_username' => $curatorUsername,
                ], [
                    'curator_email' => ['required', 'string', 'email', 'max:100'],
                    'curator_username' => ['required', 'string', 'min:6', 'max:30', 'regex:/\A[A-Za-z0-9_.-]+\z/'],
                ])->validate();

                if ($curatorEmail === $admin->email || $curatorUsername === $admin->username) {
                    throw new RuntimeException('Editorial curator identity must be distinct from the Administrator account.');
                }

                $catalogSummary = $this->seedStarterCatalog($admin, $curatorEmail, $curatorUsername, $audit);
            }
        } catch (Throwable $exception) {
            if ($exception instanceof ValidationException) {
                foreach ($exception->validator->errors()->all() as $message) {
                    $this->error($message);
                }
            } elseif ($exception instanceof UniqueConstraintViolationException) {
                $this->error('The email or username is already registered; no account was changed.');
            } elseif ($exception instanceof RuntimeException) {
                $this->error($exception->getMessage());
            } else {
                // Never print database exceptions, SQL bindings, or credential material.
                $this->error('Launch bootstrap failed. Check database connectivity, storage permissions, and account inputs.');
            }

            return self::FAILURE;
        }

        $this->info($adminCreated
            ? "Administrator '{$admin->username}' created and verified."
            : "Existing verified Administrator '{$admin->username}' preserved.");
        $this->info('Tower curriculum verified (80 floors).');
        if ($catalogSummary !== null) {
            $this->info("Starter catalog verified: {$catalogSummary['courses']} courses, {$catalogSummary['modules']} modules, {$catalogSummary['challenges']} challenges, {$catalogSummary['faqs']} FAQs created in this run.");
        }

        return self::SUCCESS;
    }

    /**
     * @return array{courses: int, modules: int, challenges: int, faqs: int}
     */
    private function seedStarterCatalog(User $admin, string $curatorEmail, string $curatorUsername, AuditRecorder $audit): array
    {
        $uploaded = [];
        $counts = ['courses' => 0, 'modules' => 0, 'challenges' => 0, 'faqs' => 0];

        try {
            DB::transaction(function () use ($admin, $curatorEmail, $curatorUsername, $audit, &$uploaded, &$counts): void {
                DB::select("SELECT pg_advisory_xact_lock(hashtext('kody_starter_catalog_seed'))");

                $curator = $this->resolveCurator($curatorEmail, $curatorUsername, $audit);
                $reviewer = User::whereKey($admin->id)->lockForUpdate()->firstOrFail();

                $session = (string) Str::uuid();
                $original = [];
                foreach ([$curator, $reviewer] as $actor) {
                    $original[$actor->id] = $actor->only(['active_session_hash', 'active_session_expires_at']);
                    DB::table('users')->where('id', $actor->id)->update([
                        'active_session_hash' => hash('sha256', $session),
                        'active_session_expires_at' => now()->addHour(),
                    ]);
                }

                $modules = app(ModulePublishing::class);
                $courses = app(CoursePublishing::class);
                foreach (config('curriculum') as $slug => $plan) {
                    $ids = [];
                    foreach ($plan['lessons'] as $example) {
                        $key = 'module:'.$example;
                        $id = $this->existing($key);
                        if ($id === null) {
                            $fields = app(CreatorExamples::class)->fields($example);
                            if (($fields['assessment_kind'] ?? '') === 'none') {
                                $fixtures = [];
                                foreach (['pdf', 'docx', 'pptx'] as $extension) {
                                    $fixturePath = database_path('fixtures/lesson-resources/programming-foundations.'.$extension);
                                    if (is_file($fixturePath)) {
                                        $fixtures[] = new UploadedFile($fixturePath, 'programming-foundations.'.$extension, null, null, true);
                                    }
                                }
                                if ($fixtures !== []) {
                                    $fields['attachments'] = $fixtures;
                                }
                                $fields['video_url'] = 'https://www.youtube.com/watch?v=JP7ITIXGpHk';
                                $fields['content'] .= "\n\nOptional further learning: CS50P Lecture 0, Functions and Variables, by David J. Malan / Harvard CS50 (2022). The embedded video is hosted by CS50. These Kody notes and exercises are original; no third-party course files are redistributed.";
                            }
                            $module = $modules->save($curator, $session, $fields);
                            foreach ($module->latestRevision->attachments ?? [] as $asset) {
                                $uploaded[] = [$curator->id, $asset];
                            }
                            $modules->submit($curator, $session, $module, 1);
                            $modules->review($reviewer, $session, $module->fresh(), 2, 'Approved', 'Published Kody starter curriculum.');
                            $id = $module->id;
                            $this->mark($key, 'learning_module', $id, $audit);
                            $counts['modules']++;
                        }
                        $ids[] = $id;
                    }

                    if ($this->existing('course:'.$slug) === null) {
                        $course = $courses->save($curator, $session, $plan + ['module_ids' => $ids, 'sequential' => true]);
                        $courses->submit($curator, $session, $course, 1);
                        $courses->review($reviewer, $session, $course->fresh(), 2, 'Approved', 'Published Kody starter course.');
                        $this->mark('course:'.$slug, 'learning_course', $course->id, $audit);
                        $counts['courses']++;
                    }
                }

                $challenges = app(ChallengePublishing::class);
                foreach (config('challenge-examples') as $slug => $example) {
                    foreach (['python', 'java', 'cpp'] as $language) {
                        $key = 'challenge:'.$slug.':'.$language;
                        if ($this->existing($key) !== null) {
                            continue;
                        }
                        $challenge = $challenges->save($curator, $session, array_replace($example, [
                            'title' => $example['title'].' · '.strtoupper($language),
                            'language' => $language,
                            'difficulty' => 'Easy',
                            'cpu_time_ms' => 1000,
                            'memory_kib' => 262144,
                        ]));
                        $challenges->submit($curator, $session, $challenge, 1);
                        $challenges->review($reviewer, $session, $challenge->fresh(), 2, 'Approved', 'Published Kody starter challenge.');
                        $this->mark($key, 'coding_challenge', $challenge->id, $audit);
                        $counts['challenges']++;
                    }
                }

                foreach (config('showcase-help') as $key => $entry) {
                    if ($this->existing('faq:'.$key) === null) {
                        $faq = app(FaqManagement::class)->save($reviewer, $session, $entry + ['record_version' => 1]);
                        $this->mark('faq:'.$key, 'faq_entry', $faq->id, $audit);
                        $counts['faqs']++;
                    }
                }

                foreach ($original as $id => $fields) {
                    DB::table('users')->where('id', $id)->update($fields);
                }
            });
        } catch (Throwable $exception) {
            foreach ($uploaded as [$ownerId, $asset]) {
                try {
                    DB::transaction(fn () => app(PrivateFileRemoval::class)->queue($ownerId, $asset['disk'], $asset['path']));
                } catch (Throwable) {
                    // Best-effort orphan file cleanup.
                }
            }
            if ($exception instanceof QueryException) {
                throw new RuntimeException('Starter catalog seeding failed. No content was changed.');
            }
            throw $exception;
        }

        return $counts;
    }

    private function resolveCurator(string $email, string $username, AuditRecorder $audit): User
    {
        $matches = User::query()
            ->where('email', $email)
            ->orWhere('username', $username)
            ->lockForUpdate()
            ->get();

        if ($matches->isNotEmpty()) {
            if ($matches->count() !== 1) {
                throw new RuntimeException('Editorial curator email and username conflict with existing accounts.');
            }
            $existing = $matches->sole();
            if ($existing->email !== $email
                || $existing->username !== $username
                || $existing->account_role !== Role::Instructor
                || $existing->account_status !== AccountStatus::Active
                || $existing->email_verified_at === null) {
                throw new RuntimeException('Editorial curator identity conflicts with an existing account.');
            }

            return $existing;
        }

        $curator = new User([
            'email' => $email,
            'username' => $username,
            'first_name' => 'Kody',
            'last_name' => 'Curriculum',
            'name' => 'Kody Curriculum',
            'password' => 'Aa1!'.bin2hex(random_bytes(13)),
        ]);
        $curator->forceFill([
            'account_role' => Role::Instructor,
            'account_status' => AccountStatus::Active,
            'email_verified_at' => now(),
        ])->save();

        $audit->record(null, $curator->id, 'catalog.curator_created', 'User', (string) $curator->id, [
            'source' => 'console',
            'environment' => app()->environment(),
        ]);

        return $curator;
    }

    private function existing(string $key): ?int
    {
        $id = DB::table('audit_events')
            ->whereIn('event', ['catalog.starter-seeded', 'local.showcase-created'])
            ->where('context->fixture_key', $key)
            ->value('subject_id');

        return $id === null ? null : (int) $id;
    }

    private function mark(string $key, string $type, int $id, AuditRecorder $audit): void
    {
        $audit->record(null, null, 'catalog.starter-seeded', $type, (string) $id, ['fixture_key' => $key]);
    }
}
