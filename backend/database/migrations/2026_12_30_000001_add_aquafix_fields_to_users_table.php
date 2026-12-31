<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'phone')) {
            Schema::table('users', fn (Blueprint $table) => $table->string('phone', 25)->nullable());
        }
        if (!Schema::hasColumn('users', 'role')) {
            Schema::table('users', fn (Blueprint $table) => $table->string('role', 30)->default('community'));
        }
        if (!Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', fn (Blueprint $table) => $table->boolean('is_active')->default(false));
        }
        if (!Schema::hasColumn('users', 'phone_verified_at')) {
            Schema::table('users', fn (Blueprint $table) => $table->timestamp('phone_verified_at')->nullable());
        }

        // Preserve existing accounts: do not make a deployment fail if an older
        // database already contains duplicate phone values that need manual review.
        $hasDuplicatePhones = DB::table('users')
            ->select('phone')
            ->whereNotNull('phone')
            ->where('phone', '<>', '')
            ->groupBy('phone')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if (!$hasDuplicatePhones && !Schema::hasIndex('users', 'aquafix_users_phone_unique')) {
            Schema::table('users', fn (Blueprint $table) => $table->unique('phone', 'aquafix_users_phone_unique'));
        }

        if (!Schema::hasIndex('users', 'users_role_index')) {
            Schema::table('users', fn (Blueprint $table) => $table->index('role'));
        }
        if (!Schema::hasIndex('users', 'users_is_active_index')) {
            Schema::table('users', fn (Blueprint $table) => $table->index('is_active'));
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasIndex('users', 'aquafix_users_phone_unique')) {
                $table->dropUnique('aquafix_users_phone_unique');
            }
            if (Schema::hasColumn('users', 'role') && Schema::hasIndex('users', 'users_role_index')) {
                $table->dropIndex('users_role_index');
            }
            if (Schema::hasColumn('users', 'is_active') && Schema::hasIndex('users', 'users_is_active_index')) {
                $table->dropIndex('users_is_active_index');
            }
            $columns = array_values(array_filter(
                ['phone', 'role', 'is_active', 'phone_verified_at'],
                fn (string $column): bool => Schema::hasColumn('users', $column)
            ));
            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
