<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\TaskGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ProjectController extends Controller
{
    public function show($id)
    {
        $project = Project::where('user_id', Auth::id())->findOrFail($id);
        $taskGroups = TaskGroup::where('project_id', $project->id)
            ->orderBy('position')
            ->with(['tasks' => function ($q) {
                $q->where('is_archived', false)->orderBy('position');
            }])
            ->get();

        return Inertia::render('Projects/Show', [
            'project' => [
                'id' => (string) $project->id,
                'name' => $project->name,
            ],
            'taskGroups' => $taskGroups->map(fn ($g) => [
                'id' => (string) $g->id,
                'name' => $g->name,
                'tasks' => $g->tasks->map(fn ($t) => [
                    'id' => (string) $t->id,
                    'title' => $t->title,
                    'completed' => $t->completed,
                    'dueDate' => $t->due_date?->toISOString() ?? '',
                    'priority' => $t->priority ? ucfirst($t->priority) : '',
                    'content' => $t->content ?? '',
                ]),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        Project::create([
            'user_id' => Auth::id(),
            'workspace_id' => $request->input('workspace_id'),
            'name' => $request->input('name', 'New Project'),
        ]);

        return back();
    }

    public function update(Request $request, $id)
    {
        $project = Project::where('user_id', Auth::id())->findOrFail($id);
        $project->update($request->only(['name']));

        return back();
    }

    public function destroy($id)
    {
        $project = Project::where('user_id', Auth::id())->findOrFail($id);
        $project->delete();

        return back();
    }
}
