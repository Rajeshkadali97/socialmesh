<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS workspaces_single_initial');
            DB::statement('CREATE UNIQUE INDEX workspaces_single_initial ON workspaces (is_initial) WHERE is_initial = 1');
        } elseif ($driver === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS workspaces_single_initial');
            DB::statement('CREATE UNIQUE INDEX workspaces_single_initial ON workspaces (is_initial) WHERE is_initial IS TRUE');
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver !== 'sqlite' && $driver !== 'pgsql') {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS workspaces_single_initial');

        if (DB::table('workspaces')->where('is_initial', false)->count() <= 1) {
            DB::statement('CREATE UNIQUE INDEX workspaces_single_initial ON workspaces (is_initial) WHERE is_initial');
        }
    }
};
