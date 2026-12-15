<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ContributionChange;
use App\Support\ContributionFormatter;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class SuggestionController extends Controller
{
    /**
     * Show the values importers report for fields people changed.
     *
     * @return Application|Factory|View
     */
    public function index(): Application|Factory|View
    {
        $suggestions = ContributionChange::openSuggestions()
            ->with(['contribution.importRun'])
            ->orderBy('id')
            ->paginate(25);
        $formatter = ContributionFormatter::forSuggestions($suggestions->getCollection());

        return view('staff.suggestions', [
            'suggestions' => $suggestions,
            'contributions' => $suggestions->getCollection()
                ->pluck('contribution')
                ->unique('id')
                ->values(),
            'formatter' => $formatter,
        ]);
    }
}
