<script setup lang="ts">
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { useEditor, EditorContent } from '@tiptap/vue-3'
import StarterKit from '@tiptap/starter-kit'
import Underline from '@tiptap/extension-underline'
import Image from '@tiptap/extension-image'
import Link from '@tiptap/extension-link'
import Highlight from '@tiptap/extension-highlight'
import { TextStyle } from '@tiptap/extension-text-style'
import Color from '@tiptap/extension-color'
import Placeholder from '@tiptap/extension-placeholder'

interface Task {
  id: string
  title: string
  completed: boolean
  dueDate: string
  priority: 'High' | 'Medium' | 'Low' | ''
  content?: string
  attachments?: string[]
}

interface TaskGroup {
  id: string
  name: string
  tasks: Task[]
}

const props = defineProps<{
  isOpen: boolean
  task: Task | null
  groups: TaskGroup[]
}>()

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'change-segment', taskId: string, targetGroupId: string): void
  (e: 'delete-task', taskId: string): void
  (e: 'archive-task', taskId: string): void
}>()

// UI Popover States
const showStartedCalendar = ref(false)
const showDueCalendar = ref(false)
const showPriorityDropdown = ref(false)
const showSegmenDropdown = ref(false)
const showActionsDropdown = ref(false)
const previewImage = ref<string | null>(null)
const fileInput = ref<HTMLInputElement | null>(null)

// Date Helpers & State
const monthNames = [
  'January', 'February', 'March', 'April', 'May', 'June',
  'July', 'August', 'September', 'October', 'November', 'December'
]
const dayNames = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa']

const startedYear = ref(new Date().getFullYear())
const startedMonth = ref(new Date().getMonth())
const dueYear = ref(new Date().getFullYear())
const dueMonth = ref(new Date().getMonth())

// Floating rich text format menu toggles
const showTextDropdown = ref(false)
const showListDropdown = ref(false)

const closeAllDropdowns = (e: MouseEvent) => {
  const target = e.target as HTMLElement
  if (!target.closest('.property-dropdown-wrapper')) {
    showStartedCalendar.value = false
    showDueCalendar.value = false
    showPriorityDropdown.value = false
    showSegmenDropdown.value = false
  }
  if (!target.closest('.toolbar-dropdown')) {
    showTextDropdown.value = false
    showListDropdown.value = false
  }
  if (!target.closest('.actions-dropdown-wrapper')) {
    showActionsDropdown.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', closeAllDropdowns)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', closeAllDropdowns)
})

// Parse Date Range from string
const parseDateRange = (range: string | undefined) => {
  if (!range || range === 'add due date' || range === 'Select Due Date') {
    return { start: '', end: '' }
  }
  const parts = range.split(/[→\u2192]/)
  const startPart = parts[0]
  const endPart = parts[1]
  if (parts.length === 2 && startPart !== undefined && endPart !== undefined) {
    return { start: startPart.trim(), end: endPart.trim() }
  } else if (startPart !== undefined) {
    return { start: startPart.trim(), end: '' }
  }
  return { start: '', end: '' }
}

const parseDateString = (str: string): Date | null => {
  if (!str) return null
  const parsed = Date.parse(str)
  if (!isNaN(parsed)) return new Date(parsed)
  const parts = str.trim().split(/\s+/)
  if (parts.length === 3) {
    const dayStr = parts[0]
    const monthStr = parts[1]
    const yearStr = parts[2]
    if (dayStr !== undefined && monthStr !== undefined && yearStr !== undefined) {
      const day = parseInt(dayStr, 10)
      const year = parseInt(yearStr, 10)
      const monthIndex = monthNames.findIndex(m => m.toLowerCase().startsWith(monthStr.toLowerCase().slice(0, 3)))
      if (!isNaN(day) && monthIndex !== -1 && !isNaN(year)) {
        return new Date(year, monthIndex, day)
      }
    }
  }
  return null
}

const formatDateString = (date: Date): string => {
  const day = date.getDate()
  const monthName = monthNames[date.getMonth()]
  const month = monthName ? monthName.slice(0, 3) : 'Jan'
  const year = date.getFullYear()
  return `${day} ${month} ${year}`
}

const startDateVal = computed(() => {
  if (!props.task) return null
  const parsed = parseDateRange(props.task.dueDate)
  return parsed.start ? parseDateString(parsed.start) : null
})

const dueDateVal = computed(() => {
  if (!props.task) return null
  const parsed = parseDateRange(props.task.dueDate)
  return parsed.end ? parseDateString(parsed.end) : null
})

const currentGroupName = computed(() => {
  if (!props.task) return ''
  const foundGroup = props.groups.find(g => g.tasks.some(t => t.id === props.task!.id))
  return foundGroup ? foundGroup.name : ''
})

const activeGroupId = computed(() => {
  if (!props.task) return ''
  const foundGroup = props.groups.find(g => g.tasks.some(t => t.id === props.task!.id))
  return foundGroup ? foundGroup.id : ''
})

// Initialize Tiptap Editor
const editor = useEditor({
  content: props.task?.content || '',
  extensions: [
    StarterKit,
    Underline,
    Image.configure({
      HTMLAttributes: {
        class: 'editor-image',
      },
    }),
    Link.configure({
      openOnClick: false,
      HTMLAttributes: {
        class: 'editor-link',
      },
    }),
    Highlight,
    TextStyle,
    Color,
    Placeholder.configure({
      placeholder: 'Start writing your task details here...',
    }),
  ],
  onUpdate: ({ editor }) => {
    if (props.task) {
      props.task.content = editor.getHTML()
    }
  },
})

