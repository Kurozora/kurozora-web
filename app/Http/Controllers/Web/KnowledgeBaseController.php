<?php

namespace App\Http\Controllers\Web;

use App\Enums\ContributionRisk;
use App\Enums\ContributorTier;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Support\ContributionField;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class KnowledgeBaseController extends Controller
{
    /**
     * Show the developer token guide.
     *
     * @return Application|Factory|View
     */
    public function generatingDeveloperTokens(): Application|Factory|View
    {
        return view('knowledge-base.generating-developer-tokens');
    }

    /**
     * Show the community guidelines.
     *
     * @return Application|Factory|View
     */
    public function guidelines(): Application|Factory|View
    {
        return view('knowledge-base.guidelines');
    }

    /**
     * Show the in-app purchases article.
     *
     * @return Application|Factory|View
     */
    public function inAppPurchases(): Application|Factory|View
    {
        return view('knowledge-base.in-app-purchases');
    }

    /**
     * Show the personalization article.
     *
     * @return Application|Factory|View
     */
    public function personalization(): Application|Factory|View
    {
        return view('knowledge-base.personalization');
    }

    /**
     * Show the view counts article.
     *
     * @return Application|Factory|View
     */
    public function viewCounts(): Application|Factory|View
    {
        return view('knowledge-base.view-counts');
    }

    /**
     * Show the article about contributing to the catalog.
     *
     * @return Application|Factory|View
     */
    public function contributing(): Application|Factory|View
    {
        $fieldNamesByRisk = collect(Anime::contributionFields())
            ->groupBy(fn (ContributionField $field) => $field->risk)
            ->map(fn ($fields) => $fields->pluck('name')->unique()->implode(', '));

        return view('knowledge-base.contributing', [
            'lowRiskFields' => $fieldNamesByRisk[ContributionRisk::Low] ?? '',
            'mediumRiskFields' => $fieldNamesByRisk[ContributionRisk::Medium] ?? '',
            'highRiskFields' => $fieldNamesByRisk[ContributionRisk::High] ?? '',
            'contributorTier' => ContributorTier::Contributor(),
            'trustedTier' => ContributorTier::Trusted(),
            'newcomerTier' => ContributorTier::Newcomer(),
        ]);
    }
}
