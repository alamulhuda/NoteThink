<script setup lang="ts">
import { ref, computed, nextTick } from 'vue'

const props = withDefaults(
  defineProps<{
    currentViewTitle: string
    searchQuery: string
    isDark: boolean
    isEditable?: boolean
  }>(),
  {
    isEditable: false
  }
)

const emit = defineEmits<{
  (e: 'update:searchQuery', val: string): void
  (e: 'toggle-theme'): void
  (e: 'open-sidebar'): void
  (e: 'rename-title', newTitle: string): void
}>()

const isEditing = ref(false)
const editingTitle = ref('')
const titleInputRef = ref<HTMLInputElement | null>(null)

const startEditing = async () => {
  editingTitle.value = props.currentViewTitle
  isEditing.value = true
  await nextTick()
  titleInputRef.value?.focus()
}

const saveTitle = () => {
  if (!isEditing.value) return
  const title = editingTitle.value.trim()
  if (title && title !== props.currentViewTitle) {
    emit('rename-title', title)
  }
  isEditing.value = false
}

const localSearchQuery = computed({
  get: () => props.searchQuery,
  set: (val) => emit('update:searchQuery', val)
})
</script>

<template>
  <header class="app-header">
    <div class="header-left">
      <!-- Mobile Menu Hamburger Toggle -->
      <button class="mobile-toggle-btn" @click="emit('open-sidebar')" aria-label="Open sidebar">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="3" y1="12" x2="21" y2="12"></line>
          <line x1="3" y1="6" x2="21" y2="6"></line>
          <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
      </button>
      
      <input 
        v-if="isEditable && isEditing"
        ref="titleInputRef"
        v-model="editingTitle"
        type="text"
        class="edit-title-input"
        @keyup.enter="saveTitle"
        @blur="saveTitle"
      />
      <template v-else>
        <h1 class="header-title">{{ currentViewTitle }}</h1>
        <button v-if="isEditable" class="edit-title-btn" @click="startEditing" aria-label="Rename title">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="edit-icon">
            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" />
          </svg>
        </button>
      </template>
    </div>

    <div class="header-center">
      <div class="header-search-box">
        <input 
          v-model="localSearchQuery" 
          type="text" 
          placeholder="Search note or anything" 
          class="search-input"
        />
        <svg class="search-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
      </div>
    </div>

    <div class="header-right">
      <!-- Dynamic Dark Mode Toggle -->
      <button class="theme-toggle" @click="emit('toggle-theme')" :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'">
        <!-- Sun Icon (Light Mode active, click for Dark) -->
        <svg v-if="isDark" class="theme-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="5"></circle>
          <line x1="12" y1="1" x2="12" y2="3"></line>
          <line x1="12" y1="21" x2="12" y2="23"></line>
          <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
          <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
          <line x1="1" y1="12" x2="3" y2="12"></line>
          <line x1="21" y1="12" x2="23" y2="12"></line>
          <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
          <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
        </svg>
        <!-- Moon Icon (Dark Mode active, click for Light) -->
        <svg v-else class="theme-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
        </svg>
      </button>
    </div>
  </header>
</template>

<style scoped>
.app-header {
  height: 64px;
  border-bottom: 1px solid var(--border-sidebar);
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 24px;
  background-color: var(--bg-sidebar);
  transition: background-color var(--transition-normal), border-color var(--transition-normal);
  flex-shrink: 0;
  position: relative;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 16px;
  flex-shrink: 0;
  z-index: 2;
}

.mobile-toggle-btn {
  display: none;
  width: 36px;
  height: 36px;
  border-radius: 8px;
  align-items: center;
  justify-content: center;
  color: var(--text-secondary);
  cursor: pointer;
}

.mobile-toggle-btn:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.mobile-toggle-btn svg {
  width: 20px;
  height: 20px;
}

@media (max-width: 768px) {
  .mobile-toggle-btn {
    display: flex;
  }
}

.header-title {
  font-size: 18px;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0;
  letter-spacing: -0.02em;
}

.header-center {
  position: absolute;
  left: 50%;
  transform: translateX(-50%);
  width: 100%;
  max-width: 480px;
  display: flex;
  justify-content: center;
  padding: 0 16px;
  z-index: 1;
}

.header-search-box {
  position: relative;
  width: 100%;
  display: flex;
  align-items: center;
}

.search-input {
  width: 100%;
  height: 36px;
  border-radius: 9999px;
  border: 1px solid transparent;
  background-color: var(--bg-workspace-btn);
  padding: 0 40px 0 18px;
  color: var(--text-primary);
  font-size: 13px;
  font-family: inherit;
  font-weight: 500;
  transition: background-color var(--transition-fast), border-color var(--transition-fast), box-shadow var(--transition-fast);
}

.search-input::placeholder {
  color: var(--text-muted);
  font-weight: 400;
}

.search-input:focus {
  outline: none;
  background-color: var(--bg-app);
  border-color: var(--primary-color);
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.search-icon {
  position: absolute;
  right: 16px;
  width: 16px;
  height: 16px;
  color: var(--text-muted);
  pointer-events: none;
  transition: color var(--transition-fast);
}

.search-input:focus + .search-icon {
  color: var(--primary-color);
}

@media (max-width: 768px) {
  .header-center {
    position: static;
    transform: none;
    max-width: 180px;
    padding: 0;
  }
}

.theme-toggle {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text-secondary);
  cursor: pointer;
  transition: background-color var(--transition-fast), color var(--transition-fast);
}

.theme-toggle:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.theme-icon {
  width: 20px;
  height: 20px;
}

.edit-title-btn {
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

.header-left:hover .edit-title-btn {
  opacity: 1;
}

.edit-title-btn:hover {
  color: var(--text-primary);
  background-color: var(--bg-hover);
}

.edit-title-btn svg {
  width: 14px;
  height: 14px;
}

.edit-title-input {
  font-size: 18px;
  font-weight: 700;
  color: var(--text-primary);
  background-color: var(--bg-workspace-btn);
  border: 1px solid var(--border-color);
  border-radius: 6px;
  padding: 4px 8px;
  outline: none;
  font-family: inherit;
  width: auto;
  max-width: 250px;
}

.edit-title-input:focus {
  border-color: var(--accent-color);
}
</style>
