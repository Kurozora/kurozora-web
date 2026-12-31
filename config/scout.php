<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Search Engine
    |--------------------------------------------------------------------------
    |
    | This option controls the default search connection that gets used while
    | using Laravel Scout. This connection is used when syncing all models
    | to the search service. You should adjust this based on your needs.
    |
    | Supported: "algolia", "meilisearch", "database", "collection", "null"
    |
    */

    'driver' => env('SCOUT_DRIVER', 'algolia'),

    /*
    |--------------------------------------------------------------------------
    | Index Prefix
    |--------------------------------------------------------------------------
    |
    | Here you may specify a prefix that will be applied to all search index
    | names used by Scout. This prefix may be useful if you have multiple
    | "tenants" or applications sharing the same search infrastructure.
    |
    */

    'prefix' => env('SCOUT_PREFIX', ''),

    /*
    |--------------------------------------------------------------------------
    | Queue Data Syncing
    |--------------------------------------------------------------------------
    |
    | This option allows you to control if the operations that sync your data
    | with your search engines are queued. When this is set to "true" then
    | all automatic data syncing will get queued for better performance.
    |
    */

    'queue' => env('SCOUT_QUEUE', false),

    /*
    |--------------------------------------------------------------------------
    | Database Transactions
    |--------------------------------------------------------------------------
    |
    | This configuration option determines if your data will only be synced
    | with your search indexes after every open database transaction has
    | been committed, thus preventing any discarded data from syncing.
    |
    */

    'after_commit' => false,

    /*
    |--------------------------------------------------------------------------
    | Chunk Sizes
    |--------------------------------------------------------------------------
    |
    | These options allow you to control the maximum chunk size when you are
    | mass importing data into the search engine. This allows you to fine
    | tune each of these chunk sizes based on the power of the servers.
    |
    */

    'chunk' => [
        'searchable' => 100,
        'unsearchable' => 100,
    ],

    /*
    |--------------------------------------------------------------------------
    | Soft Deletes
    |--------------------------------------------------------------------------
    |
    | This option allows to control whether to keep soft deleted records in
    | the search indexes. Maintaining soft deleted records can be useful
    | if your application still needs to search for the records later.
    |
    */

    'soft_delete' => false,

    /*
    |--------------------------------------------------------------------------
    | Tolerate Search Outage
    |--------------------------------------------------------------------------
    |
    | This option controls whether Meilisearch transport failures during an
    | index write are logged and swallowed instead of thrown. Enable it for
    | operator runs against a Meilisearch reachable only over a flaky link,
    | so a dropped connection cannot abort a long scrape or backfill.
    |
    */

    'tolerate_outage'=> env('SCOUT_TOLERATE_OUTAGE', false),

    /*
    |--------------------------------------------------------------------------
    | Identify User
    |--------------------------------------------------------------------------
    |
    | This option allows you to control whether to notify the search engine
    | of the user performing the search. This is sometimes useful if the
    | engine supports any analytics based on this application's users.
    |
    | Supported engines: "algolia"
    |
    */

    'identify' => env('SCOUT_IDENTIFY', false),

    /*
    |--------------------------------------------------------------------------
    | Algolia Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your Algolia settings. Algolia is a cloud hosted
    | search engine which works great with Scout out of the box. Just plug
    | in your application ID and admin API key to get started searching.
    |
    */

    'algolia' => [
        'id' => env('ALGOLIA_APP_ID', ''),
        'secret' => env('ALGOLIA_SECRET', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | MeiliSearch Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your MeiliSearch settings. MeiliSearch is an open
    | source search engine with minimal configuration. Below, you can state
    | the host and key information for your own MeiliSearch installation.
    |
    | See: https://docs.meilisearch.com/guides/advanced_guides/configuration.html
    |
    */

    'meilisearch' => [
        'host' => env('MEILISEARCH_HOST', 'http://localhost:7700'),
        'key' => env('MEILISEARCH_KEY', null),
        'index-settings' => [
            \App\Models\Anime::TABLE_NAME => [
                'searchableAttributes' => ['original_title', 'title', 'synonym_titles', 'translations', 'synopsis', 'tagline', 'tags'],
                'sortableAttributes'=> ['original_title', 'title', 'title_sort', 'duration', 'air_time', 'air_day', 'air_season', 'rank_total', 'view_count', 'started_at', 'ended_at', 'created_at', 'updated_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness', 'rank_total:asc'],
                'filterableAttributes'=> ['id', 'letter', 'country_id', 'tv_rating_id', 'media_type_id', 'source_id', 'status_id', 'genres.id', 'themes.id', 'audio_languages', 'subtitle_languages', 'duration', 'air_time', 'air_time_minutes', 'air_day', 'air_season', 'is_nsfw', 'episode_count', 'season_count', 'started_at', 'ended_at'],
                'pagination' => ['maxTotalHits' => 10000],
            ],
            \App\Models\AppTheme::TABLE_NAME => [
                'searchableAttributes' => ['name'],
                'sortableAttributes'=> ['download_count', 'name', 'version', 'created_at', 'updated_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness'],
                'filterableAttributes'=> ['id', 'letter', 'download_count', 'name', 'ui_status_bar_style', 'version'],
            ],
            \App\Models\Character::TABLE_NAME => [
                'searchableAttributes' => ['name', 'nicknames', 'translations', 'about', 'short_description'],
                'sortableAttributes'=> ['age', 'astrological_sign', 'height', 'name', 'weight', 'created_at', 'updated_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness'],
                'filterableAttributes'=> ['id', 'letter', 'age', 'astrological_sign', 'birth_day', 'birth_month', 'bust', 'height', 'hip', 'status', 'waist', 'weight'],
            ],
            \App\Models\Episode::TABLE_NAME => [
                'searchableAttributes' => ['title', 'translations', 'synopsis'],
                'sortableAttributes'=> ['duration', 'number', 'number_total', 'title', 'rank_total', 'started_at', 'ended_at', 'created_at', 'updated_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness', 'rank_total:asc'],
                'filterableAttributes'=> ['id', 'letter', 'duration', 'filler_kind', 'is_nsfw', 'is_special', 'is_premiere', 'is_finale', 'is_verified', 'number', 'number_total', 'season_id', 'tv_rating_id', 'started_at', 'ended_at'],
            ],
            \App\Models\Post::TABLE_NAME => [
                'searchableAttributes' => ['content'],
                'sortableAttributes'=> ['created_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness', 'created_at:desc'],
                'filterableAttributes'=> ['id', 'letter', 'is_nsfw', 'created_at'],
            ],
            \App\Models\Game::TABLE_NAME => [
                'searchableAttributes' => ['original_title', 'title', 'synonym_titles', 'translations', 'synopsis', 'tagline', 'tags'],
                'sortableAttributes'=> ['original_title', 'title', 'title_sort', 'duration', 'publication_day', 'publication_season', 'rank_total', 'view_count', 'edition_count', 'published_at', 'created_at', 'updated_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness', 'rank_total:asc'],
                'filterableAttributes'=> ['id', 'letter', 'duration', 'country_id', 'tv_rating_id', 'media_type_id', 'source_id', 'status_id', 'genres.id', 'themes.id', 'audio_languages', 'subtitle_languages', 'interface_languages', 'publication_day', 'publication_season', 'is_nsfw', 'edition_count', 'published_at'],
                'pagination' => ['maxTotalHits' => 10000],
            ],
            \App\Models\LiveAction::TABLE_NAME => [
                'searchableAttributes' => ['original_title', 'title', 'synonym_titles', 'translations', 'synopsis', 'tagline', 'tags'],
                'sortableAttributes'=> ['original_title', 'title', 'title_sort', 'duration', 'air_season', 'rank_total', 'view_count', 'episode_count', 'started_at', 'ended_at', 'created_at', 'updated_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness', 'rank_total:asc'],
                'filterableAttributes'=> ['id', 'letter', 'country_id', 'tv_rating_id', 'media_type_id', 'source_id', 'status_id', 'genres.id', 'themes.id', 'audio_languages', 'subtitle_languages', 'duration', 'air_season', 'is_nsfw', 'episode_count', 'season_count', 'started_at', 'ended_at'],
                'pagination' => ['maxTotalHits' => 10000],
            ],
            \App\Models\Manga::TABLE_NAME => [
                'searchableAttributes' => ['original_title', 'title', 'synonym_titles', 'translations', 'synopsis', 'tagline', 'tags'],
                'sortableAttributes'=> ['original_title', 'title', 'title_sort', 'duration', 'publication_time', 'publication_day', 'publication_season', 'rank_total', 'started_at', 'ended_at', 'created_at', 'updated_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness', 'rank_total:asc'],
                'filterableAttributes'=> ['id', 'letter', 'duration', 'publication_time', 'publication_time_minutes', 'publication_day', 'publication_season', 'is_nsfw', 'country_id', 'tv_rating_id', 'media_type_id', 'source_id', 'status_id', 'genres.id', 'themes.id', 'volume_count', 'chapter_count', 'page_count', 'started_at', 'ended_at', 'text_languages'],
                'pagination' => ['maxTotalHits' => 10000],
            ],
            \App\Models\Person::TABLE_NAME => [
                'searchableAttributes' => ['first_name', 'last_name', 'family_name', 'given_name', 'alternative_names', 'about', 'short_description'],
                'sortableAttributes'=> ['astrological_sign', 'birthdate', 'deceased_date', 'full_name', 'created_at', 'updated_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness'],
                'filterableAttributes'=> ['id', 'letter', 'astrological_sign', 'birth_month', 'birthdate', 'deceased_date'],
            ],
            \App\Models\Platform::TABLE_NAME => [
                'searchableAttributes' => ['original_name', 'name', 'alternative_names', 'translations', 'about', 'tagline'],
                'sortableAttributes'=> ['original_name', 'name', 'generation', 'type', 'rank_total', 'started_at', 'ended_at', 'created_at', 'updated_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness', 'rank_total:asc'],
                'filterableAttributes'=> ['id', 'letter', 'generation', 'type', 'started_at', 'ended_at'],
            ],
            \App\Models\Song::TABLE_NAME => [
                'searchableAttributes' => ['original_title', 'title', 'artist', 'artist_names', 'original_lyrics', 'lyrics', 'translations'],
                'sortableAttributes'=> ['artist', 'original_title', 'rank_total', 'created_at', 'updated_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness', 'rank_total:asc'],
                'filterableAttributes'=> ['id', 'letter', 'artist', 'has_synced_lyrics'],
            ],
            \App\Models\Studio::TABLE_NAME => [
                'searchableAttributes' => ['name', 'japanese_name', 'alternative_names', 'address'],
                'sortableAttributes'=> ['address', 'name', 'japanese_name', 'rank_total', 'founded_at', 'defunct_at', 'created_at', 'updated_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness', 'rank_total:asc'],
                'filterableAttributes'=> ['id', 'letter', 'tv_rating_id', 'type', 'address', 'is_nsfw', 'founded_at', 'defunct_at'],
            ],
            \App\Models\Tag::TABLE_NAME => [
                'searchableAttributes' => ['name', 'description'],
                'sortableAttributes'=> ['name', 'created_at', 'updated_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness'],
                'filterableAttributes'=> ['id'],
            ],
            \App\Models\Franchise::TABLE_NAME => [
                'searchableAttributes' => ['name'],
                'sortableAttributes'=> ['name', 'created_at', 'updated_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness'],
                'filterableAttributes'=> ['id'],
            ],
            \App\Models\Tool::TABLE_NAME => [
                'searchableAttributes' => ['name'],
                'sortableAttributes'=> ['name', 'created_at', 'updated_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness'],
                'filterableAttributes'=> ['id'],
            ],
            \App\Models\SearchQuery::TABLE_NAME => [
                'searchableAttributes' => ['query'],
                'sortableAttributes'=> ['hits', 'created_at', 'updated_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness', 'hits:desc'],
                'filterableAttributes'=> ['id'],
            ],
            \App\Models\UserLibrary::TABLE_NAME => [
                'searchableAttributes' => ['trackable.original_title', 'trackable.title', 'trackable.synonym_titles', 'trackable.translations', 'trackable.synopsis', 'trackable.tagline'],
                'sortableAttributes'=> ['ended_at', 'started_at', 'status', 'created_at', 'updated_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness'],
                'filterableAttributes'=> ['id', 'user_id', 'trackable.letter', 'trackable.is_nsfw', 'trackable.country_id', 'trackable.tv_rating_id', 'trackable.media_type_id', 'trackable.source_id', 'trackable.status_id', 'trackable_id', 'trackable_type', 'status', 'is_hidden', 'started_at', 'ended_at'],
            ],
            \App\Models\User::TABLE_NAME => [
                'searchableAttributes' => ['slug', 'username', 'biography'],
                'sortableAttributes'=> ['slug', 'username', 'created_at', 'updated_at'],
                'rankingRules' => ['sort', 'words', 'typo', 'proximity', 'attribute', 'exactness'],
                'filterableAttributes'=> ['id', 'letter', 'is_pro', 'is_subscribed', 'created_at'],
            ],
        ],
    ],

];
