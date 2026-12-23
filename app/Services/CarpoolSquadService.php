<?php

/**
 * Service: CarpoolSquadService (Module 1 Feature 4)
 *
 * Handles business logic for trusted buddies, private carpool squads,
 * member invitations, shared commuting schedules, and trusted peer priority.
 */

namespace App\Services;

use App\Models\Buddy;
use App\Models\CarpoolSquad;
use App\Models\CommuteSchedule;
use App\Models\SquadMember;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

class CarpoolSquadService
{
    public function getAllBuddies(?int $userId = null): Collection
    {
        $query = Buddy::with('buddyUser')->orderByDesc('created_at');

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        return $query->get();
    }

    public function createBuddy(array $data): Buddy
    {
        $buddyUser = null;
        if (!empty($data['buddy_user_id'])) {
            $buddyUser = User::find($data['buddy_user_id']);
        } elseif (!empty($data['phone'])) {
            $buddyUser = User::where('phone', $data['phone'])
                ->where('id', '!=', $data['user_id'] ?? 0)
                ->first();
        }

        $buddy = Buddy::create([
            'user_id' => $data['user_id'],
            'buddy_user_id' => $buddyUser?->id,
            'name' => ($data['name'] ?? '') ?: ($buddyUser?->name ?? 'Trusted Peer'),
            'phone' => ($data['phone'] ?? '') ?: ($buddyUser?->phone ?? ''),
            'pickup_area' => ($data['pickup_area'] ?? '') ?: ($buddyUser?->home_area ?? 'BRACU'),
            'neighborhood_building' => $data['neighborhood_building'] ?? null,
            'is_trusted' => $data['is_trusted'] ?? true,
        ]);

        if ($buddyUser) {
            $owner = User::find($data['user_id']);
            SystemNotification::notify(
                $buddyUser->id,
                'Added to Trusted Buddy List',
                ($owner?->name ?? 'A BRACU student') . ' added you to their trusted carpool buddy list.',
                'info',
                'general'
            );
        }

        return $buddy;
    }

    public function deleteBuddy(Buddy $buddy): void
    {
        $buddy->delete();
    }

    public function getAllSquads(?int $userId = null): Collection
    {
        $query = CarpoolSquad::with([
            'creator',
            'members' => fn ($q) => $q->where('status', '!=', 'removed')->orderByRaw("CASE WHEN role = 'leader' THEN 0 ELSE 1 END"),
            'schedules' => fn ($q) => $q->where('is_active', true)->orderBy('departure_time'),
        ])->orderByDesc('created_at');

        if ($userId !== null) {
            $query->where(function ($q) use ($userId) {
                $q->where('creator_id', $userId)
                    ->orWhereHas('members', function ($mq) use ($userId) {
                        $mq->where('user_id', $userId)->where('status', '!=', 'removed');
                    });
            });
        }

        return $query->get();
    }

    public function createSquad(array $data): CarpoolSquad
    {
        $creatorId = (int) $data['creator_id'];
        $creator = User::findOrFail($creatorId);

        $squad = CarpoolSquad::create([
            'creator_id' => $creatorId,
            'name' => $data['name'],
            'neighborhood' => $data['neighborhood'] ?? $creator->home_area,
            'pickup_area' => $data['pickup_area'],
            'destination' => $data['destination'],
            'description' => $data['description'] ?? null,
        ]);

        SquadMember::create([
            'squad_id' => $squad->id,
            'user_id' => $creatorId,
            'member_name' => $creator->name,
            'member_phone' => $creator->phone,
            'role' => 'leader',
            'status' => 'accepted',
            'invited_at' => now(),
        ]);

        return $squad->load(['members', 'schedules']);
    }

    public function deleteSquad(CarpoolSquad $squad): void
    {
        $squad->delete();
    }

