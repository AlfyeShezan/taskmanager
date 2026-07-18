<template>
    <div class="space-y-4">
        <!-- Header -->
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div class="flex items-center gap-3">
                <RouterLink :to="`/projects/${projectId}`" class="text-gray-400 hover:text-gray-600">
                    <ArrowLeftIcon class="w-5 h-5" />
                </RouterLink>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">{{ project?.name }}</h2>
                    <p class="text-sm text-gray-500">Kanban Board</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <RouterLink :to="`/projects/${projectId}/analytics`" class="btn-secondary btn-sm flex items-center gap-1.5">
                    <ClipboardDocumentCheckIcon class="w-4 h-4 text-gray-500" />
                    Statistik & Burndown
                </RouterLink>
                <RouterLink :to="`/projects/${projectId}`" class="btn-secondary btn-sm">
                    <ListBulletIcon class="w-4 h-4" />
                    List View
                </RouterLink>
                <button @click="showCreateTask = true" class="btn-primary btn-sm">
                    <PlusIcon class="w-4 h-4" />
                    Tambah Task
                </button>
            </div>
        </div>

        <!-- Kanban Board -->
        <div v-if="loading" class="flex gap-4 overflow-x-auto pb-4">
            <div v-for="i in 4" :key="i" class="kanban-column animate-pulse">
                <div class="h-5 bg-gray-200 rounded w-24 mb-4"></div>
                <div v-for="j in 3" :key="j" class="kanban-card h-24 bg-gray-100"></div>
            </div>
        </div>

        <div v-else class="flex gap-4 overflow-x-auto pb-4 scrollbar-thin">
            <div
                v-for="column in columns"
                :key="column.key"
                class="kanban-column"
            >
                <!-- Column header -->
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <div class="w-2.5 h-2.5 rounded-full" :style="{ backgroundColor: column.color }"></div>
                        <span class="text-sm font-semibold text-gray-700">{{ column.label }}</span>
                        <span class="text-xs bg-gray-200 text-gray-600 rounded-full px-1.5 py-0.5 font-medium">
                            {{ board[column.key]?.length || 0 }}
                        </span>
                    </div>
                    <button
                        @click="openCreateTaskInColumn(column.key)"
                        class="p-1 text-gray-400 hover:text-gray-600 hover:bg-gray-200 rounded transition-colors"
                    >
                        <PlusIcon class="w-3.5 h-3.5" />
                    </button>
                </div>

                <!-- Droppable area -->
                <VueDraggable
                    v-model="board[column.key]"
                    :group="{ name: 'tasks', pull: true, put: true }"
                    item-key="id"
                    class="flex-1 min-h-16 space-y-0"
                    @end="onDragEnd"
                    ghost-class="opacity-50"
                    chosen-class="shadow-xl"
                >
                    <div
                        v-for="task in board[column.key]"
                        :key="task.id"
                        class="kanban-card"
                        @click="openTask(task)"
                    >
                        <!-- Priority indicator -->
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <div class="flex flex-wrap gap-1">
                                <span
                                    v-for="label in task.labels"
                                    :key="label.id"
                                    class="text-xs px-1.5 py-0.5 rounded font-medium"
                                    :style="{ backgroundColor: label.color + '20', color: label.color }"
                                >
                                    {{ label.name }}
                                </span>
                            </div>
                            <div
                                class="w-2 h-2 rounded-full shrink-0 mt-1"
                                :style="{ backgroundColor: task.priority_color }"
                                :title="task.priority"
                            ></div>
                        </div>

                        <p class="text-sm font-medium text-gray-900 leading-snug line-clamp-2">{{ task.title }}</p>

                        <!-- Footer -->
                        <div class="flex items-center justify-between mt-2.5 pt-2 border-t border-gray-100">
                            <div class="flex items-center gap-2">
                                <span v-if="task.deadline" :class="['text-xs flex items-center gap-1', task.is_overdue ? 'text-red-500 font-medium' : 'text-gray-400']">
                                    <CalendarIcon class="w-3 h-3" />
                                    {{ formatDate(task.deadline) }}
                                </span>
                                <span v-if="task.comments_count > 0" class="text-xs text-gray-400 flex items-center gap-1">
                                    <ChatBubbleLeftIcon class="w-3 h-3" />
                                    {{ task.comments_count }}
                                </span>
                                <span v-if="task.checklist_stats && task.checklist_stats.total > 0" class="text-xs flex items-center gap-1" :class="task.checklist_stats.completed === task.checklist_stats.total ? 'text-green-600 font-semibold' : 'text-gray-400'" title="Progress Subtask">
                                    <ClipboardDocumentCheckIcon class="w-3.5 h-3.5" />
                                    {{ task.checklist_stats.completed }}/{{ task.checklist_stats.total }}
                                </span>
                            </div>
                            <img
                                v-if="task.assignee"
                                :src="task.assignee.avatar_url"
                                :alt="task.assignee.name"
                                :title="task.assignee.name"
                                class="w-6 h-6 rounded-full object-cover ring-1 ring-white"
                            />
                        </div>
                    </div>
                </VueDraggable>
            </div>
        </div>

        <!-- Create Task Modal -->
        <TaskModal
            v-if="showCreateTask"
            :project-id="projectId"
            :default-status="createTaskStatus"
            @close="showCreateTask = false"
            @created="onTaskCreated"
        />

        <!-- Task Detail Modal -->
        <TaskDetailModal
            v-if="selectedTask"
            :task-id="selectedTask.id"
            :project-id="projectId"
            @close="selectedTask = null"
            @updated="onTaskUpdated"
            @deleted="onTaskDeleted"
        />
    </div>
