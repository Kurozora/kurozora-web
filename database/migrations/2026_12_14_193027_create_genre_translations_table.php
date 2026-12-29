<?php

use App\Enums\Language;
use App\Models\Genre;
use App\Models\GenreTranslation;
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
        Schema::create(GenreTranslation::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->foreignId('genre_id');
            $table->string('locale', 2);
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(GenreTranslation::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index('locale');

            // Set unique key constraints
            $table->unique(['genre_id', 'locale']);

            // Set foreign key constraints
            $table->foreign('genre_id')
                ->references('id')
                ->on(Genre::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . GenreTranslation::TABLE_NAME . " ADD CONSTRAINT genre_translations_locale_check CHECK (locale IN ('" . implode("', '", Language::codes()) . "'))");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(GenreTranslation::TABLE_NAME);
    }
};
