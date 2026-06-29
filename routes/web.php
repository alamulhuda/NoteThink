<?php

use App\Http\Controllers\NoteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskGroupController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        $user = request()->user();
        $notes = $user->notes()->where('is_archived', false)->latest()->take(10)->get();
        $projects = $user->projects()->get();

        return Inertia::render('Dashboard', [
            'notes' => $notes->map(fn ($n) => [
                'id' => (string) $n->id,
                'title' => $n->title,
                'content' => $n->content ?? '',
                'updatedAt' => $n->updated_at->toISOString(),
            ]),
            'projects' => $projects->map(fn ($p) => [
                'id' => (string) $p->id,
                'name' => $p->name,
            ]),
        ]);
    })->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Workspaces
    Route::post('/workspaces/{workspace}/select', [WorkspaceController::class, 'select'])->name('workspaces.select');

    // Notes
    Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
    Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');
    Route::put('/notes/{note}', [NoteController::class, 'update'])->name('notes.update');
    Route::delete('/notes/{note}', [NoteController::class, 'destroy'])->name('notes.destroy');
    Route::patch('/notes/{note}/archive', [NoteController::class, 'archive'])->name('notes.archive');
    Route::patch('/notes/{note}/restore', [NoteController::class, 'restore'])->name('notes.restore');

    // Projects
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

    // Task Groups (Segments)
    Route::post('/projects/{project}/groups', [TaskGroupController::class, 'store'])->name('groups.store');
    Route::put('/groups/{group}', [TaskGroupController::class, 'update'])->name('groups.update');
    Route::delete('/groups/{group}', [TaskGroupController::class, 'destroy'])->name('groups.destroy');

    // Tasks
    Route::post('/groups/{group}/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
    Route::patch('/tasks/{task}/move', [TaskController::class, 'move'])->name('tasks.move');
    Route::patch('/tasks/{task}/archive', [TaskController::class, 'archive'])->name('tasks.archive');
    Route::patch('/tasks/{task}/restore', [TaskController::class, 'restore'])->name('tasks.restore');
});

require __DIR__.'/auth.php';
