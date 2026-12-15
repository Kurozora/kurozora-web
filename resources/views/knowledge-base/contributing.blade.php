<x-base-layout>
    <x-slot:title>
        {{ __('How Contributing Works') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('How changes you suggest to the :x catalog go live, how they’re reviewed, and how your edits earn trust.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('How Contributing Works') }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('How changes you suggest to the :x catalog go live, how they’re reviewed, and how your edits earn trust.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ route('kb.contributing') }}">
    </x-slot:meta>

    <main>
        <div class="pt-4 pb-6 max-w-full prose prose-theme lg:prose-lg">
            <x-picture class="mb-8 ml-4 mr-4 not-prose">
                <img class="h-32 w-full object-cover object-center rounded-lg shadow-lg sm:h-60" src="{{ asset('images/banners/contributions.webp') }}" alt="{{ __('How Contributing Works') }}" />
            </x-picture>

            <section class="xl:safe-area-inset">
                <div class="pr-4 pl-4">
                    <h1 class="text-2xl font-bold">{{ __('How Contributing Works') }}</h1>

                    <p>{{ __('Anyone with a confirmed email can suggest changes to an anime with the pencil on its page. Depending on your tier and what you change, a change goes live right away or waits for staff to review it. Every change you make shows up in Your Contributions, with where it stands.') }}</p>

                    <h2>{{ __('Tiers') }}</h2>

                    <table>
                        <thead>
                            <tr>
                                <th>{{ __('Tier') }}</th>
                                <th>{{ __('How you reach it') }}</th>
                                <th>{{ __('What goes live right away') }}</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr>
                                <td>{{ $newcomerTier->description }}</td>
                                <td>{{ __('When you join') }}</td>
                                <td>{{ __('Nothing. Every change is reviewed.') }}</td>
                            </tr>
                            <tr>
                                <td>{{ $contributorTier->description }}</td>
                                <td>{{ __(':count accepted changes and an account :days days old', ['count' => $contributorTier->minimumAcceptedChanges(), 'days' => $contributorTier->minimumAccountDays()]) }}</td>
                                <td>{{ __('Low risk fields') }}</td>
                            </tr>
                            <tr>
                                <td>{{ $trustedTier->description }}</td>
                                <td>{{ __(':count accepted changes, an account :days days old, and fewer than 1 in 20 of your last 100 decided changes rejected or reverted', ['count' => $trustedTier->minimumAcceptedChanges(), 'days' => $trustedTier->minimumAccountDays()]) }}</td>
                                <td>{{ __('Low and medium risk fields') }}</td>
                            </tr>
                            <tr>
                                <td>{{ __('Staff') }}</td>
                                <td>{{ __('Given by the owner') }}</td>
                                <td>{{ __('Everything') }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <p>{{ __('A change counts as accepted once a reviewer approves it. A change that went live without review counts in your favor once it stands for :days days without being reverted. A change counts against you when it’s rejected, or reverted by someone else.', ['days' => \App\Services\ContributionService::STOOD_AFTER_DAYS]) }}</p>

                    <p>{{ __('Tiers go down as well as up. Trusted drops to Contributor once 1 in 20 of your last 100 decided changes were rejected or reverted, and Contributor drops to Newcomer at 1 in 5 of your last 50. Moderators can also send an account back to Newcomer, and only changes decided after that count toward its tier.') }}</p>

                    <h2>{{ __('Which Changes Go Live') }}</h2>

                    <ul>
                        <li>{{ __('Low risk fields go live right away for Contributors and Trusted contributors: :x.', ['x' => $lowRiskFields]) }}</li>
                        <li>{{ __('Medium risk fields go live right away for Trusted contributors: :x. Making the TV rating stricter and marking an anime NSFW count as medium risk too.', ['x' => $mediumRiskFields]) }}</li>
                        <li>{{ __('High risk fields always wait for staff: :x. Making the TV rating less strict and unmarking NSFW count as high risk too.', ['x' => $highRiskFields]) }}</li>
                        <li>{{ __('Each genre, theme, tag, studio, language, related title, cast or staff credit, song, video, and image you add, change, or remove is its own change, so one can be approved or reverted without the rest. Adding or removing an NSFW genre or theme, and creating a tag that doesn’t exist yet, always wait for staff.') }}</li>
                        <li>{{ __('Videos and images always wait for staff, because they show to everyone. Videos come from YouTube, and a removed image is kept so the change can be reverted.') }}</li>
                    </ul>

                    <p>{{ __('Staff can protect a field or a whole anime. Every change to something protected waits for review, whatever your tier.') }}</p>

                    <h2>{{ __('Review') }}</h2>

                    <ul>
                        <li>{{ __('Staff and community reviewers review waiting changes, oldest first. Approving a change applies it, and rejecting one comes with a reason you see in Your Contributions.') }}</li>
                        <li>{{ __('You get a notification when a change is approved, rejected, or reverted, and when it expires.') }}</li>
                        <li>{{ __('A change that waits :days days without review expires. It doesn’t count for or against you, and you can suggest it again.', ['days' => \App\Services\ContributionService::PENDING_EXPIRES_AFTER_DAYS]) }}</li>
                        <li>{{ __('You can withdraw a change while it waits, and a newer change of yours to the same field replaces the older one.') }}</li>
                        <li>{{ __('Newcomers can have :newcomer changes waiting at once, and Contributors :contributor. Everyone can submit changes :count times a minute.', ['newcomer' => $newcomerTier->pendingCap(), 'contributor' => $contributorTier->pendingCap(), 'count' => \App\Services\ContributionService::SUBMISSIONS_PER_MINUTE]) }}</li>
                        <li>{{ __('Nobody reviews their own changes.') }}</li>
                    </ul>

                    <h2 id="community-review">{{ __('Community Review') }}</h2>

                    <p>{{ __('Contributors and Trusted contributors can review other people’s changes in Review Changes, and approve them or reject them with a reason. You don’t see how others voted before you vote, so every review is your own call.') }}</p>

                    <ul>
                        <li>{{ __('Each vote carries a weight. A Contributor’s starts at :contributor and a Trusted contributor’s at :trusted.', ['contributor' => number_format(\App\Services\CommunityReviewService::CONTRIBUTOR_WEIGHT / 100, 1), 'trusted' => number_format(\App\Services\CommunityReviewService::TRUSTED_WEIGHT / 100, 1)]) }}</li>
                        <li>{{ __('Approving votes add their weight and rejecting votes take theirs away. A low risk change goes live once the total reaches :low and is rejected at minus :low. A medium risk change needs :medium either way.', ['low' => number_format(\App\Services\CommunityReviewService::THRESHOLDS[\App\Enums\ContributionRisk::Low] / 100, 1), 'medium' => number_format(\App\Services\CommunityReviewService::THRESHOLDS[\App\Enums\ContributionRisk::Medium] / 100, 1)]) }}</li>
                        <li>{{ __('High risk changes always need staff. Your review shows to them and helps them decide.') }}</li>
                        <li>{{ __('Once a change is decided, your weight rises by :reward when your vote matched the outcome and falls by :penalty when it didn’t. It stays between :minimum and :maximum.', ['reward' => number_format(\App\Services\CommunityReviewService::MATCH_REWARD / 100, 1), 'penalty' => number_format(\App\Services\CommunityReviewService::MISS_PENALTY / 100, 1), 'minimum' => number_format(\App\Services\CommunityReviewService::MINIMUM_WEIGHT / 100, 1), 'maximum' => number_format(\App\Services\CommunityReviewService::MAXIMUM_WEIGHT / 100, 1)]) }}</li>
                        <li>{{ __('When your weight falls to :minimum, you can’t review for :days days, then twice as long each time after that, and your weight starts over.', ['minimum' => number_format(\App\Services\CommunityReviewService::MINIMUM_WEIGHT / 100, 1), 'days' => \App\Services\CommunityReviewService::SUSPENSION_DAYS]) }}</li>
                        <li>{{ __('Staff can decide any change at any time, and their decision is final. A change whose field changed since it was suggested waits for staff.') }}</li>
                    </ul>

                    <h2>{{ __('Sources') }}</h2>

                    <p>{{ __('Changes to medium and high risk fields that wait for review need a source link. Descriptions and taglines can go without one, since people write those themselves.') }}</p>

                    <p>{{ __('Reviewers see every source labeled. Official means the link is on the anime’s own website or accounts. Reference means a database or encyclopedia, like Wikipedia, AniDB, Anime News Network, MyAnimeList, or AniList. Anything else is Unverified, so a reviewer checks it more closely.') }}</p>

                    <p>{{ __('Reviewers are also warned about a website once at least :count changes citing it were rejected or reverted, and those make up at least half of its decided changes.', ['count' => \App\Services\ContributionService::UNRELIABLE_SOURCE_MINIMUM]) }}</p>

                    <h2>{{ __('When Something Goes Wrong') }}</h2>

                    <p>{{ __('Staff can revert any change, roll back every change an account made in a period, and freeze an account, which rolls it back and puts it in a timeout. Only the owner can act on a staff account or roll back more than :count changes at once.', ['count' => \App\Services\ContributionService::ROLLBACK_OWNER_LIMIT]) }}</p>
                </div>
            </section>
        </div>
    </main>
</x-base-layout>
