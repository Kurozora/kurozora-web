<?php

use App\Enums\ReadState;
use App\Enums\ViewingDatePrecision;
use App\Enums\ViewingSource;
use App\Models\Volume;
use App\Models\User;
use App\Models\UserReadVolume;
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
        Schema::create(UserReadVolume::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('volume_id');
            $table->unsignedTinyInteger('state')->default(ReadState::Reading);
            $table->unsignedTinyInteger('progress')->default(0);
            // The last page read.
            $table->unsignedSmallInteger('position')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedTinyInteger('date_precision')->default(ViewingDatePrecision::Exact);
            $table->unsignedTinyInteger('source')->default(ViewingSource::Unknown);
            $table->char('batch_id', 26)->nullable();
            $table->timestamps();
        });

        Schema::table(UserReadVolume::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['user_id', 'created_at', 'volume_id']);
            $table->index(['user_id', 'completed_at']);
            $table->index(['volume_id', 'user_id']);

            // Set foreign key constraints
            $table->foreign('user_id')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('volume_id')
                ->references('id')
                ->on(Volume::TABLE_NAME)
                ->cascadeOnDelete()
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
        Schema::dropIfExists(UserReadVolume::TABLE_NAME);
    }
};
