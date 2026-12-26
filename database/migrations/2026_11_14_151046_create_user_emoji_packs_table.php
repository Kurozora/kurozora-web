<?php

use App\Models\EmojiPack;
use App\Models\User;
use App\Models\UserEmojiPack;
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
        Schema::create(UserEmojiPack::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('emoji_pack_id');
            $table->timestamps();
        });

        Schema::table(UserEmojiPack::TABLE_NAME, function (Blueprint $table) {
            $table->unique(['user_id', 'emoji_pack_id']);

            $table->foreign('user_id')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('emoji_pack_id')
                ->references('id')
                ->on(EmojiPack::TABLE_NAME)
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
        Schema::dropIfExists(UserEmojiPack::TABLE_NAME);
    }
};
