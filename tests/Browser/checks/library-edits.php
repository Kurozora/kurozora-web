<?php

use App\Enums\LibraryChange;
use App\Enums\UserLibraryStatus as Status;
use App\Http\Controllers\API\v1\AnimeController;
use App\Http\Controllers\API\v1\EpisodeController;
use App\Http\Controllers\API\v1\LibraryController;
use App\Http\Middleware\CheckKurozoraUserAuthentication;
use App\Http\Requests\MarkEpisodeAsWatchedRequest;
use App\Jobs\EvaluateAchievementsJob;
use App\Livewire\UserActions;
use App\Models\PersonalAccessToken;
use App\Models\UserReminder;
use App\Services\LibraryService;
use App\Services\ScrobbleService;
use App\Http\Controllers\API\v1\SeasonController;
use App\Http\Controllers\API\v1\UserFavoriteController;
use App\Http\Controllers\API\v1\UserReminderController;
use App\Http\Controllers\API\v1\UserWatchedEpisodeController;
use App\Http\Controllers\Web\LibrarySyncController;
use App\Http\Requests\AddToLibraryRequest;
use App\Http\Requests\ChangeLibraryRequest;
use App\Http\Requests\CreateUserFavoriteRequest;
use App\Http\Requests\CreateUserReminderRequest;
use App\Http\Requests\DeleteFromLibraryRequest;
use App\Http\Requests\DeleteRatingRequest;
use App\Http\Requests\MarkSeasonAsWatchedRequest;
use App\Http\Requests\RateModelRequest;
use App\Http\Requests\UpdateEpisodesWatchStatusRequest;
use App\Http\Requests\UpdateLibraryRequest;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\MediaRating;
use App\Models\Season;
use App\Models\User;
use App\Models\UserFavorite;
use App\Models\UserLibrary;
use App\Models\UserWatchedEpisode;
use App\Services\LibraryCopyService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

require __DIR__ . '/../server/boot.php';

// The scenarios change the account as well and start with an empty library.
DB::statement('SET SESSION TRANSACTION READ WRITE');
DB::statement('CREATE TEMPORARY TABLE test_users LIKE users');
DB::statement('INSERT INTO test_users SELECT * FROM users WHERE id = ?', [$user->id]);
DB::statement('ALTER TABLE test_users RENAME TO users');
DB::statement('SET SESSION TRANSACTION READ ONLY');

foreach ($tables as $table) {
    DB::table($table)->delete();
}

DB::beginTransaction();

[$part, $parts] = array_map('intval', explode('/', $argv[1] ?? '1/1'));
$number = 0;

Auth::setUser($user);

$seasons = Season::withoutGlobalScopes()->whereNotNull('anime_id')
    ->has('episodes', '>=', 6)
    ->has('episodes', '<=', 13)
    ->where('number', '=', 1)
    ->limit(3)
    ->get();
[$title, $second, $third] = $seasons->map(fn ($season) => Anime::withoutGlobalScopes()->find($season->anime_id))->all();
$season = $seasons->first();
$episodes = Episode::withoutGlobalScopes()->where('season_id', '=', $season->id)->orderBy('number')->get();
$now = Carbon::parse('2026-12-30 12:00:00');
$failures = 0;

$at = function (float $days, callable $work) use ($now) {
    Carbon::setTestNow($now->copy()->subSeconds((int) round($days * 86400)));

    try {
        return $work();
    } finally {
        Carbon::setTestNow($now);
    }
};
$call = function (string $controller, string $method, string $requestClass, array $data, array $models = [], string $verb = 'POST') use ($user) {
    $request = $requestClass::create('/', $verb, array_map(fn ($value) => is_bool($value) ? (int) $value : $value, $data));
    $request->setContainer(app())->setRedirector(app('redirect'));
    $request->setUserResolver(fn () => $user);
    app()->instance('request', $request);
    $request->validateResolved();

    return json_decode(app()->call([app($controller), $method], ['request' => $request] + $models)->getContent(), true);
};
$age = fn (?float $days) => $days === null ? [] : ['age' => (int) round($days * 86400)];
$ids = fn (array $titles) => array_map(fn ($title) => (string) $title->id, $titles);

