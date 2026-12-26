<?php

use App\Models\Emoji;
use App\Models\EmojiPack;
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
        Schema::create(Emoji::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('emoji_pack_id');
            $table->string('slug');
            $table->string('image');
            $table->string('static_image')->nullable();
            $table->string('accessibility_text')->nullable();
            $table->json('emoji_tags')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table(Emoji::TABLE_NAME, function (Blueprint $table) {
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
        Schema::dropIfExists(Emoji::TABLE_NAME);
    }
};
