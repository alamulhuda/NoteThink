<script setup lang="ts">
import { ref, computed, nextTick, onMounted, onUnmounted } from 'vue'
import type { Task, TaskGroup } from '@/types/task'

const props = defineProps<{
  projectId: string
  taskGroups: TaskGroup[]
  searchQuery: string
}>()

const emit = defineEmits<{
  (e: 'update-groups', groups: TaskGroup[]): void
  (e: 'open-calendar', task: Task): void
  (e: 'open-task-editor', task: Task): void
}>()

const activeProjectGroups = computed(() => props.taskGroups)

const toggleTaskCompletion = (task: Task) => {
  task.completed = !task.completed
  emit('update-groups', [...props.taskGroups])
}

// Collapsible Group (Segment) State
const collapsedGroups = ref<Record<string, boolean>>({})

const toggleGroupCollapse = (groupId: string) => {
  collapsedGroups.value[groupId] = !collapsedGroups.value[groupId]
}

// Create Task within Group
const newTaskTitles = ref<Record<string, string>>({})

const handleAddTask = (groupId: string) => {
  const title = newTaskTitles.value[groupId]?.trim()
  if (!title) return
  
  const group = activeProjectGroups.value.find(g => g.id === groupId)
  if (group) {
    group.tasks.push({
      id: `task-${Date.now()}`,
      title,
      completed: false,
      dueDate: 'add due date',
      priority: 'Low'
    })
    emit('update-groups', [...props.taskGroups])
  }
  newTaskTitles.value[groupId] = ''
}

// Create Segment (Group)
const isAddingSegment = ref(false)
const newSegmentName = ref('')
const segmentInputRef = ref<HTMLInputElement | null>(null)

const startAddSegment = async () => {
  isAddingSegment.value = true
  newSegmentName.value = ''
  await nextTick()
  segmentInputRef.value?.focus()
}

const handleCreateSegment = () => {
  const name = newSegmentName.value.trim()
  if (!name) {
    isAddingSegment.value = false
    return
  }
  
  const newGroup: TaskGroup = {
    id: `group-${Date.now()}`,
    name,
    tasks: []
  }
  
  const updatedGroups = [...activeProjectGroups.value, newGroup]
  emit('update-groups', updatedGroups)
  
  newSegmentName.value = ''
  isAddingSegment.value = false
}

const cancelAddSegment = () => {
  setTimeout(() => {
    if (isAddingSegment.value) {
      handleCreateSegment()
    }
  }, 150)
}

// Inline Segment Editing State and Handlers
const editingSegmentId = ref<string | null>(null)
const editingSegmentName = ref('')
const editSegmentInputRef = ref<HTMLInputElement | null>(null)

const startEditSegment = async (group: { id: string, name: string }) => {
  editingSegmentId.value = group.id
  editingSegmentName.value = group.name
  await nextTick()
  editSegmentInputRef.value?.focus()
}

const saveSegmentName = (groupId: string) => {
  if (editingSegmentId.value !== groupId) return
  const name = editingSegmentName.value.trim()
  if (name) {
    const group = activeProjectGroups.value.find(g => g.id === groupId)
    if (group) {
      group.name = name
      emit('update-groups', [...props.taskGroups])
    }
  }
  editingSegmentId.value = null
}

// Inline Task Renaming State & Handlers
const editingTaskId = ref<string | null>(null)
const editingTaskTitle = ref('')
const editTaskInputRef = ref<HTMLInputElement | null>(null)

const startEditTask = async (task: Task) => {
  editingTaskId.value = task.id
  editingTaskTitle.value = task.title
  await nextTick()
  editTaskInputRef.value?.focus()
}

const saveTaskTitle = (task: Task) => {
  if (editingTaskId.value !== task.id) return
  const title = editingTaskTitle.value.trim()
  if (title) {
    task.title = title
    emit('update-groups', [...props.taskGroups])
  }
  editingTaskId.value = null
}

// Drag and Drop State and Handlers
const draggingTaskId = ref<string | null>(null)
const draggingGroupId = ref<string | null>(null)
const isDragOverNewSegment = ref(false)

