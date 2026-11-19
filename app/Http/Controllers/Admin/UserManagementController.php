<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\ContactInquiry;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(array_column(UserRole::cases(), 'value'))],
            'status' => ['nullable', Rule::in(['active', 'suspended'])],
        ]);

        $users = User::query()
            ->when($filters['q'] ?? null, fn ($query, string $term) => $query->where(function ($query) use ($term) {
                $query->where('name', 'like', '%'.$term.'%')
                    ->orWhere('email', 'like', '%'.$term.'%');
            }))
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('is_suspended', $status === 'suspended'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'filters'));
    }

    public function show(User $user): View
    {
        $websites = $user->websites()
            ->with('category')
            ->latest()
            ->paginate(10, ['*'], 'websites_page')
            ->withQueryString();

        $orders = Order::query()
            ->where(function ($query) use ($user) {
                $query->where('advertiser_id', $user->id)
                    ->orWhere('publisher_id', $user->id);
            })
            ->with(['website', 'advertiser:id,name,email', 'publisher:id,name,email'])
            ->withCount('messages')
            ->latest()
            ->paginate(10, ['*'], 'orders_page')
            ->withQueryString();

        $articles = BlogPost::query()
            ->where(function ($query) use ($user) {
                $query->where('author_id', $user->id)
                    ->orWhere('assigned_writer_id', $user->id);
            })
            ->with('category')
            ->latest()
            ->limit(10)
            ->get();

        $recentMessages = OrderMessage::query()
            ->where(function ($query) use ($user) {
                $query->where('sender_id', $user->id)->orWhere('recipient_id', $user->id);
            })
            ->with(['sender:id,name', 'recipient:id,name', 'order.website:id,domain'])
            ->latest()
            ->limit(10)
            ->get();

        $auditHistory = DB::table('admin_audit_logs')
            ->leftJoin('users as actors', 'actors.id', '=', 'admin_audit_logs.actor_id')
            ->where('admin_audit_logs.target_user_id', $user->id)
            ->orderByDesc('admin_audit_logs.created_at')
            ->limit(20)
            ->get([
                'admin_audit_logs.action',
                'admin_audit_logs.reason',
                'admin_audit_logs.created_at',
                'actors.name as actor_name',
            ]);

        $websiteCounts = [
            'total' => $user->websites()->count(),
            'live' => $user->websites()->approved()->count(),
            'pending' => $user->websites()->where('status', 'pending')->count(),
            'rejected' => $user->websites()->where('status', 'rejected')->count(),
            'paused' => $user->websites()->where('status', 'approved')->where('is_active', false)->count(),
        ];

        $orderCounts = [
            'total' => Order::query()->where(function ($query) use ($user) {
                $query->where('advertiser_id', $user->id)->orWhere('publisher_id', $user->id);
            })->count(),
            'paid' => Order::query()->where(function ($query) use ($user) {
                $query->where('advertiser_id', $user->id)->orWhere('publisher_id', $user->id);
            })->where('status', 'paid')->count(),
            'completed' => Order::query()->where(function ($query) use ($user) {
                $query->where('advertiser_id', $user->id)->orWhere('publisher_id', $user->id);
            })->where('status', 'completed')->count(),
        ];

        return view('admin.users.show', [
            'user' => $user->load(['advertiserProfile', 'publisherProfile']),
            'websites' => $websites,
            'websiteCounts' => $websiteCounts,
            'orders' => $orders,
            'orderCounts' => $orderCounts,
            'favoritesCount' => $user->favoriteWebsites()->count(),
            'sentMessagesCount' => $user->sentOrderMessages()->count(),
            'receivedMessagesCount' => $user->receivedOrderMessages()->count(),
            'unreadMessagesCount' => $user->receivedOrderMessages()->whereNull('read_at')->count(),
            'recentMessages' => $recentMessages,
            'supportRequests' => ContactInquiry::query()->where('user_id', $user->id)->latest()->limit(10)->get(),
            'articles' => $articles,
            'auditHistory' => $auditHistory,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in([UserRole::Advertiser->value, UserRole::Publisher->value])],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($request, $validated) {
            $user = User::create([
                'name' => trim($validated['name']),
                'email' => $validated['email'],
                'role' => UserRole::from($validated['role']),
                'password' => $validated['password'],
            ]);

            DB::table('admin_audit_logs')->insert([
                'actor_id' => $request->user()->id,
                'target_user_id' => $user->id,
                'action' => 'add_user',
                'reason' => 'Account created by administrator.',
                'old_values' => json_encode([], JSON_THROW_ON_ERROR),
                'new_values' => json_encode([
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role->value,
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            return $user;
        });

        event(new Registered($user));

        return redirect()->route('admin.users.index')
            ->with('status', 'Account created. A verification email has been sent.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['change_role', 'suspend', 'reactivate'])],
            'role' => ['required_if:action,change_role', 'nullable', Rule::in([UserRole::Advertiser->value, UserRole::Publisher->value])],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $user, $validated) {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($lockedUser->is($request->user())) {
                throw ValidationException::withMessages([
                    'action' => 'You cannot change your own account access from this screen.',
                ]);
            }

            if ($lockedUser->role->isSuperAdmin()) {
                throw ValidationException::withMessages([
                    'action' => 'Administrator accounts cannot be changed here. Use the controlled administrator access process.',
                ]);
            }

            $before = [
                'role' => $lockedUser->role->value,
                'is_suspended' => $lockedUser->is_suspended,
            ];

            match ($validated['action']) {
                'change_role' => $lockedUser->role = UserRole::from($validated['role']),
                'suspend' => $lockedUser->is_suspended = true,
                'reactivate' => $lockedUser->is_suspended = false,
            };

            $lockedUser->save();

            DB::table('admin_audit_logs')->insert([
                'actor_id' => $request->user()->id,
                'target_user_id' => $lockedUser->id,
                'action' => $validated['action'],
                'reason' => $validated['reason'],
                'old_values' => json_encode($before, JSON_THROW_ON_ERROR),
                'new_values' => json_encode([
                    'role' => $lockedUser->role->value,
                    'is_suspended' => $lockedUser->is_suspended,
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('admin.users.index')
            ->with('status', 'Account access updated and recorded in the audit log.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $user, $validated) {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($lockedUser->is($request->user())) {
                throw ValidationException::withMessages([
                    'reason' => 'You cannot delete your own account.',
                ]);
            }

            if ($lockedUser->role->isSuperAdmin()) {
                throw ValidationException::withMessages([
                    'reason' => 'Administrator accounts cannot be deleted here.',
                ]);
            }

            if (! in_array($lockedUser->role, [UserRole::Advertiser, UserRole::Publisher], true)) {
                throw ValidationException::withMessages([
                    'reason' => 'Content team accounts must be managed from the content team screen.',
                ]);
            }

            $before = [
                'name' => $lockedUser->name,
                'email' => $lockedUser->email,
                'role' => $lockedUser->role->value,
            ];

            DB::table('admin_audit_logs')->insert([
                'actor_id' => $request->user()->id,
                'target_user_id' => $lockedUser->id,
                'action' => 'delete_user',
                'reason' => $validated['reason'],
                'old_values' => json_encode($before, JSON_THROW_ON_ERROR),
                'new_values' => json_encode(['deleted' => true], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            $lockedUser->delete();
        });

        return redirect()->route('admin.users.index')
            ->with('status', 'Account deleted and recorded in the audit log.');
    }
}
