<script setup lang="ts">
import { ref, onMounted, onUnmounted, nextTick, computed } from 'vue'
import type { Workspace, ProjectItem } from '../../types/sidebar'

const props = withDefaults(
  defineProps<{
    activeId: string
    workspaces: Workspace[]
    activeWorkspaceId: string
    projects: ProjectItem[]
    isOpenMobile?: boolean
  }>(),
  {
    isOpenMobile: false
  }
)

const emit = defineEmits<{
  (e: 'update:activeId', id: string): void
  (e: 'update:activeWorkspaceId', id: string): void
  (e: 'add-project', name: string): void
  (e: 'delete-project', id: string): void
  (e: 'rename-project', id: string, name: string): void
  (e: 'close-mobile'): void
  (e: 'open-archive'): void
}>()

// Project Renaming State & Handlers
const editingProjectId = ref<string | null>(null)
const editingProjectName = ref('')
const editProjectInputRef = ref<HTMLInputElement | null>(null)

const startEditingProject = async (proj: ProjectItem) => {
  editingProjectId.value = proj.id
  editingProjectName.value = proj.name
  await nextTick()
  editProjectInputRef.value?.focus()
}

const saveProjectName = (projId: string) => {
  if (editingProjectId.value !== projId) return
  const name = editingProjectName.value.trim()
  if (name) {
    emit('rename-project', projId, name)
  }
  editingProjectId.value = null
}


// Workspace dropdown state
const showWorkspaceDropdown = ref(false)
const workspaceDropdownRef = ref<HTMLElement | null>(null)

// Project Groups collapse state
const isProjectsExpanded = ref(true)

// Add project input state
const isAddingProject = ref(false)
const newProjectName = ref('')
const newProjectInput = ref<HTMLInputElement | null>(null)

// Projects Options dropdown state
const showProjectsDropdown = ref(false)
const projectsDropdownRef = ref<HTMLElement | null>(null)

// Close dropdowns on click outside
const handleClickOutside = (event: MouseEvent) => {
  const target = event.target as HTMLElement
  
  if (showWorkspaceDropdown.value && workspaceDropdownRef.value && !workspaceDropdownRef.value.contains(target)) {
    showWorkspaceDropdown.value = false
  }
  
  if (showProjectsDropdown.value && projectsDropdownRef.value && !projectsDropdownRef.value.contains(target)) {
    showProjectsDropdown.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})

const activeWorkspace = computed(() => {
  return props.workspaces.find(w => w.id === props.activeWorkspaceId) || props.workspaces[0]
})

const selectWorkspace = (id: string) => {
  emit('update:activeWorkspaceId', id)
  showWorkspaceDropdown.value = false
}

const toggleProjectsExpanded = () => {
  isProjectsExpanded.value = !isProjectsExpanded.value
}

const startAddingProject = () => {
  isAddingProject.value = true
  isProjectsExpanded.value = true // Ensure expanded when adding
  nextTick(() => {
    newProjectInput.value?.focus()
  })
}

const submitNewProject = () => {
  const name = newProjectName.value.trim()
  if (name) {
    emit('add-project', name)
    newProjectName.value = ''
  }
  isAddingProject.value = false
}

const cancelAddingProject = () => {
  newProjectName.value = ''
  isAddingProject.value = false
}

const selectItem = (id: string) => {
  emit('update:activeId', id)
  // Close mobile sidebar if open
  emit('close-mobile')
}

// Extra helper actions for project dropdown
const collapseAllProjects = () => {
  isProjectsExpanded.value = false
  showProjectsDropdown.value = false
}

const expandAllProjects = () => {
  isProjectsExpanded.value = true
  showProjectsDropdown.value = false
}

