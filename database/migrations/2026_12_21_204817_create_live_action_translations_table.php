<?php

use App\Enums\Language;
use App\Models\LiveAction;
use App\Models\LiveActionTranslation;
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
        Schema::create(LiveActionTranslation::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('live_action_id');
            $table->string('locale', 2);
            $table->string('title', 280);
            $table->text('synopsis')->nullable();
            $table->string('tagline')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(LiveActionTranslation::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['live_action_id', 'locale', 'deleted_at']);
            $table->index('locale');

            // Set unique key constraints
            $table->unique(['live_action_id', 'locale']);

            // Set foreign key constraints
            $table->foreign('live_action_id')
                ->references('id')
                ->on(LiveAction::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . LiveActionTranslation::TABLE_NAME . " ADD CONSTRAINT live_action_translations_locale_check CHECK (locale IN ('" . implode("', '", Language::codes()) . "'))");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(LiveActionTranslation::TABLE_NAME);
    }
};
