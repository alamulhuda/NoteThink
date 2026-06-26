<script setup lang="ts">
import type { Note } from '../../../types/note'

defineProps<{
  filteredNotes: Note[]
  activeNoteId: string
  isSortedAlphabetically: boolean
  showOptionsMenu: boolean
}>()

const emit = defineEmits<{
  (e: 'select-note', id: string): void
  (e: 'add-note'): void
  (e: 'delete-note', id: string): void
  (e: 'archive-note', id: string): void
  (e: 'toggle-sort'): void
  (e: 'toggle-more-options'): void
  (e: 'sort-by-date'): void
  (e: 'sort-by-name'): void
}>()
</script>

<template>
  <div class="notes-sidebar">
    <div class="notes-sidebar-header">
      <button class="filter-badge" @click="emit('toggle-sort')" title="Toggle sorting order">
        <svg class="filter-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
        </svg>
        <span class="filter-divider">|</span>
        <span class="filter-text">Filter</span>
      </button>
      
      <div class="sidebar-actions">
        <button class="action-btn" @click="emit('add-note')" title="New Note">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
            <path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
          </svg>
        </button>
        <button class="action-btn" @click="emit('toggle-more-options')" title="More Options">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="1"></circle>
            <circle cx="19" cy="12" r="1"></circle>
            <circle cx="5" cy="12" r="1"></circle>
          </svg>
        </button>

        <!-- Floating Options Menu Dropdown -->
        <div v-if="showOptionsMenu" class="options-dropdown-menu">
          <button @click="emit('sort-by-date')" class="dropdown-item" :class="{ 'is-active': !isSortedAlphabetically }">
            Sort by Date (Default)
          </button>
          <button @click="emit('sort-by-name')" class="dropdown-item" :class="{ 'is-active': isSortedAlphabetically }">
            Sort by Title (A-Z)
          </button>
        </div>
      </div>
    </div>
    
    <div class="notes-list-container">
      <div 
        v-for="note in filteredNotes" 
        :key="note.id" 
        class="note-list-item"
        :class="{ 'is-selected': note.id === activeNoteId }"
        @click="emit('select-note', note.id)"
      >
        <div class="note-list-title-row">
          <span class="note-list-title">{{ note.title || 'Untitled Note' }}</span>
          <button class="note-delete-action" @click.stop="emit('archive-note', note.id)" aria-label="Archive note" title="Archive note">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect width="20" height="8" x="2" y="3" rx="2"/><path d="M4 11v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-9"/><path d="M10 16h4"/>
            </svg>
          </button>
        </div>
        <span class="note-list-time">Updated {{ note.updatedAt }}</span>
      </div>
    </div>
  </div>
</template>

<style scoped>
.notes-sidebar {
  width: 280px;
  border-right: 1px solid var(--border-sidebar);
  display: flex;
  flex-direction: column;
  background-color: var(--bg-sidebar);
  flex-shrink: 0;
  height: 100%;
}

@media (max-width: 900px) {
  .notes-sidebar {
    width: 200px;
  }
}

@media (max-width: 680px) {
  .notes-sidebar {
    display: none; /* simple responsive hide */
  }
}

.notes-sidebar-header {
  height: 60px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 16px;
  border-bottom: 1px solid var(--border-color);
  position: relative;
}

/* Local variables for theme-aware light blue colors */
.notes-sidebar-header, .notes-sidebar {
  --btn-blue-bg: rgba(59, 130, 246, 0.08);
  --btn-blue-text: #2563eb;
  --btn-blue-hover: rgba(59, 130, 246, 0.15);
}

[data-theme="dark"] .notes-sidebar-header,
[data-theme="dark"] .notes-sidebar {
  --btn-blue-bg: rgba(59, 130, 246, 0.18);
  --btn-blue-text: #60a5fa;
  --btn-blue-hover: rgba(59, 130, 246, 0.28);
}

.filter-badge {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 12px;
  border-radius: 8px;
  background-color: var(--btn-blue-bg);
  color: var(--btn-blue-text);
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color var(--transition-fast), transform 0.1s ease;
}

.filter-badge:hover {
  background-color: var(--btn-blue-hover);
}

.filter-badge:active {
  transform: scale(0.96);
}

.filter-icon {
  width: 14px;
  height: 14px;
}

.filter-divider {
  opacity: 0.3;
  font-weight: 300;
}

.filter-text {
  letter-spacing: 0.01em;
}

.sidebar-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  position: relative;
}

.action-btn {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: var(--btn-blue-bg);
  color: var(--btn-blue-text);
  cursor: pointer;
  transition: background-color var(--transition-fast), transform 0.1s ease;
}

.action-btn:hover {
  background-color: var(--btn-blue-hover);
}

.action-btn:active {
  transform: scale(0.95);
}

.action-btn svg {
  width: 15px;
  height: 15px;
}

/* Floating Options Menu Dropdown */
.options-dropdown-menu {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  background-color: var(--bg-sidebar);
  border: 1px solid var(--border-sidebar);
  border-radius: 8px;
  box-shadow: var(--shadow-lg);
  padding: 6px;
  display: flex;
  flex-direction: column;
  gap: 4px;
  z-index: 50;
  min-width: 170px;
}

.dropdown-item {
  padding: 8px 12px;
  border-radius: 6px;
  font-size: 12.5px;
  font-weight: 500;
  color: var(--text-secondary);
  text-align: left;
  cursor: pointer;
  transition: background-color var(--transition-fast), color var(--transition-fast);
}

.dropdown-item:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.dropdown-item.is-active {
  background-color: var(--btn-blue-bg);
  color: var(--btn-blue-text);
  font-weight: 600;
}

.notes-list-container {
  flex: 1;
  overflow-y: auto;
  padding: 0; /* Full width as in picture */
  display: flex;
  flex-direction: column;
}

.note-list-item {
  padding: 16px 20px;
  border-bottom: 1px solid var(--border-color);
  cursor: pointer;
  transition: background-color var(--transition-fast);
  display: flex;
  flex-direction: column;
  gap: 6px;
  background-color: transparent;
}

.note-list-item:hover {
  background-color: var(--bg-hover);
}

.note-list-item.is-selected {
  background-color: var(--bg-workspace-btn);
}

.note-list-title-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.note-list-title {
  font-size: 14px;
  font-weight: 700; /* Bold black text as requested */
  color: var(--text-primary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  flex: 1;
}

.note-delete-action {
  opacity: 0;
  width: 20px;
  height: 20px;
  border-radius: 4px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text-muted);
  cursor: pointer;
  transition: opacity var(--transition-fast);
}

.note-list-item:hover .note-delete-action {
  opacity: 1;
}

.note-delete-action:hover {
  background-color: var(--bg-workspace-hover);
  color: var(--accent-color);
}

.note-delete-action svg {
  width: 12px;
  height: 12px;
}

.note-list-time {
  font-size: 12px;
  color: var(--text-muted);
  font-weight: 500;
}
</style>