// Hover/Placeholder States for Kanban Drop points
const draggedOverGroupId = ref<string | null>(null)
const draggedOverTaskId = ref<string | null>(null)
const draggedOverPosition = ref<'above' | 'below' | null>(null)

const handleDragStart = (event: DragEvent, groupId: string, taskId: string) => {
  draggingTaskId.value = taskId
  draggingGroupId.value = groupId
  if (event.dataTransfer) {
    event.dataTransfer.effectAllowed = 'move'
    event.dataTransfer.setData('text/plain', taskId)
  }
}

const handleDragEnd = () => {
  draggingTaskId.value = null
  draggingGroupId.value = null
  isDragOverNewSegment.value = false
  draggedOverGroupId.value = null
  draggedOverTaskId.value = null
  draggedOverPosition.value = null
}

const handleDragOverCard = (event: DragEvent, groupId: string, taskId: string) => {
  event.preventDefault()
  event.stopPropagation()
  if (taskId === draggingTaskId.value) return
  
  draggedOverGroupId.value = groupId
  draggedOverTaskId.value = taskId
  
  const rect = (event.currentTarget as HTMLElement).getBoundingClientRect()
  const mouseY = event.clientY - rect.top
  const threshold = rect.height / 2
  
  if (mouseY < threshold) {
    draggedOverPosition.value = 'above'
  } else {
    draggedOverPosition.value = 'below'
  }
}

const handleDragOverColumnBody = (event: DragEvent, groupId: string) => {
  event.preventDefault()
  draggedOverGroupId.value = groupId
  draggedOverTaskId.value = null
  draggedOverPosition.value = null
}

const handleDragLeaveBoard = (event: DragEvent) => {
  if (event.currentTarget === event.target) {
    draggedOverGroupId.value = null
    draggedOverTaskId.value = null
    draggedOverPosition.value = null
  }
}

const handleDragOverNewSegment = (event: DragEvent) => {
  event.preventDefault()
  if (event.dataTransfer) {
    event.dataTransfer.dropEffect = 'move'
  }
}

const handleDragEnterNewSegment = () => {
  isDragOverNewSegment.value = true
}

const handleDragLeaveNewSegment = () => {
  isDragOverNewSegment.value = false
}

const handleDropOnNewSegment = (event: DragEvent) => {
  event.preventDefault()
  isDragOverNewSegment.value = false
  
  const sourceTaskId = draggingTaskId.value
  const sourceGroupId = draggingGroupId.value
  
  if (!sourceTaskId || !sourceGroupId) return
  
  const sourceGroup = activeProjectGroups.value.find(g => g.id === sourceGroupId)
  if (!sourceGroup) return
  
  const sourceIndex = sourceGroup.tasks.findIndex(t => t.id === sourceTaskId)
  if (sourceIndex === -1) return
  
  const newGroupId = `group-${Date.now()}`
  const newGroup: TaskGroup = {
    id: newGroupId,
    name: 'new segmen',
    tasks: []
  }
  
  const [movedTask] = sourceGroup.tasks.splice(sourceIndex, 1)
  if (movedTask) {
    newGroup.tasks.push(movedTask)
  }
  
  const updatedGroups = [...activeProjectGroups.value, newGroup]
  emit('update-groups', updatedGroups)
  
  handleDragEnd()
}

const handleDropOnGroupList = (event: DragEvent, targetGroupId: string) => {
  event.stopPropagation()
  const sourceTaskId = draggingTaskId.value
  const sourceGroupId = draggingGroupId.value
  
  if (!sourceTaskId || !sourceGroupId) return
  if (sourceGroupId === targetGroupId) return
  
  const sourceGroup = activeProjectGroups.value.find(g => g.id === sourceGroupId)
  const targetGroup = activeProjectGroups.value.find(g => g.id === targetGroupId)
  
  if (!sourceGroup || !targetGroup) return
  
  const sourceIndex = sourceGroup.tasks.findIndex(t => t.id === sourceTaskId)
  if (sourceIndex === -1) return
  
  const [movedTask] = sourceGroup.tasks.splice(sourceIndex, 1)
  if (movedTask) {
    targetGroup.tasks.push(movedTask)
    emit('update-groups', [...props.taskGroups])
  }
  
  handleDragEnd()
}

