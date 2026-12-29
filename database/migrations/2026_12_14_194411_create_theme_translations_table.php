<?php

use App\Enums\Language;
use App\Models\Theme;
use App\Models\ThemeTranslation;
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
        Schema::create(ThemeTranslation::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->foreignId('theme_id');
            $table->string('locale', 2);
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(ThemeTranslation::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index('locale');

            // Set unique key constraints
            $table->unique(['theme_id', 'locale']);

            // Set foreign key constraints
            $table->foreign('theme_id')
                ->references('id')
                ->on(Theme::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . ThemeTranslation::TABLE_NAME . " ADD CONSTRAINT theme_translations_locale_check CHECK (locale IN ('" . implode("', '", Language::codes()) . "'))");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(ThemeTranslation::TABLE_NAME);
    }
};
