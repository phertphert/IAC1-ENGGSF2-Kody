<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE google_auth_attempts DROP CONSTRAINT IF EXISTS google_attempt_valid');
        DB::statement("ALTER TABLE google_auth_attempts ADD CONSTRAINT google_attempt_valid CHECK (session_hash ~ '^[a-f0-9]{64}$' AND state_hash ~ '^[a-f0-9]{64}$' AND expires_at > created_at AND ((intent IN ('login', 'register') AND user_id IS NULL AND profile_version IS NULL AND identity_version IS NULL) OR (intent = 'link' AND user_id IS NOT NULL AND profile_version IS NOT NULL AND identity_version IS NOT NULL AND profile_version > 0 AND identity_version >= 0)))");
    }

    public function down(): void
    {
        DB::table('google_auth_attempts')->where('intent', 'register')->delete();
        DB::statement('ALTER TABLE google_auth_attempts DROP CONSTRAINT IF EXISTS google_attempt_valid');
        DB::statement("ALTER TABLE google_auth_attempts ADD CONSTRAINT google_attempt_valid CHECK (session_hash ~ '^[a-f0-9]{64}$' AND state_hash ~ '^[a-f0-9]{64}$' AND expires_at > created_at AND ((intent = 'login' AND user_id IS NULL AND profile_version IS NULL AND identity_version IS NULL) OR (intent = 'link' AND user_id IS NOT NULL AND profile_version IS NOT NULL AND identity_version IS NOT NULL AND profile_version > 0 AND identity_version >= 0)))");
    }
};
