<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RecordActivityLog
{
    public function handle(Request $request, Closure $next): Response
    {
        $actor = $request->user();
        $method = $request->method();
        $route = $request->route();
        $action = $route?->getName() ?? $request->path();
        $isAuthenticationAction = in_array($action, ['login.submit', 'register.submit'], true);

        if (
            ! in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            || (! $actor instanceof User && ! $isAuthenticationAction)
        ) {
            return $next($request);
        }

        $parameters = $route?->parameters() ?? [];
        $subject = collect($parameters)->first(
            static fn (mixed $parameter): bool => $parameter instanceof Model,
        );
        $userName = $actor instanceof User ? $actor->name : null;
        $userRole = $actor instanceof User ? ($actor->role ?? 'user') : null;
        $userId = $actor instanceof User ? $actor->getKey() : null;
        $previousErrors = $request->session()->get('errors');
        $response = $next($request);
        $actor ??= $request->user();
        $currentErrors = $request->session()->get('errors');
        $hasNewErrors = $currentErrors !== null && $currentErrors !== $previousErrors;

        if (
            ($response->isSuccessful() || $response->isRedirection())
            && ! $hasNewErrors
            && $actor instanceof User
        ) {
            $verb = match ($method) {
                'POST' => 'Created',
                'PUT', 'PATCH' => 'Updated',
                'DELETE' => 'Deleted',
            };
            $subjectType = $subject instanceof Model ? class_basename($subject) : null;
            $subjectId = $subject instanceof Model ? $subject->getKey() : null;

            ActivityLog::query()->create([
                'user_id' => $userId ?? $actor->getKey(),
                'user_name' => $userName ?? $actor->name,
                'role' => $userRole ?? ($actor->role ?? 'user'),
                'action' => $action,
                'description' => match ($action) {
                    'logout' => 'Signed out',
                    'login.submit' => 'Signed in',
                    'register.submit' => 'Created account',
                    default => $verb.' '.Str::headline(str_replace('.', ' ', $action)),
                },
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
            ]);
        }

        return $response;
    }
}
