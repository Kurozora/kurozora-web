<?php

use App\Models\ContributionChange;
use App\Models\FieldLock;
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
        Schema::create(FieldLock::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->string('field')->nullable();
            $table->unsignedTinyInteger('blocks');
            $table->json('upstream_values')->nullable();
            $table->unsignedBigInteger('contribution_change_id')->nullable();
            $table->unsignedBigInteger('locked_by')->nullable();
            $table->string('reason')->nullable();
            $table->unsignedBigInteger('released_by')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
        });

        Schema::table(FieldLock::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['model_type', 'model_id', 'field']);

            // Set foreign key constraints
            $table->foreign('contribution_change_id')
                ->references('id')
                ->on(ContributionChange::TABLE_NAME)
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('locked_by')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('released_by')
                ->references('id')
                ->on(User::TABLE_NAME)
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
        Schema::dropIfExists(FieldLock::TABLE_NAME);
    }
};
