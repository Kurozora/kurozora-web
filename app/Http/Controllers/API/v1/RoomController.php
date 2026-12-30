<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConnectToRoomRequest;
use App\Http\Requests\CreateRoomRequest;
use App\Http\Requests\GetSpoilerSubjectsRequest;
use App\Http\Requests\JoinRoomRequest;
use App\Http\Requests\RoomPassRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Http\Resources\RoomResource;
use App\Models\Room;
use App\Models\User;
use App\Services\RoomService;
use App\Support\SpoilerSubjects;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use SodiumException;

class RoomController extends Controller
{
    /**
     * Returns the rooms anyone can join.
     *
     * @param Request     $request
     * @param RoomService $roomService
     *
     * @return JsonResponse
     */
    public function index(Request $request, RoomService $roomService): JsonResponse
    {
        return JSONResult::success([
            'data' => RoomResource::collection($roomService->listed($request->user())),
        ]);
    }

    /**
     * Returns the episodes and anime the user can start a room for.
     *
     * @param GetSpoilerSubjectsRequest $request
     *
     * @return JsonResponse
     */
    public function episodes(GetSpoilerSubjectsRequest $request): JsonResponse
    {
        $data = $request->validated();

        return JSONResult::success([
            'data' => SpoilerSubjects::watchSuggestions($request->user(), $data['query'] ?? '', $data['anime_id'] ?? null),
        ]);
    }

    /**
     * Creates a room to watch an episode in.
     *
     * @param CreateRoomRequest $request
     *
     * @return JsonResponse
     */
    public function create(CreateRoomRequest $request): JsonResponse
    {
        return JSONResult::success([
            'data' => [RoomResource::make(Room::start($request->user(), $request->validated())->load(Room::eagerLoads()))],
        ]);
    }

    /**
     * Returns a room.
     *
     * @param Room $room
     *
     * @return JsonResponse
     */
    public function details(Room $room): JsonResponse
    {
        return JSONResult::success([
            'data' => [RoomResource::make($room->loadMissing(Room::eagerLoads()))],
        ]);
    }

    /**
     * Changes who can join the room and who has the remote.
     *
     * @param UpdateRoomRequest $request
     * @param Room              $room
     * @param RoomService       $roomService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws SodiumException
     */
    public function update(UpdateRoomRequest $request, Room $room, RoomService $roomService): JsonResponse
    {
        $roomService->ensureOwner($room, $request->validated('pass'), $request->validated('token'));
        $room->update($request->safe(['access', 'remote', 'is_locked']));

        return JSONResult::success([
            'data' => [RoomResource::make($room->loadMissing(Room::eagerLoads()))],
        ]);
    }

    /**
     * Ends the room.
     *
     * @param RoomPassRequest $request
     * @param Room            $room
     * @param RoomService     $roomService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws SodiumException
     */
    public function end(RoomPassRequest $request, Room $room, RoomService $roomService): JsonResponse
    {
        $roomService->ensureOwner($room, $request->validated('pass'), $request->validated('token'));
        $room->update(['ended_at' => $room->ended_at ?? now()]);

        return JSONResult::success();
    }

    /**
     * Lets a person into the room.
     *
     * @param JoinRoomRequest $request
     * @param Room            $room
     * @param RoomService     $roomService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws SodiumException
     */
    public function join(JoinRoomRequest $request, Room $room, RoomService $roomService): JsonResponse
    {
        $room->loadMissing(Room::eagerLoads());

        return JSONResult::success([
            'data' => [
                ...$roomService->join($room, $request->user(), $request->validated('name'), $request->validated('public_key')),
                'room' => RoomResource::make($room),
            ],
        ]);
    }

    /**
     * Lets someone in the room listen for people who join.
     *
     * @param ConnectToRoomRequest $request
     * @param Room                 $room
     * @param RoomService          $roomService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws SodiumException
     */
    public function connect(ConnectToRoomRequest $request, Room $room, RoomService $roomService): JsonResponse
    {
        return JSONResult::success([
            'data' => $roomService->connect($room, $request->validated('pass'), $request->validated('token'), $request->validated('socket_id')),
        ]);
    }

    /**
     * Removes a person from the room.
     *
     * @param RoomPassRequest $request
     * @param Room            $room
     * @param User            $user
     * @param RoomService     $roomService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws SodiumException
     */
    public function removeUser(RoomPassRequest $request, Room $room, User $user, RoomService $roomService): JsonResponse
    {
        $roomService->ensureOwner($room, $request->validated('pass'), $request->validated('token'));
        $roomService->remove($room, $user);

        return JSONResult::success();
    }
}
