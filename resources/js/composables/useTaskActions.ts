import { router } from '@inertiajs/vue3'
import type { Task } from '@/types/task'

export function useTaskActions() {
  const createTask = (groupId: string, title: string) => {
    router.post(`/groups/${groupId}/tasks`, { title }, {
      preserveState: true,
      preserveScroll: true
    })
  }

  const createSegment = (projectId: string, name: string) => {
    router.post(`/projects/${projectId}/groups`, { name }, {
      preserveState: true,
      preserveScroll: true
    })
  }

  const renameSegment = (groupId: string, name: string) => {
    router.put(`/groups/${groupId}`, { name }, {
      preserveState: true,
      preserveScroll: true
    })
  }

  const deleteSegment = (groupId: string) => {
    router.delete(`/groups/${groupId}`, {
      preserveState: true,
      preserveScroll: true
    })
  }

  const updateTask = (taskId: string, updates: Partial<Task>) => {
    const data: any = {}
    if (updates.title !== undefined) data.title = updates.title
    if (updates.completed !== undefined) data.completed = updates.completed
    if (updates.dueDate !== undefined) data.due_date = updates.dueDate
    if (updates.priority !== undefined) data.priority = updates.priority ? updates.priority.toLowerCase() : ''
    if (updates.content !== undefined) data.content = updates.content

    router.put(`/tasks/${taskId}`, data, {
      preserveState: true,
      preserveScroll: true
    })
  }

  const moveTask = (taskId: string, targetGroupId: string, position?: number) => {
    router.patch(`/tasks/${taskId}/move`, {
      target_group_id: targetGroupId,
      position: position
    }, {
      preserveState: true,
      preserveScroll: true
    })
  }

  const deleteTask = (taskId: string) => {
    router.delete(`/tasks/${taskId}`, {
      preserveState: true,
      preserveScroll: true
    })
  }

  const archiveTask = (taskId: string) => {
    router.patch(`/tasks/${taskId}/archive`, {}, {
      preserveState: true,
      preserveScroll: true
    })
  }

  const restoreTask = (taskId: string) => {
    router.patch(`/tasks/${taskId}/restore`, {}, {
      preserveState: true,
      preserveScroll: true
    })
  }

  return {
    createTask,
    createSegment,
    renameSegment,
    deleteSegment,
    updateTask,
    moveTask,
    deleteTask,
    archiveTask,
    restoreTask
  }
}
