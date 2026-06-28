<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class NoteController extends Controller
{
    public function index()
    {
        return Inertia::render('Notes/Index', [
            'notes' => [],
            'activeNoteId' => null,
        ]);
    }

    public function store()
    {
        return redirect()->route('notes.index');
    }

    public function update($id)
    {
        return back();
    }

    public function destroy($id)
    {
        return back();
    }

    public function archive($id)
    {
        return back();
    }

    public function restore($id)
    {
        return back();
    }
}
