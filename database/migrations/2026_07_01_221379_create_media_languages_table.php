<?php

use App\Enums\Language;
use App\Models\MediaLanguage;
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
        Schema::create(MediaLanguage::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->morphs('model');
            $table->unsignedBigInteger('language_id');
            $table->unsignedTinyInteger('type');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(MediaLanguage::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique(['model_type', 'model_id', 'language_id', 'type'], 'media_language_unique');
            $table->index('language_id');
        });

        DB::statement('ALTER TABLE ' . MediaLanguage::TABLE_NAME . ' ADD CONSTRAINT media_languages_language_id_check CHECK (language_id BETWEEN ' . Language::Abkhazian . ' AND ' . Language::Zulu . ')');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(MediaLanguage::TABLE_NAME);
    }
};
