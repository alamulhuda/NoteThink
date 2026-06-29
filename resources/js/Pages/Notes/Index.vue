<script setup lang="ts">
import { ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import NotesScreen from '@/Components/features/notes/NotesScreen.vue'
import type { Note } from '@/types/note'

const props = defineProps<{
  notes: Note[]
  activeNoteId?: string
}>()

const activeNoteId = ref(props.activeNoteId || props.notes[0]?.id || '')

// Handle saving changes from the client to the server with a debounce
let saveTimeout: any = null
const handleSaveNote = (noteId: string, updates: { title?: string, content?: string }) => {
  const note = props.notes.find(n => n.id === noteId)
  if (!note) return

  // Update local model first so the UI remains fast & responsive
  if (updates.title !== undefined) note.title = updates.title
  if (updates.content !== undefined) note.content = updates.content

  if (saveTimeout) clearTimeout(saveTimeout)
  saveTimeout = setTimeout(() => {
    router.put(`/notes/${noteId}`, {
      title: note.title,
      content: note.content
    }, {
      preserveState: true,
      preserveScroll: true
    })
  }, 750) // 750ms debounce
}

// Redirect create note to Laravel POST route
const handleCreateNote = () => {
  router.post('/notes', {
    title: 'Untitled Note',
    content: ''
  })
}

// Redirect delete note to Laravel DELETE route
const handleDeleteNote = (id: string) => {
  router.delete(`/notes/${id}`, {
    preserveScroll: true
  })
}

// Redirect archive note to Laravel PATCH route
const handleArchiveNote = (id: string) => {
  router.patch(`/notes/${id}/archive`, {}, {
    preserveScroll: true
  })
}
</script>

<template>
  <Head title="Notes" />

  <AppLayout v-slot="{ searchQuery }">
    <NotesScreen
      :notes="notes"
      :searchQuery="searchQuery"
      :activeNoteId="activeNoteId"
      @select-note="activeNoteId = $event"
      @add-note="handleCreateNote"
      @delete-note="handleDeleteNote"
      @archive-note="handleArchiveNote"
      @update-title="(title) => handleSaveNote(activeNoteId, { title })"
      @update-content="(content) => handleSaveNote(activeNoteId, { content })"
    />
  </AppLayout>
</template>
