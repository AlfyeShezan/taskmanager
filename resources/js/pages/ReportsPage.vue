<template>
    <div class="space-y-6">
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Laporan Produktivitas</h2>
                <p class="text-sm text-gray-500 mt-1">Analisis performa dan produktivitas tim</p>
            </div>
            <div class="flex items-center gap-3 no-print">
                <select v-model="period" @change="fetchData" class="form-input w-40 text-xs py-1.5">
                    <option value="7">7 Hari Terakhir</option>
                    <option value="30">30 Hari Terakhir</option>
                    <option value="90">90 Hari Terakhir</option>
                </select>
                <button @click="printPDF" class="btn-primary btn-sm flex items-center gap-1.5">
                    <PrinterIcon class="w-4 h-4" /> Cetak Laporan PDF
                </button>
            </div>
        </div>

        <!-- Stats -->
        <div v-if="data" class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="card p-5 text-center">
                <p class="text-3xl font-bold text-primary-600">{{ data.completion_rate }}%</p>
                <p class="text-sm text-gray-500 mt-1">Completion Rate</p>
            </div>
            <div class="card p-5 text-center">
                <p class="text-3xl font-bold text-green-600">{{ data.completed }}</p>
                <p class="text-sm text-gray-500 mt-1">Task Diselesaikan</p>
            </div>
            <div class="card p-5 text-center">
                <p class="text-3xl font-bold text-gray-700">{{ data.created }}</p>
                <p class="text-sm text-gray-500 mt-1">Task Dibuat</p>
            </div>
        </div>

        <!-- Daily chart -->
        <div v-if="data" class="card">
            <div class="card-header">
                <h3 class="font-semibold text-gray-900">Task Selesai per Hari (7 Hari Terakhir)</h3>
            </div>
            <div class="card-body">
                <div class="flex items-end gap-3 h-40">
                    <div
                        v-for="day in data.daily_stats"
                        :key="day.date"
                        class="flex-1 flex flex-col items-center gap-1"
                    >
                        <span class="text-xs font-medium text-gray-700">{{ day.count }}</span>
                        <div
                            class="w-full rounded-t-md bg-primary-500 transition-all duration-500 min-h-1"
                            :style="{ height: maxDaily > 0 ? (day.count / maxDaily * 120) + 'px' : '4px' }"
                        ></div>
                        <span class="text-xs text-gray-400">{{ formatShortDate(day.date) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- User stats -->
        <div v-if="data?.user_stats" class="card">
            <div class="card-header">
                <h3 class="font-semibold text-gray-900">Statistik Anda</h3>
            </div>
            <div class="card-body">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
                    <div>
                        <p class="text-2xl font-bold text-gray-900">{{ data.user_stats.total_assigned }}</p>
                        <p class="text-xs text-gray-500 mt-1">Total Ditugaskan</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-green-600">{{ data.user_stats.completed }}</p>
                        <p class="text-xs text-gray-500 mt-1">Selesai</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-red-600">{{ data.user_stats.overdue }}</p>
                        <p class="text-xs text-gray-500 mt-1">Terlambat</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-primary-600">{{ data.user_stats.completion_rate }}%</p>
                        <p class="text-xs text-gray-500 mt-1">Rate Selesai</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top performers (admin only) -->
        <div v-if="data?.top_performers?.length" class="card">
            <div class="card-header">
                <h3 class="font-semibold text-gray-900">Top Performers</h3>
            </div>
            <div class="divide-y divide-gray-50">
                <div
                    v-for="(user, i) in data.top_performers"
                    :key="user.id"
                    class="flex items-center gap-4 px-6 py-4"
                >
                    <span class="text-xl font-bold text-gray-300 w-6">{{ i + 1 }}</span>
                    <img :src="user.avatar_url" class="w-9 h-9 rounded-full" />
                    <div class="flex-1">
                        <p class="font-medium text-gray-900">{{ user.name }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-lg font-bold text-primary-600">{{ user.completed_tasks }}</p>
                        <p class="text-xs text-gray-400">task selesai</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="text-center py-16">
            <div class="w-8 h-8 border-2 border-primary-500 border-t-transparent rounded-full animate-spin mx-auto"></div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { PrinterIcon } from '@heroicons/vue/24/outline';
import api from '@/services/api';

const period = ref('30');
const data = ref(null);
const loading = ref(true);

function printPDF() {
    window.print();
}

const maxDaily = computed(() => {
    if (!data.value?.daily_stats) return 0;
    return Math.max(...data.value.daily_stats.map(d => d.count), 1);
});

onMounted(fetchData);

async function fetchData() {
    loading.value = true;
    try {
        const resp = await api.get('/dashboard/productivity', { params: { period: period.value } });
        data.value = resp.data;
    } finally {
        loading.value = false;
    }
}

function formatShortDate(date) {
    return new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
}
</script>
