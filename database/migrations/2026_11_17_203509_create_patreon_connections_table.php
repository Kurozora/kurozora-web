<?php

use App\Models\PatreonConnection;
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
        Schema::create(PatreonConnection::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained(User::TABLE_NAME)->cascadeOnDelete();
            $table->string('patreon_user_id')->unique();
            $table->text('access_token');
            $table->text('refresh_token');
            $table->dateTime('token_expires_at');
            $table->boolean('is_active_patron')->default(false);
            $table->dateTime('last_checked_at')->nullable();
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
        Schema::dropIfExists(PatreonConnection::TABLE_NAME);
    }
};
