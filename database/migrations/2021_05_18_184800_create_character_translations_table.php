<?php

use App\Enums\Language;
use App\Models\Character;
use App\Models\CharacterTranslation;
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
        Schema::create(CharacterTranslation::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('character_id');
            $table->string('locale', 2);
            $table->string('name', 280);
            $table->text('about')->nullable();
            $table->string('short_description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(CharacterTranslation::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['character_id', 'locale', 'deleted_at']);
            $table->index('locale');

            // Set unique key constraints
            $table->unique(['character_id', 'locale']);

            // Set foreign key constraints
            $table->foreign('character_id')
                ->references('id')
                ->on(Character::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . CharacterTranslation::TABLE_NAME . " ADD CONSTRAINT character_translations_locale_check CHECK (locale IN ('" . implode("', '", Language::codes()) . "'))");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(CharacterTranslation::TABLE_NAME);
    }
};
