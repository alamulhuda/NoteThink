<script setup lang="ts">
import type { Note } from '@/types/note'
import type { ProjectItem } from '@/types/sidebar'

defineProps<{
  notes: Note[]
  projects: ProjectItem[]
}>()
</script>

<template>
  <div class="screen-view dashboard-screen">
    <div class="screen-intro">
            <h2>Welcome Back, Galih 👋</h2>
            <p>Here's a summary of your workspace productivity for today.</p>
          </div>

          <!-- Gorgeous Grid Stats Cards -->
          <div class="stats-grid">
            <div class="stat-card card-gradient-1">
              <div class="stat-header">
                <span>Total Notes Created</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                </svg>
              </div>
              <div class="stat-value">{{ notes.length }}</div>
              <div class="stat-detail">Synchronized globally</div>
            </div>

            <div class="stat-card card-gradient-2">
              <div class="stat-header">
                <span>Active Projects</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                </svg>
              </div>
              <div class="stat-value">{{ projects.length }}</div>
              <div class="stat-detail">2 workspaces mapped</div>
            </div>

            <div class="stat-card card-gradient-3">
              <div class="stat-header">
                <span>Productivity Ratio</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                  <polyline points="2 17 12 22 22 17"></polyline>
                  <polyline points="2 12 12 17 22 12"></polyline>
                </svg>
              </div>
              <div class="stat-value">84%</div>
              <div class="stat-detail">Based on active tasks</div>
            </div>
          </div>

          <!-- Glassmorphism Container with Recent Activity -->
          <div class="activity-panel">
            <h3>Recent Notes Activity</h3>
            <div class="activity-list">
              <div v-for="note in notes.slice(0, 3)" :key="note.id" class="activity-item">
                <div class="activity-dot"></div>
                <div class="activity-details">
                  <span class="activity-title">{{ note.title }}</span>
                  <span class="activity-time">Modified: {{ note.updatedAt }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>
</template>

<style scoped>
.dashboard-screen {
  padding: 20px;
}

.screen-intro {
  margin-bottom: 32px;
}

.screen-intro h2 {
  font-size: 24px;
  font-weight: 700;
  color: var(--text-primary);
  margin-bottom: 4px;
}

.screen-intro p {
  color: var(--text-secondary);
  font-size: 14px;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 24px;
  margin-bottom: 32px;
}

.stat-card {
  border-radius: 16px;
  padding: 24px;
  color: #ffffff;
  box-shadow: var(--shadow-md);
  position: relative;
  overflow: hidden;
  transition: transform var(--transition-normal);
}

.stat-card:hover {
  transform: translateY(-4px);
}

.card-gradient-1 {
  background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
}

.card-gradient-2 {
  background: linear-gradient(135deg, #10b981 0%, #047857 100%);
}

.card-gradient-3 {
  background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);
}

.stat-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 13px;
  font-weight: 500;
  opacity: 0.85;
  margin-bottom: 12px;
}

.stat-header svg {
  width: 20px;
  height: 20px;
}

.stat-value {
  font-size: 36px;
  font-weight: 700;
  margin-bottom: 8px;
}

.stat-detail {
  font-size: 12px;
  opacity: 0.75;
}

.activity-panel {
  background-color: var(--bg-sidebar);
  border: 1px solid var(--border-sidebar);
  border-radius: 16px;
  padding: 24px;
  box-shadow: var(--shadow-sm);
  transition: border-color var(--transition-normal), background-color var(--transition-normal);
}

.activity-panel h3 {
  font-size: 16px;
  font-weight: 600;
  margin-bottom: 20px;
  color: var(--text-primary);
}

.activity-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.activity-item {
  display: flex;
  align-items: center;
  gap: 16px;
  padding-bottom: 16px;
  border-bottom: 1px solid var(--border-color);
}

.activity-item:last-child {
  padding-bottom: 0;
  border-bottom: none;
}

.activity-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background-color: var(--accent-color);
  box-shadow: 0 0 8px var(--accent-color);
  flex-shrink: 0;
}

.activity-details {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.activity-title {
  font-size: 14px;
  font-weight: 550;
  color: var(--text-primary);
}

.activity-time {
  font-size: 12px;
  color: var(--text-muted);
}

</style>
