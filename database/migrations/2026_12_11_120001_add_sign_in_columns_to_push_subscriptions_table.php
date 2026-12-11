<?php

use App\Models\PushSubscription;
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
        Schema::table(PushSubscription::TABLE_NAME, function (Blueprint $table) {
            $table->string('session_id')->nullable();
            $table->string('password_fingerprint', 64)->nullable();
            $table->string('remember_fingerprint', 64)->nullable();
        });

        Schema::table(PushSubscription::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index('session_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table(PushSubscription::TABLE_NAME, function (Blueprint $table) {
            $table->dropIndex(['session_id']);
            $table->dropColumn(['session_id', 'password_fingerprint', 'remember_fingerprint']);
        });
    }
};