$status = fn (array $titles, int $status, ?float $days = null) => $call(LibraryController::class, 'create', AddToLibraryRequest::class, ['kind' => 0, 'model_ids' => $ids($titles), 'status' => $status] + $age($days));
$remove = fn (array $titles, ?float $days = null) => $call(LibraryController::class, 'delete', DeleteFromLibraryRequest::class, ['kind' => 0, 'model_ids' => $ids($titles)] + $age($days));
$update = fn (array $titles, array $values, ?float $days = null) => $call(LibraryController::class, 'update', UpdateLibraryRequest::class, ['kind' => 0, 'model_ids' => $ids($titles)] + $values + $age($days));
$favorite = fn (array $titles, bool $isOn, ?float $days = null) => $call(UserFavoriteController::class, 'create', CreateUserFavoriteRequest::class, ['kind' => 0, 'model_ids' => $ids($titles), 'is_favorited' => $isOn] + $age($days));
$remind = fn (array $titles, bool $isOn, ?float $days = null) => $call(UserReminderController::class, 'create', CreateUserReminderRequest::class, ['library' => 0, 'model_ids' => $ids($titles), 'is_reminded' => $isOn] + $age($days));
$watch = fn (array $episodes, bool $isOn, ?float $days = null) => $call(UserWatchedEpisodeController::class, 'watched', UpdateEpisodesWatchStatusRequest::class, ['model_ids' => array_map(fn ($episode) => (string) $episode->public_id, $episodes), 'is_watched' => $isOn] + $age($days));
$watchSeason = fn (bool $isOn, ?float $days = null) => $call(SeasonController::class, 'watched', MarkSeasonAsWatchedRequest::class, ['is_watched' => $isOn] + $age($days), ['season' => $season]);
$rate = fn ($title, float $score, ?float $days = null) => $call(AnimeController::class, 'rate', RateModelRequest::class, ['rating' => $score] + $age($days), ['anime' => $title]);
$unrate = fn ($title, ?float $days = null) => $call(AnimeController::class, 'deleteRating', DeleteRatingRequest::class, $age($days), ['anime' => $title], 'DELETE');
$web = fn (int $change, array $titles, $value, ?float $days = null) => $call(LibrarySyncController::class, 'update', ChangeLibraryRequest::class, ['account' => $user->uuid, 'change' => $change, 'kind' => 0, 'slugs' => array_map(fn ($title) => $title->slug, $titles), 'value' => $value] + $age($days));

$row = fn ($title) => UserLibrary::withTrashed()->where('user_id', '=', $user->id)->where('trackable_type', '=', Anime::class)->where('trackable_id', '=', $title->id)->first();
$editOf = fn ($title, string $value) => $row($title)->edit_times[$value] ?? null;
$statusOf = fn ($title) => ($entry = $row($title)) === null || $entry->deleted_at !== null ? null : (int) $entry->status;
$ratingOf = fn ($title) => MediaRating::withoutGlobalScopes()->where('user_id', '=', $user->id)->where('model_type', '=', Anime::class)->where('model_id', '=', $title->id)->value('rating');
$viewings = fn () => UserWatchedEpisode::where('user_id', '=', $user->id)->whereIn('episode_id', $episodes->pluck('id'))->orderBy('episode_id')->get();
$isFavorite = fn ($title) => UserFavorite::where('user_id', '=', $user->id)->where('favorable_type', '=', Anime::class)->where('favorable_id', '=', $title->id)->exists();
$isReminded = fn ($title) => UserReminder::where('user_id', '=', $user->id)->where('remindable_type', '=', Anime::class)->where('remindable_id', '=', $title->id)->exists();
$isSentAgain = fn ($title) => $row($title)->updated_at->equalTo($now);
$changes = fn () => (new LibraryCopyService($user, $user, 0))->changes($now->copy()->subSeconds(5), false);

$scenario = function (string $label, callable $work) use (&$failures, &$number, $part, $parts, $user, $title, $second, $third, $episodes, $at, $status) {
    if ($number++ % $parts !== $part - 1) {
        return;
    }

    DB::beginTransaction();

    try {
        DB::table('user_favorites')->where('user_id', '=', $user->id)->whereIn('favorable_id', [$title->id, $second->id, $third->id])->delete();
        DB::table('media_ratings')->where('user_id', '=', $user->id)->whereIn('model_id', [$title->id, $second->id, $third->id])->delete();
        DB::table('user_watched_episodes')->where('user_id', '=', $user->id)->whereIn('episode_id', $episodes->pluck('id'))->delete();
        $at(30, fn () => $status([$title, $second], Status::InProgress));
        $version = (int) $user->refresh()->state_version;
        $failed = array_keys(array_filter($work($version), fn ($passes) => !$passes));
    } catch (Throwable $error) {
        $failed = [get_class($error) . ' ' . substr($error->getMessage(), 0, 300) . ' ' . basename($error->getFile()) . ':' . $error->getLine()];
    } finally {
        while (DB::transactionLevel() > 1) {
            DB::rollBack();
        }
    }

    $failures += count($failed);
    echo $failed === [] ? 'ok   ' : 'FAIL ', $label, $failed === [] ? '' : ': ' . implode(', ', $failed), PHP_EOL;
};
Carbon::setTestNow($now);
$manga = App\Models\Manga::withoutGlobalScopes()->first();
$page = function (string $method, $title, mixed ...$values) use ($user) {
    $component = app(UserActions::class);
    $component->{$method}($title->getMorphClass(), $title->id, ...$values);
};

