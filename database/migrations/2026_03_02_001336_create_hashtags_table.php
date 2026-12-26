<?php

use App\Models\Hashtag;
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
        Schema::create(Hashtag::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('usage_count')->default(0);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(Hashtag::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index('last_used_at');

            // Set unique key constraints
            $table->unique(['name']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(Hashtag::TABLE_NAME);
    }
};
