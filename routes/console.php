<?php

use App\Jobs\ExpirePendingChanges;
use App\Jobs\PruneImportHistory;
use App\Jobs\RecomputeContributorTiers;
use App\Jobs\ScrapeUpcomingAnime;
use App\Jobs\ScrapeUpcomingManga;
use App\Jobs\SuspendInactiveStaffRoles;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\LoginAttempt;
use App\Models\Manga;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/**********************************************/
// Re-score posts within the activity window every fifteen minutes
Schedule::call(fn () => Artisan::call('calculate:post_ranking'))
    ->everyFifteenMinutes()
    ->name('Calculate post ranking')
    ->withoutOverlapping(30)
    ->onOneServer();

/**********************************************/
// Publish scheduled posts whose time has come every minute
Schedule::call(fn () => Artisan::call('feed:publish-scheduled'))
    ->everyMinute()
    ->name('Publish scheduled posts')
    ->withoutOverlapping(5)
    ->onOneServer();

/**********************************************/
// Move the end of polls along with the release that closes them every fifteen minutes
Schedule::command('feed:reschedule-polls')
    ->everyFifteenMinutes()
    ->name('Reschedule polls')
    ->withoutOverlapping(10)
    ->onOneServer();

/**********************************************/
// Delete stale cache every two hours
Schedule::command('delete:stale_cache')
    ->everyTwoHours()
    ->name('Delete stale cache')
    ->onOneServer();

/**********************************************/
// Delete images staged for changes that no longer wait for review every hour
Schedule::command('delete:stale_staged_images')
    ->hourly()
    ->name('Delete stale staged images')
    ->onOneServer();

/**********************************************/
// Delete synced lyrics staged for changes that no longer wait for review every hour
Schedule::command('delete:stale_staged_lyrics')
    ->hourly()
    ->name('Delete stale staged lyrics')
    ->onOneServer();

/**********************************************/
// Delete synced lyrics drafts that haven't changed in 90 days every day
Schedule::command('delete:stale_lyric_drafts')
    ->daily()
    ->name('Delete stale lyric drafts')
    ->onOneServer();

/**********************************************/
// Delete rooms nobody joined in 30 days every day
Schedule::command('delete:stale_rooms')
    ->daily()
    ->name('Delete stale rooms')
    ->onOneServer();

/**********************************************/
// Delete uploaded images that weren't sent within an hour every five minutes
Schedule::command('delete:stale_image_uploads')
    ->everyFiveMinutes()
    ->name('Delete stale image uploads')
    ->onOneServer();

/**********************************************/
// Delete and merge titles whose scheduled delete or merge is due every five minutes
Schedule::command('delete:scheduled_titles')
    ->everyFiveMinutes()
    ->name('Delete scheduled titles')
    ->onOneServer();

/**********************************************/
// Delete stale temporary uploads every four hours
Schedule::command('delete:stale_media_temporary_uploads')
    ->everyFourHours()
    ->name('Delete stale temporary uploads')
    ->onOneServer();

/**********************************************/
// Scrape upcoming anime every hour
Schedule::job(new ScrapeUpcomingAnime)
    ->hourly()
    ->name('Scrape upcoming anime')
    ->onOneServer();

/**********************************************/
// Scrape upcoming manga every hour
Schedule::job(new ScrapeUpcomingManga)
    ->hourly()
    ->name('Scrape upcoming manga')
    ->onOneServer();

/**********************************************/
// Fix anime details every six hours from 00:00
Schedule::command('fix:anime_details')
    ->everySixHours()
    ->name('Fix anime details')
    ->onOneServer();

/**********************************************/
// Fix the details of half the manga every day at 04:00
Schedule::command('fix:manga_details')
    ->dailyAt('4:00')
    ->name('Fix manga details')
    ->onOneServer();

/**********************************************/
// Grant achievements to the users who newly qualify every day at 05:00
Schedule::command('fix:achievement_backfill')
    ->dailyAt('5:00')
    ->name('Grant newly qualifying achievements')
    ->onOneServer();

/**********************************************/
// Recheck every connected account's Patreon pledge status every day at 04:30
Schedule::command('patreon:recheck')
    ->dailyAt('4:30')
    ->name('Recheck Patreon connections')
    ->onOneServer();

/**********************************************/
// Import held titles again once their unmapped values have an enum case every hour
Schedule::command('fix:unmapped_import_values')
    ->hourly()
    ->name('Fix unmapped import values')
    ->onOneServer();

