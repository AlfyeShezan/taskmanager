<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Eisenhower Priority Matrix</h2>
                <p class="text-sm text-gray-500 mt-1">Klasifikasi tugas berdasarkan tingkat kepentingan dan urgensi</p>
            </div>
            <div class="flex items-center gap-2 text-xs text-gray-500 bg-white px-3 py-2 rounded-lg shadow-xs border border-gray-200">
                <span class="font-bold text-gray-700">Total Tasks:</span> {{ tasks.length }}
            </div>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="card p-12 text-center">
            <div class="w-8 h-8 border-2 border-primary-500 border-t-transparent rounded-full animate-spin mx-auto"></div>
            <p class="text-sm text-gray-400 mt-3">Memuat matriks prioritas...</p>
        </div>

        <!-- 2x2 Quadrant Board -->
        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Quadrant 1: Do First -->
            <div class="card p-5 border-l-4 border-l-red-500 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-red-500"></span>
                            <h3 class="font-bold text-gray-900">1. Do First (Lakukan Segera)</h3>
                        </div>
                        <span class="text-xs font-bold bg-red-50 text-red-600 px-2.5 py-0.5 rounded-full border border-red-100">
                            {{ q1Tasks.length }} Task
                        </span>
                    </div>
                    <p class="text-xs text-gray-400 mb-4">Mendesak & Penting — Prioritas tinggi dengan deadline dekat</p>

                    <div class="space-y-2 max-h-[350px] overflow-y-auto pr-1">
                        <div 
                            v-for="task in q1Tasks" 
                            :key="task.id"
                            @click="selectedTask = task"
                            class="p-3 bg-red-50/40 hover:bg-red-50 border border-red-100 rounded-lg cursor-pointer transition-all group"
                        >
                            <p class="font-semibold text-sm text-gray-900 group-hover:text-red-600 transition-colors truncate">{{ task.title }}</p>
                            <div class="flex items-center justify-between text-xs text-gray-500 mt-2">
                                <span class="badge badge-urgent text-[10px]">{{ task.priority }}</span>
                                <span v-if="task.deadline" :class="['text-[11px]', task.is_overdue ? 'text-red-600 font-bold' : 'text-gray-400']">
                                    {{ formatDate(task.deadline) }}
                                </span>
                            </div>
                        </div>
                        <div v-if="!q1Tasks.length" class="text-center py-8 text-xs text-gray-400">
                            Tidak ada task di kuadran ini
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quadrant 2: Schedule -->
            <div class="card p-5 border-l-4 border-l-blue-500 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-blue-500"></span>
                            <h3 class="font-bold text-gray-900">2. Schedule (Jadwalkan)</h3>
                        </div>
                        <span class="text-xs font-bold bg-blue-50 text-blue-600 px-2.5 py-0.5 rounded-full border border-blue-100">
                            {{ q2Tasks.length }} Task
                        </span>
                    </div>
                    <p class="text-xs text-gray-400 mb-4">Penting, Tidak Mendesak — Fokus perencanaan jangka panjang</p>

                    <div class="space-y-2 max-h-[350px] overflow-y-auto pr-1">
                        <div 
                            v-for="task in q2Tasks" 
                            :key="task.id"
                            @click="selectedTask = task"
                            class="p-3 bg-blue-50/40 hover:bg-blue-50 border border-blue-100 rounded-lg cursor-pointer transition-all group"
                        >
                            <p class="font-semibold text-sm text-gray-900 group-hover:text-blue-600 transition-colors truncate">{{ task.title }}</p>
                            <div class="flex items-center justify-between text-xs text-gray-500 mt-2">
                                <span class="badge badge-high text-[10px]">{{ task.priority }}</span>
                                <span v-if="task.deadline" class="text-[11px] text-gray-400">
                                    {{ formatDate(task.deadline) }}
                                </span>
                            </div>
                        </div>
                        <div v-if="!q2Tasks.length" class="text-center py-8 text-xs text-gray-400">
                            Tidak ada task di kuadran ini
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quadrant 3: Delegate -->
            <div class="card p-5 border-l-4 border-l-amber-500 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-amber-500"></span>
                            <h3 class="font-bold text-gray-900">3. Delegate (Delegasikan)</h3>
                        </div>
                        <span class="text-xs font-bold bg-amber-50 text-amber-600 px-2.5 py-0.5 rounded-full border border-amber-100">
                            {{ q3Tasks.length }} Task
                        </span>
                    </div>
                    <p class="text-xs text-gray-400 mb-4">Mendesak, Tidak Penting — Pekerjaan rutin dengan waktu singkat</p>

                    <div class="space-y-2 max-h-[350px] overflow-y-auto pr-1">
                        <div 
                            v-for="task in q3Tasks" 
                            :key="task.id"
                            @click="selectedTask = task"
                            class="p-3 bg-amber-50/40 hover:bg-amber-50 border border-amber-100 rounded-lg cursor-pointer transition-all group"
                        >
                            <p class="font-semibold text-sm text-gray-900 group-hover:text-amber-600 transition-colors truncate">{{ task.title }}</p>
                            <div class="flex items-center justify-between text-xs text-gray-500 mt-2">
                                <span class="badge badge-medium text-[10px]">{{ task.priority }}</span>
                                <span v-if="task.deadline" class="text-[11px] text-gray-400">
                                    {{ formatDate(task.deadline) }}
                                </span>
                            </div>
                        </div>
                        <div v-if="!q3Tasks.length" class="text-center py-8 text-xs text-gray-400">
                            Tidak ada task di kuadran ini
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quadrant 4: Eliminate -->
            <div class="card p-5 border-l-4 border-l-gray-400 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-gray-400"></span>
                            <h3 class="font-bold text-gray-900">4. Eliminate (Abaikan / Nanti)</h3>
                        </div>
                        <span class="text-xs font-bold bg-gray-100 text-gray-600 px-2.5 py-0.5 rounded-full border border-gray-200">
                            {{ q4Tasks.length }} Task
                        </span>
                    </div>
                    <p class="text-xs text-gray-400 mb-4">Tidak Mendesak & Tidak Penting — Tugas opsional / back-burner</p>

                    <div class="space-y-2 max-h-[350px] overflow-y-auto pr-1">
                        <div 
                            v-for="task in q4Tasks" 
                            :key="task.id"
                            @click="selectedTask = task"
                            class="p-3 bg-gray-50 hover:bg-gray-100 border border-gray-200 rounded-lg cursor-pointer transition-all group"
                        >
                            <p class="font-semibold text-sm text-gray-900 group-hover:text-gray-600 transition-colors truncate">{{ task.title }}</p>
                            <div class="flex items-center justify-between text-xs text-gray-500 mt-2">
                                <span class="badge badge-low text-[10px]">{{ task.priority }}</span>
                                <span v-if="task.deadline" class="text-[11px] text-gray-400">
                                    {{ formatDate(task.deadline) }}
                                </span>
                            </div>
                        </div>
                        <div v-if="!q4Tasks.length" class="text-center py-8 text-xs text-gray-400">
                            Tidak ada task di kuadran ini
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Task Detail Modal Component -->
        <TaskDetailModal 
            v-if="selectedTask" 
            :task-id="selectedTask.id" 
            @close="selectedTask = null" 
            @updated="fetchTasks"
        />
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import api from '@/services/api';
import TaskDetailModal from '@/components/tasks/TaskDetailModal.vue';

