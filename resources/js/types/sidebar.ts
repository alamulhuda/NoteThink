export interface Workspace {
  id: string
  name: string
  avatar?: string
}

export interface MenuItem {
  id: string
  name: string
  icon: 'dashboard' | 'notes'
}

export interface ProjectItem {
  id: string
  name: string
}
