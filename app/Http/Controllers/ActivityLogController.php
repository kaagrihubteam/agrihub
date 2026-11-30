<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:160'],
            'role' => ['nullable', Rule::in(['all', 'user', 'provider', 'admin'])],
        ]);
        $logsQuery = ActivityLog::query()->latest('created_at')->latest('id');

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $logsQuery->where(function ($query) use ($search): void {
                $query->where('user_name', 'like', '%'.$search.'%')
                    ->orWhere('action', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        if (! empty($filters['role']) && $filters['role'] !== 'all') {
            $logsQuery->where('role', $filters['role']);
        }

        return view('admin.activity-logs.index', [
            'logs' => $logsQuery->paginate(25)->withQueryString(),
            'filters' => $filters,
        ]);
    }
}
