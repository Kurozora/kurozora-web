<?php

use App\Models\Contribution;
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
        Schema::create(Contribution::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('import_run_id')->nullable();
            $table->string('model_type');
            $table->unsignedBigInteger('model_id')->nullable();
            $table->unsignedTinyInteger('kind');
            $table->unsignedTinyInteger('status');
            $table->text('note')->nullable();
            $table->string('source_url', 2048)->nullable();
            $table->unsignedBigInteger('reverts_contribution_id')->nullable();
            $table->timestamp('takes_effect_at')->nullable();
            $table->timestamps();
        });

        Schema::table(Contribution::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['user_id', 'created_at']);
            $table->index('import_run_id');
            $table->index(['model_type', 'model_id']);

            // Set foreign key constraints
            $table->foreign('user_id')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('reverts_contribution_id')
                ->references('id')
                ->on(Contribution::TABLE_NAME)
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
        Schema::dropIfExists(Contribution::TABLE_NAME);
    }
};
