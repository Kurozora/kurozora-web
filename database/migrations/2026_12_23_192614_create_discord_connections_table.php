<?php

use App\Models\DiscordConnection;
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
        Schema::create(DiscordConnection::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained(User::TABLE_NAME)->cascadeOnDelete();
            $table->string('discord_user_id')->unique();
            $table->string('username');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(DiscordConnection::TABLE_NAME);
    }
};
