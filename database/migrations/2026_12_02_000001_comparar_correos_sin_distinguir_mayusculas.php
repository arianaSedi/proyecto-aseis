<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('CREATE EXTENSION IF NOT EXISTS citext');
        DB::statement('ALTER TABLE users ALTER COLUMN email TYPE citext, ADD CONSTRAINT users_email_longitud CHECK (char_length(email) <= 255)');
        DB::statement('ALTER TABLE password_reset_tokens ALTER COLUMN email TYPE citext, ADD CONSTRAINT password_reset_tokens_email_longitud CHECK (char_length(email) <= 255)');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE password_reset_tokens DROP CONSTRAINT password_reset_tokens_email_longitud, ALTER COLUMN email TYPE varchar(255)');
        DB::statement('ALTER TABLE users DROP CONSTRAINT users_email_longitud, ALTER COLUMN email TYPE varchar(255)');
    }
};
