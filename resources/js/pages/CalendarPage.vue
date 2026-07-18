<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Kalender & Milestone</h2>
                <p class="text-sm text-gray-500 mt-1">Jadwal deadline task dan milestone proyek Anda</p>
            </div>

            <!-- Month navigation -->
            <div class="flex items-center gap-3 bg-white p-1.5 rounded-xl shadow-sm border border-gray-200">
                <button @click="prevMonth" class="p-1.5 hover:bg-gray-100 rounded-lg text-gray-600 transition-colors">
                    <ChevronLeftIcon class="w-5 h-5" />
                </button>
                <span class="font-bold text-gray-800 text-sm min-w-[140px] text-center select-none">
                    {{ monthYearLabel }}
                </span>
                <button @click="nextMonth" class="p-1.5 hover:bg-gray-100 rounded-lg text-gray-600 transition-colors">
                    <ChevronRightIcon class="w-5 h-5" />
                </button>
                <button @click="goToToday" class="btn-sm btn-secondary text-xs ml-2">
                    Hari Ini
                </button>
            </div>
        </div>

        <!-- Filter bar -->
        <div class="flex items-center justify-between flex-wrap gap-3 card p-4">
            <div class="flex items-center gap-2">
                <span class="text-xs font-semibold text-gray-500 uppercase">Prioritas:</span>
                <div class="flex items-center gap-1.5">
                    <button 
                        v-for="p in ['all', 'urgent', 'high', 'medium', 'low']" 
                        :key="p"
                        @click="selectedPriority = p"
                        :class="['px-2.5 py-1 rounded-lg text-xs font-semibold capitalize transition-all', selectedPriority === p ? 'bg-primary-600 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200']"
                    >
                        {{ p === 'all' ? 'Semua' : p }}
                    </button>
                </div>
            </div>

            <div class="flex items-center gap-4 text-xs text-gray-500">
                <span class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-red-500 inline-block"></span> Urgent / High
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 inline-block"></span> Medium
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-500 inline-block"></span> Low
                </span>
            </div>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="card p-12 text-center">
            <div class="w-8 h-8 border-2 border-primary-500 border-t-transparent rounded-full animate-spin mx-auto"></div>
            <p class="text-sm text-gray-400 mt-3">Memuat kalender tugas...</p>
        </div>

        <!-- Calendar Grid -->
        <div v-else class="card overflow-hidden border border-gray-200">
            <!-- Day Names Header -->
            <div class="grid grid-cols-7 bg-gray-50 border-b border-gray-200 text-center py-2.5 text-xs font-bold text-gray-500 uppercase tracking-wider select-none">
                <span class="text-red-500">Minggu</span>
                <span>Senin</span>
                <span>Selasa</span>
                <span>Rabu</span>
                <span>Kamis</span>
                <span>Jumat</span>
                <span class="text-blue-600">Sabtu</span>
            </div>

            <!-- Days Grid (42 Cells) -->
            <div class="grid grid-cols-7 divide-x divide-y divide-gray-100 bg-gray-100/50">
                <div 
                    v-for="(day, idx) in calendarDays" 
                    :key="idx"
                    :class="[
                        'min-h-[110px] p-2 transition-colors flex flex-col justify-start',
                        day.isCurrentMonth ? 'bg-white' : 'bg-gray-50/70 text-gray-400',
                        day.isToday ? 'bg-primary-50/40 ring-1 ring-inset ring-primary-300' : ''
                    ]"
                >
                    <!-- Date Number -->
                    <div class="flex items-center justify-between mb-1.5 select-none">
                        <span 
                            :class="[
                                'text-xs font-bold rounded-full w-6 h-6 flex items-center justify-center',
                                day.isToday 
                                    ? 'bg-primary-600 text-white shadow-sm' 
                                    : (day.isCurrentMonth ? 'text-gray-700' : 'text-gray-400')
                            ]"
                        >
                            {{ day.date.getDate() }}
                        </span>
                        <span v-if="day.tasks.length" class="text-[10px] font-bold text-gray-400 bg-gray-100 px-1.5 py-0.5 rounded-full">
                            {{ day.tasks.length }}
                        </span>
                    </div>

                    <!-- Tasks List in Cell -->
                    <div class="space-y-1 overflow-y-auto max-h-[80px] scrollbar-thin">
                        <div 
                            v-for="task in day.tasks" 
                            :key="task.id"
                            @click="openTaskModal(task)"
                            :class="[
                                'p-1.5 rounded-md text-xs font-medium cursor-pointer transition-all hover:scale-[1.02] shadow-2xs border',
                                getTaskClass(task)
                            ]"
                        >
                            <div class="flex items-center justify-between gap-1">
                                <span class="truncate font-semibold text-[11px]">{{ task.title }}</span>
                            </div>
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
            @updated="fetchCalendarTasks"
        />
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { ChevronLeftIcon, ChevronRightIcon } from '@heroicons/vue/24/outline';
import api from '@/services/api';
import TaskDetailModal from '@/components/tasks/TaskDetailModal.vue';

