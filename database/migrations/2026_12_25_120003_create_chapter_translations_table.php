<?php

use App\Enums\Language;
use App\Models\Chapter;
use App\Models\ChapterTranslation;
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
        Schema::create(ChapterTranslation::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('chapter_id');
            $table->string('locale', 2);
            $table->string('title', 280)->nullable();
            $table->text('synopsis')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(ChapterTranslation::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['chapter_id', 'locale', 'deleted_at']);
            $table->index('locale');

            // Set unique key constraints
            $table->unique(['chapter_id', 'locale']);

            // Set foreign key constraints
            $table->foreign('chapter_id')
                ->references('id')
                ->on(Chapter::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . ChapterTranslation::TABLE_NAME . " ADD CONSTRAINT chapter_translations_locale_check CHECK (locale IN ('" . implode("', '", Language::codes()) . "'))");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(ChapterTranslation::TABLE_NAME);
    }
};
