<?php

use App\Models\Song;
use App\Models\SongLyricDraft;
use App\Models\User;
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
        Schema::create(SongLyricDraft::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('song_id');
            $table->json('document');
            $table->unsignedBigInteger('am_id')->nullable();
            $table->timestamps();
        });

        Schema::table(SongLyricDraft::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index('updated_at');

            // Set unique key constraints
            $table->unique(['user_id', 'song_id']);

            // Set foreign key constraints
            $table->foreign('user_id')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('song_id')
                ->references('id')
                ->on(Song::TABLE_NAME)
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
        Schema::dropIfExists(SongLyricDraft::TABLE_NAME);
    }
};
