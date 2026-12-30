<?php

namespace App\Http\Controllers\Web;

use App\Enums\MediaCollection;
use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Services\RoomService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    /**
     * Show the rooms anyone can join.
     *
     * @param Request     $request
     * @param RoomService $roomService
     *
     * @return Application|Factory|View
     */
    public function index(Request $request, RoomService $roomService): Application|Factory|View
    {
        return view('rooms.index', [
            'rooms' => $roomService->listed($request->user()),
        ]);
    }

    /**
     * Show the page people join a room from.
     *
     * @param Request     $request
     * @param Room        $room
     * @param RoomService $roomService
     *
     * @return Application|Factory|View
     */
    public function show(Request $request, Room $room, RoomService $roomService): Application|Factory|View
    {
        $user = $request->user();
        $room->loadMissing(Room::eagerLoads());

        if ($user === null) {
            redirect()->setIntendedUrl(route('rooms.details', $room));
        }

        return view('rooms.show', [
            'room' => $room,
            'title' => $room->name(),
            'isOwner' => $user?->is($room->user) === true,
            'isOnMac' => str_contains((string) $request->userAgent(), 'Macintosh'),
            'username' => $user?->username,
            'animeTitle' => $room->episode->season?->anime?->title,
            'bannerMedia' => $room->episode->getFirstMedia(MediaCollection::Banner),
            'bannerUrl' => $room->episode->getFirstMediaFullUrl(MediaCollection::Banner()) ?? asset('images/placeholders/episode_banner.webp'),
            'refusal' => $roomService->refusal($room, $user),
        ]);
    }
}