const handleDrop = (event: DragEvent, targetGroupId: string, targetTaskId: string) => {
  event.preventDefault()
  event.stopPropagation()
  const sourceTaskId = draggingTaskId.value
  const sourceGroupId = draggingGroupId.value
  
  if (!sourceTaskId || !sourceGroupId) return
  
  const sourceGroup = activeProjectGroups.value.find(g => g.id === sourceGroupId)
  const targetGroup = activeProjectGroups.value.find(g => g.id === targetGroupId)
  
  if (!sourceGroup || !targetGroup) return
  
  const sourceIndex = sourceGroup.tasks.findIndex(t => t.id === sourceTaskId)
  let targetIndex = targetGroup.tasks.findIndex(t => t.id === targetTaskId)
  
  if (sourceIndex === -1 || targetIndex === -1) return
  
  if (draggedOverPosition.value === 'below') {
    targetIndex += 1
  }
  
  if (sourceGroupId === targetGroupId && sourceIndex < targetIndex) {
    targetIndex -= 1
  }
  
  const [movedTask] = sourceGroup.tasks.splice(sourceIndex, 1)
  if (movedTask) {
    targetGroup.tasks.splice(targetIndex, 0, movedTask)
    emit('update-groups', [...props.taskGroups])
  }
  
  handleDragEnd()
}

// Priority Dropdown State & Methods
const activePriorityDropdownTaskId = ref<string | null>(null)

const togglePriorityDropdown = (task: Task) => {
  if (activePriorityDropdownTaskId.value === task.id) {
    activePriorityDropdownTaskId.value = null
  } else {
    activePriorityDropdownTaskId.value = task.id
  }
}

const selectPriority = (task: Task, priority: 'High' | 'Medium' | 'Low' | '') => {
  task.priority = priority
  emit('update-groups', [...props.taskGroups])
  activePriorityDropdownTaskId.value = null
}

const handleWindowClick = () => {
  activePriorityDropdownTaskId.value = null
}

onMounted(() => {
  window.addEventListener('click', handleWindowClick)
})

onUnmounted(() => {
  window.removeEventListener('click', handleWindowClick)
})
</script>