// Sync editor when task changes
watch(
  () => props.task?.id,
  (newTaskId) => {
    if (!newTaskId) return
    
    // Setup date picker state with current dates
    if (startDateVal.value) {
      startedYear.value = startDateVal.value.getFullYear()
      startedMonth.value = startDateVal.value.getMonth()
    }
    if (dueDateVal.value) {
      dueYear.value = dueDateVal.value.getFullYear()
      dueMonth.value = dueDateVal.value.getMonth()
    }

    if (editor.value) {
      const targetContent = props.task?.content || ''
      if (editor.value.getHTML() !== targetContent) {
        editor.value.commands.setContent(targetContent)
      }
    }
  }
)

const toggleTaskCompletion = () => {
  if (props.task) {
    props.task.completed = !props.task.completed
  }
}

// Edit date helper
const updateDateRange = (start: Date | null, end: Date | null) => {
  if (!props.task) return
  if (!start && !end) {
    props.task.dueDate = 'add due date'
    return
  }
  const startStr = start ? formatDateString(start) : ''
  const endStr = end ? formatDateString(end) : ''
  props.task.dueDate = `${startStr} \u2192 ${endStr}`
}

const selectStartDate = (date: Date) => {
  const currentEnd = dueDateVal.value
  const newEnd = currentEnd && date > currentEnd ? null : currentEnd
  updateDateRange(date, newEnd)
  showStartedCalendar.value = false
}

const selectDueDate = (date: Date) => {
  const currentStart = startDateVal.value
  const newStart = currentStart && date < currentStart ? null : currentStart
  updateDateRange(newStart, date)
  showDueCalendar.value = false
}

const clearStartDate = () => {
  updateDateRange(null, dueDateVal.value)
  showStartedCalendar.value = false
}

const clearDueDate = () => {
  updateDateRange(startDateVal.value, null)
  showDueCalendar.value = false
}

// Priority
const selectPriority = (p: 'High' | 'Medium' | 'Low' | '') => {
  if (props.task) {
    props.task.priority = p
  }
  showPriorityDropdown.value = false
}

// Segment/Group changes
const selectSegment = (targetGroupId: string) => {
  if (props.task) {
    emit('change-segment', props.task.id, targetGroupId)
  }
  showSegmenDropdown.value = false
}

// File Attachment Upload
const triggerFileUpload = () => {
  fileInput.value?.click()
}

const handleFileUpload = (e: Event) => {
  const target = e.target as HTMLInputElement
  if (target.files && target.files.length > 0) {
    const file = target.files[0]
    if (file) {
      const reader = new FileReader()
      reader.onload = (event) => {
        if (event.target?.result) {
          if (!props.task) return
          if (!props.task.attachments) {
            props.task.attachments = []
          }
          props.task.attachments.push(event.target.result as string)
        }
      }
      reader.readAsDataURL(file)
    }
  }
}

const removeAttachment = (index: number) => {
  if (props.task && props.task.attachments) {
    props.task.attachments.splice(index, 1)
  }
}

// Calendar Cells Calculation
const getCalendarCells = (year: number, month: number) => {
  const cells = []
  const daysInMonth = new Date(year, month + 1, 0).getDate()
  const startDayOfWeek = new Date(year, month, 1).getDay()
  const prevMonthDays = new Date(year, month, 0).getDate()
  
  for (let i = startDayOfWeek - 1; i >= 0; i--) {
    const y = month === 0 ? year - 1 : year
    const m = month === 0 ? 11 : month - 1
    cells.push({
      day: prevMonthDays - i,
      month: m,
      year: y,
      isCurrentMonth: false,
      date: new Date(y, m, prevMonthDays - i)
    })
  }
  
  for (let i = 1; i <= daysInMonth; i++) {
    cells.push({
      day: i,
      month: month,
      year: year,
      isCurrentMonth: true,
      date: new Date(year, month, i)
    })
  }
  
  const remaining = 42 - cells.length
  for (let i = 1; i <= remaining; i++) {
    const y = month === 11 ? year + 1 : year
    const m = month === 11 ? 0 : month + 1
    cells.push({
      day: i,
      month: m,
      year: y,
      isCurrentMonth: false,
      date: new Date(y, m, i)
    })
  }
  return cells
}

const startedCells = computed(() => getCalendarCells(startedYear.value, startedMonth.value))
const dueCells = computed(() => getCalendarCells(dueYear.value, dueMonth.value))

const changeMonth = (calendar: 'started' | 'due', dir: number) => {
  const monthRef = calendar === 'started' ? startedMonth : dueMonth
  const yearRef = calendar === 'started' ? startedYear : dueYear
  
  if (dir === -1) {
    if (monthRef.value === 0) {
      monthRef.value = 11
      yearRef.value--
    } else {
      monthRef.value--
    }
  } else {
    if (monthRef.value === 11) {
      monthRef.value = 0
      yearRef.value++
    } else {
      monthRef.value++
    }
  }
}

// Tiptap Style Actions
const currentTextStyle = computed(() => {
  if (!editor.value) return 'Normal text'
  if (editor.value.isActive('heading', { level: 1 })) return 'Heading 1'
  if (editor.value.isActive('heading', { level: 2 })) return 'Heading 2'
  if (editor.value.isActive('heading', { level: 3 })) return 'Heading 3'
  return 'Normal text'
})

const textColor = computed(() => {
  if (!editor.value) return '#000000'
  return editor.value.getAttributes('textStyle').color || '#000000'
})

