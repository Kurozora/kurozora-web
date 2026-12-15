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
        $type = strtolower($request->string('type', ScheduleKind::Anime()->key)->toString());
        $date = $request->string('date', today()->toDateString())->toString();
        $class = ScheduleKind::modelClass($type);
        $dates = $this->dates($date);
        $modelsByDate = [];

        foreach ($dates as $scheduleDate) {
            $modelsByDate[$scheduleDate->toDateString()] = ScheduleSection::modelsFor($class, $scheduleDate, false);
        }

        EloquentCollection::make(collect($modelsByDate)->flatten(1)->all())
            ->load(ScheduleSection::relationsFor($class));

        return view('schedule.index', [
            'class' => $class,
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
