<script setup lang="ts">
import type { Note } from '@/types/note'

defineProps<{
  notes: Note[]
  searchQuery: string
}>()

const emit = defineEmits<{
  (e: 'select-note', id: string): void
  (e: 'add-note'): void
  (e: 'delete-note', id: string): void
  (e: 'archive-note', id: string): void
  (e: 'update-title', title: string): void
  (e: 'update-content', content: string): void
}>()
</script>

<template>
  <div class="screen-view flex gap-6 h-full">
    <div class="w-80 flex-shrink-0 flex flex-col">
      <div class="flex items-center justify-between mb-4">
        <h1 class="text-xl font-bold text-gray-900">Notes</h1>
        <button
          class="px-3 py-1.5 bg-blue-600 text-white text-sm rounded-lg hover:bg-blue-700"
          @click="emit('add-note')"
        >
          + New Note
        </button>
      </div>

      <div v-if="notes.length === 0" class="text-gray-400 text-sm text-center mt-8">
        No notes yet
      </div>
      <div v-else class="space-y-2 flex-1 overflow-y-auto">
        <div
          v-for="note in notes"
          :key="note.id"
          class="p-3 rounded-lg bg-white border border-gray-200 hover:shadow-sm cursor-pointer group"
          @click="emit('select-note', note.id)"
        >
          <div class="font-medium text-gray-800 truncate">{{ note.title || 'Untitled' }}</div>
          <div class="text-xs text-gray-400 mt-1 truncate">{{ note.content }}</div>
          <div class="flex gap-2 mt-2 opacity-0 group-hover:opacity-100 transition-opacity">
            <button class="text-xs text-gray-400 hover:text-red-500" @click.stop="emit('archive-note', note.id)">Archive</button>
            <button class="text-xs text-gray-400 hover:text-red-600" @click.stop="emit('delete-note', note.id)">Delete</button>
          </div>
        </div>
      </div>
    </div>

    <div class="flex-1 bg-white rounded-xl border border-gray-200 p-6">
      <div class="text-gray-400 text-center mt-20">Select a note to view and edit</div>
    </div>
  </div>
</template>
