<?php

namespace App\Livewire\Profile;

use App\Enums\LibraryCellStyle;
use App\Enums\LibraryEmbedAppearance;
use App\Enums\LibraryEmbedLayout;
use App\Enums\LibrarySortOption;
use App\Enums\LibrarySortType;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Models\LibraryEmbed;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class UpdateLibraryEmbedForm extends Component
{
    /**
     * The embed being edited.
     *
     * @var LibraryEmbed
     */
    public LibraryEmbed $libraryEmbed;

    /**
     * The options of the embed.
     *
     * @var array
     */
    public array $options = [];

    /**
     * The website being typed into the add website row.
     *
     * @var string
     */
    public string $newWebsite = '';

    /**
     * The format being previewed and shared.
     *
     * @var string
     */
    public string $format = 'embed';

    /**
     * Prepare the component.
     *
     * @param LibraryEmbed $libraryEmbed
     *
     * @return void
     */
    public function mount(LibraryEmbed $libraryEmbed): void
    {
        abort_unless($libraryEmbed->user_id === auth()->id(), 404);

        $this->libraryEmbed = $libraryEmbed;
        $this->syncOptions();
    }

    /**
     * The library kinds an embed can show.
     *
     * @return array
     */
    #[Computed]
    public function libraryKinds(): array
    {
        return [
            UserLibraryKind::Anime => __('Anime'),
            UserLibraryKind::Manga => __('Manga'),
            UserLibraryKind::Novel => __('Novels'),
            UserLibraryKind::Game => __('Games'),
            UserLibraryKind::LiveAction => __('Live Action'),
        ];
    }

    /**
     * The library statuses the embed can show.
     *
     * @return array
     */
    #[Computed]
    public function libraryStatuses(): array
    {
        $statuses = match ($this->libraryEmbed->kind) {
            UserLibraryKind::Manga, UserLibraryKind::Novel => UserLibraryStatus::asMangaSelectArray(),
            UserLibraryKind::Game => UserLibraryStatus::asGameSelectArray(),
            default => UserLibraryStatus::asAnimeSelectArray(),
        };

        unset($statuses[UserLibraryStatus::Ignored]);

        return $statuses;
    }

    /**
     * The sort orders the embed can use.
     *
     * @return array
     */
    #[Computed]
    public function librarySorts(): array
    {
        return collect(LibrarySortType::getValues())
            ->reject(fn (int $sortType) => $sortType === LibrarySortType::None)
            ->mapWithKeys(fn (int $sortType) => [
                __(LibrarySortType::getDescription($sortType)) => collect(LibrarySortType::fromValue($sortType)->sortOptions())
                    ->mapWithKeys(fn (int $sortOption) => [$sortType . ':' . $sortOption => __(LibrarySortOption::getDescription($sortOption))])
                    ->all(),
            ])
            ->all();
    }

    /**
     * Keeps the previewed format to embed or image.
     *
     * @return void
     */
    public function updatedFormat(): void
    {
        if (!in_array($this->format, ['embed', 'image'], true)) {
            $this->format = 'embed';
        }
    }

    /**
     * Saves the option that just changed.
     *
     * @param mixed  $value
     * @param string $option
     *
     * @return void
     * @throws ValidationException
     */
    public function updatedOptions(mixed $value, string $option): void
    {
        if ($option === 'sort') {
            $this->updateSort((string) $value);
            return;
        }

        $booleanOptions = ['shows_header', 'shows_progress', 'shows_rating', 'shows_full_titles', 'has_transparent_background', 'has_automatic_height'];

        $rules = match ($option) {
            'kind' => ['required', 'integer', new EnumValue(UserLibraryKind::class, false)],
            'status' => ['required', 'integer', new EnumValue(UserLibraryStatus::class, false), Rule::notIn([UserLibraryStatus::Ignored])],
            'title_count' => ['required', 'integer', 'min:1', 'max:' . LibraryEmbed::MAXIMUM_TITLES],
            'layout' => ['required', 'integer', new EnumValue(LibraryEmbedLayout::class, false)],
            'cell_style' => ['required', 'integer', new EnumValue(LibraryCellStyle::class, false)],
            'image_column_count' => ['required', 'integer', 'min:0', 'max:' . LibraryEmbed::imageColumnLimit($this->libraryEmbed->cell_style)],
            'appearance' => ['required', 'integer', new EnumValue(LibraryEmbedAppearance::class, false)],
            'shows_header', 'shows_progress', 'shows_rating', 'shows_full_titles', 'has_transparent_background', 'has_automatic_height' => ['required', 'boolean'],
            default => null,
        };

        if ($rules === null) {
            $this->syncOptions();
            return;
        }

        $validator = Validator::make([$option => $value], [$option => $rules]);

        if ($validator->fails()) {
            $this->syncOptions();

            throw ValidationException::withMessages([
                'options.' . $option => $validator->errors()->first($option),
            ]);
        }

        $this->libraryEmbed->update([$option => in_array($option, $booleanOptions, true) ? (bool) $value : (int) $value]);

        $this->syncOptions();
    }

    /**
     * Adds the typed website to the embed's websites.
     *
     * @return void
     * @throws ValidationException
     */
    public function addWebsite(): void
    {
        $this->resetErrorBag('newWebsite');

        $website = trim($this->newWebsite);

        if ($website === '') {
            return;
        }

        $origin = LibraryEmbed::originFrom($website);

        if ($origin === null) {
            throw ValidationException::withMessages([
                'newWebsite' => __('Enter a website address, like example.com.'),
            ]);
        }

        $allowedOrigins = $this->libraryEmbed->allowed_origins ?? [];

        if (!in_array($origin, $allowedOrigins, true)) {
            if (count($allowedOrigins) >= LibraryEmbed::MAXIMUM_ALLOWED_ORIGINS) {
                throw ValidationException::withMessages([
                    'newWebsite' => __('You can add up to :x websites.', ['x' => LibraryEmbed::MAXIMUM_ALLOWED_ORIGINS]),
                ]);
            }

            $this->libraryEmbed->update(['allowed_origins' => [...$allowedOrigins, $origin]]);
        }

        $this->newWebsite = '';
    }

    /**
     * Removes the website at the given position from the embed's websites.
     *
     * @param int $index
     *
     * @return void
     */
    public function removeWebsite(int $index): void
    {
        $allowedOrigins = $this->libraryEmbed->allowed_origins ?? [];
        unset($allowedOrigins[$index]);

        $this->libraryEmbed->update(['allowed_origins' => array_values($allowedOrigins)]);
    }

    /**
     * Removes the embed so no website can show it, and goes back to the library settings.
     *
     * @return void
     */
    public function deleteEmbed(): void
    {
        $this->libraryEmbed->delete();

        $this->dispatch('settings-load', url: route('profile.settings.library'), back: true);
    }

    /**
     * Saves the sort type and option of the embed.
     *
     * @param string $sort
     *
     * @return void
     * @throws ValidationException
     */
    protected function updateSort(string $sort): void
    {
        [$sortType, $sortOption] = array_map('intval', array_pad(explode(':', $sort, 2), 2, LibrarySortOption::None));

        if (!LibrarySortType::hasValue($sortType) || !in_array($sortOption, LibrarySortType::fromValue($sortType)->sortOptions(), true)) {
            $this->syncOptions();

            throw ValidationException::withMessages([
                'options.sort' => __('Choose one of the listed sort orders.'),
            ]);
        }

        $this->libraryEmbed->update([
            'sort_type' => $sortType,
            'sort_option' => $sortOption,
        ]);

        $this->syncOptions();
    }

    /**
     * Matches the form to the saved embed.
     *
     * @return void
     */
    protected function syncOptions(): void
    {
        $libraryEmbed = $this->libraryEmbed;

        $this->options = [
            'kind' => $libraryEmbed->kind,
            'status' => $libraryEmbed->status,
            'sort' => $libraryEmbed->sort_type . ':' . $libraryEmbed->sort_option,
            'title_count' => $libraryEmbed->title_count,
            'layout' => $libraryEmbed->layout,
            'cell_style' => $libraryEmbed->cell_style,
            'image_column_count' => $libraryEmbed->image_column_count,
            'appearance' => $libraryEmbed->appearance,
            'shows_header' => $libraryEmbed->shows_header,
            'shows_progress' => $libraryEmbed->shows_progress,
            'shows_rating' => $libraryEmbed->shows_rating,
            'shows_full_titles' => $libraryEmbed->shows_full_titles,
            'has_transparent_background' => $libraryEmbed->has_transparent_background,
            'has_automatic_height' => $libraryEmbed->has_automatic_height,
        ];

        unset($this->libraryStatuses);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.profile.update-library-embed-form');
    }
}
