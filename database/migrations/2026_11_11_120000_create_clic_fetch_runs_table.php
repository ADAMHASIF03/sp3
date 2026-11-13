<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per "Fetch from CLiC" run.
 *
 * The page polls this row while the queued job works, and shows the report
 * (per-section new / updated / unchanged / skipped counts, plus the reasons
 * rows were skipped) once it is done. Nothing in SP3's own tables changes
 * during a preview.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clic_fetch_runs', function (Blueprint $table) {
            $table->id();
            $table->string('session_code', 20);
            // queued → running → previewed | failed
            $table->string('status', 20)->index();
            // users.id is a signed INT in this schema
            $table->integer('users_id')->nullable()->index();
            $table->json('report')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clic_fetch_runs');
    }
};
