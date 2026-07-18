<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div class="flex items-center gap-3">
                <RouterLink :to="`/projects/${projectId}/kanban`" class="text-gray-400 hover:text-gray-600">
                    <ArrowLeftIcon class="w-5 h-5" />
                </RouterLink>
                <div>
                    <h2 class="text-2xl font-bold text-gray-900">Analisis & Burndown Sprint</h2>
                    <p class="text-sm text-gray-500 mt-1">Laju penyelesaian pekerjaan tim</p>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="flex items-center gap-3">
                <button 
                    @click="exportTimesheet" 
                    class="btn-secondary btn-sm flex items-center gap-1.5 rounded-lg shadow-sm"
                >
                    <ArrowDownTrayIcon class="w-4 h-4 text-gray-500" />
                    Ekspor Timesheet (CSV)
                </button>
                
                <div v-if="analyticsData?.sprints_list?.length" class="flex items-center gap-2">
                    <span class="text-sm text-gray-500">Pilih Sprint:</span>
                    <select v-model="selectedSprintId" @change="loadAnalytics" class="form-input w-48 py-1.5 text-sm">
                        <option v-for="s in analyticsData.sprints_list" :key="s.id" :value="s.id">
                            {{ s.name }} ({{ sprintStatusLabel(s.status) }})
                        </option>
                    </select>
                </div>
            </div>
        </div>

        <div v-if="loading" class="card p-8 text-center">
            <div class="w-8 h-8 border-2 border-primary-500 border-t-transparent rounded-full animate-spin mx-auto"></div>
            <p class="text-sm text-gray-400 mt-2">Memuat analisis data sprint...</p>
        </div>

        <div v-else-if="!analyticsData?.sprint" class="card p-12 text-center space-y-3">
            <ClipboardDocumentCheckIcon class="w-12 h-12 text-gray-300 mx-auto" />
            <h3 class="text-lg font-bold text-gray-700">Belum Ada Sprint</h3>
            <p class="text-sm text-gray-400 max-w-sm mx-auto">Buat sprint terlebih dahulu di menu Pengaturan Project untuk melihat Burndown Chart dan statistik performa tim.</p>
            <RouterLink :to="`/projects/${projectId}/settings`" class="btn-primary btn-sm inline-block">
                Ke Pengaturan Project
            </RouterLink>
        </div>

        <div v-else class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left 2 Cols: Burndown Chart -->
            <div class="card lg:col-span-2 p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between flex-wrap gap-3 mb-4">
                        <div>
                            <h3 class="font-bold text-gray-900 text-lg">Burndown Chart</h3>
                            <p class="text-xs text-gray-400 mt-0.5">Sprint: {{ analyticsData.sprint.name }} ({{ formatDate(analyticsData.sprint.start_date) }} - {{ formatDate(analyticsData.sprint.end_date) }})</p>
                        </div>
                        
                        <!-- Burndown Mode Switcher -->
                        <div class="bg-gray-100 p-0.5 rounded-lg flex text-xs font-semibold shadow-inner border border-gray-200">
                            <button 
                                @click="burndownMode = 'tasks'" 
                                :class="['px-3 py-1.5 rounded-md transition-all', burndownMode === 'tasks' ? 'bg-white text-primary-600 shadow-sm' : 'text-gray-500 hover:text-gray-700']"
                            >
                                Jumlah Task
                            </button>
                            <button 
                                @click="burndownMode = 'hours'" 
                                :class="['px-3 py-1.5 rounded-md transition-all', burndownMode === 'hours' ? 'bg-white text-primary-600 shadow-sm' : 'text-gray-500 hover:text-gray-700']"
                            >
                                Jam Estimasi
                            </button>
                        </div>
                    </div>

                    <!-- Custom SVG Burndown Graph -->
                    <div v-if="burndownChart" class="relative mt-2">
                        <!-- Y-Axis Labels -->
                        <div class="absolute left-0 top-0 bottom-8 w-8 flex flex-col justify-between text-[10px] text-gray-400 font-semibold pr-1.5 text-right select-none">
                            <span>{{ Math.round(burndownChart.maxVal) }}</span>
                            <span>{{ Math.round(burndownChart.maxVal * 0.75) }}</span>
                            <span>{{ Math.round(burndownChart.maxVal * 0.5) }}</span>
                            <span>{{ Math.round(burndownChart.maxVal * 0.25) }}</span>
                            <span>0</span>
                        </div>

                        <!-- Graph Canvas -->
                        <div class="pl-8 pb-8 h-64">
                            <svg viewBox="0 0 500 200" preserveAspectRatio="none" class="w-full h-full overflow-visible">
                                <!-- Grid Lines -->
                                <line x1="45" y1="20" x2="470" y2="20" stroke="#F3F4F6" stroke-width="1" />
                                <line x1="45" y1="56.25" x2="470" y2="56.25" stroke="#F3F4F6" stroke-width="1" />
                                <line x1="45" y1="92.5" x2="470" y2="92.5" stroke="#F3F4F6" stroke-width="1" />
                                <line x1="45" y1="128.75" x2="470" y2="128.75" stroke="#F3F4F6" stroke-width="1" />
                                <line x1="45" y1="165" x2="470" y2="165" stroke="#E5E7EB" stroke-width="1.5" />

                                <!-- Vertical grid lines -->
                                <line v-for="(p, i) in burndownChart.idealPoints" :key="'g-'+i" :x1="p.x" y1="20" :x2="p.x" y2="165" stroke="#F9FAFB" stroke-width="1" />

                                <!-- Ideal line (Dashed orange/gray) -->
                                <polyline 
                                    :points="burndownChart.idealPath" 
                                    fill="none" 
                                    stroke="#9CA3AF" 
                                    stroke-width="2" 
                                    stroke-dasharray="4,4" 
                                />

                                <!-- Actual line (Solid Blue) -->
                                <polyline 
                                    v-if="burndownChart.actualPath"
                                    :points="burndownChart.actualPath" 
                                    fill="none" 
                                    stroke="#3B82F6" 
                                    stroke-width="3" 
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />

                                <!-- Ideal points -->
                                <circle 
                                    v-for="(p, i) in burndownChart.idealPoints" 
                                    :key="'ip-'+i" 
                                    :cx="p.x" 
                                    :cy="p.y" 
                                    r="2.5" 
                                    fill="#9CA3AF" 
                                />

                                <!-- Actual points (Interactive dots) -->
                                <g v-for="(p, i) in burndownChart.actualPoints" :key="'ap-'+i">
                                    <circle 
                                        :cx="p.x" 
                                        :cy="p.y" 
                                        r="4" 
                                        fill="#3B82F6" 
                                        class="cursor-pointer hover:r-6 transition-all duration-150"
                                        @mouseover="hoveredPoint = { ...p, index: i, type: 'actual' }"
                                        @mouseleave="hoveredPoint = null"
                                    />
                                    <circle 
                                        :cx="p.x" 
                                        :cy="p.y" 
                                        r="8" 
                                        fill="#3B82F6" 
                                        fill-opacity="0.1" 
                                    />
                                </g>
                            </svg>
                        </div>

                        <!-- Date Labels underneath -->
                        <div class="absolute left-8 right-0 bottom-0 h-6 flex justify-between text-[9px] text-gray-400 font-semibold select-none">
                            <span v-for="(label, i) in burndownChart.labels" :key="'l-'+i" class="w-8 text-center truncate">
                                {{ label }}
                            </span>
                        </div>

                        <!-- Tooltip Popup -->
                        <div 
                            v-if="hoveredPoint"
                            class="absolute bg-gray-900/95 text-white text-[11px] p-2 rounded-lg shadow-xl pointer-events-none transition-all duration-75 z-20 font-semibold"
                            :style="{ 
                                left: (hoveredPoint.x / 500 * 100) + '%', 
                                top: (hoveredPoint.y / 200 * 100 - 15) + '%' 
                            }"
                        >
                            <p class="text-[10px] text-gray-300 font-normal">Hari {{ hoveredPoint.index + 1 }}: {{ burndownChart.labels[hoveredPoint.index] }}</p>
                            <p class="mt-0.5">Sisa: <span class="text-primary-300">{{ hoveredPoint.val }} {{ burndownMode === 'hours' ? 'jam' : 'task' }}</span></p>
                        </div>
                    </div>
                </div>

                <!-- Legend of Burndown -->
                <div class="flex gap-4 justify-center text-xs mt-3 pt-3 border-t border-gray-100">
                    <div class="flex items-center gap-1.5">
                        <div class="w-3.5 h-0.5 border-t-2 border-dashed border-gray-400"></div>
                        <span class="text-gray-500 font-semibold">Garis Ideal Burndown</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <div class="w-3.5 h-0.5 bg-primary-500 rounded"></div>
                        <span class="text-gray-500 font-semibold">Garis Aktual Beban Kerja</span>
                    </div>
                </div>
            </div>

            <!-- Right 1 Col: Status Distribution Doughnut -->
            <div class="card p-6 flex flex-col justify-between">
                <div>
                    <h3 class="font-bold text-gray-900 text-lg mb-0.5">Sebaran Status Tugas</h3>
                    <p class="text-xs text-gray-400 mb-6">Status task dalam sprint terpilih</p>

                    <!-- SVG Doughnut Chart -->
                    <div class="relative w-44 h-44 mx-auto flex items-center justify-center">
                        <svg viewBox="0 0 120 120" class="w-full h-full transform -rotate-90">
                            <circle 
                                v-for="(seg, idx) in doughnutSegments" 
                                :key="'seg-'+idx"
                                cx="60" 
                                cy="60" 
                                r="50" 
                                fill="transparent" 
                                :stroke="seg.color" 
                                stroke-width="12" 
                                :stroke-dasharray="seg.dashArray" 
                                :stroke-dashoffset="seg.dashOffset"
                                class="transition-all duration-500 hover:stroke-width-14 cursor-pointer"
                            />
                        </svg>
                        
                        <!-- Inner Text (Total items) -->
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="text-2xl font-black text-gray-800">{{ totalSprintTasks }}</span>
                            <span class="text-[9px] text-gray-400 uppercase font-bold tracking-wider">Total Task</span>
                        </div>
                    </div>
                </div>

                <!-- Status legends list -->
                <div class="grid grid-cols-2 gap-2 mt-6 pt-4 border-t border-gray-100">
                    <div v-for="seg in doughnutSegments" :key="seg.key" class="flex items-center gap-2 p-2 hover:bg-gray-50 rounded-lg transition-all">
                        <div class="w-2.5 h-2.5 rounded-full shrink-0" :style="{ backgroundColor: seg.color }"></div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold text-gray-800 leading-none">{{ seg.label }}</p>
                            <p class="text-[10px] text-gray-400 mt-1 font-semibold">{{ seg.count }} task ({{ seg.percent }}%)</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Full Width: Team Productivity -->
            <div class="card p-6 lg:col-span-3">
                <div class="mb-4">
                    <h3 class="font-bold text-gray-900 text-lg">Produktivitas Anggota Tim</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Rekap penyelesaian tugas dan jam kerja di sprint ini</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-gray-100 text-gray-400 text-xs font-semibold uppercase">
                                <th class="py-3 px-4">Anggota Tim</th>
                                <th class="py-3 px-4">Tugas Ditugaskan</th>
                                <th class="py-3 px-4">Tugas Selesai</th>
                                <th class="py-3 px-4 w-40">Rate Penyelesaian</th>
                                <th class="py-3 px-4">Jam Kerja Terlacak</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <tr v-for="member in analyticsData.team_productivity" :key="member.id" class="hover:bg-gray-50/50 transition-all">
                                <td class="py-3.5 px-4 flex items-center gap-3">
                                    <img :src="member.avatar_url" class="w-8 h-8 rounded-full object-cover border border-gray-200" />
                                    <div>
                                        <p class="font-bold text-gray-900 leading-snug">{{ member.name }}</p>
                                        <p class="text-[10px] text-gray-400 font-semibold">{{ member.id === analyticsData.sprint?.owner_id ? 'Owner' : 'Kolaborator' }}</p>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 font-semibold text-gray-700">{{ member.tasks_assigned }}</td>
                                <td class="py-3.5 px-4 font-bold text-green-600">{{ member.tasks_completed }}</td>
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-bold text-gray-800 w-9 shrink-0">{{ getCompletionRate(member) }}%</span>
                                        <div class="w-24 bg-gray-200 h-2 rounded-full overflow-hidden shadow-inner">
                                            <div class="bg-green-500 h-full transition-all" :style="{ width: getCompletionRate(member) + '%' }"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-extrabold text-primary-700 bg-primary-50 border border-primary-100 px-2 py-0.5 rounded text-xs">
                                            {{ member.hours_logged }} jam
                                        </span>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!analyticsData.team_productivity?.length">
                                <td colspan="5" class="py-6 text-center text-sm text-gray-400">Belum ada anggota tim terdaftar</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { ArrowLeftIcon, ClipboardDocumentCheckIcon, ArrowDownTrayIcon } from '@heroicons/vue/24/outline';
