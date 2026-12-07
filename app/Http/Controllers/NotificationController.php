<?php

namespace App\Http\Controllers;

use App\Notifications\TerraAlert;
use Illuminate\Http\Request;

/** In-app notification centre and per-user channel preferences (brief §12). */
class NotificationController extends Controller
{
    public const CATEGORIES = [
        'rent' => ['Rent & invoices', ['rent_due', 'rent_overdue', 'invoice']],
        'payment' => ['Payments', ['payment']],
        'lease' => ['Leases & inspections', ['lease', 'inspection']],
        'maintenance' => ['Maintenance', ['maintenance']],
        'application' => ['Applications', ['application', 'vacancy']],
        'document' => ['Documents', ['document']],
        'message' => ['Messages & calls', ['message', 'announcement', 'call']],
        'subscription' => ['Subscription & accounts', ['subscription', 'registration', 'account']],
        'property' => ['Properties & assignments', ['property', 'assignment', 'provider']],
        'hr' => ['HR & commissions', ['hr', 'payroll', 'commission']],
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        $filter = $request->query('filter', 'all');
        $category = $request->query('category');

        $notifications = $user->notifications()
            ->when($filter === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->when(isset(self::CATEGORIES[$category]), function ($q) use ($category) {
                $q->where(function ($inner) use ($category) {
                    foreach (self::CATEGORIES[$category][1] as $cat) {
                        $inner->orWhere('data', 'like', '%"category":"' . $cat . '"%');
                    }
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('notifications.index', [
            'notifications' => $notifications,
            'filter' => $filter,
            'category' => $category,
            'unreadCount' => $user->unreadNotifications()->count(),
            'categories' => self::CATEGORIES,
            'smsAvailable' => (bool) config('services.sms.enabled'),
        ]);
    }

    /** Mark one notification read and follow its link. */
    public function open(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        // Only follow links that point back into this application.
        if ($url && str_starts_with($url, url('/'))) {
            return redirect()->to($url);
        }

        return redirect()->route('notifications.index');
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function destroy(Request $request, string $id)
    {
        $request->user()->notifications()->whereKey($id)->delete();

        return back();
    }

    /**
     * Live feed for the header bell: the unread count, plus any notifications
     * created after `since` so the page can pop them up as toasts.
     */
    public function feed(Request $request)
    {
        $user = $request->user();
        $since = null;
        try {
            $since = $request->filled('since') ? \Illuminate\Support\Carbon::parse($request->query('since')) : null;
        } catch (\Throwable) {
            $since = null;
        }

        $fresh = $since
            ? $user->unreadNotifications()->where('created_at', '>', $since)->latest()->limit(5)->get()
            : collect();

        // Alerts are stored in English; show them in the reader's language.
        $translator = new \App\Support\Translation\Translator(app()->getLocale());

        return response()->json([
            'now' => now()->toIso8601String(),
            'unread' => $user->unreadNotifications()->count(),
            'items' => $fresh->reverse()->values()->map(fn ($n) => [
                'id' => $n->id,
                'title' => $translator->text($n->data['title'] ?? 'Notification'),
                'message' => $translator->text($n->data['message'] ?? ''),
                'icon' => self::iconFor((array) $n->data),
                'tone' => $n->data['tone'] ?? 'info',
                'url' => route('notifications.open', $n->id),
                'time' => $n->created_at?->diffForHumans(),
            ]),
        ])->header('Cache-Control', 'no-store');
    }

    public function updatePreferences(Request $request)
    {
        $request->user()->update([
            'notify_email' => $request->boolean('notify_email'),
            'notify_sms' => $request->boolean('notify_sms'),
        ]);

        return back()->with('success', 'Notification preferences saved.');
    }

    public static function iconFor(array $data): string
    {
        return $data['icon'] ?? TerraAlert::iconFor($data['category'] ?? '');
    }
}