const setTextStyle = (style: 'paragraph' | 'h1' | 'h2' | 'h3') => {
  if (!editor.value) return
  if (style === 'paragraph') {
    editor.value.chain().focus().setParagraph().run()
  } else if (style === 'h1') {
    editor.value.chain().focus().toggleHeading({ level: 1 }).run()
  } else if (style === 'h2') {
    editor.value.chain().focus().toggleHeading({ level: 2 }).run()
  } else if (style === 'h3') {
    editor.value.chain().focus().toggleHeading({ level: 3 }).run()
  }
  showTextDropdown.value = false
}

const toggleList = (type: 'bullet' | 'ordered') => {
  if (!editor.value) return
  if (type === 'bullet') {
    editor.value.chain().focus().toggleBulletList().run()
  } else {
    editor.value.chain().focus().toggleOrderedList().run()
  }
  showListDropdown.value = false
}

const onColorChange = (e: Event) => {
  if (!editor.value) return
  const color = (e.target as HTMLInputElement).value
  editor.value.chain().focus().setColor(color).run()
}

const setLink = () => {
  if (!editor.value) return
  if (editor.value.isActive('link')) {
    editor.value.chain().focus().unsetLink().run()
    return
  }
  const url = window.prompt('Enter URL:')
  if (url) {
    editor.value.chain().focus().setLink({ href: url }).run()
  }
}

const addImage = () => {
  if (!editor.value) return
  const url = window.prompt('Enter Image URL:')
  if (url) {
    editor.value.chain().focus().setImage({ src: url }).run()
  }
}

const isSameDay = (d1: Date | null, d2: Date) => {
  if (!d1) return false
  return d1.getFullYear() === d2.getFullYear() &&
         d1.getMonth() === d2.getMonth() &&
         d1.getDate() === d2.getDate()
}

const isSelectedStart = (date: Date) => isSameDay(startDateVal.value, date)
const isSelectedEnd = (date: Date) => isSameDay(dueDateVal.value, date)
const isInRange = (date: Date) => {
  if (!startDateVal.value || !dueDateVal.value) return false
  return date > startDateVal.value && date < dueDateVal.value
}
</script>