const getAvatarStyle = (name: string) => {
  const colors = [
    { bg: 'rgba(59, 130, 246, 0.15)', text: '#3b82f6' }, // Blue
    { bg: 'rgba(16, 185, 129, 0.15)', text: '#10b981' }, // Green
    { bg: 'rgba(139, 92, 246, 0.15)', text: '#8b5cf6' }, // Purple
    { bg: 'rgba(245, 158, 11, 0.15)', text: '#f59e0b' }, // Amber
    { bg: 'rgba(239, 68, 68, 0.15)', text: '#ef4444' }    // Red
  ]
  let sum = 0
  for (let i = 0; i < name.length; i++) {
    sum += name.charCodeAt(i)
  }
  const color = colors[sum % colors.length]
  if (!color) {
    return {
      backgroundColor: 'rgba(59, 130, 246, 0.15)',
      color: '#3b82f6'
    }
  }
  return {
    backgroundColor: color.bg,
    color: color.text
  }
}
</script>

<template>
  <div>
    <!-- Mobile overlay -->
    <div 
      class="sidebar-overlay" 
      :class="{ 'is-active': isOpenMobile }" 
      @click="emit('close-mobile')"
    ></div>

    <aside class="sidebar" :class="{ 'is-open-mobile': isOpenMobile }">
      <!-- Workspace Selector Container -->
      <div class="workspace-section" ref="workspaceDropdownRef">
        <div class="workspace-wrapper">
          <img :src="activeWorkspace?.avatar || '/avatar.png'" class="avatar" alt="Avatar">
          
          <div class="workspace-trigger-container">
            <div class="workspace-trigger" @click="showWorkspaceDropdown = !showWorkspaceDropdown">
              <span class="workspace-name">{{ activeWorkspace?.name }}</span>
              <svg class="chevron-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 12 15 18 9"></polyline>
              </svg>
            </div>

            <!-- Workspace Dropdown Menu -->
            <Transition name="dropdown-slide">
              <div v-if="showWorkspaceDropdown" class="workspace-dropdown">
                <div class="dropdown-header">Workspaces</div>
                <div class="dropdown-list">
                  <div 
                    v-for="ws in workspaces" 
                    :key="ws.id" 
                    class="dropdown-item" 
                    :class="{ 'is-active': ws.id === activeWorkspaceId }"
                    @click="selectWorkspace(ws.id)"
                  >
                    <div class="dropdown-item-content">
                      <div class="dropdown-avatar-initial" :style="getAvatarStyle(ws.name)">
                        {{ ws.name.charAt(0).toUpperCase() }}
                      </div>
                      <span>{{ ws.name }}</span>
                    </div>
                    <svg v-if="ws.id === activeWorkspaceId" class="check-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                  </div>
                </div>
                <div class="dropdown-divider"></div>
                <div class="dropdown-footer-action">
                  <svg class="action-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                  </svg>
                  <span>Add new workspace</span>
                </div>
              </div>
            </Transition>
          </div>
        </div>
      </div>

      <!-- Main Navigation Menu -->
      <nav class="sidebar-nav">
        <div class="menu-label">Main Menu</div>
        
        <ul class="nav-list">
          <li class="nav-item">
            <button 
              class="nav-link" 
              :class="{ 'is-active': activeId === 'dashboard' }"
              @click="selectItem('dashboard')"
            >
              <svg class="nav-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
              </svg>
              <span class="nav-text">Dashboard</span>
            </button>
          </li>
          
          <li class="nav-item">
            <button 
              class="nav-link" 
              :class="{ 'is-active': activeId === 'notes' }"
              @click="selectItem('notes')"
            >
              <svg class="nav-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="16" y1="13" x2="8" y2="13"></line>
                <line x1="16" y1="17" x2="8" y2="17"></line>
                <polyline points="10 9 9 9 8 9"></polyline>
              </svg>
              <span class="nav-text">Notes</span>
            </button>
          </li>
          
          <li class="nav-item">
            <button 
              class="nav-link" 
              @click="emit('open-archive')"
            >
              <svg class="nav-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect width="20" height="8" x="2" y="3" rx="2"/>
                <path d="M4 11v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-9"/>
                <path d="M10 16h4"/>
              </svg>
              <span class="nav-text">Archived</span>
            </button>
          </li>
        </ul>
      </nav>

      <!-- Projects Section -->
      <div class="projects-section">
        <div class="projects-header">
          <button class="projects-toggle" @click="toggleProjectsExpanded" aria-label="Toggle projects list">
            <svg 
              class="chevron-toggle" 
              :class="{ 'is-rotated': isProjectsExpanded }" 
              xmlns="http://www.w3.org/2000/svg" 
              viewBox="0 0 24 24" 
              fill="none" 
              stroke="currentColor" 
              stroke-width="2.5" 
              stroke-linecap="round" 
              stroke-linejoin="round"
            >
              <polyline points="9 18 15 12 9 6"></polyline>
            </svg>
            <span class="header-title">Projects Groups</span>
          </button>
          
          <div class="header-actions">
            <!-- Project Groups Options Button -->
            <div class="options-container" ref="projectsDropdownRef">
              <button class="action-btn" @click="showProjectsDropdown = !showProjectsDropdown" aria-label="Projects menu">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="1"></circle>
                  <circle cx="19" cy="12" r="1"></circle>
                  <circle cx="5" cy="12" r="1"></circle>
                </svg>
              </button>
              <Transition name="dropdown-slide">
                <div v-if="showProjectsDropdown" class="projects-dropdown">
                  <button class="proj-dropdown-item" @click="expandAllProjects">Expand All</button>
                  <button class="proj-dropdown-item" @click="collapseAllProjects">Collapse All</button>
                </div>
              </Transition>
            </div>

            <!-- Add Project Button -->
            <button class="action-btn" @click="startAddingProject" aria-label="Add project">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
              </svg>
            </button>
          </div>
        </div>

        <!-- Dynamic Projects List -->
        <Transition name="collapse-fade">
          <ul v-if="isProjectsExpanded" class="projects-list">
            <li v-for="proj in projects" :key="proj.id" class="project-item">
              <div v-if="editingProjectId === proj.id" class="project-input-wrapper">
                <span class="project-dot"></span>
                <input 
                  v-model="editingProjectName"
                  ref="editProjectInputRef"
                  type="text" 
                  class="project-input"
                  @keyup.enter="saveProjectName(proj.id)"
                  @blur="saveProjectName(proj.id)"
                  @keyup.esc="editingProjectId = null"
                />
              </div>
              <template v-else>
                <button 
                  class="project-link" 
                  :class="{ 'is-active': activeId === proj.id }"
                  @click="selectItem(proj.id)"
                >
                  <span class="project-dot"></span>
                  <span class="project-name">{{ proj.name }}</span>
                </button>
                
                <div class="project-actions">
                  <button 
                    class="project-action-btn edit-btn" 
                    @click.stop="startEditingProject(proj)"
                    aria-label="Rename project"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" />
                    </svg>
                  </button>
                  <button 
                    class="project-action-btn delete-btn" 
                    @click.stop="emit('delete-project', proj.id)"
                    aria-label="Delete project"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="3 6 5 6 21 6"></polyline>
                      <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                    </svg>
                  </button>
                </div>
              </template>
            </li>
            
            <!-- Adding Project Inline Input -->
            <li v-if="isAddingProject" class="project-item is-editing">
              <div class="project-input-wrapper">
                <span class="project-dot"></span>
                <input 
                  v-model="newProjectName"
                  ref="newProjectInput"
                  type="text" 
                  class="project-input"
                  placeholder="Project name..."
                  @keyup.enter="submitNewProject"
                  @blur="submitNewProject"
                  @keyup.esc="cancelAddingProject"
                />
              </div>
            </li>
            
            <!-- Empty state -->
            <li v-if="projects.length === 0 && !isAddingProject" class="projects-empty">
              No projects created yet.
            </li>
          </ul>
        </Transition>
      </div>
    </aside>
  </div>
