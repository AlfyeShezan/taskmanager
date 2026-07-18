<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Projects</h2>
                <p class="text-sm text-gray-500 mt-1">Kelola semua project Anda</p>
            </div>
            <RouterLink to="/projects/create" class="btn-primary">
                <PlusIcon class="w-4 h-4" />
                Project Baru
            </RouterLink>
        </div>

        <!-- Filters -->
        <div class="flex flex-wrap items-center gap-3">
            <input
                v-model="search"
                type="text"
                class="form-input w-56"
                placeholder="Cari project..."
                @input="debouncedFetch"
            />
            <select v-model="statusFilter" @change="fetchProjects" class="form-input w-36">
                <option value="">Semua Status</option>
                <option value="active">Aktif</option>
                <option value="completed">Selesai</option>
                <option value="archived">Diarsipkan</option>
            </select>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            <div v-for="i in 6" :key="i" class="card p-5 animate-pulse">
                <div class="h-5 bg-gray-200 rounded w-32 mb-3"></div>
                <div class="h-3 bg-gray-100 rounded w-full mb-2"></div>
                <div class="h-3 bg-gray-100 rounded w-3/4"></div>
            </div>
        </div>

        <!-- Grid -->
        <div v-else-if="projectStore.projects.length" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            <div
                v-for="project in projectStore.projects"
                :key="project.id"
                class="card hover:shadow-md transition-all cursor-pointer group"
                @click="$router.push(`/projects/${project.id}/kanban`)"
            >
                <div class="p-5">
                    <!-- Header -->
                    <div class="flex items-start justify-between mb-3">
                        <div class="flex items-center gap-3">
                            <div
                                class="w-10 h-10 rounded-xl flex items-center justify-center text-white font-bold text-sm shrink-0"
                                :style="{ backgroundColor: project.color }"
                            >
                                {{ project.name[0].toUpperCase() }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-semibold text-gray-900 truncate group-hover:text-primary-600 transition-colors">
                                    {{ project.name }}
                                </h3>
                                <p class="text-xs text-gray-400">{{ project.tasks_count }} tasks</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <span :class="statusClass(project.status)">{{ statusLabel(project.status) }}</span>
                        </div>
                    </div>

                    <!-- Description -->
                    <p v-if="project.description" class="text-sm text-gray-500 line-clamp-2 mb-4">
                        {{ project.description }}
                    </p>

                    <!-- Progress -->
                    <div class="mb-4">
                        <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
                            <span>Progress</span>
                            <span class="font-medium">{{ project.progress }}%</span>
                        </div>
                        <div class="bg-gray-100 rounded-full h-1.5">
                            <div
                                class="h-1.5 rounded-full transition-all"
                                :style="{ width: project.progress + '%', backgroundColor: project.color }"
                            ></div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="flex items-center justify-between">
                        <!-- Members avatars -->
                        <div class="flex -space-x-2">
                            <img
                                v-for="member in project.members.slice(0, 4)"
                                :key="member.id"
                                :src="member.avatar_url"
                                :alt="member.name"
                                :title="member.name"
                                class="w-6 h-6 rounded-full ring-2 ring-white object-cover"
                            />
                            <div v-if="project.members.length > 4" class="w-6 h-6 rounded-full ring-2 ring-white bg-gray-200 flex items-center justify-center">
                                <span class="text-xs text-gray-500 font-medium">+{{ project.members.length - 4 }}</span>
                            </div>
                        </div>
                        <!-- Deadline -->
                        <span v-if="project.deadline" :class="['text-xs flex items-center gap-1', project.is_overdue ? 'text-red-500 font-medium' : 'text-gray-400']">
                            <CalendarIcon class="w-3.5 h-3.5" />
                            {{ formatDate(project.deadline) }}
                        </span>
                    </div>
                </div>

                <!-- Quick actions -->
                <div class="px-5 py-3 border-t border-gray-50 flex gap-2">
                    <RouterLink
                        :to="`/projects/${project.id}/kanban`"
                        @click.stop
                        class="btn-secondary btn-sm flex-1 justify-center text-xs"
                    >
                        Kanban
                    </RouterLink>
                    <RouterLink
                        :to="`/projects/${project.id}/settings`"
                        @click.stop
                        class="btn-ghost btn-sm"
                    >
                        <Cog6ToothIcon class="w-4 h-4" />
                    </RouterLink>
                </div>
            </div>
        </div>

        <!-- Empty state -->
        <div v-else class="text-center py-20">
            <FolderIcon class="w-16 h-16 mx-auto text-gray-200 mb-4" />
            <h3 class="text-gray-500 font-medium mb-2">Belum ada project</h3>
            <p class="text-sm text-gray-400 mb-4">Buat project pertama Anda untuk mulai berkolaborasi</p>
            <RouterLink to="/projects/create" class="btn-primary">
                <PlusIcon class="w-4 h-4" />
                Buat Project
            </RouterLink>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import { PlusIcon, FolderIcon, CalendarIcon, Cog6ToothIcon } from '@heroicons/vue/24/outline';
import { useProjectStore } from '@/stores/projects';

const projectStore = useProjectStore();
const loading = ref(true);
const search = ref('');
const statusFilter = ref('');
let debounceTimer;

onMounted(() => fetchProjects());

async function fetchProjects() {
    loading.value = true;
    try {
        await projectStore.fetchProjects({ search: search.value, status: statusFilter.value });
    } finally {
        loading.value = false;
    }
}

function debouncedFetch() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(fetchProjects, 400);
}

function statusLabel(status) {
    return { active: 'Aktif', completed: 'Selesai', archived: 'Diarsipkan' }[status] || status;
}

function statusClass(status) {
    return {
        active:    'badge bg-green-100 text-green-700',
        completed: 'badge bg-blue-100 text-blue-700',
        archived:  'badge bg-gray-100 text-gray-600',
    }[status] || 'badge';
}

function formatDate(date) {
    return new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}
</script>
