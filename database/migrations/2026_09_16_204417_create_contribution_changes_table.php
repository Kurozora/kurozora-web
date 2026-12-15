<?php

use App\Models\Contribution;
use App\Models\ContributionChange;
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
        Schema::create(ContributionChange::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('contribution_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id')->nullable();
            $table->string('field');
            $table->unsignedTinyInteger('operation');
            $table->json('old_value')->nullable();
            $table->json('new_value')->nullable();
            $table->unsignedTinyInteger('risk');
            $table->unsignedTinyInteger('status');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->unsignedBigInteger('reverted_by_change_id')->nullable();
            $table->timestamp('redacted_at')->nullable();
            $table->timestamps();
        });

        Schema::table(ContributionChange::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['model_type', 'model_id', 'field', 'applied_at']);
            $table->index(['status', 'created_at']);

            // Set foreign key constraints
            $table->foreign('contribution_id')
                ->references('id')
                ->on(Contribution::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('reviewed_by')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('reverted_by_change_id')
                ->references('id')
                ->on(ContributionChange::TABLE_NAME)
                ->nullOnDelete()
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
        Schema::dropIfExists(ContributionChange::TABLE_NAME);
    }
};
