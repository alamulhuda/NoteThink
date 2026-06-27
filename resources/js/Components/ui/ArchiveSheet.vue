<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import type { Note } from '../../types/note'

interface ArchivedTask {
  id: string
  title: string
  completed: boolean
  dueDate: string
  priority: string
  content?: string
  projectId: string
  projectTitle: string
  groupId: string
  groupName: string
}

const props = defineProps<{
  isOpen: boolean
  archivedNotes: Note[]
  archivedTasks: ArchivedTask[]
}>()

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'restore-note', id: string): void
  (e: 'delete-note-permanent', id: string): void
  (e: 'restore-task', taskId: string): void
  (e: 'delete-task-permanent', taskId: string): void
}>()

// Filters: 'all' | 'task' | 'note'
const activeFilter = ref<'all' | 'task' | 'note'>('all')

// Search query for archived items
const searchQuery = ref('')

const filteredNotes = computed(() => {
  const query = searchQuery.value.toLowerCase().trim()
  if (!query) return props.archivedNotes
  return props.archivedNotes.filter(note => 
    note.title.toLowerCase().includes(query) || 
    note.content.toLowerCase().includes(query)
  )
})

const filteredTasks = computed(() => {
  const query = searchQuery.value.toLowerCase().trim()
  if (!query) return props.archivedTasks
  return props.archivedTasks.filter(task => 
    task.title.toLowerCase().includes(query) || 
    (task.projectTitle && task.projectTitle.toLowerCase().includes(query)) ||
    (task.groupName && task.groupName.toLowerCase().includes(query))
  )
})

const displayedItems = computed(() => {
  const list: Array<({ type: 'note' } & Note) | ({ type: 'task' } & ArchivedTask)> = []
  if (activeFilter.value === 'all' || activeFilter.value === 'note') {
    list.push(...filteredNotes.value.map(n => ({ ...n, type: 'note' as const })))
  }
  if (activeFilter.value === 'all' || activeFilter.value === 'task') {
    list.push(...filteredTasks.value.map(t => ({ ...t, type: 'task' as const })))
  }
  return list
})

const activeDropdownId = ref<string | null>(null)

const toggleDropdown = (id: string, event: Event) => {
  event.stopPropagation()
  activeDropdownId.value = activeDropdownId.value === id ? null : id
}

const closeDropdowns = () => {
  activeDropdownId.value = null
}

onMounted(() => {
  document.addEventListener('click', closeDropdowns)
})

onUnmounted(() => {
  document.removeEventListener('click', closeDropdowns)
})
</script>