</template>

<style scoped>
.sidebar {
  width: var(--sidebar-width);
  height: 100vh;
  background-color: var(--bg-sidebar);
  border-right: 1px solid var(--border-sidebar);
  display: flex;
  flex-direction: column;
  padding: 24px 16px;
  position: relative;
  z-index: 10;
  transition: transform var(--transition-normal), background-color var(--transition-normal), border-color var(--transition-normal);
}

/* Mobile Sidebar Styling */
@media (max-width: 768px) {
  .sidebar {
    position: fixed;
    top: 0;
    left: 0;
    transform: translateX(-100%);
    box-shadow: var(--shadow-lg);
  }
  
  .sidebar.is-open-mobile {
    transform: translateX(0);
  }
  
  .sidebar-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: rgba(0, 0, 0, 0.4);
    backdrop-filter: blur(2px);
    z-index: 9;
  }
  
  .sidebar-overlay.is-active {
    display: block;
  }
}

/* Workspace selector styles */
.workspace-section {
  position: relative;
  margin-bottom: 28px;
}

.workspace-wrapper {
  display: flex;
  align-items: center;
  gap: 12px;
}

.workspace-trigger-container {
  position: relative;
  flex: 1;
  min-width: 0;
}

.workspace-trigger {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding: 8px 12px;
  border-radius: 12px;
  background-color: var(--bg-workspace-btn);
  cursor: pointer;
  transition: background-color var(--transition-fast);
  user-select: none;
  height: 38px;
  min-width: 0;
}

