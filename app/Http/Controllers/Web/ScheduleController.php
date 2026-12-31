<?php

namespace App\Http\Controllers\Web;

use App\Enums\ScheduleKind;
use App\Http\Controllers\Controller;
use App\View\Components\Sections\Schedule as ScheduleSection;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    /**
     * Show the schedule page.
     *
     * @param Request $request
     *
     * @return Application|Factory|View
     */
    public function index(Request $request): Application|Factory|View
    {
        $kind = ScheduleKind::fromType($request->string('type')->toString());
        $date = $request->string('date', today()->toDateString())->toString();
        $dates = $this->dates($date);
        $modelsByDate = [];

        foreach ($dates as $scheduleDate) {
            $modelsByDate[$scheduleDate->toDateString()] = ScheduleSection::modelsFor($kind, $scheduleDate, false);
        }

        EloquentCollection::make(collect($modelsByDate)->flatten(1)->all())
            ->load(ScheduleSection::relationsFor($kind));

        return view('schedule.index', [
            'kind' => $kind,
            'dates' => $dates,
            'modelsByDate' => $modelsByDate,
        ]);
    }

    /**
     * The week of dates surrounding the given date.
     *
     * @param string $date
     *
     * @return array
     */
    protected function dates(string $date): array
    {
        $date = Carbon::createFromFormat('Y-m-d', $date) ?? now();

        $dateCollection[] = $date->copy()->subDay();
        $dateCollection[] = $date;

        for ($i = 1; $i <= 5; $i++) {
            $dateCollection[] = $date->copy()->addDays($i);
        }

        return $dateCollection;
    }
}
