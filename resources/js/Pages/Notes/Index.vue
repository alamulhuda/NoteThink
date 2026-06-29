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

const handleArchiveNote = (id: string) => {
  router.patch(`/notes/${id}/archive`, {}, {
    preserveScroll: true,
    preserveState: true,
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
      @update:activeNoteId="activeNoteId = $event"
      @archive-note="handleArchiveNote"
    />
  </AppLayout>
</template>
