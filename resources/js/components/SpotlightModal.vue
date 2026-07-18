<template>
    <Teleport to="body">
        <div 
            v-if="isOpen" 
            class="fixed inset-0 z-50 flex items-start justify-center pt-16 px-4 bg-black/50 backdrop-blur-xs animate-fade-in"
            @click.self="close"
        >
            <div class="bg-white dark:bg-gray-800 w-full max-w-xl rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden flex flex-col animate-slide-down">
                <!-- Search Input Bar -->
                <div class="flex items-center gap-3 px-4 py-3.5 border-b border-gray-100 dark:border-gray-700">
                    <MagnifyingGlassIcon class="w-5 h-5 text-gray-400 shrink-0" />
                    <input 
                        ref="searchInput"
                        v-model="query"
                        type="text"
                        placeholder="Ketik untuk mencari task, proyek, atau pintasan (Tekan Esc untuk keluar)..."
                        class="w-full bg-transparent border-none text-sm text-gray-900 dark:text-white focus:outline-none placeholder-gray-400"
                        @keydown.esc="close"
                    />
                    <kbd class="hidden sm:inline-block text-[10px] bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-300 font-mono px-2 py-0.5 rounded border border-gray-200 dark:border-gray-600">
                        ESC
                    </kbd>
                </div>

                <!-- Search Results & Navigation -->
                <div class="max-h-[360px] overflow-y-auto p-2 space-y-4 scrollbar-thin">
                    <!-- Nav Shortuts -->
                    <div v-if="!query.trim()">
                        <p class="text-[11px] font-bold uppercase text-gray-400 px-3 mb-1">Navigasi Pintas</p>
                        <div class="space-y-1">
                            <button
                                v-for="item in shortcuts"
                                :key="item.to"
                                @click="navigate(item.to)"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                            >
                                <div class="flex items-center gap-2.5">
                                    <component :is="item.icon" class="w-4 h-4 text-gray-400" />
                                    <span>{{ item.title }}</span>
                                </div>
                                <span class="text-[10px] text-gray-400 font-mono">Jump to</span>
                            </button>
                        </div>
                    </div>

                    <!-- Live Tasks Results -->
                    <div v-if="taskResults.length">
                        <p class="text-[11px] font-bold uppercase text-gray-400 px-3 mb-1">Tugas Ditemukan ({{ taskResults.length }})</p>
                        <div class="space-y-1">
                            <div
                                v-for="t in taskResults"
                                :key="t.id"
                                @click="openTask(t)"
                                class="flex items-center justify-between px-3 py-2 rounded-lg text-xs text-gray-800 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 cursor-pointer transition-colors"
                            >
                                <span class="font-medium truncate flex-1 pr-2">{{ t.title }}</span>
                                <span :class="priorityClass(t.priority)">{{ t.priority }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Live Projects Results -->
                    <div v-if="projectResults.length">
                        <p class="text-[11px] font-bold uppercase text-gray-400 px-3 mb-1">Proyek Ditemukan ({{ projectResults.length }})</p>
                        <div class="space-y-1">
                            <div
                                v-for="p in projectResults"
                                :key="p.id"
                                @click="navigate(`/projects/${p.id}/kanban`)"
                                class="flex items-center justify-between px-3 py-2 rounded-lg text-xs text-gray-800 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 cursor-pointer transition-colors"
                            >
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full" :style="{ backgroundColor: p.color || '#3b82f6' }"></span>
                                    <span class="font-medium">{{ p.name }}</span>
                                </div>
                                <span class="text-[10px] text-gray-400">Papan Kanban</span>
                            </div>
                        </div>
                    </div>

                    <!-- Empty state -->
                    <div v-if="query.trim() && !loading && !taskResults.length && !projectResults.length" class="text-center py-8 text-xs text-gray-400">
                        Tidak ada hasil untuk "{{ query }}"
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-4 py-2 bg-gray-50 dark:bg-gray-900 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between text-[11px] text-gray-400">
                    <span>TaskFlow Spotlight</span>
                    <div class="flex items-center gap-2">
                        <span>Navigasi <kbd class="font-mono bg-gray-200 dark:bg-gray-700 px-1 rounded">↑↓</kbd></span>
                        <span>Pilih <kbd class="font-mono bg-gray-200 dark:bg-gray-700 px-1 rounded">↵</kbd></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Task Detail Modal when opened from search -->
        <TaskDetailModal 
            v-if="selectedTask"
            :task-id="selectedTask.id"
            :project-id="selectedTask.project_id"
            @close="selectedTask = null"
        />
    </Teleport>
</template>

<script setup>
import { ref, watch, onMounted, onUnmounted, nextTick } from 'vue';
import { useRouter } from 'vue-router';
import { 
    MagnifyingGlassIcon, HomeIcon, FolderIcon, ClipboardDocumentCheckIcon,
    CalendarDaysIcon, Squares2X2Icon, ChartBarIcon, BellIcon, UserCircleIcon
} from '@heroicons/vue/24/outline';
import api from '@/services/api';
import TaskDetailModal from '@/components/tasks/TaskDetailModal.vue';

const router = useRouter();

const isOpen = ref(false);
const query = ref('');
const searchInput = ref(null);
const loading = ref(false);
const taskResults = ref([]);
const projectResults = ref([]);
const selectedTask = ref(null);

const shortcuts = [
    { title: 'Dashboard', to: '/dashboard', icon: HomeIcon },
    { title: 'Projects List', to: '/projects', icon: FolderIcon },
    { title: 'My Tasks', to: '/tasks', icon: ClipboardDocumentCheckIcon },
    { title: 'Kalender & Milestone', to: '/calendar', icon: CalendarDaysIcon },
    { title: 'Eisenhower Matrix', to: '/matrix', icon: Squares2X2Icon },
    { title: 'Reports & Analytics', to: '/reports', icon: ChartBarIcon },
    { title: 'Notifikasi', to: '/notifications', icon: BellIcon },
    { title: 'Profil Saya', to: '/profile', icon: UserCircleIcon },
];

function handleKeydown(e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        isOpen.value = !isOpen.value;
        if (isOpen.value) {
            nextTick(() => searchInput.value?.focus());
        }
    }
}

function close() {
    isOpen.value = false;
    query.value = '';
    taskResults.value = [];
    projectResults.value = [];
}

function navigate(to) {
    close();
    router.push(to);
}

function openTask(task) {
    selectedTask.value = task;
    close();
}

let searchTimeout = null;
watch(query, (val) => {
    clearTimeout(searchTimeout);
    if (!val.trim()) {
        taskResults.value = [];
        projectResults.value = [];
        return;
    }
    searchTimeout = setTimeout(async () => {
        loading.value = true;
        try {
            const [tasksRes, projectsRes] = await Promise.all([
                api.get('/tasks', { params: { search: val } }),
                api.get('/projects', { params: { search: val } }),
            ]);
            taskResults.value = (tasksRes.data.data || []).slice(0, 5);
            projectResults.value = (projectsRes.data.data || []).slice(0, 5);
        } catch (e) {
            console.error('Spotlight search error:', e);
        } finally {
            loading.value = false;
        }
    }, 250);
});

function priorityClass(priority) {
    return { low: 'badge-low', medium: 'badge-medium', high: 'badge-high', urgent: 'badge-urgent' }[priority] || 'badge';
}

defineExpose({ open: () => { isOpen.value = true; nextTick(() => searchInput.value?.focus()); } });

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => window.removeEventListener('keydown', handleKeydown));
</script>
