<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\ComplaintResponse;
use App\Notifications\AdminResponseReceived;
use App\Notifications\ComplaintStatusUpdated;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminComplaintController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:160'],
            'status' => ['nullable', Rule::in(['all', ...Complaint::STATUSES])],
            'sort' => ['nullable', Rule::in(['newest', 'oldest'])],
        ]);
        $complaintsQuery = Complaint::query()
            ->with(['user:id,name,email', 'responses']);

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $complaintsQuery->where(function ($query) use ($search): void {
                $query->where('subject', 'like', '%'.$search.'%')
                    ->orWhere('message', 'like', '%'.$search.'%')
                    ->orWhereHas('user', function ($userQuery) use ($search): void {
                        $userQuery->where('name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%');
                    });
            });
        }

        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            $complaintsQuery->where('status', $filters['status']);
        }

        if (($filters['sort'] ?? 'newest') === 'oldest') {
            $complaintsQuery->oldest()->oldest('id');
        } else {
            $complaintsQuery->latest()->latest('id');
        }

        return view('admin.complaints.index', [
            'complaints' => $complaintsQuery->paginate(15)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function updateStatus(Request $request, Complaint $complaint): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'status' => ['required', Rule::in(Complaint::STATUSES)],
        ]);
        $previousStatus = $complaint->status;
        $complaint->update(['status' => $validated['status']]);

        if ($previousStatus !== $validated['status']) {
            $reporter = $complaint->user;
            if ($reporter->notifications_enabled) {
                $reporter->notify(new ComplaintStatusUpdated(
                    $complaint->id,
                    $complaint->subject,
                    $validated['status'],
                ));
            }
        }

        return back()->with('status', 'Complaint status updated.');
    }

    public function updateResponse(Request $request, Complaint $complaint): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'admin_response' => ['required', 'string', 'max:5000'],
        ]);

        $newResponse = DB::transaction(function () use ($request, $complaint, $validated): ComplaintResponse {
            $lockedComplaint = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);

            if (! $lockedComplaint->responses()->exists() && filled($lockedComplaint->admin_response)) {
                $lockedComplaint->responses()->create([
                    'admin_id' => null,
                    'sender_role' => ComplaintResponse::SENDER_ADMIN,
                    'body' => $lockedComplaint->admin_response,
                ]);
            }

            $newResponse = $lockedComplaint->responses()->create([
                'admin_id' => $request->user()->id,
                'sender_role' => ComplaintResponse::SENDER_ADMIN,
                'body' => $validated['admin_response'],
            ]);
            $lockedComplaint->update([
                'admin_response' => $validated['admin_response'],
                'responded_at' => now(),
            ]);

            return $newResponse;
        });

        $reporter = $complaint->user;
        if ($reporter->notifications_enabled) {
            $reporter->notify(new AdminResponseReceived(
                $complaint->id,
                $complaint->subject,
                $newResponse->body,
            ));
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Response sent to reporter.',
                'response' => [
                    'body' => $newResponse->body,
                    'created_at' => $newResponse->created_at->toIso8601String(),
                    'created_at_label' => $newResponse->created_at->format('M j, Y g:i A'),
                ],
            ]);
        }

        return back()->with('status', 'Response sent to reporter.');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }
}
