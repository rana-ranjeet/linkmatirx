<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Notifications\OrderMessageNotification;
use App\Notifications\OrderArticleStatusNotification;
use App\Notifications\OrderPaymentNotification;
use App\Notifications\FinancialActionNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderMessageController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $orders = $user->role === UserRole::Publisher
            ? $user->publishedOrders()
            : $user->orders();

        $orders = $orders
            ->with(['website', 'advertiser', 'publisher'])
            ->withCount(['messages as unread_messages_count' => fn ($query) => $query
                ->where('recipient_id', $user->id)
                ->whereNull('read_at')])
            ->latest('updated_at')
            ->paginate(15);

        return view('orders.index', [
            'orders' => $orders,
            'isPublisher' => $user->role === UserRole::Publisher,
            'unreadTotal' => $user->receivedOrderMessages()->whereNull('read_at')->count(),
            'notifications' => $user->notifications()
                ->whereIn('type', [OrderMessageNotification::class, OrderArticleStatusNotification::class, OrderPaymentNotification::class, FinancialActionNotification::class])
                ->latest()
                ->limit(8)
                ->get(),
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorizeParticipant($request, $order);
        $this->markMessagesRead($request, $order);

        return view('orders.show', [
            'order' => $order->load([
                'website',
                'advertiser',
                'publisher.customQrCode' => fn ($query) => $query->visibleToBuyers(),
            ]),
            'isPublisher' => $request->user()->role === UserRole::Publisher,
            'emailMessagesEnabled' => $request->user()->email_order_messages,
            'manualPaymentSubmission' => $order->manualPaymentSubmissions()->latest('id')->first(),
            'unreadTotal' => $request->user()->receivedOrderMessages()->whereNull('read_at')->count(),
        ]);
    }

    public function messages(Request $request, Order $order): JsonResponse
    {
        $this->authorizeParticipant($request, $order);
        $this->markMessagesRead($request, $order);

        $before = $request->integer('before');
        $query = $order->messages()
            ->with('sender:id,name,role')
            ->when($before > 0, fn ($query) => $query->where('id', '<', $before))
            ->latest('id');
        $page = $query->limit(100)->get();
        $oldestId = $page->min('id');
        $messages = $page->sortBy('id')
            ->values()
            ->map(fn (OrderMessage $message) => $this->serializeMessage($message, $request));

        return response()->json([
            'messages' => $messages,
            'unread_count' => $request->user()->receivedOrderMessages()->whereNull('read_at')->count(),
            'can_send' => ! $this->isClosed($order),
            'has_more' => $oldestId !== null && $order->messages()->where('id', '<', $oldestId)->exists(),
        ]);
    }

    public function store(Request $request, Order $order): JsonResponse
    {
        $this->authorizeParticipant($request, $order);
        abort_if($this->isClosed($order), 409, 'Messaging is closed for this order.');

        $validated = $request->validate([
            'body' => ['nullable', 'required_without:attachment', 'string', 'max:5000'],
            'attachment' => [
                'nullable',
                'required_without:body',
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx',
            ],
        ]);

        $user = $request->user();
        $recipientId = $user->id === $order->advertiser_id
            ? $order->publisher_id
            : $order->advertiser_id;
        $attachment = $request->file('attachment');
        $attachmentPath = null;

        if ($attachment) {
            $extension = strtolower($attachment->extension());
            $attachmentPath = $attachment->storeAs(
                'order-messages/'.$order->id,
                Str::uuid().'.'.$extension,
                'local',
            );
            abort_if($attachmentPath === false, 500, 'The attachment could not be stored.');
        }

        $message = $order->messages()->create([
            'sender_id' => $user->id,
            'recipient_id' => $recipientId,
            'body' => $validated['body'] ?? null,
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachment
                ? Str::limit($attachment->getClientOriginalName(), 255, '')
                : null,
            'attachment_mime' => $attachment?->getMimeType(),
            'attachment_size' => $attachment?->getSize(),
        ]);
        $order->touch();

        $message->load(['sender:id,name,role', 'order.website']);
        $message->recipient->notify(new OrderMessageNotification($message));

        return response()->json([
            'message' => $this->serializeMessage($message, $request),
        ], 201);
    }

    public function download(Request $request, Order $order, OrderMessage $message)
    {
        $this->authorizeParticipant($request, $order);
        abort_unless($message->order_id === $order->id && $message->attachment_path, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($message->attachment_path), 404);

        if ($request->boolean('inline') && str_starts_with((string) $message->attachment_mime, 'image/')) {
            return $disk->response(
                $message->attachment_path,
                $message->attachment_name,
                ['Content-Type' => $message->attachment_mime],
                'inline',
            );
        }

        return $disk->download($message->attachment_path, $message->attachment_name);
    }

    public function openNotification(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->findOrFail($notification);
        abort_unless(in_array($item->type, [OrderMessageNotification::class, OrderArticleStatusNotification::class, OrderPaymentNotification::class, FinancialActionNotification::class], true), 404);
        $order = Order::findOrFail($item->data['order_id'] ?? 0);
        $this->authorizeParticipant($request, $order);
        $item->markAsRead();

        return redirect()->route(
            $request->user()->role === UserRole::Publisher ? 'publisher.orders.show' : 'advertiser.orders.show',
            $order,
        );
    }

    private function authorizeParticipant(Request $request, Order $order): void
    {
        $user = $request->user();
        abort_unless(
            ($user->role === UserRole::Advertiser && $order->advertiser_id === $user->id)
                || ($user->role === UserRole::Publisher && $order->publisher_id === $user->id),
            404,
        );
    }

    private function markMessagesRead(Request $request, Order $order): void
    {
        $order->messages()
            ->where('recipient_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $request->user()->unreadNotifications()
            ->where('data->order_id', $order->id)
            ->update(['read_at' => now()]);
    }

    private function isClosed(Order $order): bool
    {
        return in_array($order->status, ['completed', 'canceled', 'cancelled', 'refunded'], true);
    }

    private function serializeMessage(OrderMessage $message, Request $request): array
    {
        $message->loadMissing('sender:id,name,role');

        return [
            'id' => $message->id,
            'sender_id' => $message->sender_id,
            'sender_name' => $message->sender->name,
            'sender_role' => $message->sender->role->value,
            'is_buyer' => $message->sender->role === UserRole::Advertiser,
            'sender_initials' => str($message->sender->name)->explode(' ')->take(2)->map(fn ($part) => str($part)->substr(0, 1))->implode(''),
            'is_mine' => $message->sender_id === $request->user()->id,
            'body' => $message->body,
            'sent_at' => $message->created_at->toIso8601String(),
            'sent_label' => $message->created_at->format('M j, Y g:i A'),
            'read_at' => $message->read_at?->toIso8601String(),
            'attachment_name' => $message->attachment_name,
            'attachment_mime' => $message->attachment_mime,
            'attachment_url' => $message->attachment_path
                ? route('orders.messages.download', ['order' => $message->order_id, 'message' => $message])
                : null,
        ];
    }
}
