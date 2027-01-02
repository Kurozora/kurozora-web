<?php

use App\Enums\Language;
use App\Models\Volume;
use App\Models\VolumeTranslation;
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
        Schema::create(VolumeTranslation::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('volume_id');
            $table->string('locale', 2);
            $table->string('title', 280)->nullable();
            $table->text('synopsis')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(VolumeTranslation::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['volume_id', 'locale', 'deleted_at']);
            $table->index('locale');

            // Set unique key constraints
            $table->unique(['volume_id', 'locale']);

            // Set foreign key constraints
            $table->foreign('volume_id')
                ->references('id')
                ->on(Volume::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . VolumeTranslation::TABLE_NAME . " ADD CONSTRAINT volume_translations_locale_check CHECK (locale IN ('" . implode("', '", Language::codes()) . "'))");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(VolumeTranslation::TABLE_NAME);
    }
};
