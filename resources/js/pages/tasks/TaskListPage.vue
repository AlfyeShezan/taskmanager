<template>
    <div class="space-y-6">
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">My Tasks</h2>
                <p class="text-sm text-gray-500 mt-1">Semua task yang ditugaskan ke Anda</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="flex flex-wrap items-center gap-3">
            <select v-model="filters.status" @change="fetchTasks" class="form-input w-36">
                <option value="">Semua Status</option>
                <option value="todo">To Do</option>
                <option value="in_progress">In Progress</option>
                <option value="review">Review</option>
                <option value="done">Done</option>
            </select>
            <select v-model="filters.priority" @change="fetchTasks" class="form-input w-36">
                <option value="">Semua Prioritas</option>
                <option value="urgent">Urgent</option>
                <option value="high">High</option>
                <option value="medium">Medium</option>
                <option value="low">Low</option>
            </select>
            <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
                <input v-model="filters.overdue" type="checkbox" class="rounded border-gray-300" @change="fetchTasks" />
                Hanya Overdue
            </label>
        </div>

        <!-- Stats bar -->
        <div class="flex gap-4 flex-wrap">
            <div v-for="(count, status) in statusCounts" :key="status" class="flex items-center gap-2">
                <div class="w-2 h-2 rounded-full" :style="{ backgroundColor: statusColor(status) }"></div>
                <span class="text-sm text-gray-600">{{ statusLabel(status) }}: <strong>{{ count }}</strong></span>
            </div>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="space-y-2">
            <div v-for="i in 5" :key="i" class="card p-4 animate-pulse h-16"></div>
        </div>

        <!-- Task list -->
        <div v-else-if="tasks.length" class="space-y-2">
            <RouterLink
                v-for="task in tasks"
                :key="task.id"
                :to="`/tasks/${task.id}`"
                class="card p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:shadow-md transition-all group"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <!-- Status indicator -->
                    <div class="w-3 h-3 rounded-full shrink-0" :style="{ backgroundColor: statusColor(task.status) }"></div>

                    <!-- Task info -->
                    <div class="min-w-0">
                        <p class="font-medium text-gray-900 group-hover:text-primary-600 transition-colors truncate">
                            {{ task.title }}
                        </p>
                        <p class="text-xs text-gray-400 mt-0.5">{{ task.project_name || task.project_id }}</p>
                    </div>
                </div>

                <!-- Meta -->
                <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0 pl-6 sm:pl-0">
                    <span :class="priorityClass(task.priority)">{{ task.priority }}</span>
                    <span v-if="task.deadline" :class="['text-xs', task.is_overdue ? 'text-red-500 font-medium' : 'text-gray-400']">
                        {{ formatDate(task.deadline) }}
                    </span>
                    <img v-if="task.assignee" :src="task.assignee.avatar_url" class="w-6 h-6 rounded-full object-cover" />
                </div>
            </RouterLink>
        </div>

        <!-- Empty state -->
        <div v-else class="text-center py-16">
            <CheckSquareIcon class="w-16 h-16 mx-auto text-gray-200 mb-4" />
            <h3 class="text-gray-500 font-medium">Tidak ada task</h3>
            <p class="text-sm text-gray-400 mt-1">Coba ubah filter atau buat task baru</p>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import { CheckCircleIcon as CheckSquareIcon } from '@heroicons/vue/24/outline';
import api from '@/services/api';
import { useAuthStore } from '@/stores/auth';

const authStore = useAuthStore();
const tasks = ref([]);
const loading = ref(true);
const filters = reactive({ status: '', priority: '', overdue: false });

const statusCounts = computed(() => {
    const counts = { todo: 0, in_progress: 0, review: 0, done: 0 };
    tasks.value.forEach(t => { if (counts[t.status] !== undefined) counts[t.status]++; });
    return counts;
});

onMounted(fetchTasks);

async function fetchTasks() {
    loading.value = true;
    try {
        // Fetch tasks across all projects where user is assigned
        // Use a general search endpoint
        const params = {
            assigned_to: authStore.user?.id,
            status:      filters.status || undefined,
            priority:    filters.priority || undefined,
            overdue:     filters.overdue || undefined,
        };
        // We aggregate from dashboard for simplicity
        const resp = await api.get('/dashboard');
        let allTasks = resp.data.recent_tasks || [];

        // Apply client-side filters
        if (filters.status) allTasks = allTasks.filter(t => t.status === filters.status);
        if (filters.priority) allTasks = allTasks.filter(t => t.priority === filters.priority);
        if (filters.overdue) allTasks = allTasks.filter(t => t.is_overdue);

        tasks.value = allTasks;
    } finally {
        loading.value = false;
    }
}

function statusLabel(status) {
    return { todo: 'To Do', in_progress: 'In Progress', review: 'Review', done: 'Done' }[status] || status;
}

function statusColor(status) {
    return { todo: '#9CA3AF', in_progress: '#3B82F6', review: '#F59E0B', done: '#10B981' }[status] || '#9CA3AF';
}

function priorityClass(priority) {
    return { low: 'badge-low', medium: 'badge-medium', high: 'badge-high', urgent: 'badge-urgent' }[priority] || 'badge';
}

function formatDate(date) {
    return new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
}
</script>
