<?php

namespace Tests\Unit\Services;

use App\Models\UserLibrary;
use App\Services\TitleMergeService;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class TitleMergeProgressTest extends TestCase
{
    /**
     * The kept library entry reads as far as either entry did.
     *
     * @return void
     */
    #[Test]
    public function the_kept_entry_reads_as_far_as_either_entry_did(): void
    {
        $winner = $this->entry(['chapters_read' => 40, 'volumes_read' => 6, 'last_read_at' => '2026-01-01 00:00:00.000000']);
        $loser = $this->entry(['chapters_read' => 55, 'volumes_read' => 4, 'last_read_at' => '2026-02-01 00:00:00.000000']);

        $filledValues = $this->fills($winner, $loser);

        $this->assertSame(55, $filledValues['chapters_read']);
        $this->assertArrayNotHasKey('volumes_read', $filledValues);
        $this->assertSame('2026-02-01 00:00:00.000000', $filledValues['last_read_at']);
    }

    /**
     * An entry without progress leaves the kept progress alone.
     *
     * @return void
     */
    #[Test]
    public function an_entry_without_progress_leaves_the_kept_progress_alone(): void
    {
        $winner = $this->entry(['chapters_read' => 12, 'last_read_at' => '2026-01-01 00:00:00.000000']);
        $loser = $this->entry([]);

        $filledValues = $this->fills($winner, $loser);

        $this->assertArrayNotHasKey('chapters_read', $filledValues);
        $this->assertArrayNotHasKey('last_read_at', $filledValues);
    }

    /**
     * A library entry with the given raw values.
     *
     * @param array $attributes
     *
     * @return UserLibrary
     */
    protected function entry(array $attributes): UserLibrary
    {
        return (new UserLibrary)->setRawAttributes([
            'status' => 0,
            'rewatch_count' => 0,
            'chapters_read' => null,
            'volumes_read' => null,
            'last_read_at' => null,
            ...$attributes,
        ], true);
    }

    /**
     * The values the winner takes from the loser.
     *
     * @param UserLibrary $winner
     * @param UserLibrary $loser
     *
     * @return array
     */
    protected function fills(UserLibrary $winner, UserLibrary $loser): array
    {
        return (new ReflectionMethod(TitleMergeService::class, 'libraryFills'))
            ->invoke(app(TitleMergeService::class), $winner, $loser);
    }
}
