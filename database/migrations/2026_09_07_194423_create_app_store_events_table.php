<?php

use App\Models\AppStoreEvent;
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
            $table->string('asc_event_id')->nullable()->unique();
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
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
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
        Schema::dropIfExists(AppStoreEvent::TABLE_NAME);
    }
};
