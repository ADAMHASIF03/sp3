<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Apply reference data" (faculty, programme, course, course ↔ programme)
 * is tracked on the same run as the preview it applies.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clic_fetch_runs', function (Blueprint $table) {
            // null (not applied) → queued → running → applied | failed
            $table->string('reference_status', 20)->nullable()->after('error');
            $table->json('reference_result')->nullable()->after('reference_status');
            $table->text('reference_error')->nullable()->after('reference_result');
            $table->timestamp('reference_applied_at')->nullable()->after('reference_error');
        });
    }

    public function down(): void
    {
        Schema::table('clic_fetch_runs', function (Blueprint $table) {
            $table->dropColumn(['reference_status', 'reference_result', 'reference_error', 'reference_applied_at']);
        });
    }
};