/**********************************************/
// Discover and refresh anime-related games weekly
Schedule::command('scrape:igdb_anime_games --cache')
    ->weekly()
    ->name('Scrape anime games')
    ->withoutOverlapping()
    ->onOneServer();

/**********************************************/
// Top up the Kotodama word bank from the catalog every Monday at 03:40
Schedule::command('kotodama:generate-words')
    ->weeklyOn(1, '3:40')
    ->name('Generate Kotodama words')
    ->withoutOverlapping()
    ->onOneServer();

/**********************************************/
// Schedule tomorrow's Kotodama puzzles every day at 00:10
Schedule::command('kotodama:schedule')
    ->dailyAt('0:10')
    ->name('Schedule tomorrow\'s Kotodama puzzles')
    ->onOneServer();

/**********************************************/
// Sweep abandoned daily Kotodama games every day at 00:20
Schedule::command('kotodama:sweep-abandoned')
    ->dailyAt('0:20')
    ->name('Sweep abandoned Kotodama games')
    ->onOneServer();

/**********************************************/
// Notify users whose moderation timeout has just expired
Schedule::call(fn () => Artisan::call('timeouts:notify-expired'))
    ->everyFiveMinutes()
    ->name('Notify expired timeouts')
    ->withoutOverlapping(10)
    ->onOneServer();

/**********************************************/
// Plan new-episode notifications for upcoming episodes every hour
Schedule::call(fn () => Artisan::call('notifications:plan-upcoming-episodes'))
    ->hourly()
    ->name('Plan upcoming episode notifications')
    ->withoutOverlapping(120)
    ->onOneServer();

/**********************************************/
// Dispatch scheduled notifications whose time has come every five minutes
Schedule::call(fn () => Artisan::call('notifications:dispatch-scheduled'))
    ->everyFiveMinutes()
    ->name('Dispatch scheduled notifications')
    ->withoutOverlapping(10)
    ->onOneServer();

/**********************************************/
// Notify users their weekly digest is ready every Monday morning
Schedule::command('notifications:send-weekly-digest')
    ->weeklyOn(1, '9:00')
    ->name('Send weekly digest')
    ->withoutOverlapping()
    ->onOneServer();

/**********************************************/
// Generate sitemaps every day at 02:30
Schedule::command('generate:sitemaps')
    ->dailyAt('2:30')
    ->name('Generate sitemaps')
    ->onOneServer()
    ->runInBackground();

/**********************************************/
// Nominate the next anime season for App Store featuring on the 1st of each season's second month
Schedule::command('generate:seasonal_app_store_event --nominate')
    ->cron('0 9 1 2,5,8,11 *')
    ->name('Nominate seasonal App Store event')
    ->onOneServer();

/**********************************************/
// Submit the next anime season's App Store event on the 14th of each season's last month
Schedule::command('generate:seasonal_app_store_event --submit')
    ->cron('0 9 14 3,6,9,12 *')
    ->name('Generate seasonal App Store event')
    ->onOneServer();

/**********************************************/
// Submit App Store events for the biggest upcoming premieres every day
Schedule::command('generate:premiere_app_store_events --submit')
    ->dailyAt('09:30')
    ->name('Generate premiere App Store events')
    ->onOneServer();

/**********************************************/
// Prune Telescope table
Schedule::command('telescope:prune --hours=48')
    ->daily()
    ->name('Pruning Telescope table')
    ->onOneServer();

/**********************************************/
// Calculate total rankings every day
// Schedule::command('calculate:rankings', [
//    'all'
// ])
//    ->daily()
//    ->name('Calculate total rankings')
//    ->onOneServer();

/**********************************************/
// Calculate anime views every day
Schedule::command('calculate:views', [
    'all'
])
    ->dailyAt('1:00')
    ->name('Calculate views')
    ->onOneServer();

/**********************************************/
// Calculate episode stats every day
Schedule::command('calculate:episode_stats')
    ->dailyAt('2:00')
    ->name('Calculate episode stats')
    ->onOneServer();

/**********************************************/
// Calculate library stats every day
Schedule::command('calculate:library_stats', [
    'all'
])
    ->dailyAt('2:15')
    ->name('Calculate library stats')
    ->onOneServer();

/**********************************************/
// Prune all models that match their respective criteria every day
Schedule::command('model:prune')
    ->dailyAt('4:00')
    ->name('Prune models')
    ->onOneServer();

