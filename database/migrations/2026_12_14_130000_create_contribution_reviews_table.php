<?php

use App\Models\ContributionChange;
use App\Models\ContributionReview;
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
        Schema::create(ContributionReview::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('contribution_change_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedTinyInteger('vote');
            $table->unsignedSmallInteger('weight');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::table(ContributionReview::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique(['contribution_change_id', 'user_id']);

            // Set index key constraints
            $table->index(['user_id', 'created_at']);

            // Set foreign key constraints
            $table->foreign('contribution_change_id')
                ->references('id')
                ->on(ContributionChange::TABLE_NAME)
                ->cascadeOnDelete();
            $table->foreign('user_id')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(ContributionReview::TABLE_NAME);
    }
};
