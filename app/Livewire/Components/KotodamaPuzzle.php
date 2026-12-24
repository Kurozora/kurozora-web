<?php

namespace App\Livewire\Components;

use App\Enums\Minigames\Kotodama\GameMode;
use App\Http\Controllers\Web\Minigames\KotodamaController;
use App\Models\Minigames\Kotodama\Game;
use App\Models\Minigames\Kotodama\Word;
use App\Services\Minigames\Kotodama\GameCoordinator;
use App\Services\Minigames\Kotodama\PuzzleResolver;
use App\Services\Minigames\Kotodama\ShareGridFormatter;
use App\Services\Minigames\Kotodama\StatsService;
use App\Traits\Livewire\WithKotodamaFlash;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class KotodamaPuzzle extends Component
{
    use WithKotodamaFlash;

    /**
     * The current game ID.
     *
     * @var int|null $gameId
     */
    public ?int $gameId = null;

    /**
     * The mode the game is played in.
     *
     * @var int $mode
     */
    public int $mode;

    /**
     * The seed of the challenge being played.
     *
     * @var string|null $versusSeed
     */
    public ?string $versusSeed = null;

    /**
     * Prepare the component.
     *
     * @param int|null    $gameId
     * @param int         $mode
     * @param string|null $flash
     * @param string|null $versusSeed
     *
     * @return void
     */
    public function mount(?int $gameId, int $mode, ?string $flash = null, ?string $versusSeed = null): void
    {
        $this->gameId = $gameId;
        $this->mode = $mode;
        $this->flash = $flash;
        $this->versusSeed = $versusSeed;
    }

    /**
     * The live game instance.
     *
     * @return Game|null
     */
    #[Computed]
    public function game(): ?Game
    {
        if (!$this->gameId) {
            return null;
        }

        return Game::with(['word.subject', 'guesses'])
            ->find($this->gameId);
    }

    /**
     * The challenge being played.
     *
     * @return Game|null
     */
    #[Computed]
    public function challenge(): ?Game
    {
        if (!$this->versusSeed) {
            return null;
        }

        return Game::with(['guesses', 'user.media'])
            ->firstWhere('versus_seed', '=', $this->versusSeed);
    }

    /**
     * The challenger's game when someone else's challenge is being played.
     *
     * @return Game|null
     */
    #[Computed]
    public function challenger(): ?Game
    {
        $challenge = $this->challenge;

        if (!$challenge || $challenge->id === $this->gameId) {
            return null;
        }

        return $challenge;
    }

    /**
     * The challenge's leaderboard.
     *
     * @return Collection|null
     */
    #[Computed]
    public function leaderboard(): ?Collection
    {
        $challenge = $this->challenge;

        if (!$challenge || !$this->game?->isFinished()) {
            return null;
        }

        return StatsService::versusLeaderboard($challenge, KotodamaController::LEADERBOARD_LIMIT);
    }

    /**
     * Submit a guess against the current game.
     *
     * @param string $guess
     *
     * @return void
     */
    public function submit(string $guess = ''): void
    {
        $game = $this->game;

        if (!$game || $game->isFinished()) {
            return;
        }

        $guess = strtolower(trim($guess));
        $expectedLength = Word::LENGTH;

        if (mb_strlen($guess) !== $expectedLength) {
            $this->flash = __('The guess must be exactly :count letters long.', ['count' => $expectedLength]);
            return;
        }

        try {
            GameCoordinator::submitGuess($game, $guess);
            $this->flash = null;
        } catch (ValidationException $exception) {
            $this->flash = collect($exception->errors())->flatten()->first();
        }

        unset($this->game, $this->leaderboard);

        if ($this->game?->isFinished()) {
            $this->dispatch('kotodama-finished');
        }
    }

    /**
     * Start a new unlimited game.
     *
     * @return void
     */
    public function next(): void
    {
        if (!GameMode::fromValue($this->mode)->is(GameMode::Unlimited)) {
            return;
        }

        $word = PuzzleResolver::unlimited($this->game?->word_id);

        $game = GameCoordinator::startUnlimited(
            $word,
            auth()->user(),
            GameCoordinator::guestTokenFor(session()->getId())
        );

        $this->gameId = $game->id;
        $this->versusSeed = null;
        $this->flash = null;

        unset($this->game, $this->challenge, $this->challenger, $this->leaderboard);
    }

    /**
     * The challenge link of a finished game owned by the signed-in user.
     *
     * @param Game|null $game
     *
     * @return string|null
     */
    protected function challengeURL(?Game $game): ?string
    {
        if (!$game || !$game->user_id || $game->user_id !== auth()->id() || !$this->canChallenge($game)) {
            return null;
        }

        return route('kotodama.versus', GameCoordinator::challenge($game)->versus_seed);
    }

    /**
     * Whether a game can become a challenge.
     *
     * @param Game $game
     *
     * @return bool
     */
    protected function canChallenge(Game $game): bool
    {
        return $game->shouldRevealAnswer()
            && in_array($game->mode?->value, [GameMode::Unlimited, GameMode::Versus], true);
    }

    /**
     * The share grid for the finished game.
     *
     * @return string|null
     */
    public function shareText(): ?string
    {
        $game = $this->game;

        if (!$game || !$game->shouldRevealAnswer()) {
            return null;
        }

        return ShareGridFormatter::format($game);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        $game = $this->game;

        return view('livewire.components.kotodama-puzzle', [
            'game' => $game,
            'gameMode' => GameMode::fromValue($this->mode),
            'shareText' => $this->shareText(),
            'challenger' => $this->challenger,
            'leaderboard' => $this->leaderboard,
            'challengeText' => $game && $this->canChallenge($game) ? ShareGridFormatter::challengeText($game) : null,
            'challengeURL' => $this->challengeURL($game),
        ]);
    }
}
