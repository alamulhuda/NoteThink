<script setup lang="ts">
import { ref, computed } from 'vue'
import type { Task, TaskGroup } from '@/types/task'
import TaskListView from './TaskListView.vue'
import TaskBoardView from './TaskBoardView.vue'
import TaskCalendarModal from '@/components/ui/TaskCalendarModal.vue'
import TaskEditorModal from '@/components/ui/TaskEditorModal.vue'
import { useTaskActions } from '@/composables/useTaskActions'

const props = defineProps<{
  projectId: string
  taskGroups: TaskGroup[]
  searchQuery: string
}>()

const emit = defineEmits<{
  (e: 'open-archive'): void
  (e: 'update-groups', groups: TaskGroup[]): void
}>()

const { moveTask, deleteTask, archiveTask, updateTask } = useTaskActions()

const activeProjectGroups = computed(() => props.taskGroups)

// Tab state selection
const currentProjectTab = ref<'List' | 'Board' | 'Timeline' | 'Calendar'>('List')

// Calendar Modal State & Methods
const isCalendarModalOpen = ref(false)
const calendarInitialValue = ref('')
const activeTaskForCalendar = ref<Task | null>(null)

const openCalendarModal = (task: Task) => {
  activeTaskForCalendar.value = task
  calendarInitialValue.value = task.dueDate || 'add due date'
  isCalendarModalOpen.value = true
}

const saveCalendarRange = (newRange: string) => {
  if (activeTaskForCalendar.value) {
    activeTaskForCalendar.value.dueDate = newRange
    updateTask(activeTaskForCalendar.value.id, { dueDate: newRange })
  }
  closeCalendarModal()
}

const closeCalendarModal = () => {
  isCalendarModalOpen.value = false
  activeTaskForCalendar.value = null
}

// Task Editor Modal State
const isTaskEditorOpen = ref(false)
const activeTaskForEditor = ref<Task | null>(null)

const openTaskEditor = (task: Task) => {
  activeTaskForEditor.value = task
  isTaskEditorOpen.value = true
}

const closeTaskEditor = () => {
  isTaskEditorOpen.value = false
  activeTaskForEditor.value = null
}

const handleTaskGroupChange = (taskId: string, targetGroupId: string) => {
  const groups = props.taskGroups
  let taskToMove: Task | null = null
  
  for (const group of groups) {
    const idx = group.tasks.findIndex(t => t.id === taskId)
    if (idx !== -1) {
      taskToMove = group.tasks.splice(idx, 1)[0] ?? null
      break
    }
  }
  
  if (taskToMove) {
    const targetGroup = groups.find(g => g.id === targetGroupId)
    if (targetGroup) {
      targetGroup.tasks.push(taskToMove)
    }
  }
  moveTask(taskId, targetGroupId)
}

const handleDeleteTask = (taskId: string) => {
  const groups = props.taskGroups
  for (const group of groups) {
    const idx = group.tasks.findIndex(t => t.id === taskId)
    if (idx !== -1) {
      group.tasks.splice(idx, 1)
      break
    }
  }
  deleteTask(taskId)
  closeTaskEditor()
}

const handleArchiveTask = (taskId: string) => {
  const groups = props.taskGroups
  for (const group of groups) {
    const task = group.tasks.find(t => t.id === taskId)
    if (task) {
      task.isArchived = true
      break
    }
  }
  archiveTask(taskId)
  closeTaskEditor()
}
</script>

