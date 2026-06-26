<script setup lang="ts">
import { ref, computed, watch } from 'vue'

const props = defineProps<{
  isOpen: boolean
  initialValue: string
}>()

const emit = defineEmits<{
  (e: 'save', value: string): void
  (e: 'close'): void
}>()

const monthNames = [
  'January', 'February', 'March', 'April', 'May', 'June',
  'July', 'August', 'September', 'October', 'November', 'December'
]

const dayNames = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa']

const currentYear = ref(new Date().getFullYear())
const currentMonth = ref(new Date().getMonth()) // 0-11

const startDate = ref<Date | null>(null)
const endDate = ref<Date | null>(null)

// Parse date string like "10 May 2026" or "10 May 2026 → 21 May 2026"
const parseDate = (str: string): Date | null => {
  if (!str || str === 'add due date') return null
  const parsed = Date.parse(str)
  if (!isNaN(parsed)) return new Date(parsed)
  
  // Custom parsing for format like "10 May 2026"
  const parts = str.trim().split(/\s+/)
  if (parts.length === 3) {
    const dayStr = parts[0]
    const monthStr = parts[1]
    const yearStr = parts[2]
    
    if (dayStr && monthStr && yearStr) {
      const day = parseInt(dayStr, 10)
      const monthIndex = monthNames.findIndex(m => m.toLowerCase().startsWith(monthStr.toLowerCase().slice(0, 3)))
      const year = parseInt(yearStr, 10)
      
      if (!isNaN(day) && monthIndex !== -1 && !isNaN(year)) {
        return new Date(year, monthIndex, day)
      }
    }
  }
  return null
}

const formatDate = (date: Date): string => {
  const day = date.getDate()
  const monthName = monthNames[date.getMonth()]
  const month = monthName ? monthName.slice(0, 3) : ''
  const year = date.getFullYear()
  return `${day} ${month} ${year}`
}

// Watch initial value to set state
watch(() => props.isOpen, (newVal) => {
  if (newVal) {
    startDate.value = null
    endDate.value = null
    
    if (props.initialValue && props.initialValue !== 'add due date') {
      const parts = props.initialValue.split(/[→\u2192]/)
      if (parts.length === 2) {
        const startStr = parts[0]?.trim()
        const endStr = parts[1]?.trim()
        if (startStr) startDate.value = parseDate(startStr)
        if (endStr) endDate.value = parseDate(endStr)
      } else if (parts.length === 1) {
        const startStr = parts[0]?.trim()
        if (startStr) startDate.value = parseDate(startStr)
      }
      
      // Focus calendar on start date if available
      if (startDate.value) {
        currentYear.value = startDate.value.getFullYear()
        currentMonth.value = startDate.value.getMonth()
      }
    } else {
      currentYear.value = new Date().getFullYear()
      currentMonth.value = new Date().getMonth()
    }
  }
})

// Calendar calculation
const daysInMonth = computed(() => {
  return new Date(currentYear.value, currentMonth.value + 1, 0).getDate()
})

const startDayOfWeek = computed(() => {
  return new Date(currentYear.value, currentMonth.value, 1).getDay()
})

const prevMonthDays = computed(() => {
  return new Date(currentYear.value, currentMonth.value, 0).getDate()
})

const calendarCells = computed(() => {
  const cells = []
  
  // Prev month filler days
  const startDay = startDayOfWeek.value
  const prevDaysCount = prevMonthDays.value
  for (let i = startDay - 1; i >= 0; i--) {
    const year = currentMonth.value === 0 ? currentYear.value - 1 : currentYear.value
    const month = currentMonth.value === 0 ? 11 : currentMonth.value - 1
    cells.push({
      day: prevDaysCount - i,
      month,
      year,
      isCurrentMonth: false,
      date: new Date(year, month, prevDaysCount - i)
    })
  }
  
  // Current month days
  const count = daysInMonth.value
  for (let i = 1; i <= count; i++) {
    cells.push({
      day: i,
      month: currentMonth.value,
      year: currentYear.value,
      isCurrentMonth: true,
      date: new Date(currentYear.value, currentMonth.value, i)
    })
  }
  
  // Next month filler days
  const remaining = 42 - cells.length
  for (let i = 1; i <= remaining; i++) {
    const year = currentMonth.value === 11 ? currentYear.value + 1 : currentYear.value
    const month = currentMonth.value === 11 ? 0 : currentMonth.value + 1
    cells.push({
      day: i,
      month,
      year,
      isCurrentMonth: false,
      date: new Date(year, month, i)
    })
  }
  
  return cells
})

