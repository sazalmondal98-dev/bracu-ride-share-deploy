<?php

/**
 * Controller: NotificationController (Module 2 Feature 5)
 *
 * Handles the Notification Center, disappearing notification dismissal,
 * departure reminder checks, and mark-as-read actions.
 */

namespace App\Http\Controllers;

use App\Models\SystemNotification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $this->notificationService->dispatchDepartureRemindersForUser($user);

        $category = $request->query('category');
        $showExpired = $request->boolean('show_expired');

        $query = $user->systemNotifications()->with('ride.originPoint', 'ride.destinationPoint');

        if (!$showExpired) {
            $query->active();
        }

        if ($category && array_key_exists($category, SystemNotification::CATEGORIES)) {
            $query->where('category', $category);
        }

        $notifications = $query->get();
        $unreadCount = $user->systemNotifications()->active()->where('is_read', false)->count();
        $categories = SystemNotification::CATEGORIES;

        return view('notifications.index', compact(
            'notifications',
            'unreadCount',
            'categories',
            'category',
            'showExpired'
        ));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()
            ->systemNotifications()
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'dismissed_at' => now(),
            ]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function markRead(Request $request, SystemNotification $notification): RedirectResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403);
        }

        $notification->update([
            'is_read' => true,
            'dismissed_at' => $notification->dismissed_at ?? now(),
        ]);

        return back();
    }

    public function dismiss(Request $request, SystemNotification $notification): JsonResponse|RedirectResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403);
        }

        $notification->update([
            'dismissed_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'dismissed', 'id' => $notification->id]);
        }

        return back();
    }

    public function checkReminders(Request $request): RedirectResponse
    {
        $count = $this->notificationService->dispatchDepartureRemindersForUser($request->user());

        $message = $count > 0
            ? "{$count} departure reminder(s) generated for your upcoming rides within 24 hours."
            : 'All upcoming departure reminders are already up to date.';

        return back()->with('success', $message);
    }

    public function poll(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->notificationService->dispatchDepartureRemindersForUser($user);

        $toasts = $user->systemNotifications()
            ->pendingToasts()
            ->take(5)
            ->get()
            ->map(fn (SystemNotification $n) => [
                'id' => $n->id,
                'title' => $n->title,
                'message' => $n->message,
                'type' => $n->type,
                'category' => $n->category_label,
                'auto_dismiss_seconds' => $n->auto_dismiss_seconds,
                'created_human' => $n->created_at->diffForHumans(),
                'dismiss_url' => route('notifications.dismiss', $n),
            ]);

        return response()->json([
            'unread_count' => $user->systemNotifications()->active()->where('is_read', false)->count(),
            'toasts' => $toasts,
        ]);
    }
}
