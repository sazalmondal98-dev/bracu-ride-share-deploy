<?php

/**
 * Controller: BuddyController (Module 1 Feature 4)
 *
 * Manages the student's Trusted Buddy List & Carpool Squad hub.
 */

namespace App\Http\Controllers;

use App\Http\Requests\BuddyRequest;
use App\Models\Buddy;
use App\Models\User;
use App\Services\CarpoolSquadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BuddyController extends Controller
{
    public function __construct(
        private readonly CarpoolSquadService $squadService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $buddies = $this->squadService->getAllBuddies($user->id);
        $squads = $this->squadService->getAllSquads($user->id);

        $campusPeers = User::where('id', '!=', $user->id)
            ->where('role', '!=', 'admin')
            ->where('account_status', '!=', 'removed')
            ->orderBy('name')
            ->get(['id', 'name', 'student_id', 'role', 'phone', 'home_area']);

        return view('buddies.index', compact('user', 'buddies', 'squads', 'campusPeers'));
    }

    public function store(BuddyRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()->id;
        $data['is_trusted'] = $request->boolean('is_trusted', true);

        if (!empty($data['buddy_user_id']) && (int) $data['buddy_user_id'] === $request->user()->id) {
            return back()->with('error', 'You cannot add yourself as a buddy.');
        }

        $this->squadService->createBuddy($data);

        return redirect()->route('buddies.index')->with('success', 'Trusted buddy added to your carpool list!');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $buddy = Buddy::where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();
        $this->squadService->deleteBuddy($buddy);

        return redirect()->route('buddies.index')->with('success', 'Buddy removed from your trusted list.');
    }
}
