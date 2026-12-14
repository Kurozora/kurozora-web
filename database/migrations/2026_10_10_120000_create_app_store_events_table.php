<?php

use App\Models\AppStoreEvent;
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
        Schema::create(AppStoreEvent::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->string('asc_event_id')->nullable();
            $table->string('reference_name');
            $table->string('badge');
            $table->nullableMorphs('model');
            $table->string('deep_link');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->dateTime('publishes_at');
            $table->json('locales');
            $table->string('state')->default('DRAFT');
            $table->dateTime('submitted_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::table(AppStoreEvent::TABLE_NAME, function (Blueprint $table) {
            $table->unique('asc_event_id');

            $table->foreign('created_by')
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
        Schema::dropIfExists(AppStoreEvent::TABLE_NAME);
    }
};
