<?php

use App\Enums\Language;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Person;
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
        Schema::create('anime_casts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('anime_id');
            $table->unsignedBigInteger('character_id');
            $table->unsignedBigInteger('person_id')->nullable();
            $table->unsignedBigInteger('cast_role_id');
            $table->unsignedBigInteger('language_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('anime_casts', function(Blueprint $table) {
            // Set index key constraints
            $table->index(['anime_id', 'deleted_at', 'id']);
            $table->index('cast_role_id');

            // Set unique key constraints
            $table->unique(
                [DB::raw('(COALESCE(person_id, 0))'), 'character_id', 'anime_id', 'cast_role_id', DB::raw('(COALESCE(language_id, 0))')],
                'anime_cast_person_character_language_unique'
            );

            // Set foreign key constraints
            $table->foreign('person_id')
                ->references('id')
                ->on(Person::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('character_id')
                ->references('id')
                ->on(Character::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('anime_id')
                ->references('id')
                ->on(Anime::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->index('language_id');
        });

        DB::statement('ALTER TABLE anime_casts ADD CONSTRAINT anime_casts_language_id_check CHECK (language_id BETWEEN ' . Language::Abkhazian . ' AND ' . Language::Zulu . ')');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('anime_casts');
    }
};
