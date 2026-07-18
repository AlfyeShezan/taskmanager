<template>
    <div class="space-y-6">
        <div v-if="loading" class="animate-pulse space-y-4">
            <div class="h-8 bg-gray-200 rounded w-48"></div>
            <div class="h-4 bg-gray-100 rounded w-96"></div>
        </div>

        <div v-else-if="project">
            <div class="flex items-center justify-between flex-wrap gap-4">
                <div class="flex items-center gap-3">
                    <RouterLink to="/projects" class="text-gray-400 hover:text-gray-600">
                        <ArrowLeftIcon class="w-5 h-5" />
                    </RouterLink>
                    <div
                        class="w-10 h-10 rounded-xl flex items-center justify-center text-white font-bold"
                        :style="{ backgroundColor: project.color }"
                    >
                        {{ project.name[0] }}
                    </div>
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">{{ project.name }}</h2>
                        <p class="text-sm text-gray-500">{{ project.members?.length || 0 }} anggota · {{ project.tasks_count }} tasks</p>
                    </div>
                </div>
                <RouterLink :to="`/projects/${project.id}/kanban`" class="btn-primary">
                    Buka Kanban
                </RouterLink>
            </div>

            <div class="card p-5">
                <p v-if="project.description" class="text-gray-600 mb-4">{{ project.description }}</p>
                <div class="flex flex-wrap gap-6 text-sm">
                    <div>
                        <span class="text-gray-400">Status</span>
                        <p class="font-medium mt-0.5">{{ project.status }}</p>
                    </div>
                    <div>
                        <span class="text-gray-400">Progress</span>
                        <p class="font-medium mt-0.5">{{ project.progress }}%</p>
                    </div>
                    <div v-if="project.deadline">
                        <span class="text-gray-400">Deadline</span>
                        <p class="font-medium mt-0.5">{{ project.deadline }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { ArrowLeftIcon } from '@heroicons/vue/24/outline';
import { useProjectStore } from '@/stores/projects';

const route = useRoute();
const projectStore = useProjectStore();
const project = ref(null);
const loading = ref(true);

onMounted(async () => {
    try {
        project.value = await projectStore.fetchProject(parseInt(route.params.id));
    } finally {
        loading.value = false;
    }
});
</script>
