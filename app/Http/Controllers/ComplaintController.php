<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\User;
use App\Notifications\ComplaintSubmitted;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        abort_unless(in_array($request->user()?->role, ['user', 'provider'], true), 403);

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:5000'],
        ]);
        $user = $request->user();
        $complaint = $user->complaints()->create([
            ...$validated,
            'reporter_role' => $user->role,
            'status' => Complaint::STATUS_OPEN,
        ]);

        User::query()
            ->where('role', 'admin')
            ->where('notifications_enabled', true)
            ->get()
            ->each(fn (User $admin) => $admin->notify(new ComplaintSubmitted($complaint, $user)));

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Your report was submitted to AgriHub Support.'], 201);
        }

        return redirect()
            ->route('profile.edit', ['section' => 'support'])
            ->with('status', 'Your report was submitted to AgriHub Support.');
    }
}
