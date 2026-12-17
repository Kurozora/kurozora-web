<?php

use App\Enums\Language;
use App\Models\Casting;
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
        Schema::create(Casting::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('character_id')->nullable();
            $table->unsignedBigInteger('person_id')->nullable();
            $table->unsignedBigInteger('language_id')->nullable();
            $table->timestamps();
        });

        Schema::table(Casting::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique(
                [DB::raw('(COALESCE(character_id, 0))'), DB::raw('(COALESCE(person_id, 0))'), DB::raw('(COALESCE(language_id, 0))')],
                'castings_character_person_language_unique'
            );

            // Set foreign key constraints
            $table->foreign('character_id')
                ->references('id')
                ->on(Character::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('person_id')
                ->references('id')
                ->on(Person::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->index('language_id');
        });

        DB::statement('ALTER TABLE ' . Casting::TABLE_NAME . ' ADD CONSTRAINT castings_language_id_check CHECK (language_id BETWEEN ' . Language::Abkhazian . ' AND ' . Language::Zulu . ')');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(Casting::TABLE_NAME);
    }
};
