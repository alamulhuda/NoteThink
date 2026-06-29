<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import ProjectScreen from '@/Components/features/tasks/ProjectScreen.vue'
import type { Project, TaskGroup } from '@/types/task'
import { useTaskActions } from '@/composables/useTaskActions'

const props = defineProps<{
  project: Project
  taskGroups: TaskGroup[]
}>()

const { createTask, createSegment, renameSegment, updateTask, moveTask } = useTaskActions()

const handleUpdateGroups = (newGroups: TaskGroup[]) => {
  // 1. Detect if a new group was added
  if (newGroups.length > props.taskGroups.length) {
    const addedGroup = newGroups.find(ng => !props.taskGroups.some(og => og.id === ng.id))
    if (addedGroup && addedGroup.id.startsWith('group-')) {
      createSegment(props.project.id, addedGroup.name)
      return
    }
  }

  // Loop through groups to find modifications
  for (const newGroup of newGroups) {
    const oldGroup = props.taskGroups.find(og => og.id === newGroup.id)
    if (!oldGroup) continue

    // 2. Detect segment rename
    if (newGroup.name !== oldGroup.name) {
      renameSegment(newGroup.id, newGroup.name)
      return
    }

    // 3. Detect if task was added
    if (newGroup.tasks.length > oldGroup.tasks.length) {
      const addedTask = newGroup.tasks.find(nt => !oldGroup.tasks.some(ot => ot.id === nt.id))
      if (addedTask && addedTask.id.startsWith('task-')) {
        createTask(newGroup.id, addedTask.title)
        return
      }
    }

    // Loop through tasks to detect edits or moves
    for (let i = 0; i < newGroup.tasks.length; i++) {
      const newTask = newGroup.tasks[i]
      const oldTaskIndexInOldGroup = oldGroup.tasks.findIndex(ot => ot.id === newTask.id)

      if (oldTaskIndexInOldGroup !== -1) {
        const oldTask = oldGroup.tasks[oldTaskIndexInOldGroup]
        
        // 4. Detect task updates (title, completed, priority)
        if (newTask.title !== oldTask.title) {
          updateTask(newTask.id, { title: newTask.title })
          return
        }
        if (newTask.completed !== oldTask.completed) {
          updateTask(newTask.id, { completed: newTask.completed })
          return
        }
        if (newTask.priority !== oldTask.priority) {
          updateTask(newTask.id, { priority: newTask.priority })
          return
        }

        // 5. Detect task move within the same group (reorder)
        if (oldTaskIndexInOldGroup !== i) {
          moveTask(newTask.id, newGroup.id, i)
          return
        }
      } else {
        // Task is in this group now, but was in a different group before (move group)
        for (const og of props.taskGroups) {
          const idx = og.tasks.findIndex(ot => ot.id === newTask.id)
          if (idx !== -1) {
            moveTask(newTask.id, newGroup.id, i)
            return
          }
        }
      }
    }
  }
}
</script>

<template>
  <Head :title="project.name" />

  <AppLayout v-slot="{ searchQuery, openArchive }">
    <ProjectScreen
      :project-id="project.id"
      :task-groups="taskGroups"
      :search-query="searchQuery"
      @open-archive="openArchive"
      @update-groups="handleUpdateGroups"
    />
  </AppLayout>
</template>