    public function inviteMember(CarpoolSquad $squad, array $data): SquadMember
    {
        $memberName = $data['member_name'] ?? null;
        $memberPhone = $data['member_phone'] ?? null;
        $linkedUserId = !empty($data['user_id']) ? (int) $data['user_id'] : null;

        if (!empty($data['buddy_id'])) {
            $buddy = Buddy::findOrFail($data['buddy_id']);
            $memberName = $buddy->name;
            $memberPhone = $buddy->phone;
            $linkedUserId = $buddy->buddy_user_id;

            $alreadyActive = SquadMember::where('squad_id', $squad->id)
                ->where(function ($q) use ($buddy, $linkedUserId) {
                    $q->where('buddy_id', $buddy->id);
                    if ($linkedUserId) {
                        $q->orWhere('user_id', $linkedUserId);
                    }
                })
                ->where('status', '!=', 'removed')
                ->exists();

            if ($alreadyActive) {
                throw new InvalidArgumentException('This buddy is already invited or in the squad.');
            }
        } elseif ($linkedUserId) {
            $user = User::findOrFail($linkedUserId);
            $memberName = $memberName ?: $user->name;
            $memberPhone = $memberPhone ?: $user->phone;

            $alreadyActive = SquadMember::where('squad_id', $squad->id)
                ->where('user_id', $user->id)
                ->where('status', '!=', 'removed')
                ->exists();

            if ($alreadyActive) {
                throw new InvalidArgumentException('This student is already invited or in the squad.');
            }
        }

        $member = SquadMember::create([
            'squad_id' => $squad->id,
            'buddy_id' => $data['buddy_id'] ?? null,
            'user_id' => $linkedUserId,
            'member_name' => $memberName ?: 'Invited Peer',
            'member_phone' => $memberPhone,
            'role' => $data['role'] ?? 'member',
            'status' => 'invited',
            'invited_at' => now(),
        ]);

        if ($linkedUserId) {
            SystemNotification::notify(
                $linkedUserId,
                'Carpool Squad Invitation',
                "You were invited to join the private carpool squad \"{$squad->name}\" ({$squad->pickup_area} → {$squad->destination}).",
                'info',
                'general'
            );
        }

        return $member;
    }

    public function acceptInvite(CarpoolSquad $squad, SquadMember $member): SquadMember
    {
        if ($member->squad_id !== $squad->id) {
            throw new InvalidArgumentException('Member does not belong to this squad.');
        }

        $member->update(['status' => 'accepted']);

        return $member->fresh();
    }

    public function removeMember(CarpoolSquad $squad, SquadMember $member): void
    {
        if ($member->squad_id !== $squad->id) {
            throw new InvalidArgumentException('Member does not belong to this squad.');
        }

        $member->update(['status' => 'removed']);
    }

    public function shareSchedule(CarpoolSquad $squad, array $data): CommuteSchedule
    {
        $schedule = CommuteSchedule::create([
            'squad_id' => $squad->id,
            'user_id' => $data['user_id'],
            'day_of_week' => $data['day_of_week'],
            'departure_time' => $data['departure_time'],
            'return_time' => $data['return_time'] ?? null,
            'pickup_point' => $data['pickup_point'],
            'destination' => $data['destination'],
            'notes' => $data['notes'] ?? null,
            'is_active' => true,
        ]);

        $squad->members()
            ->where('status', 'accepted')
            ->whereNotNull('user_id')
            ->where('user_id', '!=', $data['user_id'])
            ->pluck('user_id')
            ->unique()
            ->each(function ($memberUserId) use ($squad, $schedule) {
                SystemNotification::notify(
                    (int) $memberUserId,
                    'New Squad Commute Schedule',
                    "A {$schedule->day_of_week} schedule ({$schedule->departure_time}) was shared in \"{$squad->name}\".",
                    'info',
                    'general'
                );
            });

        return $schedule;
    }

    public function deleteSchedule(CarpoolSquad $squad, CommuteSchedule $schedule): void
    {
        if ($schedule->squad_id !== $squad->id) {
            throw new InvalidArgumentException('Schedule does not belong to this squad.');
        }

        $schedule->delete();
    }

    /**
     * Returns registered user IDs of trusted buddies and accepted co-members in shared carpool squads.
     * Used to prioritize ride requests and highlight familiar peers.
     */
    public function getTrustedPeerUserIds(User $user): array
    {
        $buddyUserIds = Buddy::where('user_id', $user->id)
            ->where('is_trusted', true)
            ->whereNotNull('buddy_user_id')
            ->pluck('buddy_user_id')
            ->all();

        $squadIds = SquadMember::where('user_id', $user->id)
            ->where('status', 'accepted')
            ->pluck('squad_id')
            ->merge(CarpoolSquad::where('creator_id', $user->id)->pluck('id'))
            ->unique()
            ->all();

        $squadPeerIds = [];
        if (!empty($squadIds)) {
            $squadPeerIds = SquadMember::whereIn('squad_id', $squadIds)
                ->where('status', 'accepted')
                ->whereNotNull('user_id')
                ->where('user_id', '!=', $user->id)
                ->pluck('user_id')
                ->all();
        }

        return array_values(array_unique(array_map('intval', array_merge($buddyUserIds, $squadPeerIds))));
    }
}