const currentDate = ref(new Date());
const tasks = ref([]);
const loading = ref(true);
const selectedPriority = ref('all');
const selectedTask = ref(null);

const monthYearLabel = computed(() => {
    return currentDate.value.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
});

async function fetchCalendarTasks() {
    loading.value = true;
    try {
        const response = await api.get('/tasks');
        tasks.value = response.data.data || [];
    } catch (err) {
        console.error('Failed to load tasks for calendar:', err);
    } finally {
        loading.value = false;
    }
}

const filteredTasks = computed(() => {
    if (selectedPriority.value === 'all') return tasks.value;
    return tasks.value.filter(t => t.priority === selectedPriority.value);
});

const calendarDays = computed(() => {
    const year = currentDate.value.getFullYear();
    const month = currentDate.value.getMonth();

    // First day of current month
    const firstDayOfMonth = new Date(year, month, 1);
    const startingDayOfWeek = firstDayOfMonth.getDay(); // 0 = Sun, 1 = Mon ...

    const todayStr = new Date().toDateString();
    const days = [];

    // Calculate start date of grid (including padding from previous month)
    const startDate = new Date(year, month, 1 - startingDayOfWeek);

    for (let i = 0; i < 42; i++) {
        const d = new Date(startDate);
        d.setDate(startDate.getDate() + i);

        const isCurrentMonth = d.getMonth() === month;
        const isToday = d.toDateString() === todayStr;
        const dateKey = d.toISOString().split('T')[0];

        // Match tasks with deadline on this day
        const dayTasks = filteredTasks.value.filter(t => {
            if (!t.deadline) return false;
            const taskDate = new Date(t.deadline).toISOString().split('T')[0];
            return taskDate === dateKey;
        });

        days.push({
            date: d,
            isCurrentMonth,
            isToday,
            tasks: dayTasks
        });
    }

    return days;
});

function prevMonth() {
    currentDate.value = new Date(currentDate.value.getFullYear(), currentDate.value.getMonth() - 1, 1);
}

function nextMonth() {
    currentDate.value = new Date(currentDate.value.getFullYear(), currentDate.value.getMonth() + 1, 1);
}

function goToToday() {
    currentDate.value = new Date();
}

function openTaskModal(task) {
    selectedTask.value = task;
}

function getTaskClass(task) {
    if (task.status === 'done') {
        return 'bg-green-50 text-green-700 border-green-200 hover:bg-green-100 line-through opacity-75';
    }
    switch (task.priority) {
        case 'urgent':
            return 'bg-red-50 text-red-700 border-red-200 hover:bg-red-100';
        case 'high':
            return 'bg-orange-50 text-orange-700 border-orange-200 hover:bg-orange-100';
        case 'medium':
            return 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100';
        default:
            return 'bg-blue-50 text-blue-700 border-blue-200 hover:bg-blue-100';
    }
}

onMounted(() => {
    fetchCalendarTasks();
});
</script>