<template>
  <div v-if="isOpen && task" class="task-editor-backdrop" @click="emit('close')">
    <div class="task-editor-modal" @click.stop>
      
      <!-- Top Actions Bar -->
      <div class="task-editor-header">
        <div class="header-left">
          <button class="close-icon-btn" @click="emit('close')" title="Close">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
          </button>
          
          <!-- Tandai Selesai Pill Button -->
          <button 
            class="tandai-selesai-btn" 
            :class="{ 'is-completed': task.completed }" 
            @click="toggleTaskCompletion"
          >
            <svg v-if="task.completed" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="check-icon">
              <polyline points="20 6 9 17 4 12"/>
            </svg>
            <span>{{ task.completed ? 'Tandai Belum Selesai' : 'Tandai Selesai' }}</span>
          </button>
        </div>

        <div class="header-right actions-dropdown-wrapper">
          <button class="three-dots-btn" @click="showActionsDropdown = !showActionsDropdown" title="Actions">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
              <circle cx="12" cy="12" r="1"></circle>
              <circle cx="19" cy="12" r="1"></circle>
              <circle cx="5" cy="12" r="1"></circle>
            </svg>
          </button>
          <div v-if="showActionsDropdown" class="actions-dropdown">
            <button @click="emit('archive-task', task.id); emit('close'); showActionsDropdown = false" class="dropdown-archive-btn">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-sm"><rect width="20" height="8" x="2" y="3" rx="2"/><path d="M4 11v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-9"/><path d="M10 16h4"/></svg>
              Archive Task
            </button>
            <button @click="emit('delete-task', task.id); emit('close'); showActionsDropdown = false" class="dropdown-delete-btn">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-sm"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
              Delete Task
            </button>
          </div>
        </div>
      </div>

      <div class="task-editor-scrollable-area">
        <!-- Task Title Input -->
        <div class="task-title-container">
        <input 
          v-model="task.title" 
          type="text" 
          class="task-title-input" 
          placeholder="Input Task Name..."
        />
      </div>

      <!-- Properties Table / List -->
      <div class="task-properties-list">
        
        <!-- Row 1: Date Started -->
        <div class="property-row">
          <div class="property-label">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-sm"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <span>Date Started</span>
          </div>
          <div class="property-control-wrapper property-dropdown-wrapper">
            <div 
              class="property-value" 
              :class="{ 'is-placeholder': !startDateVal }"
              @click.stop="showStartedCalendar = !showStartedCalendar; showDueCalendar = false; showPriorityDropdown = false; showSegmenDropdown = false"
            >
              {{ startDateVal ? formatDateString(startDateVal) : 'Select Date' }}
            </div>
            
            <!-- Date Started Mini Calendar -->
            <div v-if="showStartedCalendar" class="mini-calendar-popover" @click.stop>
              <div class="popover-month-selector">
                <button class="arrow-btn" @click="changeMonth('started', -1)">
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-xs"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
                <span class="month-year-title">{{ monthNames[startedMonth] }} {{ startedYear }}</span>
                <button class="arrow-btn" @click="changeMonth('started', 1)">
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-xs"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
              </div>
              <div class="popover-grid">
                <div v-for="day in dayNames" :key="day" class="grid-header-day">{{ day }}</div>
                <div 
                  v-for="cell in startedCells" 
                  :key="cell.date.toISOString()"
                  class="grid-day-cell"
                  :class="{ 
                    'other-month': !cell.isCurrentMonth,
                    'is-start': isSelectedStart(cell.date),
                    'is-end': isSelectedEnd(cell.date),
                    'in-range': isInRange(cell.date),
                    'selected': isSelectedStart(cell.date) || isSelectedEnd(cell.date)
                  }"
                  @click="selectStartDate(cell.date)"
                >
                  {{ cell.day }}
                </div>
              </div>
              <div class="popover-footer">
                <button class="clear-date-btn" @click="clearStartDate">Clear</button>
              </div>
            </div>
          </div>
        </div>

        <!-- Row 2: Due Date -->
        <div class="property-row">
          <div class="property-label">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-sm"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <span>Due Date</span>
          </div>
          <div class="property-control-wrapper property-dropdown-wrapper">
            <div 
              class="property-value" 
              :class="{ 'is-placeholder': !dueDateVal }"
              @click.stop="showDueCalendar = !showDueCalendar; showStartedCalendar = false; showPriorityDropdown = false; showSegmenDropdown = false"
            >
              {{ dueDateVal ? formatDateString(dueDateVal) : 'Select Due Date' }}
            </div>
            
            <!-- Due Date Mini Calendar -->
            <div v-if="showDueCalendar" class="mini-calendar-popover" @click.stop>
              <div class="popover-month-selector">
                <button class="arrow-btn" @click="changeMonth('due', -1)">
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-xs"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
                <span class="month-year-title">{{ monthNames[dueMonth] }} {{ dueYear }}</span>
                <button class="arrow-btn" @click="changeMonth('due', 1)">
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-xs"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
              </div>
              <div class="popover-grid">
                <div v-for="day in dayNames" :key="day" class="grid-header-day">{{ day }}</div>
                <div 
                  v-for="cell in dueCells" 
                  :key="cell.date.toISOString()"
                  class="grid-day-cell"
                  :class="{ 
                    'other-month': !cell.isCurrentMonth,
                    'is-start': isSelectedStart(cell.date),
                    'is-end': isSelectedEnd(cell.date),
                    'in-range': isInRange(cell.date),
                    'selected': isSelectedStart(cell.date) || isSelectedEnd(cell.date)
                  }"
                  @click="selectDueDate(cell.date)"
                >
                  {{ cell.day }}
                </div>
              </div>
              <div class="popover-footer">
                <button class="clear-date-btn" @click="clearDueDate">Clear</button>
              </div>
            </div>
          </div>
        </div>

        <!-- Row 3: Priorities -->
        <div class="property-row">
          <div class="property-label">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-sm"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            <span>Priorities</span>
          </div>
          <div class="property-control-wrapper property-dropdown-wrapper">
            <div 
              class="property-value"
              :class="{ 'is-placeholder': !task.priority }"
              @click.stop="showPriorityDropdown = !showPriorityDropdown; showStartedCalendar = false; showDueCalendar = false; showSegmenDropdown = false"
            >
              <span v-if="task.priority" class="priority-badge" :class="task.priority.toLowerCase()">
                <span class="badge-dot" :class="task.priority.toLowerCase()"></span>
                {{ task.priority }}
              </span>
              <span v-else>Select Options</span>
            </div>

            <!-- Priority Dropdown -->
            <div v-if="showPriorityDropdown" class="property-menu-dropdown">
              <div 
                v-for="p in ['High', 'Medium', 'Low', '']" 
                :key="p" 
                class="menu-dropdown-item" 
                :class="{ active: task.priority === p }"
                @click="selectPriority(p)"
              >
                <span class="priority-dot" :class="p ? p.toLowerCase() : 'none'"></span>
                <span>{{ p || 'None' }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Row 4: Segmen -->
        <div class="property-row">
          <div class="property-label">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-sm"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
            <span>Segmen</span>
          </div>
          <div class="property-control-wrapper property-dropdown-wrapper">
            <div 
              class="property-value"
              :class="{ 'is-placeholder': !currentGroupName }"
              @click.stop="showSegmenDropdown = !showSegmenDropdown; showStartedCalendar = false; showDueCalendar = false; showPriorityDropdown = false"
            >
              {{ currentGroupName || 'Select Options' }}
            </div>

            <!-- Segment/Group Dropdown -->
            <div v-if="showSegmenDropdown" class="property-menu-dropdown">
              <div 
                v-for="group in groups" 
                :key="group.id" 
                class="menu-dropdown-item"
                :class="{ active: group.id === activeGroupId }"
                @click="selectSegment(group.id)"
              >
                <span>{{ group.name }}</span>
              </div>
            </div>
          </div>
        </div>

      </div>

      <!-- Rich Text Editor Section -->
      <div class="task-editor-body-section">
        
        <!-- Editor Toolbar -->
        <div class="editor-toolbar">
          <div class="editor-toolbar-inner">
            <!-- Undo / Redo -->
            <button 
              class="toolbar-btn" 
              @click="editor?.chain().focus().undo().run()" 
              :disabled="!editor?.can().undo()" 
              title="Undo"
            >
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 7v6h6"></path>
                <path d="M21 17a9 9 0 0 0-9-9 9 9 0 0 0-6 2.3L3 13"></path>
              </svg>
            </button>
            <button 
              class="toolbar-btn" 
              @click="editor?.chain().focus().redo().run()" 
              :disabled="!editor?.can().redo()" 
              title="Redo"
            >
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 7v6h-6"></path>
                <path d="M3 17a9 9 0 0 1 9-9 9 9 0 0 1 6 2.3l3 2.7"></path>
              </svg>
            </button>

            <div class="toolbar-separator"></div>

            <!-- Text Style Dropdown -->
            <div class="toolbar-dropdown">
              <button class="dropdown-trigger" @click="showTextDropdown = !showTextDropdown">
                <span>{{ currentTextStyle }}</span>
                <svg class="caret-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
              <div v-if="showTextDropdown" class="dropdown-menu">
                <button class="dropdown-item" @click="setTextStyle('paragraph')" :class="{ 'is-active': currentTextStyle === 'Normal text' }">Normal text</button>
                <button class="dropdown-item h1-item" @click="setTextStyle('h1')" :class="{ 'is-active': currentTextStyle === 'Heading 1' }">Heading 1</button>
                <button class="dropdown-item h2-item" @click="setTextStyle('h2')" :class="{ 'is-active': currentTextStyle === 'Heading 2' }">Heading 2</button>
                <button class="dropdown-item h3-item" @click="setTextStyle('h3')" :class="{ 'is-active': currentTextStyle === 'Heading 3' }">Heading 3</button>
              </div>
            </div>

            <!-- Lists Style Dropdown -->
            <div class="toolbar-dropdown">
              <button class="dropdown-trigger px-2" @click="showListDropdown = !showListDropdown" title="Lists">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="list-icon">
                  <line x1="8" y1="6" x2="21" y2="6"></line>
                  <line x1="8" y1="12" x2="21" y2="12"></line>
                  <line x1="8" y1="18" x2="21" y2="18"></line>
                  <line x1="3" y1="6" x2="3.01" y2="6"></line>
                  <line x1="3" y1="12" x2="3.01" y2="12"></line>
                  <line x1="3" y1="18" x2="3.01" y2="18"></line>
                </svg>
                <svg class="caret-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
              <div v-if="showListDropdown" class="dropdown-menu">
                <button class="dropdown-item" @click="toggleList('bullet')" :class="{ 'is-active': editor?.isActive('bulletList') }">Bullet list</button>
                <button class="dropdown-item" @click="toggleList('ordered')" :class="{ 'is-active': editor?.isActive('orderedList') }">Ordered list</button>
              </div>
            </div>

            <!-- Text Color Picker -->
            <div class="color-picker-wrapper">
              <button class="color-picker-trigger" title="Text Color">
                <div class="color-indicator" :style="{ backgroundColor: textColor }"></div>
                <input type="color" @input="onColorChange($event)" :value="textColor" class="color-input-hidden" />
                <svg class="caret-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
            </div>

            <div class="toolbar-separator"></div>

            <!-- Bold, Italic, Underline, Strike -->
            <button 
              class="toolbar-btn" 
              :class="{ 'is-active': editor?.isActive('bold') }" 
              @click="editor?.chain().focus().toggleBold().run()" 
              title="Bold"
            >
              <strong>B</strong>
            </button>
            <button 
              class="toolbar-btn" 
              :class="{ 'is-active': editor?.isActive('italic') }" 
              @click="editor?.chain().focus().toggleItalic().run()" 
              title="Italic"
            >
              <em>I</em>
            </button>
            <button 
              class="toolbar-btn" 
              :class="{ 'is-active': editor?.isActive('underline') }" 
              @click="editor?.chain().focus().toggleUnderline().run()" 
              title="Underline"
            >
              <u>U</u>
            </button>
            <button 
              class="toolbar-btn" 
              :class="{ 'is-active': editor?.isActive('strike') }" 
              @click="editor?.chain().focus().toggleStrike().run()" 
              title="Strikethrough"
            >
              <s>S</s>
            </button>

            <div class="toolbar-separator"></div>

            <!-- Inline Code, Highlight -->
            <button 
              class="toolbar-btn font-mono text-xs" 
              :class="{ 'is-active': editor?.isActive('code') }" 
              @click="editor?.chain().focus().toggleCode().run()" 
              title="Code Inline"
            >
              &lt;&gt;
            </button>
            <button 
              class="toolbar-btn" 
              :class="{ 'is-active': editor?.isActive('highlight') }" 
              @click="editor?.chain().focus().toggleHighlight().run()" 
              title="Highlight"
            >
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="highlight-icon">
                <path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z"></path>
                <path d="M12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8z"></path>
              </svg>
            </button>

            <div class="toolbar-separator"></div>

            <!-- Link, Image, Codeblock, Blockquote, Divider -->
            <button 
              class="toolbar-btn" 
              :class="{ 'is-active': editor?.isActive('link') }" 
              @click="setLink" 
              title="Insert Link"
            >
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
              </svg>
            </button>
            <button 
              class="toolbar-btn" 
              @click="addImage" 
              title="Insert Image"
            >
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                <polyline points="21 15 16 10 5 21"></polyline>
              </svg>
            </button>
            <button 
              class="toolbar-btn" 
              :class="{ 'is-active': editor?.isActive('codeBlock') }" 
              @click="editor?.chain().focus().toggleCodeBlock().run()" 
              title="Code Block"
            >
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="16 18 22 12 16 6"></polyline>
                <polyline points="8 6 2 12 8 18"></polyline>
              </svg>
            </button>
            <button 
              class="toolbar-btn" 
              :class="{ 'is-active': editor?.isActive('blockquote') }" 
              @click="editor?.chain().focus().toggleBlockquote().run()" 
              title="Blockquote"
              style="transform: scaleX(-1);"
            >
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
              </svg>
            </button>
            <button 
              class="toolbar-btn" 
              @click="editor?.chain().focus().setHorizontalRule().run()" 
              title="Horizontal Line"
            >
              —
            </button>
          </div>
        </div>

        <!-- Tiptap Canvas -->
        <div class="editor-content-canvas">
          <EditorContent :editor="editor" class="tiptap-editor-body" />
        </div>
      </div>

      </div>

      <!-- Attachment Section -->
      <div class="task-attachments-section">
        <div class="attachments-label">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-sm"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
          <span>Attachment File</span>
        </div>
        
        <div class="attachments-row">
          <!-- Add Button (dotted rectangle) -->
          <button class="add-attachment-btn" @click="triggerFileUpload" title="Add Image">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <input 
              ref="fileInput"
              type="file" 
              accept="image/*" 
              class="hidden-file-input"
              @change="handleFileUpload"
            />
          </button>

          <!-- Thumbnail list -->
          <div class="thumbnails-list">
            <div 
              v-for="(img, idx) in task.attachments || []" 
              :key="idx" 
              class="thumbnail-item"
              @click="previewImage = img"
            >
              <img :src="img" class="thumbnail-img" />
              <button class="remove-thumb-btn" @click.stop="removeAttachment(idx)">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-xs"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
              </button>
            </div>
          </div>
        </div>
      </div>

    </div>

    <!-- Big Image Preview Modal -->
    <div v-if="previewImage" class="image-preview-overlay" @click="previewImage = null">
      <div class="preview-container" @click.stop>
        <img :src="previewImage" class="preview-img" />
        <button class="preview-close-btn" @click="previewImage = null">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>
    </div>

  </div>
</template>

<style scoped>
.task-editor-backdrop {
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  background-color: rgba(0, 0, 0, 0.4);
  backdrop-filter: blur(5px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  animation: fadeIn 0.2s ease-out;
}

.task-editor-modal {
  background-color: var(--bg-sidebar);
  border: 1px solid var(--border-sidebar);
  border-radius: 16px;
  width: 90vw;
  max-width: 800px;
  height: 90vh;
  max-height: 850px;
  box-shadow: var(--shadow-lg);
  display: flex;
  flex-direction: column;
  overflow: hidden;
  animation: scaleIn 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
}

@media (max-width: 768px) {
  .task-editor-modal {
    width: 95vw;
    height: 95vh;
    border-radius: 12px;
  }
}

/* Header */
.task-editor-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 24px;
  border-bottom: 1px solid var(--border-color);
  flex-shrink: 0;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 16px;
}

.close-icon-btn, .three-dots-btn {
  background: transparent;
  border: none;
  color: var(--text-secondary);
  cursor: pointer;
  padding: 6px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all var(--transition-fast);
}

.close-icon-btn:hover, .three-dots-btn:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.tandai-selesai-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 14px;
  background-color: var(--bg-hover);
  border: 1px solid var(--border-color);
  border-radius: 20px;
  color: var(--text-secondary);
  font-size: 13.5px;
  font-weight: 550;
  cursor: pointer;
  transition: all var(--transition-normal);
}

