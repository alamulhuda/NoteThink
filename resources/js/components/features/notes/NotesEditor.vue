<script setup lang="ts">
import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { useEditor, EditorContent } from '@tiptap/vue-3'
import { DragHandle } from '@tiptap/extension-drag-handle-vue-3'
import StarterKit from '@tiptap/starter-kit'
import Underline from '@tiptap/extension-underline'
import Image from '@tiptap/extension-image'
import Link from '@tiptap/extension-link'
import Highlight from '@tiptap/extension-highlight'
import { TextStyle } from '@tiptap/extension-text-style'
import Color from '@tiptap/extension-color'
import Placeholder from '@tiptap/extension-placeholder'
import type { Note } from '../../../types/note'

const props = defineProps<{
  activeNote: Note
}>()

const emit = defineEmits<{
  (e: 'update-title', title: string): void
  (e: 'update-content', content: string): void
  (e: 'delete-note', id: string): void
  (e: 'archive-note', id: string): void
}>()

// Floating text formatting menu toggles
const showTextDropdown = ref(false)
const showListDropdown = ref(false)
const showNoteActionsMenu = ref(false)

// Close dropdowns when clicking outside
const closeDropdowns = (e: MouseEvent) => {
  const target = e.target as HTMLElement
  if (!target.closest('.toolbar-dropdown')) {
    showTextDropdown.value = false
    showListDropdown.value = false
  }
  if (!target.closest('.editor-actions-wrapper')) {
    showNoteActionsMenu.value = false
  }
}

const titleTextarea = ref<HTMLTextAreaElement | null>(null)

const adjustTitleHeight = () => {
  if (titleTextarea.value) {
    titleTextarea.value.style.height = 'auto'
    titleTextarea.value.style.height = `${titleTextarea.value.scrollHeight}px`
  }
}

const onTitleInput = (event: Event) => {
  const value = (event.target as HTMLTextAreaElement).value
  emit('update-title', value)
  adjustTitleHeight()
}

const focusEditor = () => {
  if (editor.value) {
    editor.value.commands.focus()
  }
}

onMounted(() => {
  document.addEventListener('click', closeDropdowns)
  nextTick(() => {
    adjustTitleHeight()
  })
})

onBeforeUnmount(() => {
  document.removeEventListener('click', closeDropdowns)
})

// Initialize editor
const editor = useEditor({
  content: props.activeNote.content,
  extensions: [
    StarterKit,
    Underline,
    Image.configure({
      HTMLAttributes: {
        class: 'editor-image',
      },
    }),
    Link.configure({
      openOnClick: false,
      HTMLAttributes: {
        class: 'editor-link',
      },
    }),
    Highlight,
    TextStyle,
    Color,
    Placeholder.configure({
      placeholder: 'Start typing here...',
    }),
  ],
  onUpdate: ({ editor }) => {
    emit('update-content', editor.getHTML())
  },
})

// Keep editor content in sync when active note changes
watch(
  () => props.activeNote.id,
  () => {
    if (editor.value) {
      if (editor.value.getHTML() !== props.activeNote.content) {
        editor.value.commands.setContent(props.activeNote.content)
      }
    }
    nextTick(() => {
      adjustTitleHeight()
    })
  }
)

watch(
  () => props.activeNote.title,
  () => {
    nextTick(() => {
      adjustTitleHeight()
    })
  }
)

// Active format getters
const currentTextStyle = computed(() => {
  if (!editor.value) return 'Normal text'
  if (editor.value.isActive('heading', { level: 1 })) return 'Heading 1'
  if (editor.value.isActive('heading', { level: 2 })) return 'Heading 2'
  if (editor.value.isActive('heading', { level: 3 })) return 'Heading 3'
  return 'Normal text'
})

const textColor = computed(() => {
  if (!editor.value) return '#000000'
  return editor.value.getAttributes('textStyle').color || '#000000'
})

