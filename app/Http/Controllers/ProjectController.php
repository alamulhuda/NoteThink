<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ProjectController extends Controller
{
    public function show($id)
    {
        return Inertia::render('Projects/Show', [
            'project' => ['id' => $id, 'name' => 'Project'],
            'taskGroups' => [],
        ]);
    }

    public function store()
    {
        return back();
    }

    public function update($id)
    {
        return back();
    }

    public function destroy($id)
    {
        return back();
    }
}
