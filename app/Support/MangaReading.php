<?php

namespace App\Support;

use App\Models\Chapter;
use App\Models\Manga;
use App\Models\User;
use App\Models\UserLibrary;
use App\Models\UserReadChapter;
use App\Models\UserReadVolume;
use App\Models\Volume;
use Illuminate\Support\Collection;

class MangaReading
{
    /**
     * The manga being read.
     *
     * @var Manga
     */
    public readonly Manga $manga;

    /**
     * The reader's library entry of the manga.
     *
     * @var UserLibrary|null
     */
    public readonly ?UserLibrary $userLibrary;

    /**
     * The reader.
     *
     * @var User|null
     */
    public readonly ?User $user;

    /**
     * The IDs of the chapters the reader finished.
     *
     * @var Collection
     */
    public readonly Collection $readChapterIDs;

    /**
     * The IDs of the volumes the reader finished.
     *
     * @var Collection
     */
    public readonly Collection $readVolumeIDs;

    /**
     * The page the reader is on by chapter ID.
     *
     * @var Collection
     */
    public readonly Collection $chapterPages;

    /**
     * The page the reader is on by volume ID.
     *
     * @var Collection
     */
    public readonly Collection $volumePages;

    /**
     * Create the reading state of a manga for a reader.
     *
     * @param Manga            $manga
     * @param UserLibrary|null $userLibrary
     * @param User|null        $user
     */
    public function __construct(Manga $manga, ?UserLibrary $userLibrary, ?User $user = null)
    {
        $this->manga = $manga;
        $this->userLibrary = $userLibrary;
        $this->user = $user;

        $chapterReads = $this->reads(UserReadChapter::class, 'chapter_id', Chapter::TABLE_NAME);
        $volumeReads = $this->reads(UserReadVolume::class, 'volume_id', Volume::TABLE_NAME);

        $this->readChapterIDs = $chapterReads->whereNotNull('completed_at')->pluck('chapter_id')->unique()->values();
        $this->readVolumeIDs = $volumeReads->whereNotNull('completed_at')->pluck('volume_id')->unique()->values();
        $this->chapterPages = $chapterReads->whereNull('completed_at')->pluck('position', 'chapter_id')->filter();
        $this->volumePages = $volumeReads->whereNull('completed_at')->pluck('position', 'volume_id')->filter();
    }

    /**
     * The reading state of the manga for the signed-in user.
     *
     * @param Manga $manga
     *
     * @return self
     */
    public static function forViewer(Manga $manga): self
    {
        $user = auth()->user();
        $userLibrary = $user === null ? null : UserLibrary::query()
            ->where('user_id', '=', $user->id)
            ->where('trackable_type', '=', $manga->getMorphClass())
            ->where('trackable_id', '=', $manga->id)
            ->first();

        return new self($manga, $userLibrary, $user);
    }

    /**
     * Whether the reader has read the chapter.
     *
     * @param Chapter $chapter
     *
     * @return bool
     */
    public function hasReadChapter(Chapter $chapter): bool
    {
        return $this->readChapterIDs->contains($chapter->id);
    }

    /**
     * Whether the reader has read the volume.
     *
     * @param Volume $volume
     *
     * @return bool
     */
    public function hasReadVolume(Volume $volume): bool
    {
        return $this->readVolumeIDs->contains($volume->id);
    }

    /**
     * The page the reader is on in the chapter.
     *
     * @param Chapter $chapter
     *
     * @return int|null
     */
    public function chapterPage(Chapter $chapter): ?int
    {
        $page = $this->chapterPages->get($chapter->id);

        return $page === null ? null : (int) $page;
    }

    /**
     * The page the reader is on in the volume.
     *
     * @param Volume $volume
     *
     * @return int|null
     */
    public function volumePage(Volume $volume): ?int
    {
        $page = $this->volumePages->get($volume->id);

        return $page === null ? null : (int) $page;
    }

    /**
     * Whether the reader has read anything of the manga.
     *
     * @return bool
     */
    public function hasReadAnything(): bool
    {
        return collect([$this->readChapterIDs, $this->readVolumeIDs, $this->chapterPages, $this->volumePages])
            ->contains(fn (Collection $reads) => $reads->isNotEmpty());
    }

    /**
     * The chapter the reader is on, or the first unread one after the furthest they read.
     *
     * @return Chapter|null
     */
    public function nextChapter(): ?Chapter
    {
        $chapters = Chapter::withoutGlobalScopes()
            ->with('translation')
            ->where('manga_id', '=', $this->manga->id)
            ->whereNull('deleted_at');

        if ($this->chapterPages->isNotEmpty()) {
            return (clone $chapters)->whereIn('id', $this->chapterPages->keys())->orderBy('number_total')->first();
        }

        $furthest = $this->readChapterIDs->isEmpty() ? null : (clone $chapters)
            ->whereIn('id', $this->readChapterIDs)
            ->max('number_total');

        return $chapters
            ->when($furthest !== null, fn ($query) => $query->where('number_total', '>', $furthest))
            ->whereNotIn('id', $this->readChapterIDs)
            ->orderBy('number_total')
            ->first();
    }

    /**
     * The address of the chapter in its volume's list, or in the manga's list of chapters.
     *
     * @param Chapter $chapter
     *
     * @return string
     */
    public static function chapterURL(Chapter $chapter): string
    {
        $volume = $chapter->volume_id === null ? null : Volume::withoutGlobalScopes()->whereNull('deleted_at')->find($chapter->volume_id, ['id', 'public_id']);
        $url = $volume === null
            ? route('manga.chapters', Manga::withoutGlobalScopes()->find($chapter->manga_id, ['id', 'slug']))
            : route('volumes.details', $volume);

        return $url . '#chapter-' . $chapter->public_id;
    }

    /**
     * The reader's reads of the manga's chapters or volumes that aren't deleted.
     *
     * @param class-string<UserReadChapter|UserReadVolume> $model
     * @param string                                       $column
     * @param string                                       $table
     *
     * @return Collection
     */
    protected function reads(string $model, string $column, string $table): Collection
    {
        if ($this->user === null) {
            return collect();
        }

        return $model::query()
            ->join($table, $table . '.id', '=', $model::TABLE_NAME . '.' . $column)
            ->where($model::TABLE_NAME . '.user_id', '=', $this->user->id)
            ->where($table . '.manga_id', '=', $this->manga->id)
            ->whereNull($table . '.deleted_at')
            ->get([$model::TABLE_NAME . '.' . $column, $model::TABLE_NAME . '.completed_at', $model::TABLE_NAME . '.position'])
            ->map(fn ($read) => [
                $column => (int) $read->{$column},
                'completed_at' => $read->getRawOriginal('completed_at'),
                'position' => $read->position,
            ]);
    }
}