$scenario('a live status change still applies', function () use ($status, $statusOf, $title, $editOf, $now) {
    $status([$title], Status::Completed);
    return ['status' => $statusOf($title) === Status::Completed, 'edit date' => $editOf($title, 'status') === $now->getTimestampMs()];
});
$scenario('a late status change applies when nothing is newer', function ($version) use ($status, $statusOf, $title, $editOf, $isSentAgain, $user, $now) {
    $status([$title], Status::Completed, 5);
    return ['status' => $statusOf($title) === Status::Completed, 'edit date' => $editOf($title, 'status') === $now->copy()->subDays(5)->getTimestampMs(), 'sent again' => $isSentAgain($title), 'version' => $user->refresh()->state_version > $version];
});
$scenario('a late status change loses to a newer one', function ($version) use ($at, $status, $statusOf, $title, $isSentAgain, $user) {
    $at(2, fn () => $status([$title], Status::Completed));
    $status([$title], Status::Dropped, 5);
    return ['status' => $statusOf($title) === Status::Completed, 'sent again' => $isSentAgain($title), 'version' => $user->refresh()->state_version > $version];
});
$scenario('a late status change applies next to a newer favorite', function () use ($at, $status, $statusOf, $favorite, $isFavorite, $title) {
    $at(2, fn () => $favorite([$title], true));
    $status([$title], Status::Dropped, 5);
    return ['status' => $statusOf($title) === Status::Dropped, 'favorite' => $isFavorite($title)];
});
$scenario('only the changed titles of a late batch are held back', function () use ($at, $status, $statusOf, $title, $second, $third) {
    $at(2, fn () => $status([$title], Status::Completed));
    $status([$title, $second], Status::Dropped, 5);
    $status([$third], Status::Planning, 5);
    return ['newer' => $statusOf($title) === Status::Completed, 'older' => $statusOf($second) === Status::Dropped, 'added' => $statusOf($third) === Status::Planning];
});
$scenario('a late add loses to a title removed elsewhere afterwards', function () use ($at, $status, $remove, $statusOf, $title, $isSentAgain, $changes) {
    $at(2, fn () => $remove([$title]));
    $answer = $status([$title], Status::Completed, 5);
    return ['still removed' => $statusOf($title) === null, 'sent again' => $isSentAgain($title), 'website hears of it' => in_array($title->slug, $changes()['removed']), 'answers' => $answer['data']['relationships']['libraries'] === []];
});
$scenario('a late status change brings back a title removed before it', function () use ($at, $status, $remove, $statusOf, $title) {
    $at(8, fn () => $remove([$title]));
    $status([$title], Status::Completed, 5);
    return ['back' => $statusOf($title) === Status::Completed];
});
$scenario('a late removal applies when nothing is newer', function () use ($at, $watch, $remove, $statusOf, $title, $episodes, $viewings) {
    $at(20, fn () => $watch($episodes->take(3)->all(), true));
    $remove([$title], 5);
    return ['removed' => $statusOf($title) === null, 'viewings' => $viewings()->isEmpty()];
});
$scenario('a late removal keeps a title with episodes watched afterwards', function () use ($at, $watch, $remove, $statusOf, $title, $second, $episodes, $viewings, $isSentAgain) {
    $at(20, fn () => $watch($episodes->take(3)->all(), true));
    $at(2, fn () => $watch([$episodes[3]], true));
    $remove([$title, $second], 5);
    return ['kept' => $statusOf($title) === Status::InProgress, 'viewings' => $viewings()->count() === 4, 'sent again' => $isSentAgain($title), 'other removed' => $statusOf($second) === null];
});
$scenario('a late removal keeps a title changed afterwards', function () use ($at, $favorite, $isFavorite, $remove, $statusOf, $title) {
    $at(2, fn () => $favorite([$title], true));
    $remove([$title], 5);
    return ['kept' => $statusOf($title) === Status::InProgress, 'favorite' => $isFavorite($title)];
});
$scenario('a device can change and then remove a title offline', function () use ($status, $favorite, $watch, $rate, $remove, $statusOf, $title, $episodes, $viewings) {
    $status([$title], Status::OnHold, 5);
    $favorite([$title], true, 4.9);
    $watch([$episodes[0]], true, 4.8);
    $rate($title, 4, 4.7);
    $remove([$title], 4.6);
    return ['removed' => $statusOf($title) === null, 'viewings' => $viewings()->isEmpty()];
});
$scenario('a device can remove and then add a title offline', function () use ($status, $remove, $statusOf, $title) {
    $remove([$title], 5);
    $status([$title], Status::Planning, 4.9);
    return ['back' => $statusOf($title) === Status::Planning];
});
$scenario('own late changes stay behind a newer one between them', function () use ($at, $status, $remove, $statusOf, $title) {
    $at(2, fn () => $status([$title], Status::Completed));
    $status([$title], Status::Dropped, 5);
    $remove([$title], 4);
    return ['kept' => $statusOf($title) === Status::Completed];
});
$scenario('a live removal after a late change applies', function () use ($status, $remove, $statusOf, $title) {
    $status([$title], Status::Dropped, 5);
    $remove([$title]);
    return ['removed' => $statusOf($title) === null];
});
$scenario('a repeated late change changes nothing more', function () use ($status, $remove, $statusOf, $title, $second) {
    $status([$title], Status::Dropped, 5);
    $status([$title], Status::Dropped, 5);
    $remove([$second], 5);
    $remove([$second], 5);
    return ['status' => $statusOf($title) === Status::Dropped, 'removed' => $statusOf($second) === null];
});
$scenario('late rewatch counts and visibility', function () use ($at, $update, $row, $title, $second) {
    $at(2, fn () => $update([$title], ['rewatch_count' => 4]));
    $update([$title], ['rewatch_count' => 1], 5);
    $update([$title], ['is_hidden' => true], 5);
    $at(2, fn () => $update([$second], ['is_hidden' => true]));
    $update([$second], ['rewatch_count' => 1], 5);
    return ['newer count' => $row($title)->rewatch_count === 4, 'hidden' => $row($title)->is_hidden, 'older count' => $row($second)->rewatch_count === 1, 'still hidden' => $row($second)->is_hidden];
});
$scenario('late reminders and favorites apply next to a newer status', function () use ($at, $status, $statusOf, $remind, $favorite, $isFavorite, $title) {
    $at(2, fn () => $status([$title], Status::Completed));
    $favorite([$title], true, 5);
    $reminded = $remind([$title], true, 5);
    return ['favorite' => $isFavorite($title), 'reminder' => $reminded['data']['isReminded'], 'status' => $statusOf($title) === Status::Completed];
});
$scenario('a late viewing keeps its date', function () use ($watch, $episodes, $viewings, $now) {
    $watch($episodes->take(2)->all(), true, 5);
    $made = $now->copy()->subDays(5);
    return ['count' => $viewings()->count() === 2, 'date' => $viewings()->every(fn ($viewing) => $viewing->completed_at->equalTo($made) && $viewing->created_at->equalTo($made) && $viewing->updated_at->equalTo($made))];
});
$scenario('a late viewing leaves a title removed afterwards alone', function () use ($at, $remove, $watch, $watchSeason, $statusOf, $title, $episodes, $viewings) {
    $at(2, fn () => $remove([$title]));
    $watch($episodes->take(2)->all(), true, 5);
    $watchSeason(true, 5);
    return ['still removed' => $statusOf($title) === null, 'no viewings' => $viewings()->isEmpty()];
});
$scenario('a late viewing adds a title that was never tracked', function () use ($title, $row, $watch, $remove, $statusOf, $episodes, $viewings) {
    $row($title)->forceDelete();
    $watch($episodes->take(2)->all(), true, 5);
    $added = $statusOf($title) === Status::InProgress && $viewings()->count() === 2;
    $remove([$title], 4.9);
    return ['added' => $added, 'then removed' => $statusOf($title) === null && $viewings()->isEmpty()];
});
$scenario('a late unwatch keeps newer viewings', function () use ($at, $watch, $episodes, $viewings) {
    $at(20, fn () => $watch($episodes->take(3)->all(), true));
    $at(2, fn () => $watch([$episodes[1]], false));
    $at(1.5, fn () => $watch([$episodes[1]], true));
    $watch($episodes->take(3)->all(), false, 5);
    return ['kept' => $viewings()->pluck('episode_id')->all() === [$episodes[1]->id]];
});
$scenario('late season changes', function () use ($at, $watch, $watchSeason, $episodes, $viewings) {
    $watchSeason(true, 6);
    $all = $viewings()->count() === $episodes->count();
    $at(2, fn () => $watch([$episodes[0]], false));
    $at(1.5, fn () => $watch([$episodes[0]], true));
    $watchSeason(false, 5);
    return ['watched' => $all, 'newer kept' => $viewings()->pluck('episode_id')->all() === [$episodes[0]->id]];
});
$scenario('a live unwatch and a live season change', function () use ($watch, $watchSeason, $episodes, $viewings) {
    $watchSeason(true);
    $all = $viewings()->count() === $episodes->count();
    $watch([$episodes[0]], false);
    $one = $viewings()->count() === $episodes->count() - 1;
    $watchSeason(false);
    return ['watched' => $all, 'one less' => $one, 'none' => $viewings()->isEmpty()];
});
$scenario('a late rating loses to a newer one', function () use ($at, $rate, $ratingOf, $title) {
    $at(10, fn () => $rate($title, 2));
    $at(2, fn () => $rate($title, 5));
    $rate($title, 3, 5);
    return ['rating' => (float) $ratingOf($title) === 5.0];
});
$scenario('a late rating applies next to a newer status', function () use ($at, $rate, $status, $ratingOf, $title) {
    $at(10, fn () => $rate($title, 2));
    $at(2, fn () => $status([$title], Status::Completed));
    $rate($title, 3, 5);
    $first = (float) $ratingOf($title) === 3.0;
    $rate($title, 4, 4);
    return ['rating' => $first, 'second' => (float) $ratingOf($title) === 4.0];
});
$scenario('a late rating applies after readers reacted to it', function () use ($at, $rate, $ratingOf, $title, $user) {
    $at(10, fn () => $rate($title, 2));
    $at(2, fn () => MediaRating::withoutGlobalScopes()->where('user_id', '=', $user->id)->where('model_id', '=', $title->id)->increment('helpful_count'));
    $rate($title, 3, 5);
    return ['rating' => (float) $ratingOf($title) === 3.0];
});
$scenario('a late rating stays gone when it was removed afterwards', function () use ($at, $rate, $unrate, $ratingOf, $title, $second, $favorite) {
    $at(10, fn () => $rate($title, 2));
    $at(2, fn () => $unrate($title));
    $rate($title, 3, 5);
    $at(2, fn () => $favorite([$second], true));
    $rate($second, 3, 5);
    return ['still gone' => $ratingOf($title) === null, 'first rating' => (float) $ratingOf($second) === 3.0];
});
$scenario('late rating removals', function () use ($at, $rate, $unrate, $ratingOf, $title, $second) {
    $at(10, fn () => $rate($title, 2));
    $at(2, fn () => $rate($title, 5));
    $kept = $unrate($title, 5);
    $at(10, fn () => $rate($second, 2));
    $removed = $unrate($second, 5);
    return ['newer kept' => (float) $ratingOf($title) === 5.0 && $kept['data'] === [], 'older removed' => $ratingOf($second) === null && count($removed['data']) === 1];
});
$scenario('live ratings and removals', function () use ($rate, $unrate, $ratingOf, $title) {
    $rate($title, 2);
    $first = (float) $ratingOf($title) === 2.0;
    $rate($title, 4);
    $second = (float) $ratingOf($title) === 4.0;
    $unrate($title);
    return ['first' => $first, 'second' => $second, 'removed' => $ratingOf($title) === null];
});
$scenario('the website: status', function () use ($at, $web, $statusOf, $remove, $title, $second, $third) {
    $at(2, fn () => $web(LibraryChange::Status, [$title], Status::Completed));
    $web(LibraryChange::Status, [$title, $second], Status::Dropped, 5);
    $web(LibraryChange::Status, [$third], Status::Planning, 5);
    $held = $statusOf($title) === Status::Completed && $statusOf($second) === Status::Dropped && $statusOf($third) === Status::Planning;
    $at(1, fn () => $remove([$title]));
    $web(LibraryChange::Status, [$title], Status::Dropped, 5);
    return ['held back' => $held, 'still removed' => $statusOf($title) === null];
});
$scenario('the website: removal', function () use ($at, $web, $watch, $statusOf, $title, $second, $episodes, $viewings, $changes) {
    $at(2, fn () => $watch([$episodes[0]], true));
    $web(LibraryChange::Removal, [$title, $second], null, 5);
    $library = $changes();
    return ['kept' => $statusOf($title) === Status::InProgress && $viewings()->count() === 1, 'removed' => $statusOf($second) === null, 'sent again' => in_array($title->slug, $library['titles']['slug']) && $library['removed'] === [$second->slug]];
});
$scenario('the website: switches and removal in a row', function () use ($web, $row, $statusOf, $isFavorite, $title) {
    $web(LibraryChange::Favorite, [$title], true, 5);
    $web(LibraryChange::Visibility, [$title], true, 4.9);
    $on = $isFavorite($title) && $row($title)->is_hidden;
    $web(LibraryChange::Reminder, [$title], true, 4.8);
    $web(LibraryChange::Removal, [$title], null, 4.7);
    return ['on' => $on, 'removed' => $statusOf($title) === null];
});
$scenario('the website: rating', function () use ($at, $web, $ratingOf, $title, $second, $statusOf) {
    $at(2, fn () => $web(LibraryChange::Rating, [$title], 5));
    $web(LibraryChange::Rating, [$title], 3, 5);
    $web(LibraryChange::Rating, [$second], 3, 5);
    $rated = (float) $ratingOf($title) === 5.0 && (float) $ratingOf($second) === 3.0;
    $web(LibraryChange::Removal, [$second], null, 4.9);
    return ['ratings' => $rated, 'then removed' => $statusOf($second) === null];
});
$scenario('the website: live changes', function () use ($web, $statusOf, $isFavorite, $ratingOf, $title, $third) {
    $web(LibraryChange::Status, [$title, $third], Status::OnHold);
    $web(LibraryChange::Favorite, [$title], true);
    $web(LibraryChange::Rating, [$title], 4.5);
    $first = $statusOf($title) === Status::OnHold && $statusOf($third) === Status::OnHold && $isFavorite($title) && (float) $ratingOf($title) === 4.5;
    $web(LibraryChange::Removal, [$title], null);
    return ['changes' => $first, 'removed' => $statusOf($title) === null];
});
$scenario('an absurd age is harmless', function () use ($status, $favorite, $watch, $statusOf, $title, $episodes, $viewings) {
    $status([$title], Status::Dropped, 40000);
    $favorite([$title], true, 40000);
    $watch([$episodes[0]], true, 40000);
    return ['newer status kept' => $statusOf($title) === Status::InProgress, 'viewing' => $viewings()->count() === 1];
});
$scenario('edits a minute apart count as made together', function () use ($at, $status, $remove, $statusOf, $title) {
    $at(5 - 50 / 86400, fn () => $status([$title], Status::Completed));
    $remove([$title], 5);
    return ['removed' => $statusOf($title) === null];
});

