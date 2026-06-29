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
}

const handleDragOver = (event: DragEvent) => {
  event.preventDefault()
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
  <div class="task-table-container">
    <!-- Table Header -->
    <div class="task-table-header">
      <div class="col-title">Title</div>
      <div class="col-due-date">Due Date</div>
      <div class="col-priority">Priorities</div>
      <div class="col-empty"></div>
    </div>

    <!-- Task Groups -->
    <div v-for="group in activeProjectGroups" :key="group.id" class="task-group">
      <div class="task-group-header" @click="toggleGroupCollapse(group.id)" style="cursor: pointer; user-select: none;">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-sm chevron" :class="{ 'collapsed': collapsedGroups[group.id] }"><polyline points="6 9 12 15 18 9"/></svg>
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
          <span class="segment-name-text">{{ group.name }}</span>
          <button class="edit-segment-name-btn" @click.stop="startEditSegment(group)">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="edit-icon">
              <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" />
            </svg>
          </button>
        </template>
      </div>
      
      <div 
        v-show="!collapsedGroups[group.id]" 
        class="task-list"
        @dragover="handleDragOver"
        @drop="handleDropOnGroupList($event, group.id)"
      >
        <template v-for="task in group.tasks" :key="task.id">
          <div 
            v-if="!task.isArchived"
            class="task-row"
            draggable="true"
            @dragstart="handleDragStart($event, group.id, task.id)"
            @dragend="handleDragEnd"
            @dragover="handleDragOver"
            @drop="handleDrop($event, group.id, task.id)"
            :class="{ 'dragging': draggingTaskId === task.id }"
            @click="emit('open-task-editor', task)"
          >
            <div class="col-title">
              <div class="task-checkbox-label">
                <div class="checkbox-area">
                  <div v-if="draggingTaskId === task.id" class="drag-handle-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="icon-sm">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5ZM12 12.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5ZM12 18.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5ZM12 18.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5Z" />
                    </svg>
                  </div>
                  <div v-else class="custom-checkbox" :class="{ checked: task.completed }" @click.stop.prevent="toggleTaskCompletion(task)">
                    <svg v-if="task.completed" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="check-icon"><polyline points="20 6 9 17 4 12"/></svg>
                  </div>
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
                  <span class="task-title-text" :class="{ 'is-completed': task.completed }">{{ task.title }}</span>
                  <button class="edit-task-title-btn" @click.stop="startEditTask(task)" aria-label="Rename task">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="edit-icon">
                      <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" />
                    </svg>
                  </button>
                </template>
              </div>
            </div>
            <div class="col-due-date">
              <div class="date-badge" v-if="task.dueDate" :class="{ 'is-placeholder': task.dueDate === 'add due date' }" @click.stop="emit('open-calendar', task)" style="cursor: pointer;">{{ task.dueDate }}</div>
            </div>
            <div class="col-priority">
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
            <div class="col-empty"></div>
          </div>
        </template>
        
        <!-- Add new task row -->
        <div class="task-row add-new-row">
          <div class="col-title" style="padding-left: 28px;">
            <input 
              type="text" 
              placeholder="Add new task..." 
              class="add-task-input" 
              v-model="newTaskTitles[group.id]"
              @keyup.enter="handleAddTask(group.id)"
            />
          </div>
          <div class="col-due-date"></div>
          <div class="col-priority"></div>
          <div class="col-empty"></div>
        </div>
      </div>
    </div>
    
    <div v-if="activeProjectGroups.length === 0" class="empty-groups-state">
      No tasks available for this project.
    </div>

    <!-- Add new segment -->
    <div 
      class="add-segment-container"
      :class="{ 'is-drag-active': draggingTaskId !== null, 'is-drag-over': isDragOverNewSegment }"
      @dragover="handleDragOverNewSegment"
      @dragenter="handleDragEnterNewSegment"
      @dragleave="handleDragLeaveNewSegment"
      @drop="handleDropOnNewSegment($event)"
    >
      <template v-if="isDragOverNewSegment">
        <div class="task-group-header" style="opacity: 0.6;">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-sm chevron"><polyline points="6 9 12 15 18 9"/></svg>
          <span class="segment-name-text">new segmen</span>
        </div>
        <div class="kanban-task-card-placeholder" style="height: 48px; margin-left: 28px;"></div>
      </template>
      <template v-else>
        <div v-if="isAddingSegment" class="add-segment-input-row">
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
        <div v-else class="add-segment-row" @click="startAddSegment">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-sm"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Add new segmen...
        </div>
      </template>
    </div>
  </div>
</template>

<style scoped>
.task-table-container {
  flex: 1;
  overflow-y: auto;
  padding-bottom: 40px;
}

.task-table-header {
  display: flex;
  align-items: center;
  padding: 12px 32px;
  border-bottom: 1px solid var(--border-color);
  font-size: 12px;
  color: var(--text-secondary);
  font-weight: 500;
}

.col-title {
  flex: 3;
  min-width: 300px;
}

.col-due-date {
  flex: 1.5;
  min-width: 200px;
}

.col-priority {
  flex: 1;
  min-width: 120px;
}

.col-empty {
  flex: 1;
}

.task-group {
  margin-bottom: 16px;
}

.task-group-header {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 16px 32px 8px 32px;
  font-size: 14px;
  font-weight: 600;
  color: var(--text-primary);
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
  opacity: 0;
  transition: all var(--transition-fast);
}

.task-group-header:hover .edit-segment-name-btn {
  opacity: 1;
}

.edit-segment-name-btn:hover {
  color: var(--text-primary);
  background-color: var(--bg-hover);
}

.edit-segment-name-btn svg {
  width: 14px;
  height: 14px;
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
  opacity: 0;
  transition: all var(--transition-fast);
  margin-left: 6px;
}

.task-row:hover .edit-task-title-btn {
  opacity: 1;
}

.edit-task-title-btn:hover {
  color: var(--text-primary);
  background-color: var(--bg-hover);
}

.edit-task-title-btn svg {
  width: 12px;
  height: 12px;
}

.task-group-header .chevron {
  width: 14px;
  height: 14px;
  color: var(--text-secondary);
  transition: transform 0.2s ease;
}

.task-group-header .chevron.collapsed {
  transform: rotate(-90deg);
}

.task-row {
  display: flex;
  align-items: center;
  padding: 0 32px;
  min-height: 40px;
  border-bottom: 1px solid var(--border-color);
  transition: background-color var(--transition-fast), opacity var(--transition-fast);
}

.task-row:hover {
  background-color: var(--bg-hover);
}

.task-row.dragging {
  opacity: 0.4;
  background-color: var(--bg-hover);
  border: 1px dashed var(--accent-color);
  cursor: grabbing;
}

.task-checkbox-label {
  display: flex;
  align-items: center;
  gap: 12px;
  cursor: pointer;
  width: 100%;
}

.checkbox-area {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  flex-shrink: 0;
}

.drag-handle-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text-muted);
  width: 20px;
  height: 20px;
  cursor: grabbing;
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