<template>
  <div class="kanban-board-container">
    <div class="kanban-board-scroll" @dragover="handleDragLeaveBoard">
      <div v-for="group in activeProjectGroups" :key="group.id" class="kanban-column">
        <div class="kanban-column-header">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-sm chevron" :class="{ 'collapsed': collapsedGroups[group.id] }" @click="toggleGroupCollapse(group.id)" style="cursor: pointer; margin-right: 4px;"><polyline points="6 9 12 15 18 9"/></svg>
          
          <input 
            v-if="editingSegmentId === group.id"
            type="text" 
            v-model="editingSegmentName" 
            class="edit-segment-name-input"
            @keyup.enter="saveSegmentName(group.id)"
            @blur="saveSegmentName(group.id)"
            @click.stop
            ref="editSegmentInputRef"
          />
          <template v-else>
            <span class="segment-name-text" @click="startEditSegment(group)">{{ group.name }}</span>
            <button class="edit-segment-name-btn" @click.stop="startEditSegment(group)">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="edit-icon">
                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" />
              </svg>
            </button>
          </template>
        </div>

        <div 
          v-show="!collapsedGroups[group.id]"
          class="kanban-column-body"
          @dragover="handleDragOverColumnBody($event, group.id)"
          @drop="handleDropOnGroupList($event, group.id)"
        >
          <template v-for="task in group.tasks" :key="task.id">
            <template v-if="!task.isArchived">
              <!-- Placeholder Above Card -->
              <div 
                v-if="draggedOverGroupId === group.id && draggedOverTaskId === task.id && draggedOverPosition === 'above'"
                class="kanban-task-card-placeholder"
                @dragover.prevent
                @drop="handleDrop($event, group.id, task.id)"
              ></div>

              <div 
                class="kanban-task-card"
                draggable="true"
                @dragstart="handleDragStart($event, group.id, task.id)"
                @dragend="handleDragEnd"
                @dragover="handleDragOverCard($event, group.id, task.id)"
                @drop="handleDrop($event, group.id, task.id)"
                :class="{ 'dragging': draggingTaskId === task.id }"
                @click="emit('open-task-editor', task)"
              >
                <!-- Card Header: Checkbox and Title -->
                <div class="card-header-row" @click.stop>
                  <div class="custom-checkbox" :class="{ checked: task.completed }" @click.stop.prevent="toggleTaskCompletion(task)">
                    <svg v-if="task.completed" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="check-icon"><polyline points="20 6 9 17 4 12"/></svg>
                  </div>
                  
                  <input
                    v-if="editingTaskId === task.id"
                    type="text"
                    v-model="editingTaskTitle"
                    class="edit-task-title-input"
                    @keyup.enter="saveTaskTitle(task)"
                    @blur="saveTaskTitle(task)"
                    @keyup.esc="editingTaskId = null"
                    @click.stop
                    ref="editTaskInputRef"
                  />
                  <template v-else>
                    <span class="task-title-text" :class="{ 'is-completed': task.completed }" @click="emit('open-task-editor', task)">{{ task.title }}</span>
                    <button class="edit-task-title-btn" @click.stop="startEditTask(task)" aria-label="Rename task">
                      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="edit-icon">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" />
                      </svg>
                    </button>
                  </template>
                </div>

                <!-- Meta Row (Description & Attachment quantities) -->
                <div v-if="(task.content && task.content.trim()) || (task.attachments && task.attachments.length)" class="card-meta-row">
                  <span v-if="task.content && task.content.trim()" class="card-meta-item" title="Has description">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="icon-sm">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12" />
                    </svg>
                  </span>
                  <span v-if="task.attachments && task.attachments.length" class="card-meta-item" title="Has attachments">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-sm"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                    <span class="attachment-count">+{{ task.attachments.length }}</span>
                  </span>
                </div>

                <!-- Priorities -->
                <div class="card-priority-row" @click.stop>
                  <div class="priority-dropdown-container">
                    <span 
                      class="priority-tag" 
                      :class="[task.priority ? task.priority.toLowerCase() : 'none']"
                      @click.stop="togglePriorityDropdown(task)"
                    >
                      {{ task.priority || 'None' }}
                    </span>
                    <div v-if="activePriorityDropdownTaskId === task.id" class="priority-dropdown-menu">
                      <div 
                        v-for="p in ['High', 'Medium', 'Low', '']" 
                        :key="p" 
                        class="priority-dropdown-item" 
                        :class="[p ? p.toLowerCase() : 'none', { active: task.priority === p }]"
                        @click.stop="selectPriority(task, p)"
                      >
                        <span class="priority-dot" :class="p ? p.toLowerCase() : 'none'"></span>
                        {{ p || 'None' }}
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Due Date -->
                <div class="card-due-date-row" @click.stop>
                  <div 
                    class="date-badge" 
                    :class="{ 'is-placeholder': !task.dueDate || task.dueDate === 'add due date' }" 
                    @click.stop="emit('open-calendar', task)" 
                    style="cursor: pointer;"
                  >
                    {{ task.dueDate || 'add due date' }}
                  </div>
                </div>
              </div>

              <!-- Placeholder Below Card -->
              <div 
                v-if="draggedOverGroupId === group.id && draggedOverTaskId === task.id && draggedOverPosition === 'below'"
                class="kanban-task-card-placeholder"
                @dragover.prevent
                @drop="handleDrop($event, group.id, task.id)"
              ></div>
            </template>
          </template>

          <!-- Placeholder at the bottom of the column if hovering on column body (draggedOverTaskId is null) -->
          <div 
            v-if="draggedOverGroupId === group.id && draggedOverTaskId === null"
            class="kanban-task-card-placeholder"
            @dragover.prevent
            @drop="handleDropOnGroupList($event, group.id)"
          ></div>

          <!-- Add Task Card (Inline Add Task Input) -->
          <div class="kanban-add-task-card" @click.stop>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-sm"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <input 
              type="text" 
              placeholder="New Task" 
              class="kanban-add-task-input" 
              v-model="newTaskTitles[group.id]"
              @keyup.enter="handleAddTask(group.id)"
            />
          </div>
        </div>
      </div>

      <!-- Add Segment Column -->
      <div 
        class="kanban-column add-segment-column"
        :class="{ 'is-drag-active': draggingTaskId !== null, 'is-drag-over': isDragOverNewSegment }"
        @dragover="handleDragOverNewSegment"
        @dragenter="handleDragEnterNewSegment"
        @dragleave="handleDragLeaveNewSegment"
        @drop="handleDropOnNewSegment($event)"
        @click.stop
      >
        <template v-if="isDragOverNewSegment">
          <div class="kanban-column-header" style="opacity: 0.6;">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-sm chevron" style="margin-right: 4px;"><polyline points="6 9 12 15 18 9"/></svg>
            <span class="segment-name-text">new segmen</span>
          </div>
          <div class="kanban-column-body" style="padding-top: 0;">
            <div class="kanban-task-card-placeholder"></div>
          </div>
        </template>
        <template v-else>
          <div v-if="isAddingSegment" class="add-segment-input-card">
            <input 
              type="text" 
              placeholder="Enter segment name..." 
              class="add-segment-input"
              v-model="newSegmentName"
              @keyup.enter="handleCreateSegment"
              @blur="cancelAddSegment"
              ref="segmentInputRef"
            />
          </div>
          <div v-else class="add-segment-btn" @click="startAddSegment">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-sm"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            New Segmen
          </div>
        </template>
      </div>
    </div>
  </div>