$scenario('a late favorite and reminder lose to newer ones', function () use ($at, $favorite, $remind, $isFavorite, $isReminded, $isSentAgain, $title, $second) {
    $at(2, fn () => [$favorite([$title], true), $favorite([$title], false), $remind([$title], false)]);
    $favorite([$title, $second], true, 5);
    $sentAgain = $isSentAgain($title);
    $remind([$title], true, 5);
    return ['favorite' => !$isFavorite($title), 'other favorite' => $isFavorite($second), 'reminder' => !$isReminded($title), 'sent again' => $sentAgain];
});
$scenario('a value changed elsewhere and changed back stays', function () use ($at, $status, $statusOf, $rate, $ratingOf, $title) {
    $at(10, fn () => $rate($title, 2));
    $at(3, fn () => [$status([$title], Status::Completed), $rate($title, 5)]);
    $at(2, fn () => [$status([$title], Status::InProgress), $rate($title, 2)]);
    $status([$title], Status::Dropped, 5);
    $rate($title, 4, 5);
    return ['status' => $statusOf($title) === Status::InProgress, 'rating' => (float) $ratingOf($title) === 2.0];
});
$scenario('late changes stay behind a removal and re-add', function () use ($at, $status, $remove, $favorite, $isFavorite, $statusOf, $update, $row, $title) {
    $at(3, fn () => $remove([$title]));
    $at(2, fn () => $status([$title], Status::Planning));
    $status([$title], Status::Dropped, 5);
    $favorite([$title], true, 5);
    $update([$title], ['rewatch_count' => 3], 5);
    $remove([$title], 5);
    return ['status' => $statusOf($title) === Status::Planning, 'favorite' => !$isFavorite($title), 'count' => (int) $row($title)->rewatch_count === 0];
});
$scenario('entries from before edit times use their last change', function () use ($status, $statusOf, $title, $second, $now) {
    DB::table('user_libraries')->where('trackable_id', '=', $title->id)->update(['edit_times' => null, 'updated_at' => $now->copy()->subDays(2)]);
    DB::table('user_libraries')->where('trackable_id', '=', $second->id)->update(['edit_times' => null, 'updated_at' => $now->copy()->subDays(9)]);
    $status([$title, $second], Status::Dropped, 5);
    return ['newer' => $statusOf($title) === Status::InProgress, 'older' => $statusOf($second) === Status::Dropped];
});
$scenario('adding again starts fresh', function () use ($at, $status, $remove, $row, $title, $now) {
    $at(2, fn () => $remove([$title]));
    $status([$title], Status::InProgress);
    return ['started now' => $row($title)->started_at->diffInSeconds($now) < 2, 'back' => $row($title)->deleted_at === null];
});
$scenario('moving keeps the start date', function () use ($status, $row, $title, $now) {
    $status([$title], Status::Completed);
    return ['start' => $row($title)->started_at->diffInDays($now) > 29, 'end' => $row($title)->ended_at !== null];
});
$scenario('reminders follow the status', function () use ($at, $status, $remind, $isReminded, $title, $second, $third) {
    $added = $isReminded($title);
    $status([$title], Status::Dropped);
    $muted = !$isReminded($title);
    $remind([$title], true);
    $status([$title], Status::Ignored);
    $kept = $isReminded($title);
    $status([$third], Status::Dropped);
    $at(2, fn () => $remind([$second], true));
    $status([$second], Status::Dropped, 5);
    return ['added' => $added, 'muted' => $muted, 'own choice' => $kept, 'added muted' => !$isReminded($third), 'newer choice' => $isReminded($second)];
});
$scenario('manga get no reminder', function () use ($call, $user, $manga) {
    $call(LibraryController::class, 'create', AddToLibraryRequest::class, ['kind' => 1, 'model_id' => (string) $manga->id, 'status' => Status::InProgress]);
    return ['added' => $user->hasTracked($manga), 'not reminded' => !$user->hasReminded($manga)];
});
$scenario('the website: adding and moving at once', function () use ($web, $isReminded, $row, $statusOf, $title, $third, $user) {
    $web(LibraryChange::Status, [$title, $third], Status::Completed);
    return ['moved' => $statusOf($title) === Status::Completed, 'added' => $statusOf($third) === Status::Completed && $row($third)->ended_at !== null, 'reminded' => $isReminded($third)];
});
$scenario('the title page', function () use ($page, $statusOf, $isReminded, $isFavorite, $title, $third) {
    Illuminate\Support\Facades\Bus::fake([EvaluateAchievementsJob::class]);
    $page('updateLibrary', $third, Status::Planning);
    $added = $statusOf($third) === Status::Planning && $isReminded($third);
    $page('updateLibrary', $third, Status::Dropped);
    $muted = $statusOf($third) === Status::Dropped && !$isReminded($third);
    $page('toggleFavorite', $title);
    $page('remindTitle', $title);
    $toggled = $isFavorite($title) && !$isReminded($title);
    $page('updateLibrary', $third, -1);
    $page('remindTitle', $third);
    return ['added' => $added, 'muted' => $muted, 'toggled' => $toggled, 'reminding adds' => $statusOf($third) === Status::Planning && $isReminded($third), 'achievements' => Illuminate\Support\Facades\Bus::dispatched(EvaluateAchievementsJob::class)->count() === 3];
});
$scenario('the search index hears of every written title', function () use ($status, $title, $third) {
    $status([$title, $third], Status::Completed);
    $entries = collect(app('db.transactions')->getPendingTransactions())->concat(app('db.transactions')->getCommittedTransactions())
        ->flatMap(fn ($transaction) => $transaction->getCallbacks())
        ->filter(fn ($callback) => str_ends_with((new ReflectionFunction($callback))->getFileName(), 'LibraryService.php'))
        ->map(function ($callback) {
            $variables = (new ReflectionFunction($callback))->getClosureUsedVariables();
            $service = (new ReflectionFunction($callback))->getClosureThis();
            $callback();
            return (fn () => $this->entries($variables['user'], $variables['models'])->load('trackable.translations')->values()->map->toSearchableArray())->call($service);
        })->last();
    return ['titles' => $entries->count() === 2, 'named' => $entries->every(fn ($entry) => $entry['trackable']['title'] !== null && !array_key_exists('edit_times', $entry))];
});
$scenario('one episode said explicitly', function () use ($call, $episodes, $viewings) {
    $mark = fn (?bool $isOn) => $call(EpisodeController::class, 'watched', MarkEpisodeAsWatchedRequest::class, $isOn === null ? [] : ['is_watched' => $isOn], ['episode' => $episodes[0]])['data']['isWatched'];
    $first = $mark(true) && $mark(true) && $viewings()->count() === 1;
    $second = !$mark(false) && !$mark(false) && $viewings()->isEmpty();
    $toggled = $mark(null) && $viewings()->count() === 1 && !$mark(null) && $viewings()->isEmpty();
    return ['on twice' => $first, 'off twice' => $second, 'toggle' => $toggled];
});
$scenario('clearing a library counts as a newer removal', function () use ($at, $user, $status, $favorite, $watch, $statusOf, $viewings, $episodes, $title, $second) {
    $at(2, fn () => app(LibraryService::class)->clear($user, 0));
    $status([$title], Status::Completed, 5);
    $watch([$episodes[0]], true, 5);
    $status([$second], Status::Planning);
    return ['still cleared' => $statusOf($title) === null && $viewings()->isEmpty(), 'new add' => $statusOf($second) === Status::Planning];
});
$scenario('an import counts as an edit', function () use ($at, $user, $status, $favorite, $isFavorite, $statusOf, $row, $title, $now) {
    $at(2, fn () => app(LibraryService::class)->import($user, $title, ['status' => Status::Completed, 'started_at' => $now->copy()->subDays(90), 'ended_at' => $now->copy()->subDays(80), 'rewatch_count' => 2]));
    $status([$title], Status::Dropped, 5);
    $favorite([$title], true, 5);
    return ['status' => $statusOf($title) === Status::Completed, 'dates' => $row($title)->ended_at->equalTo($now->copy()->subDays(80)), 'favorite' => $isFavorite($title), 'names' => array_diff(array_keys($row($title)->edit_times), ['status', 'rewatch_count', 'user_favorites', 'user_reminders']) === []];
});
$scenario('scrobbling adds and completes a title', function () use ($statusOf, $row, $user, $episodes, $title, $viewings) {
    $row($title)->forceDelete();
    $service = app(ScrobbleService::class);
    $service->commitBackfill($user, $episodes->first(), \Carbon\Carbon::now()->subDays(3));
    $added = $statusOf($title) === Status::InProgress && (int) abs($row($title)->started_at->diffInDays(now())) === 3;
    $service->commitBackfill($user, $episodes->last(), \Carbon\Carbon::now()->subDays(1));
    return ['added' => $added, 'viewings' => $viewings()->count() === 2, 'status' => $statusOf($title) === ($user->completesTitles() ? Status::Completed : Status::InProgress)];
});
$scenario('a scrobble token may only scrobble', function () use ($user) {
    $result = function (string $verb, string $path, array $abilities) use ($user) {
        $request = Illuminate\Http\Request::create($path, $verb, server: ['HTTP_ACCEPT' => 'application/json']);
        $route = app('router')->getRoutes()->match($request);
        $request->setRouteResolver(fn () => $route);
        $request->setUserResolver(fn () => $user->withAccessToken(new PersonalAccessToken(['abilities' => $abilities])));

        try {
            return (new CheckKurozoraUserAuthentication)->handle($request, fn () => 'allowed');
        } catch (Illuminate\Auth\Access\AuthorizationException) {
            return 'refused';
        }
    };
    return [
        'remove' => $result('POST', '/api/v1/me/library/delete', ['scrobble']) === 'refused',
        'add' => $result('POST', '/api/v1/me/library', ['scrobble']) === 'refused',
        'read' => $result('GET', '/api/v1/me/library', ['scrobble']) === 'allowed',
        'scrobble' => $result('POST', '/api/v1/me/scrobble/stop', ['scrobble']) === 'allowed',
        'full token' => $result('POST', '/api/v1/me/library', ['*']) === 'allowed',
    ];
});