<template>
  <div class="archive-sheet-wrapper" :class="{ 'is-open': isOpen }">
    <!-- Backdrop overlay -->
    <div class="archive-sheet-backdrop" @click="emit('close')"></div>

    <!-- Slide-off sheet container -->
    <aside class="archive-sheet">
      <!-- Header -->
      <div class="archive-header">
        <div class="archive-header-title">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="icon-md archive-main-icon"><rect width="20" height="8" x="2" y="3" rx="2"/><path d="M4 11v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-9"/><path d="M10 16h4"/></svg>
          <h2>Archived Items</h2>
        </div>
        <button class="close-btn" @click="emit('close')" aria-label="Close archive">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="icon-md"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>

      <!-- Search bar & Filter Pills -->
      <div class="archive-search-container">
        <div class="search-input-wrapper">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-sm search-icon"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input 
            v-model="searchQuery" 
            type="text" 
            placeholder="Search archived items..." 
            class="archive-search-input"
          />
          <button v-if="searchQuery" class="clear-search-btn" @click="searchQuery = ''">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-xs"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
          </button>
        </div>

        <div class="archive-pills-container">
          <button 
            class="archive-pill" 
            :class="{ active: activeFilter === 'all' }" 
            @click="activeFilter = 'all'"
          >
            <span>All</span>
            <span class="pill-count">{{ archivedNotes.length + archivedTasks.length }}</span>
          </button>
          <button 
            class="archive-pill" 
            :class="{ active: activeFilter === 'note' }" 
            @click="activeFilter = 'note'"
          >
            <span>Notes</span>
            <span class="pill-count">{{ archivedNotes.length }}</span>
          </button>
          <button 
            class="archive-pill" 
            :class="{ active: activeFilter === 'task' }" 
            @click="activeFilter = 'task'"
          >
            <span>Tasks</span>
            <span class="pill-count">{{ archivedTasks.length }}</span>
          </button>
        </div>
      </div>

      <!-- Scrollable content area -->
      <div class="archive-content">
        <TransitionGroup name="list-fade" tag="div" class="archive-list">
          <div 
            v-for="item in displayedItems" 
            :key="item.type + '-' + item.id" 
            class="archive-item-card"
          >
            <div class="archive-card-content">
              <!-- Note template -->
              <template v-if="item.type === 'note'">
                <div class="archive-item-info">
                  <div class="archive-item-type-badge note">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-xs"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    <span>Note</span>
                  </div>
                  <h3 class="archive-item-title">{{ item.title || 'Untitled Note' }}</h3>
                  <div class="archive-item-meta">
                    <span class="meta-label">Updated {{ item.updatedAt }}</span>
                  </div>
                </div>
              </template>

              <!-- Task template -->
              <template v-else-if="item.type === 'task'">
                <div class="archive-item-info">
                  <div class="archive-item-type-badge task">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-xs"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Task</span>
                  </div>
                  <h3 class="archive-item-title" :class="{ 'is-completed': item.completed }">
                    {{ item.title }}
                  </h3>
                  <div class="archive-item-meta">
                    <span class="meta-label project-badge">
                      {{ item.projectTitle }} • {{ item.groupName }}
                    </span>
                    <span v-if="item.priority" class="meta-label priority-badge" :class="item.priority.toLowerCase()">
                      {{ item.priority }}
                    </span>
                  </div>
                </div>
              </template>

              <!-- Actions Dropdown -->
              <div class="archive-item-actions-wrapper">
                <button 
                  class="ellipsis-btn" 
                  @click="toggleDropdown(item.type + '-' + item.id, $event)"
                  aria-label="Actions"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-sm"><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/><circle cx="5" cy="12" r="1.5"/></svg>
                </button>

                <Transition name="fade-in">
                  <div 
                    v-if="activeDropdownId === item.type + '-' + item.id" 
                    class="archive-actions-dropdown"
                    @click.stop
                  >
                    <button 
                      class="dropdown-btn restore" 
                      @click="item.type === 'note' ? emit('restore-note', item.id) : emit('restore-task', item.id); activeDropdownId = null"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-xs"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                      <span>Restore</span>
                    </button>
                    <button 
                      class="dropdown-btn delete" 
                      @click="item.type === 'note' ? emit('delete-note-permanent', item.id) : emit('delete-task-permanent', item.id); activeDropdownId = null"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-xs"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                      <span>Delete</span>
                    </button>
                  </div>
                </Transition>
              </div>
            </div>
          </div>

          <!-- Empty State -->
          <div v-if="displayedItems.length === 0" key="empty-state" class="archive-empty-state">
            <div class="empty-icon-wrapper">
              <svg v-if="activeFilter === 'note'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="icon-xl"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
              <svg v-else-if="activeFilter === 'task'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="icon-xl"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
              <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="icon-xl"><rect width="20" height="8" x="2" y="3" rx="2"/><path d="M4 11v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-9"/><path d="M10 16h4"/></svg>
            </div>
            <p class="empty-text">No archived items found</p>
            <p class="empty-subtext" v-if="searchQuery">Try refining your search query</p>
          </div>
        </TransitionGroup>
      </div>
    </aside>
  </div>
</template>

<style scoped>
.archive-sheet-wrapper {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 100;
  visibility: hidden;
  pointer-events: none;
  transition: visibility 0.3s ease;
}