import { useProjectStore } from '@/stores/projects';
import api from '@/services/api';

const route = useRoute();
const projectStore = useProjectStore();

const projectId = parseInt(route.params.id);
const loading = ref(true);
const analyticsData = ref(null);
const selectedSprintId = ref(null);
const burndownMode = ref('tasks');
const hoveredPoint = ref(null);

onMounted(async () => {
    await loadAnalytics();
});

async function loadAnalytics() {
    loading.value = true;
    try {
        const params = {};
        if (selectedSprintId.value) {
            params.sprint_id = selectedSprintId.value;
        }
        
        const data = await projectStore.fetchProjectAnalytics(projectId, params);
        analyticsData.value = data;
        
        if (data.sprint) {
            selectedSprintId.value = data.sprint.id;
        }
    } catch (e) {
        console.error('Gagal memuat analisis data', e);
    } finally {
        loading.value = false;
    }
}

async function exportTimesheet() {
    try {
        const response = await api.get(`/projects/${projectId}/export/timesheet`, {
            responseType: 'blob'
        });
        
        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `timesheet-project-${projectId}.csv`);
        document.body.appendChild(link);
        link.click();
        
        link.remove();
        window.URL.revokeObjectURL(url);
    } catch (e) {
        alert('Gagal mengekspor timesheet');
    }
}