</template>

<style scoped>
.kanban-board-container {
  flex: 1;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  background-color: var(--bg-app);
}

.kanban-board-scroll {
  flex: 1;
  display: flex;
  flex-direction: row;
  gap: 20px;
  padding: 24px 32px;
  overflow-x: auto;
  align-items: flex-start;
  height: 100%;
}

.kanban-column {
  width: 280px;
  flex-shrink: 0;
  display: flex;
  flex-direction: column;
  background-color: transparent;
  border-radius: 12px;
}

.kanban-column-header {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  background-color: var(--bg-workspace-btn);
  border: 1px solid var(--border-sidebar);
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  color: var(--text-primary);
  margin-bottom: 12px;
  transition: all var(--transition-fast);
}

.kanban-column-header:hover {
  background-color: var(--bg-workspace-hover);
}

.kanban-column-header .segment-name-text {
  flex: 1;
  cursor: pointer;
}

.kanban-column-header .edit-segment-name-btn {
  opacity: 0;
}

.kanban-column-header:hover .edit-segment-name-btn {
  opacity: 1;
}

.edit-segment-name-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: none;
  background: transparent;
  padding: 4px;
  color: var(--text-muted);
  cursor: pointer;
  border-radius: 4px;
}

.edit-segment-name-btn svg {
  width: 14px;
  height: 14px;
}

.edit-segment-name-input {
  font-size: 14px;
  font-weight: 600;
  color: var(--text-primary);
  background-color: var(--bg-sidebar);
  border: 1px solid var(--border-color);
  border-radius: 4px;
  padding: 2px 6px;
  outline: none;
  font-family: inherit;
  width: auto;
  max-width: 250px;
}

.edit-segment-name-input:focus {
  border-color: var(--accent-color);
}

.kanban-column-body {
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-height: 150px;
  padding: 4px;
}

.kanban-task-card {
  background-color: var(--bg-sidebar);
  border: 1px solid var(--border-sidebar);
  border-radius: 10px;
  padding: 14px;
  box-shadow: var(--shadow-sm);
  display: flex;
  flex-direction: column;
  gap: 10px;
  cursor: pointer;
  transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
  user-select: none;
}

.kanban-task-card:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
  border-color: var(--accent-color);
}

.kanban-task-card.dragging {
  opacity: 0.4;
  border: 1px dashed var(--accent-color);
  background-color: var(--bg-hover);
}

