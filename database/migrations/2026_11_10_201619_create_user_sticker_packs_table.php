<?php

use App\Models\StickerPack;
use App\Models\User;
use App\Models\UserStickerPack;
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
        Schema::create(UserStickerPack::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('sticker_pack_id');
            $table->timestamps();
        });

        Schema::table(UserStickerPack::TABLE_NAME, function (Blueprint $table) {
            $table->unique(['user_id', 'sticker_pack_id']);

            $table->foreign('user_id')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('sticker_pack_id')
                ->references('id')
                ->on(StickerPack::TABLE_NAME)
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
        Schema::dropIfExists(UserStickerPack::TABLE_NAME);
    }
};
