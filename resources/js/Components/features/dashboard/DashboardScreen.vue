<script setup lang="ts">
import type { Note } from '@/types/note'
import type { ProjectItem } from '@/types/sidebar'

defineProps<{
  notes: Note[]
  projects: ProjectItem[]
}>()
</script>

<template>
  <div class="screen-view">
    <h1 class="text-2xl font-bold text-gray-900 mb-6">Dashboard</h1>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Recent Notes</h2>
        <div v-if="notes.length === 0" class="text-gray-400 text-sm">tidak ada catatan</div>
        <div v-else class="space-y-2">
          <div v-for="note in notes" :key="note.id" class="p-3 rounded-lg bg-gray-50 hover:bg-gray-100 cursor-pointer">
            <div class="font-medium text-gray-800">{{ note.title }}</div>
            <div class="text-xs text-gray-400 mt-1">{{ note.updatedAt }}</div>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Projects</h2>
        <div v-if="projects.length === 0" class="text-gray-400 text-sm">tidak ada proyek</div>
        <div v-else class="space-y-2">
          <div v-for="project in projects" :key="project.id" class="p-3 rounded-lg bg-gray-50 hover:bg-gray-100 cursor-pointer">
            <div class="font-medium text-gray-800">{{ project.name }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
