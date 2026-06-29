<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function select(Request $request, $id)
    {
        $workspace = Workspace::where('user_id', $request->user()->id)->findOrFail($id);
        $request->user()->update(['active_workspace_id' => $workspace->id]);

        return back();
    }
}
