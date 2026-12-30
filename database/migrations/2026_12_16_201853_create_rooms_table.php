<?php

use App\Models\Episode;
use App\Models\Room;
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
        Schema::create(Room::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->string('public_id')->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('episode_id');
            $table->unsignedTinyInteger('access')->default(0);
            $table->unsignedTinyInteger('remote')->default(0);
            $table->boolean('is_locked')->default(false);
            $table->dateTime('ended_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->cascadeOnDelete();

            $table->foreign('episode_id')
                ->references('id')
                ->on(Episode::TABLE_NAME)
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(Room::TABLE_NAME);
    }
};