.tandai-selesai-btn:hover {
  background-color: var(--border-sidebar);
}

.tandai-selesai-btn.is-completed {
  background-color: #dcfce7;
  color: #15803d;
  border-color: #bbf7d0;
}

[data-theme='dark'] .tandai-selesai-btn.is-completed {
  background-color: rgba(22, 163, 74, 0.2);
  color: #4ade80;
  border-color: rgba(22, 163, 74, 0.3);
}

.tandai-selesai-btn .check-icon {
  width: 13px;
  height: 13px;
}

/* Actions Dropdown */
.actions-dropdown-wrapper {
  position: relative;
}

.actions-dropdown {
  position: absolute;
  top: 100%;
  right: 0;
  background-color: var(--bg-sidebar);
  border: 1px solid var(--border-sidebar);
  border-radius: 8px;
  box-shadow: var(--shadow-md);
  padding: 4px;
  z-index: 200;
  min-width: 140px;
}

.dropdown-archive-btn {
  width: 100%;
  padding: 8px 12px;
  border-radius: 6px;
  font-size: 13px;
  color: var(--text-secondary);
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  background: transparent;
  border: none;
  transition: background-color var(--transition-fast);
}

.dropdown-archive-btn:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.dropdown-delete-btn {
  width: 100%;
  padding: 8px 12px;
  border-radius: 6px;
  font-size: 13px;
  color: #ef4444;
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  background: transparent;
  border: none;
  transition: background-color var(--transition-fast);
}