.archive-sheet-wrapper.is-open {
  visibility: visible;
  pointer-events: auto;
}

/* Backdrop Overlay */
.archive-sheet-backdrop {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: rgba(0, 0, 0, 0.4);
  backdrop-filter: blur(4px);
  opacity: 0;
  transition: opacity 0.3s ease;
}

.archive-sheet-wrapper.is-open .archive-sheet-backdrop {
  opacity: 1;
}

/* Slide-off Sheet Drawer */
.archive-sheet {
  position: absolute;
  top: 0;
  right: 0;
  height: 100vh;
  width: 440px;
  max-width: 100%;
  background-color: var(--bg-sidebar);
  border-left: 1px solid var(--border-sidebar);
  box-shadow: var(--shadow-lg);
  display: flex;
  flex-direction: column;
  transform: translateX(100%);
  transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
  z-index: 101;
}

.archive-sheet-wrapper.is-open .archive-sheet {
  transform: translateX(0);
}

/* Header */
.archive-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 20px 24px;
  border-bottom: 1px solid var(--border-color);
}

.archive-header-title {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--text-primary);
}

.archive-header-title h2 {
  font-size: 18px;
  font-weight: 700;
  margin: 0;
  letter-spacing: -0.01em;
}

.archive-main-icon {
  color: var(--accent-color);
}

.close-btn {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text-secondary);
  cursor: pointer;
  background: transparent;
  border: none;
  transition: background-color var(--transition-fast), color var(--transition-fast);
}

.close-btn:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

/* Filter Pills */
.archive-pills-container {
  display: flex;
  gap: 8px;
  margin-top: 12px;
}

.archive-pill {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 5px 12px;
  font-size: 12px;
  font-weight: 600;
  color: var(--text-secondary);
  background-color: var(--bg-app);
  border: 1px solid var(--border-color);
  border-radius: 20px;
  cursor: pointer;
  transition: all var(--transition-fast);
}

.archive-pill:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
  border-color: var(--text-muted);
}

.archive-pill.active {
  background-color: var(--accent-color);
  color: #ffffff;
  border-color: var(--accent-color);
}

.pill-count {
  font-size: 10px;
  font-weight: 700;
  background-color: var(--border-color);
  color: var(--text-secondary);
  padding: 1px 5px;
  border-radius: 10px;
  transition: all var(--transition-fast);
}

.archive-pill.active .pill-count {
  background-color: rgba(255, 255, 255, 0.2);
  color: #ffffff;
}

/* Item Type Badges */
.archive-item-type-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 10px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  padding: 2px 6px;
  border-radius: 4px;
  align-self: flex-start;
  margin-bottom: 4px;
}

.archive-item-type-badge.note {
  background-color: rgba(37, 99, 235, 0.08);
  color: var(--accent-color);
  border: 1px solid rgba(37, 99, 235, 0.15);
}

.archive-item-type-badge.task {
  background-color: rgba(16, 185, 129, 0.08);
  color: #10b981;
  border: 1px solid rgba(16, 185, 129, 0.15);
}

/* Search */
.archive-search-container {
  padding: 16px 24px;
  border-bottom: 1px solid var(--border-color);
}

.search-input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
  width: 100%;
}

.search-icon {
  position: absolute;
  left: 12px;
  color: var(--text-muted);
  pointer-events: none;
}

.archive-search-input {
  width: 100%;
  height: 38px;
  padding: 0 36px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background-color: var(--bg-app);
  color: var(--text-primary);
  font-size: 13.5px;
  outline: none;
  transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
}

.archive-search-input:focus {
  border-color: var(--accent-color);
  box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.1);
}

.clear-search-btn {
  position: absolute;
  right: 12px;
  border: none;
  background: transparent;
  color: var(--text-muted);
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 4px;
  border-radius: 4px;
}

.clear-search-btn:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

/* Content Area */
.archive-content {
  flex: 1;
  overflow-y: auto;
  padding: 20px 24px;
}