<template>
  <div class="screen-view project-list-screen">
    <!-- Project Navigation -->
    <div class="project-nav-container">
      <div class="project-tabs">
        <button 
          v-for="tab in ['List', 'Board', 'Timeline', 'Calendar']" 
          :key="tab"
          class="project-tab"
          :class="{ active: currentProjectTab === tab }"
          @click="currentProjectTab = (tab as any)"
        >
          {{ tab }}
        </button>
      </div>
      <button class="archived-btn" @click="emit('open-archive')">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-sm"><rect width="20" height="8" x="2" y="3" rx="2"/><path d="M4 11v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-9"/><path d="M10 16h4"/></svg>
        Archived
      </button>
    </div>

    <!-- Filters -->
    <div class="project-filters-bar">
      <button class="filter-btn">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-sm"><path d="M11 5h10"/><path d="M11 9h7"/><path d="M11 13h4"/><path d="M3 17l3 3 3-3"/><path d="M6 18V4"/></svg>
        Sort: None
      </button>
      <button class="filter-btn">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-sm"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
        Filter: None
      </button>
    </div>

    <!-- Task List Table View -->
    <TaskListView
      v-if="currentProjectTab === 'List'"
      :project-id="projectId"
      :task-groups="taskGroups"
      :search-query="searchQuery"
      @update-groups="groups => emit('update-groups', groups)"
      @open-calendar="openCalendarModal"
      @open-task-editor="openTaskEditor"
    />

    <!-- Task Board (Kanban) View -->
    <TaskBoardView
      v-else-if="currentProjectTab === 'Board'"
      :project-id="projectId"
      :task-groups="taskGroups"
      :search-query="searchQuery"
      @update-groups="groups => emit('update-groups', groups)"
      @open-calendar="openCalendarModal"
      @open-task-editor="openTaskEditor"
    />

    <!-- Coming Soon Views -->
    <div v-else class="task-table-container">
      <div class="empty-groups-state">
        {{ currentProjectTab }} view is coming soon!
      </div>
    </div>
  </div>

  <!-- Task Due Date Calendar Modal -->
  <TaskCalendarModal
    :isOpen="isCalendarModalOpen"
    :initialValue="calendarInitialValue"
    @save="saveCalendarRange"
    @close="closeCalendarModal"
  />

  <!-- Task Editor Modal -->
  <TaskEditorModal
    :isOpen="isTaskEditorOpen"
    :task="activeTaskForEditor"
    :groups="activeProjectGroups"
    @close="closeTaskEditor"
    @change-segment="handleTaskGroupChange"
    @delete-task="handleDeleteTask"
    @archive-task="handleArchiveTask"
  />
</template>

<style scoped>
.project-list-screen {
  padding: 0;
  display: flex;
  flex-direction: column;
  background-color: var(--bg-app);
  height: 100%;
}

.project-nav-container {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 32px;
  border-bottom: 1px solid var(--border-color);
  background-color: var(--bg-app);
}

.project-tabs {
  display: flex;
  gap: 8px;
}

.project-tab {
  padding: 6px 12px;
  border-radius: 6px;
  font-size: 14px;
  font-weight: 500;
  color: var(--text-secondary);
  background: transparent;
  border: none;
  cursor: pointer;
  transition: all var(--transition-fast);
}

.project-tab:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.project-tab.active {
  background-color: #bfdbfe; /* light blue */
  color: #1d4ed8;
}

[data-theme='dark'] .project-tab.active {
  background-color: rgba(59, 130, 246, 0.2);
  color: #60a5fa;
}

.archived-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  font-weight: 600;
  color: var(--text-primary);
  background: transparent;
  border: none;
  cursor: pointer;
}

.icon-sm {
  width: 16px;
  height: 16px;
}

.project-filters-bar {
  display: flex;
  justify-content: flex-end;
  padding: 12px 32px;
  gap: 24px;
  border-bottom: 1px solid var(--border-color);
  background-color: var(--bg-app);
}

.filter-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  font-weight: 600;
  color: var(--text-primary);
  background: transparent;
  border: none;
  cursor: pointer;
}

.task-table-container {
  flex: 1;
  overflow-y: auto;
  padding-bottom: 40px;
}

.empty-groups-state {
  padding: 32px;
  color: var(--text-muted);
  font-size: 14px;
  text-align: center;
}
</style>