.workspace-trigger:hover {
  background-color: var(--bg-workspace-hover);
}

.avatar {
  width: 38px;
  height: 38px;
  border-radius: 35%;
  object-fit: cover;
  flex-shrink: 0;
}

.workspace-name {
  font-size: 13.5px;
  font-weight: 600;
  color: var(--text-primary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.chevron-icon {
  width: 14px;
  height: 14px;
  color: var(--text-secondary);
  flex-shrink: 0;
}

/* Dropdowns animations */
.dropdown-slide-enter-active,
.dropdown-slide-leave-active {
  transition: opacity 0.15s ease, transform 0.15s ease;
}

.dropdown-slide-enter-from,
.dropdown-slide-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}

/* Workspace Dropdown */
.workspace-dropdown {
  position: absolute;
  top: calc(100% + 8px);
  left: 0;
  right: 0;
  background-color: var(--bg-sidebar);
  border: 1px solid var(--border-sidebar);
  border-radius: 12px;
  box-shadow: var(--shadow-md);
  padding: 8px;
  z-index: 20;
}

.dropdown-header {
  font-size: 11px;
  font-weight: 600;
  color: var(--text-muted);
  text-transform: uppercase;
  letter-spacing: 0.05em;
  padding: 6px 8px;
}

.dropdown-list {
  display: flex;
  flex-direction: column;
  gap: 2px;
  max-height: 200px;
  overflow-y: auto;
}

.dropdown-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 8px;
  border-radius: 8px;
  cursor: pointer;
  transition: background-color var(--transition-fast);
}

.dropdown-item:hover {
  background-color: var(--bg-hover);
}

.dropdown-item.is-active {
  background-color: var(--bg-active-pill);
  color: var(--text-active-pill);
}

.dropdown-item-content {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  font-weight: 500;
}

.dropdown-avatar-initial {
  width: 20px;
  height: 20px;
  border-radius: 35%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 10px;
  font-weight: 700;
  text-transform: uppercase;
  flex-shrink: 0;
}

.check-icon {
  width: 14px;
  height: 14px;
  color: var(--text-active-pill);
}

.dropdown-divider {
  height: 1px;
  background-color: var(--border-color);
  margin: 6px 0;
}

.dropdown-footer-action {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 500;
  color: var(--text-secondary);
  cursor: pointer;
  transition: background-color var(--transition-fast);
}

.dropdown-footer-action:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.action-icon {
  width: 16px;
  height: 16px;
}

/* Nav styles */
.sidebar-nav {
  margin-bottom: 32px;
}

.menu-label {
  font-size: 11px;
  font-weight: 600;
  color: var(--text-muted);
  text-transform: uppercase;
  letter-spacing: 0.05em;
  padding-left: 12px;
  margin-bottom: 8px;
}

.nav-list {
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.nav-link {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  border-radius: 12px;
  color: var(--text-secondary);
  cursor: pointer;
  transition: all var(--transition-fast);
  text-align: left;
}

.nav-link:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.nav-link.is-active {
  background-color: var(--bg-active-pill);
  color: var(--text-active-pill);
  font-weight: 600;
}

.nav-icon {
  width: 20px;
  height: 20px;
  flex-shrink: 0;
}

/* Projects styling */
.projects-section {
  display: flex;
  flex-direction: column;
  flex: 1;
  min-height: 0;
}

.projects-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
  padding-left: 10px;
  padding-right: 4px;
}

