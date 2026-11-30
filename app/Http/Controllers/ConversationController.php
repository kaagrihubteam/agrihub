<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\ComplaintResponse;
use App\Models\Conversation;
use App\Models\Equipment;
use App\Models\TransportationBooking;
use App\Models\TransportationService;
use App\Models\User;
use App\Notifications\MessageReceived;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConversationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['user', 'provider', 'admin'], true), 403);

        $conversationsQuery = Conversation::query();

        if ($user->role !== 'admin') {
            $hiddenColumn = $user->role === 'provider' ? 'hidden_for_provider_at' : 'hidden_for_customer_at';
            $conversationsQuery
                ->where($user->role === 'provider' ? 'provider_id' : 'customer_id', $user->id)
                ->whereNull($hiddenColumn);
        }

        $search = $user->role === 'admin' ? '' : trim($request->validate([
            'search' => ['nullable', 'string', 'max:120'],
        ])['search'] ?? '');

        if ($search !== '') {
            $keyword = '%'.$search.'%';
            $contactRelation = $user->role === 'provider' ? 'customer' : 'provider';
            $contactRole = $user->role === 'provider' ? 'Farmer' : 'Provider';
            $hiddenThroughColumn = $user->role === 'provider'
                ? 'hidden_for_provider_through_message_id'
                : 'hidden_for_customer_through_message_id';

            $conversationsQuery->where(function ($query) use ($keyword, $search, $contactRelation, $contactRole, $hiddenThroughColumn) {
                $query->whereHas($contactRelation, fn ($contact) => $contact->where('name', 'like', $keyword))
                    ->orWhereHas('messages', function ($messages) use ($keyword, $hiddenThroughColumn) {
                        $messages->where('body', 'like', $keyword)
                            ->where(function ($visible) use ($hiddenThroughColumn) {
                                $visible->whereNull('conversations.'.$hiddenThroughColumn)
                                    ->orWhereColumn('messages.id', '>', 'conversations.'.$hiddenThroughColumn);
                            });
                    });

                if (stripos($contactRole, $search) !== false) {
                    $query->orWhereHas($contactRelation);
                }
            });
        }

        $conversations = $conversationsQuery
            ->with(['customer', 'provider', 'equipment', 'messages' => fn ($query) => $query->latest()->limit(1)])
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString();
        $supportReports = $user->role === 'admin'
            ? collect()
            : $user->complaints()
                ->whereNotNull('admin_response')
                ->whereNull('support_messages_hidden_at')
                ->with(['responses.admin:id,name,profile_photo_path'])
                ->latest('responded_at')
                ->get();
        if ($search !== '') {
            $supportReports = $supportReports->filter(function ($report) use ($search) {
                return stripos('AgriHub Admin Support', $search) !== false
                    || mb_stripos($report->admin_response ?? '', $search) !== false
                    || $report->responses->contains(
                        fn ($response) => mb_stripos($response->body ?? '', $search) !== false
                    );
            })->values();
        }

        $conversationCount = $conversations->total() + $supportReports->count();

        return view('messages.index', [
            'conversations' => $conversations,
            'supportReports' => $supportReports,
            'conversationCount' => $conversationCount,
            'search' => $search,
            'isAdmin' => $user->role === 'admin',
        ]);
    }

    public function showSupport(Request $request, Complaint $complaint): View
    {
        $user = $request->user();
        abort_unless(
            $user->role === 'admin' || ($user->role === $complaint->reporter_role && $user->id === $complaint->user_id),
            404,
        );
        abort_if($user->role !== 'admin' && $complaint->admin_response === null, 404);

        return view('messages.support-show', [
            'complaint' => $complaint->load([
                'user:id,name,profile_photo_path',
                'responses.admin:id,name,profile_photo_path',
            ]),
            'isAdmin' => $user->role === 'admin',
        ]);
    }

    public function storeSupportReply(Request $request, Complaint $complaint): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === $complaint->reporter_role && $user->id === $complaint->user_id, 404);
        abort_if($complaint->admin_response === null, 404);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($user, $complaint, $validated): void {
            $lockedComplaint = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
            abort_unless($user->role === $lockedComplaint->reporter_role && $user->id === $lockedComplaint->user_id, 404);
            abort_if($lockedComplaint->admin_response === null, 404);

            if (! $lockedComplaint->responses()->exists() && filled($lockedComplaint->admin_response)) {
                $lockedComplaint->responses()->create([
                    'admin_id' => null,
                    'sender_role' => ComplaintResponse::SENDER_ADMIN,
                    'body' => $lockedComplaint->admin_response,
                ]);
            }

            $lockedComplaint->responses()->create([
                'admin_id' => null,
                'sender_role' => ComplaintResponse::SENDER_REPORTER,
                'body' => $validated['body'],
            ]);
            $lockedComplaint->update(['responded_at' => now()]);
        });

        return redirect()->route('messages.support.show', $complaint)->with('status', 'Message sent.');
    }

    public function startDirect(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['user', 'provider'], true), 403);

        if ($user->role === 'provider') {
            $validated = $request->validate([
                'customer_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'user')],
                'body' => ['required', 'string', 'max:2000'],
            ]);
            $customerId = $validated['customer_id'];
            $providerId = $user->id;
        } else {
            $validated = $request->validate([
                'provider_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'provider')],
                'body' => ['required', 'string', 'max:2000'],
            ]);
            $customerId = $user->id;
            $providerId = $validated['provider_id'];
        }

        $conversation = $this->conversationForParticipants($customerId, $providerId);
        $this->storeMessage($conversation, $user, $validated['body']);

        return redirect()->route('messages.show', $conversation)->with('status', 'Message sent.');
    }

    public function start(Request $request, Equipment $equipment): RedirectResponse
    {
        abort_unless($request->user()->role === 'user', 403);
        $validated = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $conversation = $this->conversationForParticipants($request->user()->id, $equipment->provider_id);
        $this->storeMessage($conversation, $request->user(), $validated['body']);

        return redirect()->route('messages.show', $conversation)->with('status', 'Message sent.');
    }

    public function open(Request $request, Equipment $equipment): RedirectResponse
    {
        abort_unless($request->user()->role === 'user', 403);

        $conversation = $this->conversationForParticipants($request->user()->id, $equipment->provider_id);

        return redirect()->route('messages.show', $conversation);
    }

    public function openTransportation(Request $request, TransportationService $transportationService): RedirectResponse
    {
        abort_unless($request->user()->role === 'user', 403);

        $conversation = $this->conversationForParticipants($request->user()->id, $transportationService->provider_id);

        return redirect()->route('messages.show', $conversation);
    }

    public function startFromBooking(Request $request, Booking $booking): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->role === 'provider', 403);
        abort_unless($booking->equipment()->where('provider_id', $request->user()->id)->exists(), 404);
        $validated = $request->validate([
            'body' => [$request->expectsJson() ? 'required' : 'nullable', 'string', 'max:2000'],
        ]);

        $conversation = $this->conversationForParticipants($booking->user_id, $request->user()->id);

        if (filled($validated['body'] ?? null)) {
            $this->storeMessage($conversation, $request->user(), $validated['body']);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Message sent.']);
        }

        return redirect()->route('messages.show', $conversation);
    }

    public function openFromTransportation(Request $request, TransportationBooking $transportationBooking): RedirectResponse
    {
        abort_unless($request->user()->role === 'provider', 403);
        abort_unless(
            $transportationBooking->transportationService()->where('provider_id', $request->user()->id)->exists(),
            404,
        );

        $conversation = $this->conversationForParticipants($transportationBooking->user_id, $request->user()->id);

        return redirect()->route('messages.show', $conversation);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $isAdmin = $request->user()->role === 'admin';
        $hiddenThroughMessageId = null;

        if (! $isAdmin) {
            $this->authorizeParticipant($request, $conversation);
            $hiddenThroughColumn = $request->user()->role === 'provider'
                ? 'hidden_for_provider_through_message_id'
                : 'hidden_for_customer_through_message_id';
            $hiddenThroughMessageId = $conversation->{$hiddenThroughColumn};

            $unreadMessages = $conversation->messages()
                ->where('sender_id', '!=', $request->user()->id)
                ->whereNull('read_at');

            if ($hiddenThroughMessageId !== null) {
                $unreadMessages->where('id', '>', $hiddenThroughMessageId);
            }

            $unreadMessages->update(['read_at' => now()]);
        }

        $messages = $conversation->messages()->with('sender');

        if ($hiddenThroughMessageId !== null) {
            $messages->where('id', '>', $hiddenThroughMessageId);
        }

        $conversation->setRelation('messages', $messages->get());

        return view('messages.show', [
            'isAdmin' => $isAdmin,
            'conversation' => $conversation->load(['customer', 'provider', 'equipment']),
        ]);
    }

    public function store(Request $request, Conversation $conversation): RedirectResponse
    {
        abort_unless($request->user()->role !== 'admin', 403);
        $this->authorizeParticipant($request, $conversation);
        $validated = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $this->storeMessage($conversation, $request->user(), $validated['body']);

        return back()->with('status', 'Message sent.');
    }

    public function destroy(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['user', 'provider'], true), 403);
        $this->authorizeParticipant($request, $conversation);

        $hiddenColumn = $user->role === 'provider' ? 'hidden_for_provider_at' : 'hidden_for_customer_at';
        $hiddenThroughColumn = $user->role === 'provider'
            ? 'hidden_for_provider_through_message_id'
            : 'hidden_for_customer_through_message_id';
        $latestMessageId = $conversation->messages()->max('id');

        // Hiding a thread must not make it appear newly active for the other participant.
        DB::table($conversation->getTable())
            ->where('id', $conversation->id)
            ->update([
                $hiddenColumn => now(),
                $hiddenThroughColumn => $latestMessageId,
            ]);

        return redirect()->route('messages.index')->with('status', 'Conversation removed from your message list.');
    }

    public function destroySupport(Request $request, Complaint $complaint): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === $complaint->reporter_role && $user->id === $complaint->user_id, 404);
        abort_if($complaint->admin_response === null, 404);

        $complaint->update(['support_messages_hidden_at' => now()]);

        return redirect()->route('messages.index')->with('status', 'Conversation removed from your message list.');
    }

    private function authorizeParticipant(Request $request, Conversation $conversation): void
    {
        abort_unless(in_array($request->user()->id, [$conversation->customer_id, $conversation->provider_id], true), 404);
    }

    private function restoreConversationForParticipants(Conversation $conversation): void
    {
        DB::table($conversation->getTable())
            ->where('id', $conversation->id)
            ->update([
                'hidden_for_customer_at' => null,
                'hidden_for_provider_at' => null,
            ]);
    }

    private function storeMessage(Conversation $conversation, User $sender, string $body): void
    {
        $conversation->messages()->create([
            'sender_id' => $sender->id,
            'body' => $body,
        ]);
        $conversation->touch();
        $this->restoreConversationForParticipants($conversation);

        $recipient = $sender->id === $conversation->customer_id
            ? $conversation->provider
            : $conversation->customer;

        if ($recipient?->notifications_enabled) {
            $recipient->notify(new MessageReceived($conversation->id, $sender, $body));
        }
    }

    private function conversationForParticipants(int $customerId, int $providerId): Conversation
    {
        $conversation = Conversation::firstOrCreate([
            'customer_id' => $customerId,
            'provider_id' => $providerId,
        ]);

        if ($conversation->equipment_id !== null) {
            $conversation->update(['equipment_id' => null]);
        }

        return $conversation;
    }
}
