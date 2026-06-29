<?php

namespace App\Http\Middleware;

use App\Models\Task;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        $shared = [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
            ],
        ];

        if ($user) {
            $shared['workspaces'] = $user->workspaces()->get();
            $shared['activeWorkspaceId'] = $user->active_workspace_id;
            $shared['projects'] = $user->projects()->get();
            $shared['archivedNotes'] = $user->archivedNotes()->get();
            $shared['archivedTasks'] = Task::whereHas('taskGroup.project', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })->where('is_archived', true)->get();
        }

        return $shared;
    }
}