const tasks = ref([]);
const loading = ref(true);
const selectedTask = ref(null);

async function fetchTasks() {
    loading.value = true;
    try {
        const response = await api.get('/tasks');
        tasks.value = response.data.data || [];
    } catch (err) {
        console.error('Failed to fetch tasks for matrix:', err);
    } finally {
        loading.value = false;
    }
}

function isUrgent(task) {
    if (task.is_overdue) return true;
    if (!task.deadline) return false;
    const days = (new Date(task.deadline) - new Date()) / (1000 * 60 * 60 * 24);
    return days <= 3;
}

function isImportant(task) {
    return ['urgent', 'high'].includes(task.priority);
}

const q1Tasks = computed(() => tasks.value.filter(t => t.status !== 'done' && isImportant(t) && isUrgent(t)));
const q2Tasks = computed(() => tasks.value.filter(t => t.status !== 'done' && isImportant(t) && !isUrgent(t)));
const q3Tasks = computed(() => tasks.value.filter(t => t.status !== 'done' && !isImportant(t) && isUrgent(t)));
const q4Tasks = computed(() => tasks.value.filter(t => t.status !== 'done' && !isImportant(t) && !isUrgent(t)));

function formatDate(dateStr) {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
}

onMounted(() => {
    fetchTasks();
});
</script>
