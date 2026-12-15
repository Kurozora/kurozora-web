<?php

use App\Models\ContributionReviewer;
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
        Schema::create(ContributionReviewer::TABLE_NAME, function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->primary();
            $table->smallInteger('score')->default(0);
            $table->timestamp('suspended_until')->nullable();
            $table->unsignedTinyInteger('suspension_count')->default(0);
            $table->timestamps();
        });

        Schema::table(ContributionReviewer::TABLE_NAME, function (Blueprint $table) {
            // Set foreign key constraints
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
        Schema::dropIfExists(ContributionReviewer::TABLE_NAME);
    }
};