// Formatting handlers
const setTextStyle = (style: 'paragraph' | 'h1' | 'h2' | 'h3') => {
  if (!editor.value) return
  if (style === 'paragraph') {
    editor.value.chain().focus().setParagraph().run()
  } else if (style === 'h1') {
    editor.value.chain().focus().toggleHeading({ level: 1 }).run()
  } else if (style === 'h2') {
    editor.value.chain().focus().toggleHeading({ level: 2 }).run()
  } else if (style === 'h3') {
    editor.value.chain().focus().toggleHeading({ level: 3 }).run()
  }
  showTextDropdown.value = false
}

const toggleList = (type: 'bullet' | 'ordered') => {
  if (!editor.value) return
  if (type === 'bullet') {
    editor.value.chain().focus().toggleBulletList().run()
  } else {
    editor.value.chain().focus().toggleOrderedList().run()
  }
  showListDropdown.value = false
}

const onColorChange = (e: Event) => {
  if (!editor.value) return
  const color = (e.target as HTMLInputElement).value
  editor.value.chain().focus().setColor(color).run()
}

const setLink = () => {
  if (!editor.value) return
  if (editor.value.isActive('link')) {
    editor.value.chain().focus().unsetLink().run()
    return
  }
  const url = window.prompt('Enter URL:')
  if (url) {
    editor.value.chain().focus().setLink({ href: url }).run()
  }
}

const addImage = () => {
  if (!editor.value) return
  const url = window.prompt('Enter Image URL:')
  if (url) {
    editor.value.chain().focus().setImage({ src: url }).run()
  }
}
</script>

