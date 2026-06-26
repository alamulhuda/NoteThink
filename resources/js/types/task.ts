export interface Task {
  id: string
  title: string
  completed: boolean
  dueDate: string
  priority: 'High' | 'Medium' | 'Low' | ''
  content?: string
  attachments?: string[]
  isArchived?: boolean
}

export interface TaskGroup {
  id: string
  name: string
  tasks: Task[]
}

export interface Project {
  id: string
  name: string
  workspaceId?: string
}

