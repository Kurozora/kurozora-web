<?php

use App\Enums\Language;
use App\Models\Manga;
use App\Models\MangaTranslation;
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
        Schema::create(MangaTranslation::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('manga_id');
            $table->string('locale', 2);
            $table->string('title', 280);
            $table->text('synopsis')->nullable();
            $table->string('tagline')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(MangaTranslation::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['manga_id', 'locale', 'deleted_at']);
            $table->index('locale');

            // Set unique key constraints
            $table->unique(['manga_id', 'locale']);

            // Set foreign key constraints
            $table->foreign('manga_id')
                ->references('id')
                ->on(Manga::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . MangaTranslation::TABLE_NAME . " ADD CONSTRAINT manga_translations_locale_check CHECK (locale IN ('" . implode("', '", Language::codes()) . "'))");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(MangaTranslation::TABLE_NAME);
    }
};
