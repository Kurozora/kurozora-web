<?php

use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create(Report::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->morphs('reportable');
            $table->unsignedBigInteger('user_id');
            $table->string('reason_key');
            $table->text('details')->nullable();
            $table->unsignedTinyInteger('resolution')->nullable();
            $table->unsignedBigInteger('resolved_by_id')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::table(Report::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['reportable_type', 'reportable_id', 'user_id']);
            $table->index(['resolved_at', 'id']);

            // Set foreign key constraints
            $table->foreign('user_id')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('resolved_by_id')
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
        Schema::dropIfExists(Report::TABLE_NAME);
    }
};
