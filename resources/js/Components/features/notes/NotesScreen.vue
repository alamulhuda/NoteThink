<script setup lang="ts">
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import type { Note } from '@/types/note'
import NotesSidebar from './NotesSidebar.vue'
import NotesEditor from './NotesEditor.vue'

const props = defineProps<{
  searchQuery: string
  notes: Note[]
  activeNoteId: string
}>()

const emit = defineEmits<{
  (e: 'update:activeNoteId', id: string): void
  (e: 'archive-note', id: string): void
}>()

let saveTimeout: any = null

const activeNoteId = ref(props.activeNoteId || props.notes[0]?.id || '')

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
  emit('update:activeNoteId', id)
}

const addNewNote = () => {
  router.post('/notes', {
    title: '',
    content: '',
  }, {
    preserveState: true,
    preserveScroll: true,
    onSuccess: () => {
    },
  })
}

const deleteNote = (id: string) => {
  router.delete(`/notes/${id}`, {
    preserveScroll: true,
    preserveState: true,
  })
}

const archiveNote = (id: string) => {
  emit('archive-note', id)
}

const handleUpdateTitle = (title: string) => {
  const note = props.notes.find(n => n.id === activeNoteId.value)
  if (!note) return
  note.title = title
  debounceSave()
}

const handleUpdateContent = (content: string) => {
  const note = props.notes.find(n => n.id === activeNoteId.value)
  if (!note) return
  note.content = content
  debounceSave()
}

const debounceSave = () => {
  if (saveTimeout) clearTimeout(saveTimeout)
  saveTimeout = setTimeout(() => {
    const note = props.notes.find(n => n.id === activeNoteId.value)
    if (!note) return
    router.put(`/notes/${note.id}`, {
      title: note.title,
      content: note.content,
    }, {
      preserveState: true,
      preserveScroll: true,
    })
  }, 750)
}
</script>

<template>
  <div class="notes-screen">
    <NotesSidebar
      :filteredNotes="filteredNotes"
      :activeNoteId="activeNoteId"
      :isSortedAlphabetically="isSortedAlphabetically"
      :showOptionsMenu="showOptionsMenu"
      @select-note="selectNote"
      @add-note="addNewNote"
      @delete-note="deleteNote"
      @archive-note="archiveNote"
      @toggle-sort="toggleSort"
      @toggle-more-options="toggleMoreOptions"
      @sort-by-date="sortByDate"
      @sort-by-name="sortByName"
    />

    <NotesEditor
      v-if="activeNote"
      :activeNote="activeNote"
      @update-title="handleUpdateTitle"
      @update-content="handleUpdateContent"
      @delete-note="deleteNote"
      @archive-note="archiveNote"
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