.kanban-task-card-placeholder {
  border: 2px dashed var(--accent-color);
  border-radius: 10px;
  height: 84px;
  background-color: rgba(37, 99, 235, 0.04);
  margin-bottom: 2px;
  animation: kanban-pulse 1.8s infinite ease-in-out;
  transition: all 0.2s ease;
}

[data-theme='dark'] .kanban-task-card-placeholder {
  background-color: rgba(59, 130, 246, 0.08);
}

@keyframes kanban-pulse {
  0%, 100% {
    opacity: 0.5;
    border-color: rgba(37, 99, 235, 0.4);
  }
  50% {
    opacity: 0.9;
    border-color: var(--accent-color);
  }
}

.card-header-row {
  display: flex;
  align-items: flex-start;
  gap: 8px;
}

.card-header-row .custom-checkbox {
  margin-top: 2px;
}

.card-header-row .task-title-text {
  font-size: 13.5px;
  font-weight: 550;
  color: var(--text-primary);
  line-height: 1.4;
}

.card-header-row .task-title-text.is-completed {
  text-decoration: line-through;
  color: var(--text-muted);
}

.card-header-row .edit-task-title-btn {
  opacity: 0;
}

.card-header-row:hover .edit-task-title-btn {
  opacity: 1;
}

.edit-task-title-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: none;
  background: transparent;
  padding: 4px;
  color: var(--text-muted);
  cursor: pointer;
  border-radius: 4px;
  margin-left: 6px;
}

.edit-task-title-btn svg {
  width: 12px;
  height: 12px;
}

.edit-task-title-input {
  font-size: 13px;
  font-weight: 500;
  color: var(--text-primary);
  background-color: var(--bg-workspace-btn);
  border: 1px solid var(--border-color);
  border-radius: 4px;
  padding: 2px 6px;
  outline: none;
  font-family: inherit;
  width: 100%;
  max-width: 320px;
}

.edit-task-title-input:focus {
  border-color: var(--accent-color);
}

.card-meta-row {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--text-muted);
  font-size: 12px;
}

.card-meta-item {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.card-meta-item svg {
  color: var(--text-muted);
}

.card-meta-item .attachment-count {
  font-weight: 500;
}

.card-priority-row {
  display: flex;
  align-items: center;
}

.card-due-date-row {
  display: flex;
  align-items: center;
}

.card-due-date-row .date-badge {
  font-size: 11.5px;
  padding: 4px 10px;
}

.kanban-add-task-card {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  background-color: var(--bg-workspace-btn);
  border: 1px dashed var(--border-sidebar);
  border-radius: 8px;
  cursor: pointer;
  font-size: 13.5px;
  color: var(--text-muted);
  transition: all var(--transition-fast);
}

.kanban-add-task-card:hover {
  background-color: var(--bg-workspace-hover);
  color: var(--text-primary);
}

.kanban-add-task-input {
  width: 100%;
  border: none;
  background: transparent;
  font-size: 13.5px;
  color: var(--text-primary);
  font-weight: 500;
  outline: none;
}

.kanban-add-task-input::placeholder {
  color: var(--text-muted);
  font-style: italic;
}

.add-segment-column {
  width: 280px;
  flex-shrink: 0;
  transition: all var(--transition-normal);
  border-radius: 8px;
}

.add-segment-column.is-drag-active {
  border: 1.5px solid transparent;
  background-color: rgba(59, 130, 246, 0.02);
}

.add-segment-column.is-drag-over {
  background-color: rgba(59, 130, 246, 0.08);
}

.add-segment-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 10px 16px;
  background-color: var(--bg-workspace-btn);
  border: 1px dashed var(--border-sidebar);
  border-radius: 8px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 600;
  color: var(--text-primary);
  transition: all var(--transition-fast);
  width: 100%;
}

.add-segment-btn:hover {
  background-color: var(--bg-workspace-hover);
}

.add-segment-input-card {
  padding: 4px;
  background-color: var(--bg-workspace-btn);
  border: 1px solid var(--border-sidebar);
  border-radius: 8px;
  width: 100%;
}

.add-segment-input-card .add-segment-input {
  width: 100%;
  padding: 8px 12px;
  border-radius: 6px;
  border: 1px solid var(--border-color);
  background-color: var(--bg-sidebar);
  color: var(--text-primary);
  font-size: 14px;
  outline: none;
}

