<?php

namespace App\Support;

use App\Enums\ContributionSourceKind;
use Illuminate\Database\Eloquent\Model;

class ContributionSourceClassifier
{
    /**
     * The domains of databases and encyclopedias that reviewers can check a change against.
     *
     * @var string[]
     */
    const array REFERENCE_DOMAINS = [
        'anidb.net',
        'anilist.co',
        'anime-planet.com',
        'animefillerlist.com',
        'animenewsnetwork.com',
        'anisearch.com',
        'cal.syoboi.jp',
        'imdb.com',
        'kitsu.app',
        'kitsu.io',
        'livechart.me',
        'myanimelist.net',
        'notify.moe',
        'thetvdb.com',
        'trakt.tv',
        'wikipedia.org',
    ];

    /**
     * Domains that are the same website under another name.
     *
     * @var array
     */
    const array DOMAIN_ALIASES = [
        'twitter.com' => 'x.com',
        'youtu.be' => 'youtube.com',
    ];

    /**
     * How much a source can be trusted for a change to the entity.
     *
     * @param string|null $sourceURL
     * @param Model|null  $entity
     *
     * @return int|null A `ContributionSourceKind` value.
     */
    public static function kind(?string $sourceURL, ?Model $entity): ?int
    {
        $domain = self::domain($sourceURL);

        if ($domain === null) {
            return null;
        }

        $source = self::normalize($sourceURL);

        foreach ($entity?->external_urls ?? [] as $link) {
            $linkDomain = self::domain($link);

            if ($linkDomain === null || self::isReference($linkDomain)) {
                continue;
            }

            $officialLink = rtrim(self::normalize($link), '/');

            if ($source === $officialLink || str_starts_with($source, $officialLink . '/') || str_starts_with($source, $officialLink . '?')) {
                return ContributionSourceKind::Official;
            }
        }

        return self::isReference($domain) ? ContributionSourceKind::Reference : ContributionSourceKind::Unverified;
    }

    /**
     * The domain of a link, without a leading www.
     *
     * @param string|null $url
     *
     * @return string|null
     */
    public static function domain(?string $url): ?string
    {
        $host = strtolower((string) parse_url((string) $url, PHP_URL_HOST));

        if ($host === '') {
            return null;
        }

        $host = preg_replace('/^(www|m|mobile)\./', '', $host);

        return self::DOMAIN_ALIASES[$host] ?? $host;
    }

    /**
     * Whether the domain belongs to a known database or encyclopedia.
     *
     * @param string $domain
     *
     * @return bool
     */
    private static function isReference(string $domain): bool
    {
        foreach (self::REFERENCE_DOMAINS as $referenceDomain) {
            if ($domain === $referenceDomain || str_ends_with($domain, '.' . $referenceDomain)) {
                return true;
            }
        }

        return false;
    }

    /**
     * A link as its domain and path, for comparing links.
     *
     * @param string $url
     *
     * @return string
     */
    private static function normalize(string $url): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);

        return self::domain($url) . $path . ($query === null ? '' : '?' . $query);
    }
}
