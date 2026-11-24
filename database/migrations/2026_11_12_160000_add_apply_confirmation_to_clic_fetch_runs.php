<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who confirmed "apply anyway" when a preview crossed a safety limit
 * (App\Support\Clic\ApplyGuard): too many enrolment removals, too many
 * sign-outs, or far fewer CLiC students than SP3 already has.
 *
 * NULL = no confirmation, which is also what a future unattended apply
 * will always have — so it stops instead of writing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clic_fetch_runs', function (Blueprint $table) {
            // users.id is a signed INT in this schema
            $table->integer('enrolment_confirmed_by')->nullable()->after('enrolment_applied_at');
            $table->timestamp('enrolment_confirmed_at')->nullable()->after('enrolment_confirmed_by');
            // model:prune filters on it every day
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('clic_fetch_runs', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropColumn(['enrolment_confirmed_by', 'enrolment_confirmed_at']);
        });
    }
};