.dropdown-delete-btn:hover {
  background-color: rgba(239, 68, 68, 0.08);
}

/* Title */
.task-title-container {
  padding: 24px 32px 12px 32px;
  flex-shrink: 0;
}

.task-title-input {
  width: 100%;
  border: none;
  background: transparent;
  font-size: 26px;
  font-weight: 750;
  color: var(--text-primary);
  outline: none;
}

.task-title-input::placeholder {
  color: var(--text-muted);
}

/* Properties List */
.task-properties-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 0 32px 20px 32px;
  border-bottom: 1px solid var(--border-color);
  flex-shrink: 0;
}

.property-row {
  display: flex;
  align-items: center;
  height: 32px;
}

.property-label {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 160px;
  color: var(--text-muted);
  font-size: 13.5px;
  flex-shrink: 0;
}

.property-label .icon-sm {
  width: 16px;
  height: 16px;
  color: var(--text-muted);
}

.property-control-wrapper {
  position: relative;
  flex: 1;
  display: flex;
  align-items: center;
}

.property-value {
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 13.5px;
  color: var(--text-primary);
  cursor: pointer;
  transition: background-color var(--transition-fast);
  user-select: none;
  display: flex;
  align-items: center;
}

.property-value:hover {
  background-color: var(--bg-hover);
}

.property-value.is-placeholder {
  color: var(--text-muted);
  font-style: italic;
}

