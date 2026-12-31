<?php

namespace App\View\Components\Lockups;

use App\Enums\MentionableType;
use App\Enums\PollKind;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Post;
use App\Models\PostPoll;
use App\Models\PostPollOption;
use App\Support\PollContent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class PollCard extends Component
{
    // Colors of the cards that have no artwork to take one from
    const array COLORS = ['#2d6f8f', '#a34a2c', '#5b3d8c', '#1f7a5c', '#8c2f5a', '#3650a3', '#7a5a1f'];

    // Colors behind the answers yes and no
    const array YES_OR_NO_COLORS = ['#1f7a5c', '#a3354a'];

    /**
     * The post the poll belongs to.
     *
     * @var Post $post
     */
    public Post $post;

    /**
     * The poll on the card.
     *
     * @var PostPoll $poll
     */
    public PostPoll $poll;

    /**
     * The kind of the poll.
     *
     * @var PollKind $kind
     */
    public PollKind $kind;

    /**
     * The options that are drawn on the card.
     *
     * @var Collection $options
     */
    public Collection $options;

    /**
     * The text of the post.
     *
     * @var string $question
     */
    public string $question;

    /**
     * The line above the question.
     *
     * @var string $caption
     */
    public string $caption;

    /**
     * Where the poll stands.
     *
     * @var string $status
     */
    public string $status;

    /**
     * The background of the card.
     *
     * @var string $background
     */
    public string $background;

    /**
     * Whether the viewer can still vote.
     *
     * @var bool $takesVote
     */
    public bool $takesVote;

    /**
     * Create the component.
     *
     * @param PostPoll $poll
     * @param int      $position
     */
    public function __construct(PostPoll $poll, int $position = 0)
    {
        $this->poll = $poll;
        $this->post = $poll->post;
        $this->kind = PollContent::kind($poll->options);
        $this->options = $poll->options
            ->filter(fn (PostPollOption $option) => $option->subject !== null || !$this->showsArtwork())
            ->values();
        $this->question = PollContent::question($this->post);
        $this->caption = $this->makeCaption();
        $this->status = $this->makeStatus();
        $this->background = $this->makeBackground($position);
        $this->takesVote = !$poll->hasEnded()
            && $poll->votes->isEmpty()
            && $this->post->user_id !== auth()->id();
    }

    /**
     * Get the view that represents the component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('components.lockups.poll-card');
    }

    /**
     * Whether the card shows images of its options.
     *
     * @return bool
     */
    public function showsArtwork(): bool
    {
        return $this->kind->in([PollKind::Pair, PollKind::Songs, PollKind::Titles, PollKind::Faces, PollKind::Mixed]);
    }

    /**
     * Returns the height of the image of an option.
     *
     * @param int $index
     *
     * @return string
     */
    public function imageHeight(int $index): string
    {
        $isPoster = in_array($this->options[$index]->subjectType()->value, [MentionableType::Anime, MentionableType::Manga, MentionableType::LiveAction], true);

        return match (true) {
            $this->kind->is(PollKind::Pair) => '6.75rem',
            $this->isInFront($index) => '7rem',
            $this->kind->is(PollKind::Songs) && $this->options->count() === 3 => '5.5rem',
            $isPoster => 'min(7.25rem, 30vw)',
            default => 'min(5.25rem, 21vw)',
        };
    }

    /**
     * Whether the option is the middle one of three songs.
     *
     * @param int $index
     *
     * @return bool
     */
    public function isInFront(int $index): bool
    {
        return $this->kind->is(PollKind::Songs) && $this->options->count() === 3 && $index === 1;
    }

    /**
     * Returns the line above the question.
     *
     * @return string
     */
    private function makeCaption(): string
    {
        $release = $this->poll->hasEnded() ? null : $this->poll->closesWith;

        return match (true) {
            $release === null => $this->kind->title(),
            $release instanceof Episode => __('Before Episode :x', ['x' => $release->number_total]),
            $release instanceof Anime => __('Before the Premiere'),
            default => __('Before the Release'),
        };
    }

    /**
     * Returns where the poll stands.
     *
     * @return string
     */
    private function makeStatus(): string
    {
        $release = $this->poll->closesWith;

        return match (true) {
            $this->poll->hasEnded() => __('Results Are In'),
            $this->poll->ends_at->isToday() => __('Ends Today'),
            $release instanceof Episode, $release instanceof Anime => __('Ends When It Airs'),
            $release !== null => __('Ends When It’s Out'),
            $this->poll->created_at->gt(now()->subHours(12)) => __('New'),
            default => __('Happening Now'),
        };
    }

    /**
     * Returns the background of the card.
     *
     * @param int $position
     *
     * @return string
     */
    private function makeBackground(int $position): string
    {
        $fallbacks = [self::COLORS[$position % count(self::COLORS)], self::COLORS[($position + 1) % count(self::COLORS)]];

        if ($this->kind->isSplit()) {
            [$start, $end] = match ($this->kind->value) {
                PollKind::YesOrNo => $this->yesOrNoColors(),
                PollKind::Pair => $this->pairColors($fallbacks),
                default => $fallbacks,
            };

            return "linear-gradient(105deg, $start 49.8%, $end 50%)";
        }

        $color = ($this->showsArtwork() ? $this->artworkColor($this->options->first()) : null) ?? $fallbacks[0];

        return "linear-gradient(160deg, $color, color-mix(in srgb, $color 45%, black))";
    }

    /**
     * Returns the colors behind yes and no in the author's order.
     *
     * @return string[]
     */
    private function yesOrNoColors(): array
    {
        return PollContent::isYes($this->options->first()->title) ? self::YES_OR_NO_COLORS : array_reverse(self::YES_OR_NO_COLORS);
    }

    /**
     * Returns two colors that are easy to tell apart.
     *
     * @param string[] $fallbacks
     *
     * @return string[]
     */
    private function pairColors(array $fallbacks): array
    {
        $start = $this->artworkColor($this->options->first()) ?? $fallbacks[0];
        $end = $this->artworkColor($this->options->last()) ?? $fallbacks[1];
        $distance = abs(static::hueOf($start) - static::hueOf($end));

        if (min($distance, 360 - $distance) >= 40) {
            return [$start, $end];
        }

        $hue = (static::hueOf($start) + 150) % 360;

        return [$start, "hsl($hue 45% 34%)"];
    }

    /**
     * Returns a color of the option's image that white text stays readable on.
     *
     * @param PostPollOption $option
     *
     * @return string|null
     */
    private function artworkColor(PostPollOption $option): ?string
    {
        $color = $option->subject === null ? null : PostPollOption::imageColor($option->subject);

        if ($color === null) {
            return null;
        }

        $channels = array_map(fn (int $channel) => $channel / 255, sscanf($color, '#%02x%02x%02x'));
        $chroma = max($channels) - min($channels);
        $lightness = (max($channels) + min($channels)) / 2;

        // Grays say nothing about the image.
        if ($chroma < 0.08) {
            return null;
        }

        $saturation = $chroma / (1 - abs(2 * $lightness - 1));

        return sprintf(
            'hsl(%d %d%% %d%%)',
            static::hueOf($color),
            round(max(0.4, min(0.65, $saturation)) * 100),
            round(max(0.28, min(0.38, $lightness)) * 100)
        );
    }

    /**
     * Returns the hue of a color in degrees.
     *
     * @param string $color
     *
     * @return int
     */
    private static function hueOf(string $color): int
    {
        if (str_starts_with($color, 'hsl')) {
            return sscanf($color, 'hsl(%d')[0];
        }

        [$red, $green, $blue] = sscanf($color, '#%02x%02x%02x');

        return ((int) round(rad2deg(atan2(sqrt(3) * ($green - $blue), 2 * $red - $green - $blue))) + 360) % 360;
    }
}