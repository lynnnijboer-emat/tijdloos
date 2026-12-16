<script setup lang="ts">
import ProjectCardItem from '@/components/portfolio/ProjectCardItem.vue';
import { revealStagger } from '@/lib/reveal';
import type { ProjectCard } from '@/types/portfolio';

defineProps<{
    projects: ProjectCard[];
}>();
</script>

<template>
    <ul class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
        <li v-for="(project, index) in projects" :key="project.slug" v-reveal="{ delay: revealStagger(index), fade: true }">
            <ProjectCardItem :project="project" />
        </li>
    </ul>
</template>