// Burndown Chart coordinates calculation
const burndownChart = computed(() => {
    if (!analyticsData.value?.burndown_chart) return null;
    const chart = analyticsData.value.burndown_chart;
    const isHours = burndownMode.value === 'hours';
    const ideal = isHours ? chart.ideal_hours : chart.ideal_tasks;
    const actual = isHours ? chart.actual_hours : chart.actual_tasks;
    const labels = chart.labels;
    
    if (!labels.length) return null;
    
    const maxVal = Math.max(
        ...ideal.map(v => parseFloat(v) || 0),
        ...actual.map(v => parseFloat(v) || 0),
        1
    );
    
    const maxDays = labels.length - 1;
    
    // Scale mapping for SVG viewBox width (500) and height (200)
    // Left boundary = 45, Right boundary = 470 (Width = 425)
    // Bottom boundary = 165, Top boundary = 20 (Height = 145)
    const idealPoints = ideal.map((val, idx) => {
        const x = 45 + (idx * (425 / Math.max(1, maxDays)));
        const y = 165 - (val * (145 / maxVal));
        return { x, y, val };
    });
    
    const actualPoints = actual.map((val, idx) => {
        const x = 45 + (idx * (425 / Math.max(1, maxDays)));
        const y = 165 - (val * (145 / maxVal));
        return { x, y, val };
    });
    
    const idealPath = idealPoints.map(p => `${p.x},${p.y}`).join(' ');
    const actualPath = actualPoints.map(p => `${p.x},${p.y}`).join(' ');
    
    return {
        idealPoints,
        actualPoints,
        idealPath,
        actualPath,
        labels,
        maxVal,
    };
});

