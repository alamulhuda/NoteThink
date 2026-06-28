<script setup lang="ts">
import type { TaskGroup } from '@/types/task'

defineProps<{
  projectId: string
  taskGroups: TaskGroup[]
  searchQuery: string
}>()

const emit = defineEmits<{
  (e: 'open-archive'): void
  (e: 'update-groups', groups: TaskGroup[]): void
}>()
</script>

<template>
  <div class="screen-view h-full flex flex-col">
    <div class="flex items-center gap-4 mb-6">
      <button
        class="px-3 py-1.5 bg-gray-100 text-gray-600 text-sm rounded-lg hover:bg-gray-200"
        @click="emit('open-archive')"
      >
        Archive
      </button>
    </div>

    <div v-if="taskGroups.length === 0" class="flex-1 flex items-center justify-center text-gray-400">
      No task groups yet
    </div>
    <div v-else class="flex-1 flex gap-4 overflow-x-auto pb-4">
      <div
        v-for="group in taskGroups"
        :key="group.id"
        class="flex-shrink-0 w-72 bg-gray-50 rounded-xl p-4 flex flex-col"
      >
        <div class="font-semibold text-gray-800 mb-3">{{ group.name }}</div>
        <div class="space-y-2 flex-1 overflow-y-auto">
          <div
            v-for="task in group.tasks"
            :key="task.id"
            class="p-3 bg-white rounded-lg border border-gray-200 shadow-sm cursor-pointer hover:shadow-md"
          >
            <div class="flex items-start gap-2">
              <div
                class="w-4 h-4 mt-0.5 rounded-full border-2 flex-shrink-0 cursor-pointer"
                :class="task.completed ? 'bg-blue-600 border-blue-600' : 'border-gray-300'"
              >
                <svg v-if="task.completed" class="w-3 h-3 text-white mx-auto" viewBox="0 0 12 12" fill="none">
                  <path d="M2.5 6L5 8.5L9.5 3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
              </div>
              <div>
                <div class="text-sm font-medium text-gray-800" :class="{ 'line-through text-gray-400': task.completed }">
                  {{ task.title }}
                </div>
                <div v-if="task.priority" class="text-xs mt-1" :class="{
                  'text-red-500': task.priority === 'High',
                  'text-orange-500': task.priority === 'Medium',
                  'text-green-500': task.priority === 'Low'
                }">
                  {{ task.priority }}
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