const handlePrevMonth = () => {
  if (currentMonth.value === 0) {
    currentMonth.value = 11
    currentYear.value--
  } else {
    currentMonth.value--
  }
}

const handleNextMonth = () => {
  if (currentMonth.value === 11) {
    currentMonth.value = 0
    currentYear.value++
  } else {
    currentMonth.value++
  }
}

const selectDate = (date: Date) => {
  if (!startDate.value || (startDate.value && endDate.value)) {
    startDate.value = date
    endDate.value = null
  } else {
    if (date < startDate.value) {
      startDate.value = date
    } else {
      endDate.value = date
    }
  }
}

const isSameDay = (d1: Date | null, d2: Date) => {
  if (!d1) return false
  return d1.getFullYear() === d2.getFullYear() &&
         d1.getMonth() === d2.getMonth() &&
         d1.getDate() === d2.getDate()
}

const isSelectedStart = (date: Date) => isSameDay(startDate.value, date)
const isSelectedEnd = (date: Date) => isSameDay(endDate.value, date)

const isInRange = (date: Date) => {
  if (!startDate.value || !endDate.value) return false
  return date > startDate.value && date < endDate.value
}

const isToday = (date: Date) => {
  const today = new Date()
  return today.getFullYear() === date.getFullYear() &&
         today.getMonth() === date.getMonth() &&
         today.getDate() === date.getDate()
}

const handleApply = () => {
  if (startDate.value && endDate.value) {
    emit('save', `${formatDate(startDate.value)} → ${formatDate(endDate.value)}`)
  } else if (startDate.value) {
    emit('save', `${formatDate(startDate.value)} → ${formatDate(startDate.value)}`)
  } else {
    emit('save', 'add due date')
  }
}

const handleClear = () => {
  emit('save', 'add due date')
}

const handleCancel = () => {
  emit('close')
}
</script>

<template>
  <div v-if="isOpen" class="calendar-modal-backdrop" @click="handleCancel">
    <div class="calendar-modal-content" @click.stop>
      <!-- Header -->
      <div class="calendar-header">
        <div class="calendar-title-sec">
          <h3>Select Date Range</h3>
          <p class="calendar-subtitle">
            <span v-if="startDate">{{ formatDate(startDate) }}</span>
            <span v-else class="placeholder">Start date</span>
            <span class="arrow-separator">→</span>
            <span v-if="endDate">{{ formatDate(endDate) }}</span>
            <span v-else class="placeholder">End date</span>
          </p>
        </div>
        <button class="close-btn" @click="handleCancel">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-sm"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>

      <!-- Month / Year Selector -->
      <div class="calendar-month-selector">
        <button class="nav-arrow" @click="handlePrevMonth">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-sm"><polyline points="15 18 9 12 15 6"/></svg>
        </button>
        <span class="month-year-label">{{ monthNames[currentMonth] }} {{ currentYear }}</span>
        <button class="nav-arrow" @click="handleNextMonth">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-sm"><polyline points="9 18 15 12 9 6"/></svg>
        </button>
      </div>

      <!-- Calendar Grid -->
      <div class="calendar-grid">
        <!-- Week names -->
        <div v-for="day in dayNames" :key="day" class="grid-header-cell">
          {{ day }}
        </div>
        <!-- Days -->
        <div
          v-for="cell in calendarCells"
          :key="cell.date.toISOString()"
          class="grid-day-cell"
          :class="{
            'other-month': !cell.isCurrentMonth,
            'is-start': isSelectedStart(cell.date),
            'is-end': isSelectedEnd(cell.date),
            'in-range': isInRange(cell.date),
            'is-today': isToday(cell.date)
          }"
          @click="selectDate(cell.date)"
        >
          <span class="day-number">{{ cell.day }}</span>
        </div>
      </div>

      <!-- Footer Action Buttons -->
      <div class="calendar-footer">
        <button class="action-btn clear-btn" @click="handleClear">Clear</button>
        <div class="footer-right">
          <button class="action-btn cancel-btn" @click="handleCancel">Cancel</button>
          <button class="action-btn apply-btn" @click="handleApply">Apply</button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.calendar-modal-backdrop {
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  background-color: rgba(0, 0, 0, 0.4);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  animation: fadeIn 0.2s ease-out;
}