.custom-checkbox {
  width: 16px;
  height: 16px;
  border-radius: 50%;
  border: 1px solid var(--text-muted);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  color: transparent;
  transition: all var(--transition-fast);
}

.custom-checkbox:hover {
  border-color: var(--accent-color);
}

.custom-checkbox.checked {
  color: #10b981;
  border-color: #10b981;
}

.check-icon {
  width: 10px;
  height: 10px;
  stroke-width: 3;
}

.task-title-text {
  font-size: 13.5px;
  color: var(--text-primary);
  transition: all var(--transition-fast);
}

.task-title-text.is-completed {
  text-decoration: line-through;
  color: var(--text-muted);
}

.priority-dropdown-container {
  position: relative;
  display: inline-block;
}

.priority-tag {
  display: inline-flex;
  align-items: center;
  padding: 2px 8px;
  border-radius: 12px;
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
  transition: all var(--transition-fast);
  user-select: none;
}

.priority-tag:hover {
  opacity: 0.85;
  transform: translateY(-0.5px);
}

.priority-tag.high {
  background-color: #fca5a5;
  color: #7f1d1d;
}

.priority-tag.medium {
  background-color: #fed7aa;
  color: #7c2d12;
}

.priority-tag.low {
  background-color: #bbf7d0;
  color: #14532d;
}

.priority-tag.none {
  background-color: #e2e8f0;
  color: #64748b;
}

[data-theme='dark'] .priority-tag.high {
  background-color: rgba(239, 68, 68, 0.2);
  color: #fca5a5;
}

[data-theme='dark'] .priority-tag.medium {
  background-color: rgba(249, 115, 22, 0.2);
  color: #fdba74;
}

[data-theme='dark'] .priority-tag.low {
  background-color: rgba(34, 197, 94, 0.2);
  color: #86efac;
}

[data-theme='dark'] .priority-tag.none {
  background-color: rgba(148, 163, 184, 0.2);
  color: #94a3b8;
}

.priority-dropdown-menu {
  position: absolute;
  top: calc(100% + 4px);
  left: 0;
  background-color: var(--bg-sidebar);
  border: 1px solid var(--border-color);
  border-radius: 8px;
  padding: 4px;
  min-width: 110px;
  box-shadow: var(--shadow-md);
  z-index: 100;
  display: flex;
  flex-direction: column;
  gap: 2px;
  animation: dropdownFade 0.15s ease-out;
}

@keyframes dropdownFade {
  from {
    opacity: 0;
    transform: translateY(-4px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.priority-dropdown-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 8px;
  border-radius: 6px;
  font-size: 12.5px;
  color: var(--text-primary);
  cursor: pointer;
  transition: all var(--transition-fast);
}

.priority-dropdown-item:hover {
  background-color: var(--bg-hover);
}

.priority-dropdown-item.active {
  background-color: var(--bg-hover);
  font-weight: 500;
}

.priority-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  flex-shrink: 0;
}

.priority-dot.high {
  background-color: #ef4444;
}

.priority-dot.medium {
  background-color: #f97316;
}

.priority-dot.low {
  background-color: #22c55e;
}

.priority-dot.none {
  background-color: #94a3b8;
}

.date-badge {
  display: inline-block;
  padding: 4px 8px;
  background-color: #f1f5f9;
  color: #334155;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 500;
  transition: all var(--transition-fast);
}

.date-badge:hover {
  background-color: var(--accent-color);
  color: white;
}

.date-badge.is-placeholder {
  color: var(--text-muted);
  font-style: italic;
  background-color: transparent;
  border: 1px dashed var(--border-color);
}

.date-badge.is-placeholder:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
  border-color: var(--text-secondary);
}

[data-theme='dark'] .date-badge {
  background-color: #334155;
  color: #e2e8f0;
}

[data-theme='dark'] .date-badge.is-placeholder {
  background-color: transparent;
  border-color: var(--border-color);
}

.icon-sm {
  width: 16px;
  height: 16px;
}

.edit-icon {
  width: 12px;
  height: 12px;
}
</style>