<template>
  <div class="note-editor-container">
    <!-- Editor Header Bar -->
    <div class="editor-header-bar">
      <div class="editor-header-inner">
        <textarea
          ref="titleTextarea"
          :value="activeNote.title"
          @input="onTitleInput"
          @keydown.enter.prevent="focusEditor"
          class="editor-title-input"
          placeholder="Note Title ..."
          rows="1"
        ></textarea>
        <div class="editor-header-meta">
          <span class="editor-updated-time">Updated {{ activeNote.updatedAt }}</span>
          <div class="editor-actions-wrapper">
            <button class="editor-options-btn" @click="showNoteActionsMenu = !showNoteActionsMenu" title="Note Options">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="1"></circle>
                <circle cx="19" cy="12" r="1"></circle>
                <circle cx="5" cy="12" r="1"></circle>
              </svg>
            </button>
            <div v-if="showNoteActionsMenu" class="note-options-dropdown">
              <button @click="emit('archive-note', activeNote.id); showNoteActionsMenu = false" class="dropdown-archive-item">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="archive-icon">
                  <rect width="20" height="8" x="2" y="3" rx="2"/><path d="M4 11v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-9"/><path d="M10 16h4"/>
                </svg>
                <span>Archive Note</span>
              </button>
              <button @click="emit('delete-note', activeNote.id); showNoteActionsMenu = false" class="dropdown-delete-item">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="delete-icon">
                  <polyline points="3 6 5 6 21 6"></polyline>
                  <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                </svg>
                <span>Delete Note</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Formatting Toolbar -->
    <div class="editor-toolbar">
      <div class="editor-toolbar-inner">
        <!-- Undo / Redo -->
        <button 
          class="toolbar-btn" 
          @click="editor?.chain().focus().undo().run()" 
          :disabled="!editor?.can().undo()" 
          title="Undo"
        >
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 7v6h6"></path>
            <path d="M21 17a9 9 0 0 0-9-9 9 9 0 0 0-6 2.3L3 13"></path>
          </svg>
        </button>
        <button 
          class="toolbar-btn" 
          @click="editor?.chain().focus().redo().run()" 
          :disabled="!editor?.can().redo()" 
          title="Redo"
        >
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 7v6h-6"></path>
            <path d="M3 17a9 9 0 0 1 9-9 9 9 0 0 1 6 2.3l3 2.7"></path>
          </svg>
        </button>

        <div class="toolbar-separator"></div>

        <!-- Text Style Dropdown -->
        <div class="toolbar-dropdown">
          <button class="dropdown-trigger" @click="showTextDropdown = !showTextDropdown">
            <span>{{ currentTextStyle }}</span>
            <svg class="caret-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="6 9 12 15 18 9"></polyline>
            </svg>
          </button>
          <div v-if="showTextDropdown" class="dropdown-menu">
            <button class="dropdown-item" @click="setTextStyle('paragraph')" :class="{ 'is-active': currentTextStyle === 'Normal text' }">Normal text</button>
            <button class="dropdown-item h1-item" @click="setTextStyle('h1')" :class="{ 'is-active': currentTextStyle === 'Heading 1' }">Heading 1</button>
            <button class="dropdown-item h2-item" @click="setTextStyle('h2')" :class="{ 'is-active': currentTextStyle === 'Heading 2' }">Heading 2</button>
            <button class="dropdown-item h3-item" @click="setTextStyle('h3')" :class="{ 'is-active': currentTextStyle === 'Heading 3' }">Heading 3</button>
          </div>
        </div>

        <!-- Lists Style Dropdown -->
        <div class="toolbar-dropdown">
          <button class="dropdown-trigger px-2" @click="showListDropdown = !showListDropdown" title="Lists">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="list-icon">
              <line x1="8" y1="6" x2="21" y2="6"></line>
              <line x1="8" y1="12" x2="21" y2="12"></line>
              <line x1="8" y1="18" x2="21" y2="18"></line>
              <line x1="3" y1="6" x2="3.01" y2="6"></line>
              <line x1="3" y1="12" x2="3.01" y2="12"></line>
              <line x1="3" y1="18" x2="3.01" y2="18"></line>
            </svg>
            <svg class="caret-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="6 9 12 15 18 9"></polyline>
            </svg>
          </button>
          <div v-if="showListDropdown" class="dropdown-menu">
            <button class="dropdown-item" @click="toggleList('bullet')" :class="{ 'is-active': editor?.isActive('bulletList') }">Bullet list</button>
            <button class="dropdown-item" @click="toggleList('ordered')" :class="{ 'is-active': editor?.isActive('orderedList') }">Ordered list</button>
          </div>
        </div>

        <!-- Text Color Picker -->
        <div class="color-picker-wrapper">
          <button class="color-picker-trigger" title="Text Color">
            <div class="color-indicator" :style="{ backgroundColor: textColor }"></div>
            <input type="color" @input="onColorChange($event)" :value="textColor" class="color-input-hidden" />
            <svg class="caret-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="6 9 12 15 18 9"></polyline>
            </svg>
          </button>
        </div>

        <div class="toolbar-separator"></div>

        <!-- Bold, Italic, Underline, Strike -->
        <button 
          class="toolbar-btn" 
          :class="{ 'is-active': editor?.isActive('bold') }" 
          @click="editor?.chain().focus().toggleBold().run()" 
          title="Bold"
        >
          <strong>B</strong>
        </button>
        <button 
          class="toolbar-btn" 
          :class="{ 'is-active': editor?.isActive('italic') }" 
          @click="editor?.chain().focus().toggleItalic().run()" 
          title="Italic"
        >
          <em>I</em>
        </button>
        <button 
          class="toolbar-btn" 
          :class="{ 'is-active': editor?.isActive('underline') }" 
          @click="editor?.chain().focus().toggleUnderline().run()" 
          title="Underline"
        >
          <u>U</u>
        </button>
        <button 
          class="toolbar-btn" 
          :class="{ 'is-active': editor?.isActive('strike') }" 
          @click="editor?.chain().focus().toggleStrike().run()" 
          title="Strikethrough"
        >
          <s>S</s>
        </button>

        <div class="toolbar-separator"></div>

        <!-- Inline Code, Highlight -->
        <button 
          class="toolbar-btn font-mono text-xs" 
          :class="{ 'is-active': editor?.isActive('code') }" 
          @click="editor?.chain().focus().toggleCode().run()" 
          title="Code Inline"
        >
          &lt;&gt;
        </button>
        <button 
          class="toolbar-btn" 
          :class="{ 'is-active': editor?.isActive('highlight') }" 
          @click="editor?.chain().focus().toggleHighlight().run()" 
          title="Highlight"
        >
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="highlight-icon">
            <path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z"></path>
            <path d="M12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8z"></path>
          </svg>
        </button>

        <div class="toolbar-separator"></div>

        <!-- Link, Image, Codeblock, Blockquote, Divider -->
        <button 
          class="toolbar-btn" 
          :class="{ 'is-active': editor?.isActive('link') }" 
          @click="setLink" 
          title="Insert Link"
        >
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
          </svg>
        </button>
        <button 
          class="toolbar-btn" 
          @click="addImage" 
          title="Insert Image"
        >
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
            <circle cx="8.5" cy="8.5" r="1.5"></circle>
            <polyline points="21 15 16 10 5 21"></polyline>
          </svg>
        </button>
        <button 
          class="toolbar-btn" 
          :class="{ 'is-active': editor?.isActive('codeBlock') }" 
          @click="editor?.chain().focus().toggleCodeBlock().run()" 
          title="Code Block"
        >
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="16 18 22 12 16 6"></polyline>
            <polyline points="8 6 2 12 8 18"></polyline>
          </svg>
        </button>
        <button 
          class="toolbar-btn" 
          :class="{ 'is-active': editor?.isActive('blockquote') }" 
          @click="editor?.chain().focus().toggleBlockquote().run()" 
          title="Blockquote"
          style="transform: scaleX(-1);"
        >
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
          </svg>
        </button>
        <button 
          class="toolbar-btn" 
          @click="editor?.chain().focus().setHorizontalRule().run()" 
          title="Horizontal Line"
        >
          —
        </button>
      </div>
    </div>

    <!-- Writing Canvas -->
    <div class="editor-content-area relative">
      <DragHandle v-if="editor" :editor="editor" class="drag-handle-wrapper">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="drag-handle-icon">
          <circle cx="9" cy="5" r="1.5"></circle>
          <circle cx="15" cy="5" r="1.5"></circle>
          <circle cx="9" cy="12" r="1.5"></circle>
          <circle cx="15" cy="12" r="1.5"></circle>
          <circle cx="9" cy="19" r="1.5"></circle>
          <circle cx="15" cy="19" r="1.5"></circle>
        </svg>
      </DragHandle>
      <EditorContent :editor="editor" class="tiptap-editor-body" />
    </div>
  </div>
