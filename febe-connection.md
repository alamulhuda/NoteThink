Read memory [](file:///home/galih/.config/Code/User/workspaceStorage/75b350645ff1555e757bc3ff1a6ef86f/GitHub.copilot-chat/memory-tool/memories/repo/project_notes.md)

Let me gather all the necessary context from the codebase to write a comprehensive document. 

Read [](file:///home/galih/projects/notethink/app/Http/Controllers/NoteController.php)

Read [](file:///home/galih/projects/notethink/routes/web.php)

Read [](file:///home/galih/projects/notethink/resources/js/app.js)

Read [](file:///home/galih/projects/notethink/app/Http/Controllers/TaskController.php)

Read [](file:///home/galih/projects/notethink/app/Http/Controllers/TaskGroupController.php)

Read [](file:///home/galih/projects/notethink/app/Http/Controllers/WorkspaceController.php)

Read [](file:///home/galih/projects/notethink/app/Http/Controllers/ProjectController.php)

Read [](file:///home/galih/projects/notethink/resources/js/Pages/Notes/Index.vue#1-1), lines 1 to 50

Read [](file:///home/galih/projects/notethink/resources/js/Pages/Dashboard.vue)

Read [](file:///home/galih/projects/notethink/resources/js/Pages/Projects/Show.vue#1-1), lines 1 to 50

Read [](file:///home/galih/projects/notethink/resources/js/Layouts/AppLayout.vue#1-1), lines 1 to 50

I'll create a markdown document explaining the connection between the frontend and backend in this Laravel + Vue + Inertia project.

```markdown
# Frontend-Backend Connection Documentation

## Overview

This project uses **Laravel 11** with **Inertia.js** and **Vue 3** to create a full-stack application. The frontend and backend are tightly integrated through Inertia's data flow and Vue's reactive components.

## Architecture Overview

```
Frontend (Vue 3 + Inertia)
├── resources/js/
│   ├── app.js (Inertia setup)
│   ├── Pages/ (Vue page components)
│   │   ├── Auth/
│   │   ├── Dashboard.vue
│   │   └── Notes/Index.vue
│   ├── Components/ (Reusable UI components)
│   │   ├── features/
│   │   │   ├── notes/NotesScreen.vue
│   │   │   └── dashboard/DashboardScreen.vue
│   │   └── ui/ (UI primitives)
│   │       ├── Sidebar.vue
│   │       └── Header.vue
│   └── Layouts/ (Page layouts)
│       └── AppLayout.vue
│
Backend (Laravel)
├── app/Http/Controllers/
│   ├── NoteController.php
│   ├── ProjectController.php
│   ├── TaskController.php
│   └── WorkspaceController.php
├── app/Models/
│   ├── Note.php
│   └── User.php
└── web.php
```

## Data Flow Connection

### 1. Backend → Frontend (Data Provision)

**Backend Routes (`routes/web.php`):**
```php
// Notes routes
Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');
Route::put('/notes/{note}', [NoteController::class, 'update'])->name('notes.update');
```

**Controller Logic (`NoteController.php`):**
```php
public function index()
{
    $notes = \App\Models\Note::where('user_id', Auth::id())->latest()->get();
    
    return Inertia::render('Notes/Index', [
        'notes' => $notes,
        'activeNoteId' => $notes->first()?->id,
    ]);
}
```

**Frontend Page Component (`Notes/Index.vue`):**
```vue
<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import NotesScreen from '@/Components/features/notes/NotesScreen.vue'
import type { Note } from '@/types/note'

const props = defineProps<{
  notes: Note[]
  activeNoteId?: string
}>()
</script>
```

**Connection:** The backend controller fetches notes from the database and passes them to Inertia, which renders the `Notes/Index` page with the notes as props.

### 2. Frontend → Backend (Actions)

**Frontend Component (`NotesScreen.vue`):**
```vue
<template>
  <div class="screen-view flex gap-6 h-full">
    <div class="w-80 flex-shrink-0 flex flex-col">
      <button
        class="px-3 py-1.5 bg-blue-600 text-white text-sm rounded-lg hover:bg-blue-600"
        @click="emit('add-note')"
      >
        + New Note
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
const emit = defineEmits<{
  (e: 'add-note'): void
}>()
</script>
```

**Parent Page (`Notes/Index.vue`):**
```vue
const handleCreateNote = () => {
  router.post('/notes', {
    title: 'Untitled Note',
    content: ''
  })
}
```

**Connection:** When the user clicks "New Note", the frontend emits an event that triggers `router.post('/notes', ...)`, making an HTTP request to the backend's `store()` method.

### 3. Real-time Updates (Bidirectional Sync)

**Note Editing with Debounce (`Notes/Index.vue`):**
```vue
let saveTimeout: any = null
const handleSaveNote = (noteId: string, updates: { title?: string, content?: string }) => {
  const note = props.notes.find(n => n.id === noteId)
  if (!note) return

  // Update local model first
  if (updates.title !== undefined) note.title = updates.title
  if (updates.content !== undefined) note.content = updates.content

  if (saveTimeout) clearTimeout(saveTimeout)
  saveTimeout = setTimeout(() => {
    router.put(`/notes/${noteId}`, {
      title: note.title,
      content: note.content
    }, {
      preserveState: true,
      preserveScroll: true
    })
  }, 750)
}
```

**Backend Update (`NoteController.php`):**
```php
public function update($id)
{
    $note = Note::findOrFail($id);
    $note->update($request->only(['title', 'content']));
    
    return back();
}
```

**Connection:** The frontend debounces API calls (750ms delay) to avoid excessive requests while providing immediate UI feedback. The backend updates the database and returns a response.

## Component Import Chain

### Core Imports

**Main App Setup (`resources/js/app.js`):**
```javascript
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

createInertiaApp({
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
});
```

**Layout Component (`Layouts/AppLayout.vue`):**
```vue
<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { usePage, router } from '@inertiajs/vue3'
import Sidebar from '@/Components/ui/Sidebar.vue'
import Header from '@/Components/ui/Header.vue'
import ArchiveSheet from '@/Components/ui/ArchiveSheet.vue'

const page = usePage()

// Read shared props from Laravel controller
const workspaces = computed(() => (page.props.workspaces || []) as any[])
const activeWorkspaceId = computed(() => (page.props.activeWorkspaceId || 'ws-1') as string)
const projects = computed(() => (page.props.projects || []) as any[])
</script>
```

**Page Component (`Dashboard.vue`):**
```vue
<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import DashboardScreen from '@/Components/features/dashboard/DashboardScreen.vue'
import type { Note } from '@/types/note'
import type { ProjectItem } from '@/types/sidebar'

defineProps<{
  notes: Note[]
  projects: ProjectItem[]
}>()
</script>

<template>
  <AppLayout>
    <template #default>
      <DashboardScreen :notes="notes" :projects="projects" />
    </template>
  </AppLayout>
</template>
```

## API Endpoints and Frontend Mappings

| Frontend Action | HTTP Method | Backend Route | Purpose |
|----------------|-------------|---------------|---------|
| Click "New Note" | POST | `/notes` | Create new note |
| Edit note title | PUT | `/notes/{id}` | Update note title |
| Delete note | DELETE | `/notes/{id}` | Delete note |
| Archive note | PATCH | `/notes/{id}/archive` | Archive note |
| Navigate to dashboard | GET | `/dashboard` | Show dashboard |
| Select workspace | POST | `/workspaces/{id}/select` | Update active workspace |

## State Management Flow

1. **Initial Load:**
   - Browser requests `/notes`
   - Laravel controller fetches notes from database
   - Inertia renders `Notes/Index.vue` with notes as props
   - Vue component receives notes and displays them

2. **User Interaction:**
   - User clicks "New Note" → Frontend emits `add-note` event
   - Parent component calls `router.post('/notes', ...)`
   - Backend creates new note and redirects back
   - Page reloads with updated notes list

3. **Real-time Editing:**
   - User types in note title → Frontend updates local note object immediately
   - Debounced timer triggers `router.put('/notes/{id}', ...)`
   - Backend updates database
   - Page preserves scroll position and state

## Key Technologies Connecting Frontend and Backend

1. **Inertia.js:** Bridges frontend and backend by rendering Vue components on the server and sending data as props
2. **Laravel Routes:** Define API endpoints that frontend components call
3. **Vue Router:** Manages client-side navigation between pages
4. **Laravel Controller Actions:** Handle business logic and data persistence
5. **Database Models:** Represent data entities that both frontend and backend interact with

## Development Workflow

1. **Backend Development:** Create controllers, models, and routes
2. **Frontend Development:** Create Vue components that consume the API
3. **Testing:** Test frontend components with mocked backend responses
4. **Integration:** Test full end-to-end flows with real backend API

This architecture allows for a seamless user experience where the frontend feels responsive and native while the backend provides robust data management and business logic.
```

This documentation explains the complete connection between the frontend and backend, showing how data flows in both directions and how the components interact with each other.