.projects-toggle {
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  color: var(--text-secondary);
  padding: 4px 0;
}

.projects-toggle:hover {
  color: var(--text-primary);
}

.chevron-toggle {
  width: 14px;
  height: 14px;
  transition: transform var(--transition-fast);
}

.chevron-toggle.is-rotated {
  transform: rotate(90deg);
}

.header-title {
  font-size: 13px;
  font-weight: 600;
  color: var(--text-secondary);
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 2px;
}

.options-container {
  position: relative;
}

.action-btn {
  width: 24px;
  height: 24px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text-muted);
  cursor: pointer;
  transition: all var(--transition-fast);
}

.action-btn:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.action-btn svg {
  width: 14px;
  height: 14px;
}

/* Projects dropdown */
.projects-dropdown {
  position: absolute;
  top: 100%;
  right: 0;
  background-color: var(--bg-sidebar);
  border: 1px solid var(--border-sidebar);
  border-radius: 8px;
  box-shadow: var(--shadow-md);
  padding: 4px;
  min-width: 120px;
  z-index: 20;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.proj-dropdown-item {
  width: 100%;
  text-align: left;
  padding: 6px 10px;
  font-size: 12px;
  font-weight: 500;
  border-radius: 4px;
  cursor: pointer;
}

.proj-dropdown-item:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

/* Projects list */
.projects-list {
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 2px;
  overflow-y: auto;
  padding-left: 20px; /* Indent under "Projects Groups" */
}

.project-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-radius: 8px;
  position: relative;
}

.project-link {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 10px;
  border-radius: 8px;
  color: var(--text-secondary);
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: all var(--transition-fast);
  text-align: left;
  min-width: 0;
}

.project-link:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.project-link.is-active {
  color: var(--text-primary);
  font-weight: 600;
}

.project-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background-color: transparent;
  flex-shrink: 0;
}

.project-link.is-active .project-dot {
  background-color: var(--accent-color);
  box-shadow: 0 0 8px var(--accent-color);
}

.project-name {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* Hover actions for project item */
.project-actions {
  display: flex;
  align-items: center;
  gap: 2px;
  position: absolute;
  right: 6px;
  opacity: 0;
  transition: opacity var(--transition-fast);
}

.project-item:hover .project-actions {
  opacity: 1;
}

.project-action-btn {
  width: 24px;
  height: 24px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text-muted);
  cursor: pointer;
  border: none;
  background: transparent;
  transition: all var(--transition-fast);
}

.project-action-btn:hover {
  background-color: var(--bg-workspace-hover);
}

.project-action-btn.edit-btn:hover {
  color: var(--text-primary);
}

.project-action-btn.delete-btn:hover {
  color: #ef4444; /* red */
}

.project-action-btn svg {
  width: 12px;
  height: 12px;
}

/* Project editing / adding inline input */
.project-item.is-editing {
  padding: 4px 10px;
}

.project-input-wrapper {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
}

.project-input {
  flex: 1;
  font-size: 13px;
  font-weight: 500;
  padding: 4px 6px;
  border: 1px solid var(--border-sidebar);
  border-radius: 6px;
  background-color: var(--bg-sidebar);
  color: var(--text-primary);
  width: 100%;
}

.project-input:focus {
  border-color: var(--accent-color);
}

.projects-empty {
  font-size: 12px;
  color: var(--text-muted);
  padding: 8px 10px;
  font-style: italic;
}

/* Collapse/fade transition */
.collapse-fade-enter-active,
.collapse-fade-leave-active {
  transition: all 0.2s ease-out;
  max-height: 500px;
  opacity: 1;
  overflow: hidden;
}

.collapse-fade-enter-from,
.collapse-fade-leave-to {
  max-height: 0;
  opacity: 0;
  padding-top: 0;
  padding-bottom: 0;
}
</style>
