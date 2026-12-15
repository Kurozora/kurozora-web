<?php

use App\Models\ContributionSource;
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
        Schema::create(ContributionSource::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->string('domain');
            $table->unsignedInteger('accepted_count')->default(0);
            $table->unsignedInteger('rejected_count')->default(0);
            $table->unsignedInteger('reverted_count')->default(0);
            $table->timestamps();
        });

        Schema::table(ContributionSource::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique('domain');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(ContributionSource::TABLE_NAME);
    }
};
