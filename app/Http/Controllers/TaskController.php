<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskGroup;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function store(Request $request, $groupId)
    {
        $group = TaskGroup::findOrFail($groupId);

        $maxPosition = Task::where('task_group_id', $group->id)->max('position') ?? 0;

        Task::create([
            'task_group_id' => $group->id,
            'title' => $request->input('title', 'New Task'),
            'position' => $maxPosition + 1,
        ]);

        $referer = $request->header('referer');
        if ($referer && preg_match('#/projects/(\d+)#', $referer, $m)) {
            return redirect()->to('/projects/' . $m[1]);
        }

        return back();
    }

    public function update(Request $request, $id)
    {
        $task = Task::findOrFail($id);

        $data = $request->only(['title', 'content', 'completed', 'due_date', 'priority']);
        if (isset($data['priority'])) {
            $data['priority'] = strtolower($data['priority']);
        }

        $task->update($data);

        return back();
    }

    public function destroy($id)
    {
        $task = Task::findOrFail($id);
        $task->delete();

        return back();
    }

    public function move(Request $request, $id)
    {
        $task = Task::findOrFail($id);
        $targetGroupId = $request->input('target_group_id');
        $position = $request->input('position');

        $task->update([
            'task_group_id' => $targetGroupId,
            'position' => $position ?? 0,
        ]);

        return back();
    }

    public function archive($id)
    {
        $task = Task::findOrFail($id);
        $task->update(['is_archived' => true]);

        return back();
    }

    public function restore($id)
    {
        $task = Task::findOrFail($id);
        $task->update(['is_archived' => false]);

        return back();
    }
}
