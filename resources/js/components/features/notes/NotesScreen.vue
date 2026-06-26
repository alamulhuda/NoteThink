<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import type { Note } from '@/types/note'
import NotesSidebar from './NotesSidebar.vue'
import NotesEditor from './NotesEditor.vue'

const props = defineProps<{
  searchQuery: string
  notes: Note[]
}>()

const emit = defineEmits<{
  (e: 'add-note'): void
  (e: 'delete-note', id: string): void
  (e: 'archive-note', id: string): void
  (e: 'update-title', title: string): void
  (e: 'update-content', content: string): void
  (e: 'select-note', id: string): void
}>()

const activeNoteId = ref('')

const isSortedAlphabetically = ref(false)
const showOptionsMenu = ref(false)

const toggleSort = () => {
  isSortedAlphabetically.value = !isSortedAlphabetically.value
}

const toggleMoreOptions = () => {
  showOptionsMenu.value = !showOptionsMenu.value
}

const sortByName = () => {
  isSortedAlphabetically.value = true
  showOptionsMenu.value = false
}

const sortByDate = () => {
  isSortedAlphabetically.value = false
  showOptionsMenu.value = false
}

const filteredNotes = computed(() => {
  const query = props.searchQuery.toLowerCase().trim()
  let result = props.notes.filter(n => !n.isArchived)
  if (query) {
    result = result.filter(note => 
      note.title.toLowerCase().includes(query) || 
      note.content.toLowerCase().includes(query)
    )
  }
  if (isSortedAlphabetically.value) {
    return [...result].sort((a, b) => a.title.localeCompare(b.title))
  }
  return [...result]
})

const activeNote = computed(() => {
  const active = props.notes.find(n => n.id === activeNoteId.value)
  if (active && !active.isArchived) return active
  const nonArchived = props.notes.filter(n => !n.isArchived)
  return nonArchived[0] || null
})

const selectNote = (id: string) => {
  activeNoteId.value = id
  emit('select-note', id)
}

// Watch notes list to handle activeNoteId updates reactively
watch(
  () => props.notes,
  (newNotes) => {
    const nonArchived = newNotes.filter(n => !n.isArchived)
    if (nonArchived.length > 0) {
      if (!activeNoteId.value || !nonArchived.find(n => n.id === activeNoteId.value)) {
        activeNoteId.value = nonArchived[0].id
        emit('select-note', nonArchived[0].id)
      }
    } else {
      activeNoteId.value = ''
      emit('select-note', '')
    }
  },
  { deep: true, immediate: true }
)
</script>

<template>
  <div class="notes-screen">
    <!-- Inner Sidebar for note-list -->
    <NotesSidebar
      :filteredNotes="filteredNotes"
      :activeNoteId="activeNoteId"
      :isSortedAlphabetically="isSortedAlphabetically"
      :showOptionsMenu="showOptionsMenu"
      @select-note="selectNote"
      @add-note="emit('add-note')"
      @delete-note="emit('delete-note', $event)"
      @archive-note="emit('archive-note', $event)"
      @toggle-sort="toggleSort"
      @toggle-more-options="toggleMoreOptions"
      @sort-by-date="sortByDate"
      @sort-by-name="sortByName"
    />

    <!-- Note Editor component -->
    <NotesEditor
      v-if="activeNote"
      :activeNote="activeNote"
      @update-title="emit('update-title', $event)"
      @update-content="emit('update-content', $event)"
      @delete-note="emit('delete-note', $event)"
      @archive-note="emit('archive-note', $event)"
    />
    <div v-else class="notes-empty-state">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
        <line x1="9" y1="9" x2="15" y2="9"></line>
        <line x1="9" y1="13" x2="15" y2="13"></line>
        <line x1="9" y1="17" x2="13" y2="17"></line>
      </svg>
      <p>No note selected. Click one from the side or create a new note!</p>
    </div>
  </div>
</template>

<style scoped>
.notes-screen {
  padding: 0;
  display: flex;
  overflow: hidden;
  height: 100%;
  width: 100%;
}

.notes-empty-state {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  color: var(--text-muted);
  gap: 12px;
  padding: 32px;
}

.notes-empty-state svg {
  width: 48px;
  height: 48px;
}
</style>