// Doughnut Segment calculation using SVG stroke-dasharray
const totalSprintTasks = computed(() => {
    if (!analyticsData.value?.status_distribution) return 0;
    const d = analyticsData.value.status_distribution;
    return d.todo + d.in_progress + d.review + d.done;
});

const doughnutSegments = computed(() => {
    const d = analyticsData.value?.status_distribution;
    const statuses = [
        { key: 'todo',        label: 'To Do',        color: '#9CA3AF', count: d?.todo || 0 },
        { key: 'in_progress', label: 'In Progress', color: '#3B82F6', count: d?.in_progress || 0 },
        { key: 'review',      label: 'Review',       color: '#F59E0B', count: d?.review || 0 },
        { key: 'done',        label: 'Done',         color: '#10B981', count: d?.done || 0 },
    ];
    
    const total = totalSprintTasks.value;
    if (total === 0) {
        // Return placeholder segment
        return [{ key: 'none', label: 'Belum Ada Task', color: '#E5E7EB', count: 0, percent: 100, dashArray: '314.16 314.16', dashOffset: 0 }];
    }
    
    let currentOffset = 0;
    return statuses.map(s => {
        const percent = Math.round((s.count / total) * 100);
        const strokeLength = (s.count / total) * 314.16; // Circumference = 2 * pi * r = 2 * pi * 50 = 314.16
        const dashArray = `${strokeLength} 314.16`;
        const dashOffset = -currentOffset;
        currentOffset += strokeLength;
        return {
            ...s,
            percent,
            dashArray,
            dashOffset,
        };
    });
});

function getCompletionRate(member) {
    if (!member.tasks_assigned) return 0;
    return Math.round((member.tasks_completed / member.tasks_assigned) * 100);
}

function formatDate(date) {
    if (!date) return '';
    return new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
}

function sprintStatusLabel(status) {
    return { planned: 'Direncanakan', active: 'Aktif', completed: 'Selesai' }[status] || status;
}
</script>