/* Priority Badges */
.priority-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-weight: 500;
}

.priority-badge.high { color: #dc2626; }
.priority-badge.medium { color: #d97706; }
.priority-badge.low { color: #16a34a; }

.badge-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
}

.badge-dot.high { background-color: #ef4444; }
.badge-dot.medium { background-color: #f97316; }
.badge-dot.low { background-color: #22c55e; }

/* Custom Mini Calendar Popover */
.mini-calendar-popover {
  position: absolute;
  top: calc(100% + 6px);
  left: 0;
  background-color: var(--bg-sidebar);
  border: 1px solid var(--border-sidebar);
  border-radius: 10px;
  box-shadow: var(--shadow-lg);
  padding: 12px;
  z-index: 150;
  width: 250px;
  display: flex;
  flex-direction: column;
  animation: dropdownFade 0.15s ease-out;
}

.popover-month-selector {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
}

.arrow-btn {
  background: transparent;
  border: none;
  color: var(--text-secondary);
  cursor: pointer;
  padding: 4px;
  border-radius: 4px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.arrow-btn:hover {
  background-color: var(--bg-hover);
}

.month-year-title {
  font-size: 13px;
  font-weight: 600;
  color: var(--text-primary);
}

.popover-grid {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 2px;
  margin-bottom: 8px;
}

.grid-header-day {
  text-align: center;
  font-size: 10px;
  font-weight: 600;
  color: var(--text-muted);
  padding: 4px 0;
}

.grid-day-cell {
  aspect-ratio: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 11px;
  border-radius: 4px;
  cursor: pointer;
  color: var(--text-primary);
  transition: all var(--transition-fast);
}

.grid-day-cell:hover:not(.selected) {
  background-color: var(--bg-hover);
}

.grid-day-cell.other-month {
  color: var(--text-muted);
  opacity: 0.4;
}

.grid-day-cell.selected {
  background-color: var(--accent-color);
  color: white;
  font-weight: 600;
}

.grid-day-cell.is-start {
  background-color: var(--accent-color) !important;
  color: white !important;
  border-radius: 4px 0 0 4px !important;
}

.grid-day-cell.is-end {
  background-color: var(--accent-color) !important;
  color: white !important;
  border-radius: 0 4px 4px 0 !important;
}

.grid-day-cell.is-start.is-end {
  border-radius: 4px !important;
}

.grid-day-cell.in-range {
  background-color: rgba(59, 130, 246, 0.15);
  border-radius: 0;
}

[data-theme='dark'] .grid-day-cell.in-range {
  background-color: rgba(59, 130, 246, 0.25);
}

.popover-footer {
  border-top: 1px solid var(--border-color);
  padding-top: 8px;
  display: flex;
  justify-content: flex-end;
}

.clear-date-btn {
  background: transparent;
  border: none;
  font-size: 11px;
  color: #ef4444;
  cursor: pointer;
  padding: 4px 8px;
  border-radius: 4px;
}

.clear-date-btn:hover {
  background-color: rgba(239, 68, 68, 0.08);
}

/* Property Dropdown Menus */
.property-menu-dropdown {
  position: absolute;
  top: calc(100% + 4px);
  left: 0;
  background-color: var(--bg-sidebar);
  border: 1px solid var(--border-sidebar);
  border-radius: 8px;
  box-shadow: var(--shadow-md);
  padding: 4px;
  z-index: 150;
  min-width: 130px;
  display: flex;
  flex-direction: column;
  gap: 2px;
  animation: dropdownFade 0.15s ease-out;
}

.menu-dropdown-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 12px;
  border-radius: 6px;
  font-size: 13px;
  color: var(--text-primary);
  cursor: pointer;
  transition: background-color var(--transition-fast);
}

.menu-dropdown-item:hover {
  background-color: var(--bg-hover);
}

.menu-dropdown-item.active {
  background-color: var(--bg-hover);
  font-weight: 550;
}

.priority-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  flex-shrink: 0;
}

.priority-dot.high { background-color: #ef4444; }
.priority-dot.medium { background-color: #f97316; }
.priority-dot.low { background-color: #22c55e; }
.priority-dot.none { background-color: #94a3b8; }

/* Rich Text Editor Body Section */
.task-editor-scrollable-area {
  flex: 1;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
}

.task-editor-body-section {
  flex: 1;
  display: flex;
  flex-direction: column;
}

.editor-toolbar {
  border-bottom: 1px solid var(--border-color);
  background-color: var(--bg-sidebar);
  padding: 6px 16px;
  flex-shrink: 0;
  overflow: visible;
  position: sticky;
  top: 0;
  z-index: 20;
}

.editor-toolbar-inner {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 4px;
}

.toolbar-btn {
  height: 28px;
  padding: 0 8px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text-secondary);
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: all var(--transition-fast);
}

.toolbar-btn:hover:not(:disabled) {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.toolbar-btn:disabled {
  opacity: 0.3;
  cursor: not-allowed;
}

.toolbar-btn.is-active {
  background-color: rgba(59, 130, 246, 0.08);
  color: #2563eb;
  font-weight: 600;
}

[data-theme="dark"] .toolbar-btn.is-active {
  background-color: rgba(59, 130, 246, 0.18);
  color: #60a5fa;
}

.toolbar-btn svg {
  width: 14px;
  height: 14px;
}

.toolbar-separator {
  width: 1px;
  height: 16px;
  background-color: var(--border-color);
  margin: 0 4px;
  flex-shrink: 0;
}

.toolbar-dropdown {
  position: relative;
}

.dropdown-trigger {
  height: 28px;
  padding: 0 8px 0 10px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  gap: 4px;
  color: var(--text-secondary);
  font-size: 12.5px;
  font-weight: 500;
  cursor: pointer;
  transition: background-color var(--transition-fast);
}

.dropdown-trigger:hover {
  background-color: var(--bg-hover);
}

.caret-icon {
  width: 12px;
  height: 12px;
  opacity: 0.7;
}

.list-icon {
  width: 14px;
  height: 14px;
}

.dropdown-menu {
  position: absolute;
  top: 100%;
  left: 0;
  background-color: var(--bg-sidebar);
  border: 1px solid var(--border-sidebar);
  border-radius: 6px;
  box-shadow: var(--shadow-md);
  padding: 4px;
  display: flex;
  flex-direction: column;
  gap: 2px;
  z-index: 180;
  min-width: 120px;
}

.dropdown-item {
  width: 100%;
  padding: 6px 12px;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 500;
  color: var(--text-secondary);
  text-align: left;
  cursor: pointer;
  transition: background-color var(--transition-fast);
}

.dropdown-item:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.dropdown-item.is-active {
  background-color: rgba(59, 130, 246, 0.08);
  color: #2563eb;
  font-weight: 600;
}

.h1-item { font-size: 15px; font-weight: 700; }
.h2-item { font-size: 13.5px; font-weight: 600; }
.h3-item { font-size: 12.5px; font-weight: 600; }

.color-picker-wrapper {
  position: relative;
  display: flex;
  align-items: center;
}

.color-picker-trigger {
  height: 28px;
  padding: 0 6px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  gap: 4px;
  cursor: pointer;
  position: relative;
}

.color-picker-trigger:hover {
  background-color: var(--bg-hover);
}

.color-indicator {
  width: 14px;
  height: 14px;
  border-radius: 3px;
  border: 1px solid rgba(0, 0, 0, 0.15);
}

.color-input-hidden {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  opacity: 0;
  cursor: pointer;
}

.editor-content-canvas {
  flex: 1;
  padding: 24px 32px;
}

.tiptap-editor-body {
  width: 100%;
  min-height: 200px;
  outline: none;
}

/* Attachment Section */
.task-attachments-section {
  padding: 20px 32px 32px 32px;
  border-top: 1px solid var(--border-color);
  background-color: var(--bg-sidebar);
  flex-shrink: 0;
}

.attachments-label {
  display: flex;
  align-items: center;
  gap: 8px;
  color: var(--text-primary);
  font-size: 14px;
  font-weight: 600;
  margin-bottom: 12px;
}

.attachments-label .icon-sm {
  width: 16px;
  height: 16px;
}

.attachments-row {
  display: flex;
  align-items: center;
  gap: 16px;
}

.add-attachment-btn {
  width: 60px;
  height: 60px;
  border: 1.5px dashed var(--border-sidebar);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text-muted);
  cursor: pointer;
  background: transparent;
  transition: all var(--transition-fast);
  flex-shrink: 0;
  position: relative;
}

.add-attachment-btn:hover {
  border-color: var(--accent-color);
  color: var(--accent-color);
}

.hidden-file-input {
  display: none;
}

.thumbnails-list {
  display: flex;
  align-items: center;
  gap: 12px;
  overflow-x: auto;
  flex: 1;
}

.thumbnail-item {
  width: 60px;
  height: 60px;
  border-radius: 12px;
  overflow: hidden;
  position: relative;
  border: 1px solid var(--border-color);
  cursor: pointer;
  flex-shrink: 0;
}

.thumbnail-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform var(--transition-normal);
}

.thumbnail-item:hover .thumbnail-img {
  transform: scale(1.08);
}

.remove-thumb-btn {
  position: absolute;
  top: 4px;
  right: 4px;
  background-color: rgba(0, 0, 0, 0.6);
  border-radius: 50%;
  color: white;
  border: none;
  width: 18px;
  height: 18px;
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity var(--transition-fast);
  cursor: pointer;
}

.thumbnail-item:hover .remove-thumb-btn {
  opacity: 1;
}

.remove-thumb-btn:hover {
  background-color: rgba(239, 68, 68, 0.9);
}

/* Image Preview Overlay */
.image-preview-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  background-color: rgba(0, 0, 0, 0.85);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1100;
  animation: fadeIn 0.2s ease-out;
}

.preview-container {
  position: relative;
  max-width: 90%;
  max-height: 90%;
}

.preview-img {
  max-width: 100%;
  max-height: 85vh;
  border-radius: 8px;
  object-fit: contain;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
}

.preview-close-btn {
  position: absolute;
  top: -40px;
  right: 0;
  background: transparent;
  border: none;
  color: white;
  cursor: pointer;
  padding: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: transform var(--transition-fast);
}

.preview-close-btn:hover {
  transform: scale(1.1);
}

/* Icons */
.icon-xs {
  width: 12px;
  height: 12px;
}

.icon-sm {
  width: 16px;
  height: 16px;
}

.icon-md {
  width: 20px;
  height: 20px;
}

/* Animations */
@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes scaleIn {
  from { transform: scale(0.95); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}

@keyframes dropdownFade {
  from { opacity: 0; transform: translateY(-4px); }
  to { opacity: 1; transform: translateY(0); }
}

/* Tiptap Placeholder CSS styling */
:deep(.tiptap p.is-editor-empty:first-child::before) {
  content: attr(data-placeholder);
  float: left;
  color: var(--text-muted);
  pointer-events: none;
  height: 0;
  font-style: italic;
}
</style>
