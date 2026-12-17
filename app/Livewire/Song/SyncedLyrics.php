<?php

namespace App\Livewire\Song;

use App\Enums\StaffActionKind;
use App\Models\Song;
use App\Models\SongLyric;
use App\Models\StaffAction;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class SyncedLyrics extends Component
{
    use WithFileUploads;

    /**
     * The song whose synced lyrics are managed.
     *
     * @var Song $song
     */
    #[Locked]
    public Song $song;

    /**
     * The uploaded TTML file.
     *
     * @var TemporaryUploadedFile|null $ttmlFile
     */
    public ?TemporaryUploadedFile $ttmlFile = null;

    /**
     * Prepare the component.
     *
     * @param Song $song
     *
     * @return void
     */
    public function mount(Song $song): void
    {
        abort_unless(auth()->user()?->can('edit-catalog'), 403);

        $this->song = $song;
    }

    /**
     * The song's synced lyrics with their line counts.
     *
     * @return Collection
     */
    #[Computed]
    public function lyrics(): Collection
    {
        return SongLyric::where('song_id', '=', $this->song->id)
            ->withCount('lines')
            ->orderBy('id')
            ->get();
    }

    /**
     * Replace the song's Apple Music lyrics in the file's language with the uploaded file.
     *
     * @return void
     */
    public function import(): void
    {
        abort_unless(auth()->user()?->can('edit-catalog'), 403);

        $this->resetErrorBag();
        $this->validate([
            'ttmlFile' => ['required', 'file', 'max:2048', 'extensions:ttml,xml'],
        ], [], ['ttmlFile' => __('lyrics file')]);

        if (blank($this->song->am_id)) {
            $this->addError('ttmlFile', __('Add the Apple Music ID first. The file is matched to the song by it.'));
            return;
        }

        $contents = (string) file_get_contents($this->ttmlFile->getRealPath());
        $document = new \DOMDocument();

        if (!@$document->loadXML($contents)) {
            $this->addError('ttmlFile', __('The file isn’t valid TTML.'));
            return;
        }

        $language = $document->documentElement->getAttributeNS('http://www.w3.org/XML/1998/namespace', 'lang');
        $directory = storage_path('app/lyrics-uploads/' . uniqid());
        File::ensureDirectoryExists($directory);
        $path = $directory . '/' . $this->song->am_id . '.ttml';
        File::put($path, $contents);

        try {
            DB::transaction(function () use ($language, $path) {
                SongLyric::where('song_id', '=', $this->song->id)
                    ->where('source', '=', 'apple')
                    ->where('language', '=', $language)
                    ->get()
                    ->each(fn (SongLyric $lyric) => $this->deleteLyric($lyric));

                Artisan::call('import:song_lyrics', ['path' => $path]);
            });
        } finally {
            File::deleteDirectory($directory);
        }

        $imported = SongLyric::where('song_id', '=', $this->song->id)->where('source', '=', 'apple')->where('language', '=', $language)->latest('id')->first();

        if ($imported === null) {
            $this->addError('ttmlFile', __('The file had no lyrics to import.'));
            return;
        }

        StaffAction::record(StaffActionKind::ImportLyrics, $imported, auth()->user(), ['song_id' => $this->song->id, 'language' => $language]);
        $this->ttmlFile = null;
        unset($this->lyrics);
    }

    /**
     * Show the lyrics on the song's page.
     *
     * @param int $lyricID
     *
     * @return void
     */
    public function show(int $lyricID): void
    {
        $this->setStatus($lyricID, 'approved', StaffActionKind::ShowLyrics);
    }

    /**
     * Hide the lyrics from the song's page.
     *
     * @param int $lyricID
     *
     * @return void
     */
    public function hide(int $lyricID): void
    {
        $this->setStatus($lyricID, 'rejected', StaffActionKind::HideLyrics);
    }

    /**
     * Delete the lyrics.
     *
     * @param int $lyricID
     *
     * @return void
     */
    public function delete(int $lyricID): void
    {
        abort_unless(auth()->user()?->can('edit-catalog'), 403);

        $lyric = $this->songLyric($lyricID);
        DB::transaction(fn () => $this->deleteLyric($lyric));
        StaffAction::record(StaffActionKind::DeleteLyrics, $lyric, auth()->user(), ['song_id' => $this->song->id]);
        unset($this->lyrics);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.song.synced-lyrics');
    }

    /**
     * Set the review status of the lyrics.
     *
     * @param int    $lyricID
     * @param string $status
     * @param int    $action
     *
     * @return void
     */
    private function setStatus(int $lyricID, string $status, int $action): void
    {
        abort_unless(auth()->user()?->can('edit-catalog'), 403);

        $lyric = $this->songLyric($lyricID);

        if ($lyric->status === $status) {
            return;
        }

        $lyric->update(['status' => $status]);
        StaffAction::record($action, $lyric, auth()->user(), ['song_id' => $this->song->id]);
        unset($this->lyrics);
    }

    /**
     * The song's lyrics with the ID.
     *
     * @param int $lyricID
     *
     * @return SongLyric
     */
    private function songLyric(int $lyricID): SongLyric
    {
        return SongLyric::where('song_id', '=', $this->song->id)->findOrFail($lyricID);
    }

    /**
     * Delete the lyrics with their lines and words.
     *
     * @param SongLyric $lyric
     *
     * @return void
     */
    private function deleteLyric(SongLyric $lyric): void
    {
        $lineIDs = $lyric->lines()->pluck('id');
        DB::table('song_lyric_words')->whereIn('song_lyric_line_id', $lineIDs)->whereNull('deleted_at')->update(['deleted_at' => now()]);
        $lyric->lines()->delete();
        $lyric->delete();
    }
}
