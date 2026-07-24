# Notethink

Full-stack note-taking & task management app.

## Screenshots

![Dashboard](screenshots/dashboard%20notethink.png)
![Dashboard Wireframe](screenshots/Tangkapan%20Layar%202026-07-24%20pukul%2023.25.43.png)
![Task List Wireframe](screenshots/Tangkapan%20Layar%202026-07-24%20pukul%2023.25.59.png)
![Task Editor Wireframe](screenshots/Tangkapan%20Layar%202026-07-24%20pukul%2023.26.19.png)
![Kanban Wireframe](screenshots/Tangkapan%20Layar%202026-07-24%20pukul%2023.26.35.png)
![Timeline Wireframe](screenshots/Tangkapan%20Layar%202026-07-24%20pukul%2023.26.54.png)
![Calendar Wireframe](screenshots/Tangkapan%20Layar%202026-07-24%20pukul%2023.26.54.png)

## Database

[ERD Breakdown](ERD.md)

## Architecture

### Overview

Monolith SPA — Laravel backend + Vue 3 frontend via Inertia.js. No API layer, server-rendered pages via Inertia.

```
Browser ──HTTP/Inertia──> Laravel ──Vue SPA──> DOM
                              │
                              ├── SQLite
                              └── Session/Auth
```

### 1. Backend (Laravel 13)

```
HTTP Request
  │
  ├── Middleware (auth, guest, verified, HandleInertiaRequests)
  │
  ├── Routes (web.php, auth.php)
  │
  ├── Controllers
  │   ├── Auth/*  ── authentication (Breeze scaffold)
  │   ├── WorkspaceController
  │   ├── ProjectController
  │   ├── TaskGroupController
  │   ├── TaskController
  │   ├── NoteController
  │   └── ProfileController
  │
  ├── Models
  │   ├── User ── hasMany Workspace, Note, Project
  │   ├── Workspace ── hasMany Project, belongsTo User
  │   ├── Project ── hasMany TaskGroup, belongsTo Workspace/User
  │   ├── TaskGroup ── hasMany Task, belongsTo Project
  │   ├── Task ── belongsTo TaskGroup
  │   └── Note ── belongsTo User (UUID PK)
  │
  └── Inertia Response ──> Vue Component + Props
```

**Pattern:** Controller → Model → Inertia render. No repository/service layer.

**Auth:** Laravel Sanctum (cookie-based sessions), Breeze scaffold.

**DB:** SQLite, 10 migrations, 6 domain tables + 4 framework tables.

### 2. Frontend (Vue 3 + Inertia.js)

```
resources/js/
  ├── app.js            ── createApp, use plugin, mount
  ├── bootstrap.js      ── axios config
  │
  ├── Pages/            ── Inertia page components (one per route)
  │   ├── Dashboard.vue
  │   ├── Notes/Index.vue
  │   ├── Projects/Show.vue
  │   ├── Profile/Edit.vue
  │   └── Auth/*.vue
  │
  ├── Layouts/          ── Shared layouts
  │   ├── AppLayout.vue       ── Main app shell (sidebar + header)
  │   ├── AuthenticatedLayout.vue
  │   └── GuestLayout.vue
  │
  ├── Components/       ── Reusable & feature components
  │   ├── ui/           ── Header, Sidebar, ArchiveSheet, etc.
  │   ├── features/
  │   │   ├── dashboard/DashboardScreen.vue
  │   │   ├── notes/NotesEditor.vue, NotesScreen.vue, NotesSidebar.vue
  │   │   └── tasks/ProjectScreen.vue, TaskBoardView.vue, TaskListView.vue
  │   └── (shared UI: Button, Modal, Dropdown, Input, etc.)
  │
  ├── composables/      ── useTaskActions.ts
  └── types/            ── note.ts, sidebar.ts, task.ts
```

**State:** No Pinia/Vuex — Inertia page props + local state.

**Editor:** TipTap (rich text) with custom extensions.

**Layout:** Sidebar (workspaces/notes/projects) + Header + main content area.

### 3. Data Flow

```
User Action (click, type)
  │
  ├── Inertia visit/Form ──> Laravel Controller
  │                              │
  │                         Mutate DB
  │                              │
  │                         Inertia::render() / redirect()
  │                              │
  └──<── Vue re-render with new props ──<──┘
```

### 4. Key Routes

| Group | URI | Auth |
|---|---|---|
| Dashboard | `/dashboard` | Required |
| Notes | `/notes` | Required |
| Projects | `/projects/{project}` | Required |
| Profile | `/profile` | Required |
| Auth | `/login`, `/register`, etc. | Guest |

## Tech Stack

- **Backend:** Laravel 13, PHP 8.3, SQLite, Sanctum
- **Frontend:** Vue 3, TypeScript, Inertia.js, Tailwind CSS 3, Vite
- **Editor:** TipTap (rich text, collaboration, images, links)
- **Testing:** PHPUnit, Vitest, Playwright

## Features

- Multi-workspace organization
- Rich text notes with auto-save & archive
- Kanban-style project task management
- Task priorities, due dates, drag-to-reorder
- Dashboard with recent notes & projects
- Auth (login, register, password reset, email verification)

## Setup

```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan migrate
npm run dev
```

## Testing

```bash
# PHP
php artisan test

# JS
npm run test
```
