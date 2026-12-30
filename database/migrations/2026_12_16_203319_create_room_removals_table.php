<?php

use App\Models\Room;
use App\Models\RoomRemoval;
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
        Schema::create(RoomRemoval::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('room_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();

            $table->unique(['room_id', 'user_id']);

            $table->foreign('room_id')
                ->references('id')
                ->on(Room::TABLE_NAME)
                ->cascadeOnDelete();

            $table->foreign('user_id')
                ->references('id')
                ->on(User::TABLE_NAME)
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
        Schema::dropIfExists(RoomRemoval::TABLE_NAME);
    }
};