.add-new-row {
  border-bottom: 1px solid var(--border-color);
}

.add-task-input {
  width: 100%;
  border: none;
  background: transparent;
  font-size: 13.5px;
  color: var(--text-primary);
  font-style: italic;
  outline: none;
}

.add-task-input::placeholder {
  color: var(--text-muted);
}

.add-segment-container {
  padding: 0;
  transition: all var(--transition-normal);
  border-radius: 8px;
  margin: 8px 16px;
}

.add-segment-container.is-drag-active {
  border: 1.5px solid transparent;
  background-color: rgba(59, 130, 246, 0.02);
  margin-top: 16px;
}

.add-segment-container.is-drag-over {
  background-color: rgba(59, 130, 246, 0.08);
  transform: translateY(2px);
}

[data-theme='dark'] .add-segment-container.is-drag-over {
  background-color: rgba(59, 130, 246, 0.15);
}

.add-segment-input-row {
  display: flex;
  align-items: center;
  padding: 16px 32px;
}

.add-segment-input {
  width: 100%;
  max-width: 300px;
  padding: 8px 12px;
  border-radius: 6px;
  border: 1px solid var(--border-color);
  background-color: var(--bg-sidebar);
  color: var(--text-primary);
  font-size: 14px;
  outline: none;
  transition: border-color var(--transition-fast);
}

.add-segment-input:focus {
  border-color: var(--accent-color);
}

.add-segment-row {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 16px 32px;
  color: var(--text-muted);
  font-size: 14px;
  font-style: italic;
  cursor: pointer;
  transition: color var(--transition-fast);
}

.add-segment-row:hover {
  color: var(--text-primary);
}

.empty-groups-state {
  padding: 32px;
  color: var(--text-muted);
  font-size: 14px;
  text-align: center;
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

.icon-sm {
  width: 16px;
  height: 16px;
}
</style>
