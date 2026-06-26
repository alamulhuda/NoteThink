<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { usePage, router } from '@inertiajs/vue3'
import Sidebar from '../components/ui/Sidebar.vue'
import Header from '../components/ui/Header.vue'
import ArchiveSheet from '../components/ui/ArchiveSheet.vue'

const page = usePage()

// Read shared props from Laravel controller
const workspaces = computed(() => (page.props.workspaces || []) as any[])
const activeWorkspaceId = computed(() => (page.props.activeWorkspaceId || 'ws-1') as string)
const projects = computed(() => (page.props.projects || []) as any[])

const archivedNotes = computed(() => (page.props.archivedNotes || []) as any[])
const archivedTasks = computed(() => (page.props.archivedTasks || []) as any[])

// Theme management
const isDark = ref(false)
const toggleTheme = () => {
  isDark.value = !isDark.value
  const newTheme = isDark.value ? 'dark' : 'light'
  document.documentElement.setAttribute('data-theme', newTheme)
  localStorage.setItem('theme', newTheme)
}

onMounted(() => {
  const savedTheme = localStorage.getItem('theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
  isDark.value = savedTheme === 'dark'
  document.documentElement.setAttribute('data-theme', savedTheme)
})

// Sidebar Active Navigation State from active route URL
const activeId = computed(() => {
  const url = page.url
  if (url.startsWith('/dashboard')) return 'dashboard'
  if (url.startsWith('/notes')) return 'notes'
  if (url.startsWith('/projects/')) {
    const match = url.match(/\/projects\/([^/?]+)/)
    return match ? match[1] : ''
  }
  return ''
})

const isArchiveOpen = ref(false)
const isOpenMobile = ref(false)
const searchQuery = ref('')

const currentViewTitle = computed(() => {
  if (activeId.value === 'dashboard') return 'Dashboard'
  if (activeId.value === 'notes') return 'Notes'
  const currentProject = projects.value.find(p => p.id === activeId.value)
  return currentProject ? currentProject.name : 'Unknown View'
})

// Sidebar actions routed to Laravel controllers
const handleSelectWorkspace = (id: string) => {
  router.post(`/workspaces/${id}/select`)
}

const handleAddProject = (name: string) => {
  router.post('/projects', { name, workspace_id: activeWorkspaceId.value })
}

const handleDeleteProject = (id: string) => {
  router.delete(`/projects/${id}`)
}

const handleRenameProject = (id: string, name: string) => {
  router.put(`/projects/${id}`, { name })
}

// Archive actions routed to Laravel controllers
const handleRestoreNote = (id: string) => {
  router.patch(`/notes/${id}/restore`)
}

const handleDeleteNotePermanent = (id: string) => {
  router.delete(`/notes/${id}`)
}

const handleRestoreTask = (id: string) => {
  router.patch(`/tasks/${id}/restore`)
}

const handleDeleteTaskPermanent = (id: string) => {
  router.delete(`/tasks/${id}`)
}

// Navigation handling from sidebar clicks
const handleSidebarNavigation = (id: string) => {
  if (id === 'dashboard') {
    router.visit('/dashboard')
  } else if (id === 'notes') {
    router.visit('/notes')
  } else {
    router.visit(`/projects/${id}`)
  }
}
</script>

<template>
  <div class="app-layout">
    <Sidebar
      :activeId="activeId"
      :activeWorkspaceId="activeWorkspaceId"
      :workspaces="workspaces"
      :projects="projects"
      :isOpenMobile="isOpenMobile"
      @update:activeId="handleSidebarNavigation"
      @update:activeWorkspaceId="handleSelectWorkspace"
      @add-project="handleAddProject"
      @delete-project="handleDeleteProject"
      @rename-project="handleRenameProject"
      @close-mobile="isOpenMobile = false"
      @open-archive="isArchiveOpen = true"
    />

    <main class="main-content">
      <Header
        :currentViewTitle="currentViewTitle"
        :isEditable="activeId !== 'dashboard' && activeId !== 'notes'"
        v-model:searchQuery="searchQuery"
        :isDark="isDark"
        @toggle-theme="toggleTheme"
        @open-sidebar="isOpenMobile = true"
        @rename-title="(newName) => handleRenameProject(activeId, newName)"
      />

      <div class="content-viewport">
        <!-- Render page component content -->
        <slot :searchQuery="searchQuery" :openArchive="() => isArchiveOpen = true" />
      </div>
    </main>

    <ArchiveSheet
      :isOpen="isArchiveOpen"
      :archivedNotes="archivedNotes"
      :archivedTasks="archivedTasks"
      @close="isArchiveOpen = false"
      @restore-note="handleRestoreNote"
      @delete-note-permanent="handleDeleteNotePermanent"
      @restore-task="handleRestoreTask"
      @delete-task-permanent="handleDeleteTaskPermanent"
    />
  </div>
</template>

<style scoped>
.app-layout {
  display: flex;
  width: 100vw;
  height: 100vh;
  overflow: hidden;
}

.main-content {
  flex: 1;
  display: flex;
  flex-direction: column;
  height: 100%;
  min-width: 0;
  background-color: var(--bg-app);
  transition: background-color var(--transition-normal);
}

.content-viewport {
  flex: 1;
  overflow: hidden;
  position: relative;
}

.screen-view {
  height: 100%;
  width: 100%;
  overflow-y: auto;
  padding: 32px;
}

@media (max-width: 600px) {
  .screen-view {
    padding: 16px;
  }
}
</style>
