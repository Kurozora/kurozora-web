<?php

use App\Enums\StickerEffect;
use App\Models\User;
use App\Models\UserGlyph;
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
        Schema::create(UserGlyph::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('token')->collation('utf8mb4_bin');
            $table->unsignedTinyInteger('effect')->default(StickerEffect::Original);
            $table->timestamp('favorited_at')->nullable();
            $table->timestamps();
        });

        Schema::table(UserGlyph::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique(['user_id', 'token']);

            // Set foreign key constraints
            $table->foreign('user_id')
                ->references('id')
                ->on(User::TABLE_NAME)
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
        Schema::dropIfExists(UserGlyph::TABLE_NAME);
    }
};