/**********************************************/
// Verify Apple Root CA pinned fingerprints still match Apple's published copy every day
Schedule::command('refresh:apple_root_certs')
    ->dailyAt('3:15')
    ->name('Verify Apple Root CA pins')
    ->onOneServer();

/**********************************************/
// Truncates login attempts every day
Schedule::call(function() {
    LoginAttempt::truncate();
})
    ->dailyAt('3:30')
    ->name('Clear login attempts')
    ->onOneServer();

/**********************************************/
// Delete stale library sync tombstones every day at 03:50
Schedule::command('delete:stale_library_tombstones')
    ->dailyAt('3:50')
    ->name('Delete stale library tombstones')
    ->onOneServer();

/**********************************************/
// Calculate user reputation every week
Schedule::command('calculate:user_reputation')
    ->weeklyOn(0)
    ->name('Calculate user reputation')
    ->onOneServer();

/**********************************************/
// Delete all activity logs every week
Schedule::command('activitylog:clean', ['--days' => 7, '--force'])
    ->weeklyOn(0, '3:35')
    ->name('Clean activity log')
    ->onOneServer();

/**********************************************/
// Calculate anime ratings every week
Schedule::command('calculate:ratings', [
    Anime::class
])
    ->weeklyOn(0, '4:00')
    ->name('Calculate anime rating')
    ->onOneServer();

/**********************************************/
// Calculate manga ratings every week
Schedule::command('calculate:ratings', [
    Manga::class
])
    ->weeklyOn(0, '4:30')
    ->name('Calculate manga rating')
    ->onOneServer();

/**********************************************/
// Calculate game ratings every week
Schedule::command('calculate:ratings', [
    Game::class
])
    ->weeklyOn(0, '5:00')
    ->name('Calculate game rating')
    ->onOneServer();

/**********************************************/
// Calculate live action ratings every week
Schedule::command('calculate:ratings', [
    LiveAction::class
])
    ->weeklyOn(0, '5:15')
    ->name('Calculate live action rating')
    ->onOneServer();

/**********************************************/
// Calculate episode ratings every week
Schedule::command('calculate:ratings', [
    Episode::class
])
    ->weeklyOn(0, '5:30')
    ->name('Calculate episode rating')
    ->onOneServer();

/**********************************************/
// Calculate favorites every week
Schedule::command('calculate:favorites', [
    'all'
])
    ->weeklyOn(0, '5:45')
    ->name('Calculate favorites')
    ->onOneServer();

/**********************************************/
// Calculate global ranking every week
// Schedule::command('calculate:rankings -g')
//    ->weeklyOn(0, '6:00')
//    ->name('Calculate global rankings')
//    ->onOneServer();

/**********************************************/
// Delete stale link previews every week
Schedule::command('delete:stale_link_previews')
    ->weeklyOn(1, '3:00')
    ->name('Delete stale link previews')
    ->onOneServer();

/**********************************************/
// Suspend the roles of inactive staff every week
Schedule::job(new SuspendInactiveStaffRoles)
    ->weeklyOn(1, '3:10')
    ->name('Suspend inactive staff roles')
    ->onOneServer();

/**********************************************/
// Delete importer history older than a month every day
Schedule::job(new PruneImportHistory)
    ->dailyAt('3:20')
    ->name('Prune import history')
    ->onOneServer();

Schedule::job(new ExpirePendingChanges)
    ->dailyAt('3:25')
    ->name('Expire pending changes')
    ->onOneServer();

Schedule::job(new RecomputeContributorTiers)
    ->weeklyOn(1, '3:30')
    ->name('Recompute contributor tiers')
    ->onOneServer();

/**********************************************/
// Generate previous month's ReCAP every month
Schedule::command('generate:recaps', [
    'all',
    now()->subMonth()->year,
    now()->subMonth()->month,
])
    ->monthlyOn(1, '9:00')
    ->name('Generate monthly recaps')
    ->onOneServer();

/**********************************************/
// Generate yearly ReCAP every week in December
Schedule::command('generate:recaps', [
    'all',
    now()->year,
])
    ->yearlyOn(12, 1, '9:00')
    ->fridays()
    ->name('Generate yearly recaps')
    ->onOneServer();

/**********************************************/
// Generate previous year's ReCAP every year on January
Schedule::command('generate:recaps', [
    'all',
    now()->subYear()->year,
])
    ->yearlyOn(1, 1, '9:00')
    ->name('Generate previous year’s recaps')
    ->onOneServer();
