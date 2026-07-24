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