</template>

<script setup>
import { ref, onMounted, reactive } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { VueDraggable } from 'vue-draggable-plus';
import {
    ArrowLeftIcon, PlusIcon, ListBulletIcon, CalendarIcon, ChatBubbleLeftIcon, ClipboardDocumentCheckIcon
} from '@heroicons/vue/24/outline';
import { useProjectStore } from '@/stores/projects';
import TaskModal from '@/components/tasks/TaskModal.vue';
import TaskDetailModal from '@/components/tasks/TaskDetailModal.vue';

const route = useRoute();
const projectStore = useProjectStore();

const projectId = parseInt(route.params.id);
const project = ref(null);
const loading = ref(true);
const showCreateTask = ref(false);
const createTaskStatus = ref('todo');
const selectedTask = ref(null);

const columns = [
    { key: 'todo',        label: 'To Do',       color: '#9CA3AF' },
    { key: 'in_progress', label: 'In Progress',  color: '#3B82F6' },
    { key: 'review',      label: 'Review',       color: '#F59E0B' },
    { key: 'done',        label: 'Done',         color: '#10B981' },
];

const board = reactive({
    todo: [], in_progress: [], review: [], done: [],
});

onMounted(async () => {
    try {
        project.value = await projectStore.fetchProject(projectId);
        const data = await projectStore.fetchKanban(projectId);
        Object.assign(board, data);
    } finally {
        loading.value = false;
    }
});

function openCreateTaskInColumn(status) {
    createTaskStatus.value = status;
    showCreateTask.value = true;
}

function openTask(task) {
    selectedTask.value = task;
}

async function onDragEnd(event) {
    // Rebuild positions after drag
    const tasks = [];
    columns.forEach(col => {
        board[col.key].forEach((task, index) => {
            tasks.push({ id: task.id, status: col.key, position: index });
        });
    });

    try {
        await projectStore.updateProjectTaskPositions(projectId, tasks);
    } catch (e) {
        // Revert on error
        const data = await projectStore.fetchKanban(projectId);
        Object.assign(board, data);
    }
}

function onTaskCreated(task) {
    board[task.status].push(task);
    showCreateTask.value = false;
}

function onTaskUpdated(updatedTask) {
    // Remove from all columns
    columns.forEach(col => {
        board[col.key] = board[col.key].filter(t => t.id !== updatedTask.id);
    });
    // Add to correct column
    board[updatedTask.status].push(updatedTask);
    selectedTask.value = null;
}

function onTaskDeleted(taskId) {
    columns.forEach(col => {
        board[col.key] = board[col.key].filter(t => t.id !== taskId);
    });
    selectedTask.value = null;
}

function formatDate(date) {
    if (!date) return '';
    const d = new Date(date);
    return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
}
</script>
