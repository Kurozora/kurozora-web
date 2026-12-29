<?php

use App\Models\ProfileDecoration;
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
        Schema::create(ProfileDecoration::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('kind');
            $table->string('slug')->unique();
            $table->string('name');
            $table->boolean('is_premium')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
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
        Schema::dropIfExists(ProfileDecoration::TABLE_NAME);
    }
};
