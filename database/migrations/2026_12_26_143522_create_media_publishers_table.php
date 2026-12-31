<?php

use App\Enums\Language;
use App\Models\MediaPublisher;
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
        Schema::create(MediaPublisher::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->unsignedBigInteger('studio_id');
            $table->unsignedBigInteger('language_id');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(MediaPublisher::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique(['model_type', 'model_id', 'studio_id', 'language_id'], 'media_publisher_unique');

            // Set foreign key constraints
            $table->foreign('studio_id')
                ->references('id')
                ->on('studios')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . MediaPublisher::TABLE_NAME . ' ADD CONSTRAINT media_publishers_language_id_check CHECK (language_id BETWEEN ' . Language::Abkhazian . ' AND ' . Language::Zulu . ')');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(MediaPublisher::TABLE_NAME);
    }
};
