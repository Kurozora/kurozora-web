<?php

use App\Enums\Language;
use App\Models\Episode;
use App\Models\EpisodeTranslation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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
        Schema::create(EpisodeTranslation::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('episode_id');
            $table->string('locale', 2);
            $table->string('title', 280);
            $table->text('synopsis')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(EpisodeTranslation::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['episode_id', 'locale', 'deleted_at']);
            $table->index('locale');

            // Set unique key constraints
            $table->unique(['episode_id', 'locale']);

            // Set foreign key constraints
            $table->foreign('episode_id')
                ->references('id')
                ->on(Episode::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . EpisodeTranslation::TABLE_NAME . " ADD CONSTRAINT episode_translations_locale_check CHECK (locale IN ('" . implode("', '", Language::codes()) . "'))");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(EpisodeTranslation::TABLE_NAME);
    }
};
