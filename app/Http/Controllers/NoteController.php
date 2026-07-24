<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class NoteController extends Controller
{
    public function index()
    {
        $notes = Note::where('user_id', Auth::id())
            ->where('is_archived', false)
            ->latest()
            ->get();

        return Inertia::render('Notes/Index', [
            'notes' => $notes->map(fn ($n) => [
                'id' => (string) $n->id,
                'title' => $n->title,
                'content' => $n->content ?? '',
                'updatedAt' => $n->updated_at->toISOString(),
                'isArchived' => $n->is_archived,
            ]),
            'activeNoteId' => $notes->first()?->id ? (string) $notes->first()->id : null,
        ]);
    }

    public function store(Request $request)
    {
        $note = Note::create([
            'user_id' => Auth::id(),
            'title' => $request->input('title') ?: 'Untitled Note',
            'content' => $request->input('content', ''),
        ]);

        return redirect()->route('notes.index');
    }

    public function update(Request $request, $id)
    {
        $note = Note::where('user_id', Auth::id())->findOrFail($id);
        $note->update($request->only(['title', 'content']));

        return back();
    }

    public function destroy($id)
    {
        $note = Note::where('user_id', Auth::id())->findOrFail($id);
        $note->delete();

        return back();
    }

    public function archive($id)
    {
        $note = Note::where('user_id', Auth::id())->findOrFail($id);
        $note->update(['is_archived' => true]);

        return back();
    }

    public function restore($id)
    {
        $note = Note::where('user_id', Auth::id())->findOrFail($id);
        $note->update(['is_archived' => false]);

        return back();
    }
}
