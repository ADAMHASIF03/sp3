<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Results release (audit F1).
 *
 * academic_sessions.results_released_at: when an admin let lecturers see this
 * session's evaluation scores. NULL = hidden: lecturers see response counts
 * only. Set and cleared from Admin → Academic Sessions; never mass-assignable.
 *
 * Sessions that already exist are marked released, so nothing a lecturer can
 * see today disappears on deploy. To hide the current session, use its
 * Actions menu after deploying. New sessions (CLiC fetch, CSV) start hidden.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_sessions', function (Blueprint $table) {
            $table->timestamp('results_released_at')->nullable()->after('evaluation_open');
        });

        DB::table('academic_sessions')->update(['results_released_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('academic_sessions', function (Blueprint $table) {
            $table->dropColumn('results_released_at');
        });
    }
};