</template>

<style scoped>
.note-editor-container {
  flex: 1;
  display: flex;
  flex-direction: column;
  height: 100%;
  background-color: var(--bg-app);
}

.editor-header-bar {
  background-color: transparent;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  width: 100%;
  max-width: 880px;
  margin: 0 auto;
  padding: 0 60px;
}

.editor-header-inner {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 1px solid var(--border-color);
  padding: 20px 0;
}

.editor-title-input {
  border: none;
  background: transparent;
  font-size: 28px;
  font-weight: 800;
  letter-spacing: -0.02em;
  color: var(--text-primary);
  outline: none;
  width: 60%;
  font-family: inherit;
  resize: none;
  overflow: hidden;
  height: auto;
}

.editor-title-input::placeholder {
  color: var(--text-muted);
}

.editor-header-meta {
  display: flex;
  align-items: center;
  gap: 12px;
}

.editor-updated-time {
  font-size: 12px;
  color: var(--text-muted);
}

.editor-actions-wrapper {
  position: relative;
}

.editor-options-btn {
  width: 28px;
  height: 28px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text-secondary);
  cursor: pointer;
  background: transparent;
  border: none;
  transition: background-color var(--transition-fast);
}

.editor-options-btn:hover {
  background-color: var(--bg-hover);
}

.editor-options-btn svg {
  width: 16px;
  height: 16px;
}

/* Floating Action Dropdown */
.note-options-dropdown {
  position: absolute;
  top: 100%;
  right: 0;
  background-color: var(--bg-sidebar);
  border: 1px solid var(--border-sidebar);
  border-radius: 6px;
  box-shadow: var(--shadow-md);
  padding: 4px;
  z-index: 60;
  min-width: 140px;
}

.dropdown-archive-item {
  width: 100%;
  padding: 8px 12px;
  border-radius: 4px;
  font-size: 12.5px;
  color: var(--text-secondary);
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  background: transparent;
  border: none;
  transition: background-color var(--transition-fast);
}

