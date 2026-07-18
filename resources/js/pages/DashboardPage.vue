<template>
    <div class="space-y-6">
        <!-- Welcome header -->
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Selamat datang, {{ authStore.user?.name?.split(' ')[0] }}! 👋</h2>
                <p class="text-gray-500 mt-1">Berikut ringkasan aktivitas Anda hari ini</p>
            </div>
            <RouterLink to="/projects/create" class="btn-primary">
                <PlusIcon class="w-4 h-4" />
                Project Baru
            </RouterLink>
        </div>

        <!-- Stats cards -->
        <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div v-for="i in 4" :key="i" class="card p-5 animate-pulse">
                <div class="h-4 bg-gray-200 rounded w-24 mb-3"></div>
                <div class="h-8 bg-gray-200 rounded w-16"></div>
            </div>
        </div>

        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="card p-5 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-sm text-gray-500">Total Projects</span>
                    <div class="w-9 h-9 bg-blue-100 rounded-lg flex items-center justify-center">
                        <FolderIcon class="w-5 h-5 text-blue-600" />
                    </div>
                </div>
                <p class="text-3xl font-bold text-gray-900">{{ stats.total_projects }}</p>
                <p class="text-xs text-green-600 mt-1">{{ stats.active_projects }} aktif</p>
            </div>

            <div class="card p-5 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-sm text-gray-500">Total Tasks</span>
                    <div class="w-9 h-9 bg-purple-100 rounded-lg flex items-center justify-center">
                        <ClipboardDocumentCheckIcon class="w-5 h-5 text-purple-600" />
                    </div>
                </div>
                <p class="text-3xl font-bold text-gray-900">{{ stats.total_tasks }}</p>
                <p class="text-xs text-purple-600 mt-1">{{ stats.in_progress }} sedang dikerjakan</p>
            </div>

            <div class="card p-5 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-sm text-gray-500">Selesai</span>
                    <div class="w-9 h-9 bg-green-100 rounded-lg flex items-center justify-center">
                        <CheckIcon class="w-5 h-5 text-green-600" />
                    </div>
                </div>
                <p class="text-3xl font-bold text-gray-900">{{ stats.completed_tasks }}</p>
                <p class="text-xs text-green-600 mt-1">
                    {{ stats.total_tasks > 0 ? Math.round(stats.completed_tasks / stats.total_tasks * 100) : 0 }}% completion rate
                </p>
            </div>

            <div class="card p-5 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-sm text-gray-500">Overdue</span>
                    <div class="w-9 h-9 bg-red-100 rounded-lg flex items-center justify-center">
                        <ExclamationTriangleIcon class="w-5 h-5 text-red-600" />
                    </div>
                </div>
                <p class="text-3xl font-bold text-red-600">{{ stats.overdue_tasks }}</p>
                <p class="text-xs text-red-500 mt-1">Perlu perhatian</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Recent projects -->
            <div class="lg:col-span-2 card">
                <div class="card-header flex items-center justify-between">
                    <h3 class="font-semibold text-gray-900">Projects Terbaru</h3>
                    <RouterLink to="/projects" class="text-sm text-primary-600 hover:underline">Lihat semua</RouterLink>
                </div>
                <div class="divide-y divide-gray-50">
                    <div v-if="loading" v-for="i in 4" :key="i" class="px-6 py-4 animate-pulse">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 bg-gray-200 rounded-lg"></div>
                            <div class="flex-1">
                                <div class="h-4 bg-gray-200 rounded w-40 mb-2"></div>
                                <div class="h-2 bg-gray-100 rounded-full"></div>
                            </div>
                        </div>
                    </div>
                    <RouterLink
                        v-else
                        v-for="project in recentProjects"
                        :key="project.id"
                        :to="`/projects/${project.id}/kanban`"
                        class="flex items-center gap-3 px-6 py-4 hover:bg-gray-50 transition-colors"
                    >
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0" :style="{ backgroundColor: project.color + '20' }">
                            <div class="w-3 h-3 rounded-full" :style="{ backgroundColor: project.color }"></div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-gray-900 truncate">{{ project.name }}</p>
                            <div class="flex items-center gap-2 mt-1">
                                <div class="flex-1 bg-gray-100 rounded-full h-1.5">
                                    <div
                                        class="bg-primary-500 h-1.5 rounded-full transition-all"
                                        :style="{ width: project.progress + '%' }"
                                    ></div>
                                </div>
                                <span class="text-xs text-gray-500 shrink-0">{{ project.progress }}%</span>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-sm font-medium text-gray-900">{{ project.tasks_count }}</p>
                            <p class="text-xs text-gray-400">tasks</p>
                        </div>
                    </RouterLink>
                    <div v-if="!loading && recentProjects.length === 0" class="px-6 py-8 text-center text-gray-400">
                        <FolderIcon class="w-10 h-10 mx-auto mb-2 text-gray-300" />
                        <p class="text-sm">Belum ada project</p>
                    </div>
                </div>
            </div>

            <!-- Upcoming deadlines + Overdue -->
            <div class="space-y-6">
                <!-- Overdue tasks -->
                <div v-if="overdueTasks.length > 0" class="card border-red-200">
                    <div class="card-header bg-red-50">
                        <h3 class="font-semibold text-red-800 flex items-center gap-2">
                            <ExclamationTriangleIcon class="w-4 h-4" />
                            Tasks Overdue ({{ overdueTasks.length }})
                        </h3>
                    </div>
                    <div class="divide-y divide-gray-50">
                        <RouterLink
                            v-for="task in overdueTasks.slice(0, 4)"
                            :key="task.id"
                            :to="`/tasks/${task.id}`"
                            class="flex items-start gap-3 px-4 py-3 hover:bg-red-50 transition-colors"
                        >
                            <div class="w-2 h-2 rounded-full bg-red-500 mt-1.5 shrink-0"></div>
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-900 truncate">{{ task.title }}</p>
                                <p class="text-xs text-red-500">{{ task.project_name }} · {{ task.deadline }}</p>
                            </div>
                        </RouterLink>
                    </div>
                </div>

                <!-- Upcoming deadlines -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="font-semibold text-gray-900">Deadline 7 Hari</h3>
                    </div>
                    <div class="divide-y divide-gray-50">
                        <RouterLink
                            v-for="task in upcomingDeadlines.slice(0, 5)"
                            :key="task.id"
                            :to="`/tasks/${task.id}`"
                            class="flex items-start gap-3 px-4 py-3 hover:bg-gray-50 transition-colors"
                        >
                            <div class="text-center shrink-0">
                                <p class="text-xs font-bold text-primary-600">{{ formatDeadlineDay(task.deadline) }}</p>
                                <p class="text-xs text-gray-400">{{ formatDeadlineMonth(task.deadline) }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-900 truncate">{{ task.title }}</p>
                                <p class="text-xs text-gray-400 truncate">{{ task.project_name }}</p>
                            </div>
                        </RouterLink>
                        <div v-if="!upcomingDeadlines.length" class="px-4 py-6 text-center text-gray-400 text-sm">
                            Tidak ada deadline dalam 7 hari
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent tasks table -->
        <div class="card">
            <div class="card-header flex items-center justify-between">
                <h3 class="font-semibold text-gray-900">Tasks Terbaru</h3>
                <RouterLink to="/tasks" class="text-sm text-primary-600 hover:underline">Lihat semua</RouterLink>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100">
                            <th class="text-left px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Task</th>
                            <th class="text-left px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Project</th>
                            <th class="text-left px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="text-left px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Prioritas</th>
                            <th class="text-left px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Deadline</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="task in recentTasks" :key="task.id" class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-3">
                                <RouterLink :to="`/tasks/${task.id}`" class="font-medium text-gray-900 hover:text-primary-600">
                                    {{ task.title }}
                                </RouterLink>
                            </td>
                            <td class="px-6 py-3 text-gray-500">{{ task.project_name }}</td>
                            <td class="px-6 py-3">
                                <span :class="statusClass(task.status)">{{ statusLabel(task.status) }}</span>
                            </td>
                            <td class="px-6 py-3">
                                <span :class="priorityClass(task.priority)">{{ task.priority }}</span>
                            </td>
                            <td class="px-6 py-3 text-gray-500">{{ task.deadline || '-' }}</td>
                        </tr>
                        <tr v-if="!recentTasks.length">
                            <td colspan="5" class="px-6 py-8 text-center text-gray-400">Belum ada task</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import {
    FolderIcon, ClipboardDocumentCheckIcon, CheckIcon, ExclamationTriangleIcon, PlusIcon
} from '@heroicons/vue/24/outline';
import { useAuthStore } from '@/stores/auth';
import api from '@/services/api';

const authStore = useAuthStore();

const loading = ref(true);
const stats = ref({
    total_projects: 0, active_projects: 0,
    total_tasks: 0, completed_tasks: 0, in_progress: 0, overdue_tasks: 0,
});
const recentProjects = ref([]);
const recentTasks = ref([]);
const overdueTasks = ref([]);
const upcomingDeadlines = ref([]);

onMounted(async () => {
    try {
        const response = await api.get('/dashboard');
        const data = response.data;
        stats.value = data.stats;
        recentProjects.value = data.recent_projects;
        recentTasks.value = data.recent_tasks;
        overdueTasks.value = data.overdue_tasks;
        upcomingDeadlines.value = data.upcoming_deadlines;
    } finally {
        loading.value = false;
    }
});

function statusLabel(status) {
    const map = { todo: 'To Do', in_progress: 'In Progress', review: 'Review', done: 'Done' };
    return map[status] || status;
}

function statusClass(status) {
    const map = {
        todo:        'badge-todo',
        in_progress: 'badge-in-progress',
        review:      'badge-review',
        done:        'badge-done',
    };
    return map[status] || 'badge';
}

function priorityClass(priority) {
    const map = { low: 'badge-low', medium: 'badge-medium', high: 'badge-high', urgent: 'badge-urgent' };
    return map[priority] || 'badge';
}

function formatDeadlineDay(date) {
    return new Date(date).getDate();
}

function formatDeadlineMonth(date) {
    return new Date(date).toLocaleString('id-ID', { month: 'short' });
}
</script>
