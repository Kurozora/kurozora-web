<?php

use App\Models\ImportRun;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create(ImportRun::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('importer');
            $table->string('name');
            $table->unsignedBigInteger('started_by')->nullable();
            $table->boolean('is_forced')->default(false);
            $table->boolean('is_dry_run')->default(false);
            $table->unsignedTinyInteger('status');
            $table->json('stats')->nullable();
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('finished_at')->nullable();
        });

        Schema::table(ImportRun::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['importer', 'started_at']);
            $table->index('finished_at');

            // Set foreign key constraints
            $table->foreign('started_by')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(ImportRun::TABLE_NAME);
    }
};