.archive-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

/* Item Card */
.archive-item-card {
  background-color: var(--bg-app);
  border: 1px solid var(--border-color);
  border-radius: 10px;
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 14px;
  box-shadow: var(--shadow-sm);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.archive-item-card:hover {
  transform: translateY(-1px);
  box-shadow: var(--shadow-md);
}

.archive-item-info {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.archive-item-title {
  font-size: 14px;
  font-weight: 600;
  color: var(--text-primary);
  margin: 0;
  line-height: 1.4;
}

.archive-item-title.is-completed {
  text-decoration: line-through;
  opacity: 0.7;
}

.archive-item-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.meta-label {
  font-size: 11.5px;
  color: var(--text-muted);
  font-weight: 500;
}

.project-badge {
  background-color: var(--bg-hover);
  padding: 2px 6px;
  border-radius: 4px;
  border: 1px solid var(--border-color);
}

.priority-badge {
  padding: 2px 6px;
  border-radius: 4px;
  font-weight: 600;
}

.priority-badge.high {
  background-color: rgba(239, 68, 68, 0.1);
  color: #ef4444;
}

.priority-badge.medium {
  background-color: rgba(245, 158, 11, 0.1);
  color: #f59e0b;
}

.priority-badge.low {
  background-color: rgba(16, 185, 129, 0.1);
  color: #10b981;
}

/* Card Layout Content */
.archive-card-content {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  width: 100%;
}

/* Actions Menu Trigger and Dropdown */
.archive-item-actions-wrapper {
  position: relative;
  flex-shrink: 0;
}

.ellipsis-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  border-radius: 50%;
  border: 1px solid transparent;
  background: transparent;
  color: var(--text-muted);
  cursor: pointer;
  transition: all var(--transition-fast);
}

.ellipsis-btn:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
  border-color: var(--border-color);
}

.archive-actions-dropdown {
  position: absolute;
  top: calc(100% + 4px);
  right: 0;
  width: 150px;
  background-color: var(--bg-sidebar);
  border: 1px solid var(--border-sidebar);
  border-radius: 8px;
  padding: 4px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
  z-index: 100;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.dropdown-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  height: 32px;
  border: none;
  background: transparent;
  padding: 0 10px;
  border-radius: 6px;
  font-size: 12.5px;
  font-weight: 500;
  text-align: left;
  cursor: pointer;
  color: var(--text-secondary);
  transition: all var(--transition-fast);
}

.dropdown-btn:hover {
  background-color: var(--bg-hover);
}

.dropdown-btn.restore:hover {
  color: var(--accent-color);
}

.dropdown-btn.delete:hover {
  color: #ef4444;
}

.dropdown-btn svg {
  flex-shrink: 0;
}

/* Fade-In Transition */
.fade-in-enter-active,
.fade-in-leave-active {
  transition: opacity 0.15s ease, transform 0.15s ease;
}

.fade-in-enter-from,
.fade-in-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}

/* Empty State */
.archive-empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 48px 16px;
  text-align: center;
}

.empty-icon-wrapper {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background-color: var(--bg-hover);
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text-muted);
  margin-bottom: 16px;
}

.empty-text {
  font-size: 14.5px;
  font-weight: 600;
  color: var(--text-secondary);
  margin: 0 0 4px 0;
}

.empty-subtext {
  font-size: 12px;
  color: var(--text-muted);
  margin: 0;
}

/* Animations */
.list-fade-enter-active,
.list-fade-leave-active {
  transition: all 0.3s ease;
}

.list-fade-enter-from {
  opacity: 0;
  transform: translateY(12px);
}

.list-fade-leave-to {
  opacity: 0;
  transform: translateY(-12px);
}

.icon-md {
  width: 18px;
  height: 18px;
}

.icon-sm {
  width: 14px;
  height: 14px;
}

.icon-xs {
  width: 12px;
  height: 12px;
}

.icon-xl {
  width: 28px;
  height: 28px;
}
</style>
