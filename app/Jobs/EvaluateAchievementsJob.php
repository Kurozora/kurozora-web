<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\AchievementService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\SerializesModels;

class EvaluateAchievementsJob implements ShouldQueue
{
    use Dispatchable, Queueable, SerializesModels;

    /**
     * The user to evaluate achievements for.
     *
     * @var User
     */
    protected User $user;

    /**
     * Create a new job instance.
     *
     * @param User $user
     *
     * @return void
     */
    public function __construct(User $user)
    {
        $this->user = $user;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        app(AchievementService::class)->evaluate($this->user);
    }
}
