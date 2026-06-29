<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\TaskGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskGroupController extends Controller
{
    public function store(Request $request, $projectId)
    {
        $project = Project::where('user_id', Auth::id())->findOrFail($projectId);

        $maxPosition = TaskGroup::where('project_id', $project->id)->max('position') ?? 0;

        TaskGroup::create([
            'project_id' => $project->id,
            'name' => $request->input('name', 'New Segment'),
            'position' => $maxPosition + 1,
        ]);

        $referer = $request->header('referer');
        if ($referer && str_contains($referer, '/projects/')) {
            return redirect()->to('/projects/' . $project->id);
        }

        return back();
    }

    public function update(Request $request, $id)
    {
        $group = TaskGroup::findOrFail($id);
        $group->update($request->only(['name']));

        return back();
    }

    public function destroy($id)
    {
        $group = TaskGroup::findOrFail($id);
        $group->delete();

        return back();
    }
}