.calendar-modal-content {
  background-color: var(--bg-app);
  border: 1px solid var(--border-color);
  border-radius: 12px;
  width: 100%;
  max-width: 380px;
  box-shadow: var(--shadow-lg);
  display: flex;
  flex-direction: column;
  overflow: hidden;
  animation: scaleIn 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.calendar-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  padding: 16px 20px;
  border-bottom: 1px solid var(--border-color);
}

.calendar-title-sec h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
  color: var(--text-primary);
}

.calendar-subtitle {
  margin: 4px 0 0 0;
  font-size: 13px;
  color: var(--text-secondary);
  display: flex;
  align-items: center;
  gap: 8px;
}

.placeholder {
  color: var(--text-muted);
}

.arrow-separator {
  color: var(--text-muted);
}

.close-btn {
  background: transparent;
  border: none;
  color: var(--text-muted);
  cursor: pointer;
  padding: 4px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all var(--transition-fast);
}

.close-btn:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.calendar-month-selector {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 20px;
}

.nav-arrow {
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

.nav-arrow:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.month-year-label {
  font-size: 14px;
  font-weight: 600;
  color: var(--text-primary);
}

.calendar-grid {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 2px;
  padding: 0 16px 16px 16px;
}

.grid-header-cell {
  text-align: center;
  font-size: 12px;
  font-weight: 600;
  color: var(--text-muted);
  padding: 8px 0;
}

.grid-day-cell {
  aspect-ratio: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 13px;
  color: var(--text-primary);
  border-radius: 6px;
  cursor: pointer;
  position: relative;
  user-select: none;
  transition: all var(--transition-fast);
}

.grid-day-cell:hover:not(.is-start):not(.is-end) {
  background-color: var(--bg-hover);
}

.grid-day-cell.other-month {
  color: var(--text-muted);
  opacity: 0.5;
}

.grid-day-cell.is-today .day-number {
  font-weight: bold;
  box-shadow: 0 0 0 2px var(--accent-color);
  border-radius: 50%;
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Range Styles */
.grid-day-cell.is-start {
  background-color: var(--accent-color) !important;
  color: white !important;
  border-radius: 6px 0 0 6px;
}

.grid-day-cell.is-end {
  background-color: var(--accent-color) !important;
  color: white !important;
  border-radius: 0 6px 6px 0;
}

.grid-day-cell.is-start.is-end {
  border-radius: 6px;
}

.grid-day-cell.in-range {
  background-color: rgba(59, 130, 246, 0.15);
  border-radius: 0;
}

[data-theme='dark'] .grid-day-cell.in-range {
  background-color: rgba(59, 130, 246, 0.25);
}

.day-number {
  position: relative;
  z-index: 2;
}

.calendar-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 20px;
  border-top: 1px solid var(--border-color);
  background-color: var(--bg-sidebar);
}

.footer-right {
  display: flex;
  gap: 8px;
}

.action-btn {
  padding: 6px 12px;
  font-size: 13px;
  font-weight: 500;
  border-radius: 6px;
  cursor: pointer;
  border: 1px solid transparent;
  transition: all var(--transition-fast);
}

.clear-btn {
  background: transparent;
  color: #ef4444;
  border-color: transparent;
}

.clear-btn:hover {
  background-color: rgba(239, 68, 68, 0.08);
}

.cancel-btn {
  background: transparent;
  color: var(--text-secondary);
  border-color: var(--border-color);
}

.cancel-btn:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.apply-btn {
  background-color: var(--accent-color);
  color: white;
}

.apply-btn:hover {
  background-color: var(--accent-color-hover, #2563eb);
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes scaleIn {
  from { transform: scale(0.95); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}
</style>
