<?php

use App\Models\User;
use App\Models\UserFavoriteGif;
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
        Schema::create(UserFavoriteGif::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->text('url');
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::table(UserFavoriteGif::TABLE_NAME, function (Blueprint $table) {
            $table->foreign('user_id')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . UserFavoriteGif::TABLE_NAME . ' ADD UNIQUE user_favorite_gifs_user_id_url_unique (user_id, url(255))');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(UserFavoriteGif::TABLE_NAME);
    }
};
