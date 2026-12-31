<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    /**
     * Keep this bootstrap migration outside a PostgreSQL DDL transaction.
     * That way PostgreSQL reports the original failing statement instead of
     * masking it with SQLSTATE 25P02 ("current transaction is aborted").
     */
    public $withinTransaction = false;

    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('email')->nullable();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        }

        // Safe to rerun after an interrupted/partial deployment.
        // PostgreSQL and SQLite both support CREATE INDEX IF NOT EXISTS.
        DB::statement(
            'CREATE UNIQUE INDEX IF NOT EXISTS aquafix_users_email_unique ON users (email)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
