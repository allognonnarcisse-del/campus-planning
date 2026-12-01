<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\Room;
use App\Models\ClosedRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClosedRoomController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureAdmin($request);

        return view('admin.rooms.closed', [
            'closedRooms' => ClosedRoom::query()->orderBy('room')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdmin($request);

        $validated = $request->validate([
            'room' => ['required', 'string', Rule::in(Room::values())],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        ClosedRoom::query()->updateOrCreate(
            ['room' => $validated['room']],
            ['reason' => $validated['reason']],
        );

        return back();
    }

    public function destroy(Request $request, string $room): RedirectResponse
    {
        $this->ensureAdmin($request);

        ClosedRoom::query()->where('room', $room)->delete();

        return back();
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === Role::Admin, 403);
    }
}