.dropdown-archive-item:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.dropdown-archive-item svg {
  width: 14px;
  height: 14px;
  flex-shrink: 0;
}

.dropdown-delete-item {
  width: 100%;
  padding: 8px 12px;
  border-radius: 4px;
  font-size: 12.5px;
  color: #ef4444;
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  background: transparent;
  border: none;
  transition: background-color var(--transition-fast);
}

.dropdown-delete-item:hover {
  background-color: rgba(239, 68, 68, 0.08);
}

.dropdown-delete-item svg {
  width: 14px;
  height: 14px;
  flex-shrink: 0;
}

/* Formatting Toolbar */
.editor-toolbar {
  background-color: transparent;
  z-index: 10;
  padding: 6px 0;
}

.editor-toolbar-inner {
  width: 100%;
  max-width: 880px;
  margin: 0 auto;
  padding: 0 60px;
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 4px;
}

.toolbar-btn {
  height: 28px;
  padding: 0 8px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text-secondary);
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  background: transparent;
  border: none;
  transition: all var(--transition-fast);
}

.toolbar-btn:hover:not(:disabled) {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.toolbar-btn:disabled {
  opacity: 0.3;
  cursor: not-allowed;
}

.toolbar-btn.is-active {
  background-color: rgba(59, 130, 246, 0.08);
  color: #2563eb;
  font-weight: 600;
}

[data-theme="dark"] .toolbar-btn.is-active {
  background-color: rgba(59, 130, 246, 0.18);
  color: #60a5fa;
}

.toolbar-btn svg {
  width: 14px;
  height: 14px;
}

.toolbar-separator {
  width: 1px;
  height: 16px;
  background-color: var(--border-color);
  margin: 0 4px;
}

/* Dropdown elements */
.toolbar-dropdown {
  position: relative;
}

.dropdown-trigger {
  height: 28px;
  padding: 0 8px 0 10px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  gap: 4px;
  color: var(--text-secondary);
  font-size: 12.5px;
  font-weight: 500;
  cursor: pointer;
  background: transparent;
  border: none;
  transition: background-color var(--transition-fast);
}

.dropdown-trigger:hover {
  background-color: var(--bg-hover);
}

.caret-icon {
  width: 12px;
  height: 12px;
  opacity: 0.7;
}

.list-icon {
  width: 14px;
  height: 14px;
}

.dropdown-menu {
  position: absolute;
  top: 100%;
  left: 0;
  background-color: var(--bg-sidebar);
  border: 1px solid var(--border-sidebar);
  border-radius: 6px;
  box-shadow: var(--shadow-md);
  padding: 4px;
  display: flex;
  flex-direction: column;
  gap: 2px;
  z-index: 70;
  min-width: 120px;
}

.dropdown-item {
  width: 100%;
  padding: 6px 12px;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 500;
  color: var(--text-secondary);
  text-align: left;
  cursor: pointer;
  background: transparent;
  border: none;
  transition: background-color var(--transition-fast);
}

.dropdown-item:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.dropdown-item.is-active {
  background-color: rgba(59, 130, 246, 0.08);
  color: #2563eb;
  font-weight: 600;
}

[data-theme="dark"] .dropdown-item.is-active {
  background-color: rgba(59, 130, 246, 0.18);
  color: #60a5fa;
}

.h1-item { font-size: 15px; font-weight: 700; }
.h2-item { font-size: 13.5px; font-weight: 600; }
.h3-item { font-size: 12.5px; font-weight: 600; }

/* Color Picker */
.color-picker-wrapper {
  position: relative;
  display: flex;
  align-items: center;
}

.color-picker-trigger {
  height: 28px;
  padding: 0 6px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  gap: 4px;
  background: transparent;
  border: none;
  cursor: pointer;
  position: relative;
}

.color-picker-trigger:hover {
  background-color: var(--bg-hover);
}

.color-indicator {
  width: 14px;
  height: 14px;
  border-radius: 3px;
  border: 1px solid rgba(0, 0, 0, 0.15);
}

.color-input-hidden {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  opacity: 0;
  cursor: pointer;
}

/* Editor content canvas */
.editor-content-area {
  flex: 1;
  overflow-y: auto;
  padding: 10px 60px 40px 60px;
  display: flex;
  justify-content: center;
}

.tiptap-editor-body {
  width: 100%;
  max-width: 760px;
  height: 100%;
}

@media (max-width: 768px) {
  .editor-content-area {
    padding: 21px 24px 24px 24px;
  }
  .editor-header-bar {
    padding: 0 24px;
  }
  .editor-toolbar-inner {
    padding: 0 24px;
  }
}

/* Drag Handle */
.drag-handle-wrapper {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 24px;
  height: 24px;
  cursor: grab;
  color: var(--text-muted);
  border-radius: 4px;
  transition: background-color var(--transition-fast), color var(--transition-fast);
}

.drag-handle-wrapper:hover {
  background-color: var(--bg-hover);
  color: var(--text-primary);
}

.drag-handle-wrapper:active {
  cursor: grabbing;
}

.drag-handle-icon {
  width: 14px;
  height: 14px;
  opacity: 0.6;
}
</style>

<style>
/* ProseMirror Rich Text Render Styles */
.ProseMirror {
  outline: none;
  min-height: 100%;
  font-size: 15px;
  line-height: 1.6;
  color: var(--text-primary);
  font-family: inherit;
}

.ProseMirror p.is-editor-empty:first-child::before {
  content: attr(data-placeholder);
  float: left;
  color: var(--text-muted);
  pointer-events: none;
  height: 0;
}

.ProseMirror h1 {
  font-size: 28px;
  font-weight: 800;
  margin-top: 24px;
  margin-bottom: 12px;
  color: var(--text-primary);
  letter-spacing: -0.02em;
}

.ProseMirror h2 {
  font-size: 22px;
  font-weight: 750;
  margin-top: 20px;
  margin-bottom: 10px;
  color: var(--text-primary);
  letter-spacing: -0.01em;
}

.ProseMirror h3 {
  font-size: 18px;
  font-weight: 700;
  margin-top: 16px;
  margin-bottom: 8px;
  color: var(--text-primary);
}

.ProseMirror p {
  margin-bottom: 16px;
}

.ProseMirror ul {
  list-style-type: disc;
  padding-left: 24px;
  margin-bottom: 16px;
}

.ProseMirror ol {
  list-style-type: decimal;
  padding-left: 24px;
  margin-bottom: 16px;
}

.ProseMirror li {
  margin-bottom: 6px;
}

.ProseMirror blockquote {
  border-left: 4px solid var(--accent-color);
  padding: 8px 16px;
  margin: 0 0 16px 0;
  background-color: var(--bg-hover);
  border-radius: 0 8px 8px 0;
  font-style: italic;
  color: var(--text-secondary);
}

.ProseMirror code {
  background-color: var(--bg-hover);
  color: var(--accent-color);
  padding: 2px 6px;
  border-radius: 4px;
  font-family: var(--font-mono, monospace);
  font-size: 0.9em;
}

.ProseMirror pre {
  background-color: var(--bg-sidebar);
  border: 1px solid var(--border-color);
  padding: 16px;
  border-radius: 8px;
  font-family: var(--font-mono, monospace);
  font-size: 13.5px;
  overflow-x: auto;
  margin-bottom: 16px;
}

.ProseMirror pre code {
  background: transparent;
  color: inherit;
  padding: 0;
  font-size: inherit;
}

.ProseMirror img {
  max-width: 100%;
  height: auto;
  border-radius: 8px;
  margin: 16px 0;
  box-shadow: var(--shadow-sm);
}

.ProseMirror hr {
  border: none;
  border-top: 1px solid var(--border-color);
  margin: 24px 0;
}

.ProseMirror a {
  color: #2563eb;
  text-decoration: none;
  border-bottom: 1px solid transparent;
  transition: border-color 0.15s ease;
  cursor: pointer;
}

[data-theme="dark"] .ProseMirror a {
  color: #60a5fa;
}

.ProseMirror a:hover {
  border-bottom-color: currentColor;
}
</style>
