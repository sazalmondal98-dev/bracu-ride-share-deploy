<?php

/**
 * Controller: CarpoolSquadController (Module 1 Feature 4)
 *
 * Manages private Carpool Squads, invitations, member approvals/removals,
 * and shared commuting schedules.
 */

namespace App\Http\Controllers;

use App\Http\Requests\CarpoolSquadRequest;
use App\Http\Requests\CommuteScheduleRequest;
use App\Http\Requests\SquadMemberInviteRequest;
use App\Models\CarpoolSquad;
use App\Models\CommuteSchedule;
use App\Models\SquadMember;
use App\Services\CarpoolSquadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class CarpoolSquadController extends Controller
{
    public function __construct(
        private readonly CarpoolSquadService $squadService
    ) {
    }

    public function webStore(CarpoolSquadRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['creator_id'] = $request->user()->id;

        $this->squadService->createSquad($data);

        return redirect()->route('buddies.index')->with('success', 'Private Carpool Squad created!');
    }

    public function webDestroy(Request $request, int $id): RedirectResponse
    {
        $squad = CarpoolSquad::findOrFail($id);
        if ($squad->creator_id !== $request->user()->id && !$request->user()->isAdmin()) {
            abort(403, 'Only the squad creator can delete this squad.');
        }

        $this->squadService->deleteSquad($squad);

        return redirect()->route('buddies.index')->with('success', 'Carpool squad deleted.');
    }

    public function webInvite(SquadMemberInviteRequest $request, int $id): RedirectResponse
    {
        $squad = CarpoolSquad::findOrFail($id);
        $this->authorizeSquadParticipant($request, $squad);

        try {
            $this->squadService->inviteMember($squad, $request->validated());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('buddies.index')->with('success', 'Peer invited to the carpool squad!');
    }

    public function webAcceptInvite(Request $request, int $squadId, int $memberId): RedirectResponse
    {
        $squad = CarpoolSquad::findOrFail($squadId);
        $member = SquadMember::findOrFail($memberId);

        if (
            $squad->creator_id !== $request->user()->id
            && $member->user_id !== $request->user()->id
        ) {
            abort(403, 'You do not have permission to accept this invitation.');
        }

        try {
            $this->squadService->acceptInvite($squad, $member);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('buddies.index')->with('success', 'Squad invitation accepted!');
    }

    public function webRemoveMember(Request $request, int $squadId, int $memberId): RedirectResponse
    {
        $squad = CarpoolSquad::findOrFail($squadId);
        $member = SquadMember::findOrFail($memberId);

        if (
            $squad->creator_id !== $request->user()->id
            && $member->user_id !== $request->user()->id
        ) {
            abort(403, 'Only the squad leader or the member themselves can remove this membership.');
        }

        try {
            $this->squadService->removeMember($squad, $member);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('buddies.index')->with('success', 'Member removed from the squad.');
    }

    public function webShareSchedule(CommuteScheduleRequest $request, int $id): RedirectResponse
    {
        $squad = CarpoolSquad::findOrFail($id);
        $this->authorizeSquadParticipant($request, $squad);

        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        $this->squadService->shareSchedule($squad, $data);

        return redirect()->route('buddies.index')->with('success', 'Commuting schedule shared with squad!');
    }

    public function webDeleteSchedule(Request $request, int $squadId, int $scheduleId): RedirectResponse
    {
        $squad = CarpoolSquad::findOrFail($squadId);
        $schedule = CommuteSchedule::findOrFail($scheduleId);

        if (
            $squad->creator_id !== $request->user()->id
            && $schedule->user_id !== $request->user()->id
        ) {
            abort(403, 'You do not have permission to remove this commute schedule.');
        }

        try {
            $this->squadService->deleteSchedule($squad, $schedule);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('buddies.index')->with('success', 'Commute schedule removed.');
    }

    private function authorizeSquadParticipant(Request $request, CarpoolSquad $squad): void
    {
        $userId = $request->user()->id;
        $isMember = $squad->creator_id === $userId
            || $squad->members()->where('user_id', $userId)->where('status', 'accepted')->exists();

        if (!$isMember) {
            abort(403, 'You must be an active member of this carpool squad.');
        }
    }
}
