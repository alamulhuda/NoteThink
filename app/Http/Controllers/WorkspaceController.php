<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function select(Request $request, $id)
    {
        $request->user()->update(['active_workspace_id' => $id]);
        return back();
    }
}
