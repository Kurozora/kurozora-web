<?php

use App\Enums\SidebarPinKind;
use App\Enums\UserLibraryStatus;
use App\Models\Anime;
use App\Models\Game;
use App\Models\Manga;
use Illuminate\Support\Facades\DB;

// Gives the account a library made from the catalog, in tables that only exist on this connection.
$tables = ['media_ratings', 'user_favorites', 'user_libraries', 'user_reminders', 'user_settings', 'user_watched_episodes'];
DB::unprepared(implode('', array_map(function ($table) {
    return "CREATE TEMPORARY TABLE test_$table LIKE $table; ALTER TABLE test_$table RENAME TO $table;";
}, $tables)));

// MySQL now refuses to write to any table that isn't temporary.
DB::statement('SET SESSION TRANSACTION READ ONLY');
DB::connection()->setReconnector(fn () => throw new RuntimeException('The connection with the temporary tables was lost.'));

$titleCounts = [Anime::class => 430, Manga::class => 80, Game::class => 20];
$statements = [];

foreach ($titleCounts as $class => $count) {
    $type = DB::getPdo()->quote($class);
    $table = (new $class)->getTable();
    $statements[] = "INSERT INTO user_libraries (user_id, trackable_type, trackable_id, status, started_at, created_at, updated_at)
        SELECT $user->id, $type, id,
            CASE
                WHEN slug = 'naruto' THEN " . UserLibraryStatus::Completed . "
                WHEN slug = 'one-piece' THEN " . UserLibraryStatus::InProgress . '
                WHEN MOD(id, 20) = 0 THEN ' . UserLibraryStatus::InProgress . '
                WHEN MOD(id, 20) = 1 THEN ' . UserLibraryStatus::OnHold . '
                WHEN MOD(id, 20) < 6 THEN ' . UserLibraryStatus::Planning . '
                WHEN MOD(id, 20) < 10 THEN ' . UserLibraryStatus::Dropped . '
                ELSE ' . UserLibraryStatus::Completed . "
            END,
            '2026-01-01', '2026-01-01' + INTERVAL id SECOND, '2026-01-01' + INTERVAL id SECOND
        FROM (
            (SELECT id, slug FROM $table WHERE slug IN ('naruto', 'one-piece') AND deleted_at IS NULL)
            UNION
            (SELECT id, slug FROM $table WHERE tv_rating_id <= 4 AND deleted_at IS NULL ORDER BY id LIMIT $count)
        ) AS titles";
}

foreach (['user_favorites' => 'favorable', 'user_reminders' => 'remindable'] as $table => $relation) {
    $statements[] = "INSERT INTO $table (user_id, {$relation}_type, {$relation}_id, created_at, updated_at)
        SELECT user_id, trackable_type, trackable_id, created_at, created_at
        FROM user_libraries
        WHERE status <> " . UserLibraryStatus::Completed . ' AND MOD(trackable_id, 7) = 0';
}

$statements[] = 'INSERT INTO media_ratings (user_id, model_type, model_id, rating, created_at, updated_at)
    SELECT user_id, trackable_type, trackable_id, 3 + MOD(trackable_id, 5) / 2, created_at, created_at
    FROM user_libraries
    WHERE status = ' . UserLibraryStatus::Completed . ' AND MOD(trackable_id, 3) = 0';
$statements[] = "INSERT INTO user_settings (user_id, sidebar_pins, created_at, updated_at)
    SELECT $user->id, JSON_ARRAY(JSON_OBJECT('kind', " . SidebarPinKind::Anime . ", 'itemID', CAST(id AS CHAR), 'title', 'One Piece')), '2026-01-01', '2026-01-01'
    FROM animes
    WHERE slug = 'one-piece' AND deleted_at IS NULL";

DB::unprepared(implode(';', $statements));
