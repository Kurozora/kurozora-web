<?php

use App\Models\Casting;
use App\Models\MediaArtist;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
        Schema::create(MediaArtist::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->unsignedBigInteger('casting_id');
            $table->unsignedSmallInteger('position')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(MediaArtist::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['model_type', 'model_id', 'deleted_at', 'position']);
            $table->index(['casting_id', 'deleted_at']);

            // Set unique key constraints
            $table->unique(['model_type', 'model_id', 'casting_id']);

            // Set foreign key constraints
            $table->foreign('casting_id')
                ->references('id')
                ->on(Casting::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(MediaArtist::TABLE_NAME);
    }
};