$button = function (string $method, mixed ...$values) {
    // A temporary table can't be opened twice, which looking for posts would do.
    $component = new class extends UserActions { protected function offerEpisodePosts(User $user, Episode $episode): void {} };
    $component->{$method}(...$values);

    return collect(Livewire\store($component)->get('dispatched'))->map(fn ($event) => $event->serialize()['name']);
};
$views = fn (Episode $episode) => $viewings()->where('episode_id', '=', $episode->id)->count();
$again = fn (Episode $episode, int $times) => app(App\Services\EpisodeViewingService::class)->addViewings($user, $episode, App\Enums\ViewingSource::Manual(), App\Enums\ViewingDatePrecision::Exact(), null, $times);

$scenario('the website asks before several viewings go', function () use ($button, $views, $again, $episodes) {
    [$first, $other] = [$episodes[0], $episodes[1]];
    $again($first, 3);
    $again($other, 1);
    $asked = $button('updateEpisodeWatched', $first->id, false);
    $kept = $views($first);
    $outdated = $button('updateEpisodeWatched', $first->id, false, 2);
    $stillKept = $views($first);
    $confirmed = $button('updateEpisodeWatched', $first->id, false, 3);
    $single = $button('updateEpisodeWatched', $other->id, false);
    return [
        'asks' => $asked->contains('episode-unwatch-confirm') && $kept === 3,
        'asks again when more were added' => $outdated->contains('episode-unwatch-confirm') && $stillKept === 3,
        'removes what was confirmed' => !$confirmed->contains('episode-unwatch-confirm') && $views($first) === 0,
        'one viewing goes at once' => !$single->contains('episode-unwatch-confirm') && $views($other) === 0,
    ];
});
$scenario('a page that is behind never flips an episode', function () use ($button, $views, $again, $episodes, $season, $viewings) {
    $again($episodes[0], 3);
    $button('updateEpisodeWatched', $episodes[0]->id, true);
    $kept = $views($episodes[0]);
    $button('updateSeasonWatched', $season->id, true);
    $button('updateSeasonWatched', $season->id, true);
    $all = $viewings()->pluck('episode_id')->unique()->count();
    $keptBySeason = $views($episodes[0]);
    $button('updateSeasonWatched', $season->id, false);
    return ['episode' => $kept === 3, 'season' => $all === $episodes->count() && $keptBySeason === 3, 'season off' => $viewings()->count() === 0];
});
$scenario('the fixer keeps the last change of old entries', function () use ($status, $statusOf, $favorite, $isFavorite, $title, $second, $row, $now) {
    $changedAt = $now->copy()->subDays(2)->addMicroseconds(123456);
    DB::table('user_libraries')->where('trackable_id', '=', $title->id)->update(['edit_times' => null, 'updated_at' => $changedAt->format('Y-m-d H:i:s.u')]);
    $other = $row($second)->edit_times;
    $command = app(App\Console\Commands\Fixers\LibraryEditTimes::class);
    $command->setLaravel(app());
    $run = fn (array $options) => $command->run(new Symfony\Component\Console\Input\ArrayInput($options), new Symfony\Component\Console\Output\NullOutput);
    $run(['--dry-run' => true]);
    $isDry = $row($title)->edit_times === null;
    $run([]);
    $entry = $row($title);
    $favorite([$title], true, 1);
    $status([$title], Status::Dropped, 5);
    return [
        'dry run' => $isDry,
        'time' => $entry->edit_times === ['removal' => $changedAt->getTimestampMs()],
        'devices hear nothing' => $entry->updated_at->equalTo($changedAt),
        'others untouched' => $row($second)->edit_times === $other,
        'a newer change applies' => $isFavorite($title),
        'an older one still loses afterwards' => $statusOf($title) === Status::InProgress,
    ];
});

while (DB::transactionLevel() > 0) {
    DB::rollBack();
}

exit($failures === 0 ? 0 : 1);
