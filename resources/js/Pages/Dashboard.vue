<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import DashboardScreen from '@/components/features/dashboard/DashboardScreen.vue'
import type { Note } from '@/types/note'
import type { ProjectItem } from '@/types/sidebar'

defineProps<{
  notes: Note[]
  projects: ProjectItem[]
}>()
</script>

<template>
  <Head title="Dashboard" />

  <AppLayout>
    <template #default>
      <DashboardScreen :notes="notes" :projects="projects" />
    </template>
  </AppLayout>
</template>
