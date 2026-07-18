<template>
    <Teleport to="body">
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/40 animate-fade-in" @click.self="$emit('close')">
            <div class="bg-white w-full sm:rounded-2xl shadow-2xl sm:max-w-2xl max-h-[90vh] flex flex-col animate-slide-up">
                <!-- Header -->
                <div class="flex items-start justify-between px-6 py-4 border-b border-gray-100 shrink-0">
                    <div v-if="task" class="flex-1 min-w-0 pr-4">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span :class="statusClass(task.status)">{{ statusLabel(task.status) }}</span>
                            <span :class="priorityClass(task.priority)">{{ task.priority }}</span>
                            <span v-if="task.is_overdue" class="badge bg-red-100 text-red-700">Overdue</span>
                        </div>
                        <h3 class="font-semibold text-gray-900 text-lg">{{ task.title }}</h3>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            v-if="task && !editing"
                            @click="toggleWatchStatus"
                            :class="['btn-sm flex items-center gap-1 transition-all rounded-lg text-xs py-1 px-2.5', task.is_watching ? 'bg-primary-50 text-primary-700 font-semibold border border-primary-200' : 'btn-secondary']"
                        >
                            <BellIcon class="w-3.5 h-3.5" :class="task.is_watching ? 'fill-primary-600 stroke-primary-600 text-primary-600' : 'text-gray-500'" />
                            {{ task.is_watching ? 'Diikuti' : 'Ikuti' }}
                        </button>
                        <button
                            v-if="!editing"
                            @click="editing = true"
                            class="btn-secondary btn-sm"
                        >
                            <PencilIcon class="w-3.5 h-3.5" />
                            Edit
                        </button>
                        <button
                            @click="confirmDelete = true"
                            class="btn-ghost btn-sm text-red-500 hover:bg-red-50"
                        >
                            <TrashIcon class="w-3.5 h-3.5" />
                        </button>
                        <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100">
                            <XMarkIcon class="w-5 h-5" />
                        </button>
                    </div>
                </div>

                <!-- Loading -->
                <div v-if="loading" class="flex-1 flex items-center justify-center py-16">
                    <div class="w-8 h-8 border-2 border-primary-500 border-t-transparent rounded-full animate-spin"></div>
                </div>

                <!-- Content -->
                <div v-else-if="task" class="flex-1 overflow-y-auto scrollbar-thin">
                    <!-- Edit form -->
                    <div v-if="editing" class="p-6 space-y-4">
                        <div>
                            <label class="form-label">Judul</label>
                            <input v-model="editForm.title" type="text" class="form-input" />
                        </div>
                        <div>
                            <label class="form-label">Deskripsi</label>
                            <textarea v-model="editForm.description" class="form-input resize-none" rows="3"></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">Status</label>
                                <select v-model="editForm.status" class="form-input">
                                    <option value="todo">To Do</option>
                                    <option value="in_progress">In Progress</option>
                                    <option value="review">Review</option>
                                    <option value="done">Done</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Prioritas</label>
                                <select v-model="editForm.priority" class="form-input">
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">Deadline</label>
                                <input v-model="editForm.deadline" type="date" class="form-input" />
                            </div>
                            <div>
                                <label class="form-label">Assign To</label>
                                <select v-model="editForm.assigned_to" class="form-input">
                                    <option value="">— Tidak ditugaskan —</option>
                                    <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="flex gap-3">
                            <button @click="editing = false" class="btn-secondary flex-1">Batal</button>
                            <button @click="handleUpdate" :disabled="updating" class="btn-primary flex-1">
                                {{ updating ? 'Menyimpan...' : 'Simpan' }}
                            </button>
                        </div>
                    </div>

                    <!-- View mode -->
                    <div v-else class="p-6 space-y-5">
                        <!-- Meta info -->
                        <div class="grid grid-cols-2 gap-4 text-sm">
                            <div>
                                <span class="text-gray-400">Dibuat oleh</span>
                                <p class="font-medium text-gray-900 mt-0.5">{{ task.creator?.name }}</p>
                            </div>
                            <div>
                                <span class="text-gray-400">Ditugaskan ke</span>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <img v-if="task.assignee" :src="task.assignee.avatar_url" class="w-5 h-5 rounded-full" />
                                    <p class="font-medium text-gray-900">{{ task.assignee?.name || '—' }}</p>
                                </div>
                            </div>
                            <div>
                                <span class="text-gray-400">Deadline</span>
                                <p :class="['font-medium mt-0.5', task.is_overdue ? 'text-red-600' : 'text-gray-900']">
                                    {{ task.deadline ? formatDate(task.deadline) : '—' }}
                                </p>
                            </div>
                            <div>
                                <span class="text-gray-400">Estimasi</span>
                                <p class="font-medium text-gray-900 mt-0.5">{{ task.estimated_hours ? task.estimated_hours + ' jam' : '—' }}</p>
                            </div>
                        </div>

                        <!-- Description -->
                        <div v-if="task.description">
                            <h4 class="text-sm font-medium text-gray-700 mb-2">Deskripsi</h4>
                            <p class="text-sm text-gray-600 whitespace-pre-wrap bg-gray-50 rounded-lg p-3">{{ task.description }}</p>
                        </div>

                        <!-- Labels -->
                        <div v-if="task.labels?.length">
                            <h4 class="text-sm font-medium text-gray-700 mb-2">Labels</h4>
                            <div class="flex flex-wrap gap-2">
                                <span
                                    v-for="label in task.labels"
                                    :key="label.id"
                                    class="text-xs px-2 py-1 rounded-full font-medium"
                                    :style="{ backgroundColor: label.color + '20', color: label.color }"
                                >
                                    {{ label.name }}
                                </span>
                            </div>
                        </div>

                        <!-- Custom Fields Section -->
                        <div v-if="task.custom_fields && task.custom_fields.length" class="border-t border-gray-100 pt-4">
                            <h4 class="text-sm font-medium text-gray-700 mb-3 flex items-center gap-1.5">
                                <PencilSquareIcon class="w-4 h-4 text-gray-400" /> Kolom Kustom (Custom Fields)
                            </h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 bg-gray-50 p-3 rounded-lg border border-gray-100">
                                <div v-for="cf in task.custom_fields" :key="cf.id" class="space-y-1">
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase">{{ cf.name }}</label>
                                    <!-- Text input -->
                                    <input 
                                        v-if="cf.type === 'text'" 
                                        v-model="customFieldValuesForm[cf.id]" 
                                        type="text" 
                                        class="form-input text-xs py-1 px-2 bg-white" 
                                        placeholder="Masukkan teks..." 
                                        @change="saveCustomFields"
                                    />
                                    <!-- Number input -->
                                    <input 
                                        v-else-if="cf.type === 'number'" 
                                        v-model="customFieldValuesForm[cf.id]" 
                                        type="number" 
                                        class="form-input text-xs py-1 px-2 bg-white" 
                                        placeholder="Masukkan angka..." 
                                        @change="saveCustomFields"
                                    />
                                    <!-- Select dropdown -->
                                    <select 
                                        v-else-if="cf.type === 'select'" 
                                        v-model="customFieldValuesForm[cf.id]" 
                                        class="form-input text-xs py-1 px-1.5 bg-white" 
                                        @change="saveCustomFields"
                                    >
                                        <option value="">— Pilih opsi —</option>
                                        <option v-for="opt in cf.options" :key="opt" :value="opt">{{ opt }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Dependencies Section -->
                        <div class="border-t border-gray-100 pt-4">
                            <h4 class="text-sm font-medium text-gray-700 mb-3 flex items-center gap-1.5">
                                <ArrowPathIcon class="w-4 h-4 text-gray-400" /> Ketergantungan Tugas (Dependencies)
                            </h4>

                            <!-- List dependencies -->
                            <div class="space-y-1.5 mb-3">
                                <div v-for="dep in task.dependencies" :key="dep.id" class="flex items-center justify-between text-xs bg-gray-50 border border-gray-100 rounded-lg px-3 py-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span :class="['w-1.5 h-1.5 rounded-full', dep.status === 'done' ? 'bg-green-500' : 'bg-orange-500']"></span>
                                        <span class="font-medium text-gray-700 truncate">{{ dep.title }}</span>
                                        <span :class="dep.status === 'done' ? 'text-green-600 font-bold bg-green-50 px-1 py-0.5 rounded text-[9px]' : 'text-orange-600 font-bold bg-orange-50 px-1 py-0.5 rounded text-[9px]'">
                                            {{ dep.status === 'done' ? 'Selesai' : 'Belum' }}
                                        </span>
                                    </div>
                                    <button @click="deleteDependency(dep.id)" class="text-gray-400 hover:text-red-500 p-0.5 hover:bg-gray-200 rounded">
                                        <TrashIcon class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                                <p v-if="!task.dependencies?.length" class="text-xs text-gray-400 py-1">Tidak ada tugas prasyarat.</p>
                            </div>

                            <!-- Add Dependency form -->
                            <div class="flex gap-2">
                                <select v-model="newDependencyId" class="form-input text-xs py-1 flex-1 bg-white">
                                    <option :value="null">— Tambah Ketergantungan —</option>
                                    <option v-for="t in otherTasksList" :key="t.id" :value="t.id" :disabled="t.id === task.id || isAlreadyDependency(t.id)">
                                        {{ t.title }} ({{ t.status }})
                                    </option>
                                </select>
                                <button 
                                    @click="addDependency" 
                                    :disabled="!newDependencyId"
                                    class="btn-primary btn-sm text-xs py-1 px-2.5"
                                >
                                    Tambah
                                </button>
                            </div>
                        </div>

                        <!-- Checklist / Subtasks -->
                        <div class="border-t border-gray-100 pt-4">
                            <div class="flex items-center justify-between mb-3">
                                <h4 class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                    <ClipboardDocumentCheckIcon class="w-4 h-4 text-gray-400" /> Subtask & Checklist
                                </h4>
                                <span class="text-xs text-gray-500">
                                    {{ checklistCompletedCount }} / {{ checklistItems.length }} Selesai
                                </span>
                            </div>

                            <!-- Add checklist item -->
                            <div class="flex gap-2 mb-3">
                                <input
                                    v-model="newChecklistTitle"
                                    type="text"
                                    class="form-input text-xs flex-1 py-1"
                                    placeholder="Tambah subtask... (Enter)"
                                    @keydown.enter="addChecklistItem"
                                />
                                <button
                                    @click="addChecklistItem"
                                    :disabled="!newChecklistTitle.trim() || addingChecklistItem"
                                    class="btn-primary btn-sm text-xs py-1"
                                >
                                    Tambah
                                </button>
                            </div>

                            <!-- Progress Bar -->
                            <div v-if="checklistItems.length" class="mb-3">
                                <div class="w-full bg-gray-100 h-1 rounded-full overflow-hidden">
                                    <div class="bg-green-500 h-full transition-all duration-300" :style="{ width: checklistProgress + '%' }"></div>
                                </div>
                            </div>

                            <!-- Checklist Items List -->
                            <div class="space-y-1.5 max-h-[180px] overflow-y-auto pr-1">
                                <div
                                    v-for="item in checklistItems"
                                    :key="item.id"
                                    class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-gray-50 border border-gray-100 hover:border-gray-200 transition-all"
                                >
                                    <div class="flex items-center gap-2.5 flex-1 min-w-0">
                                        <input
                                            type="checkbox"
                                            :checked="item.is_completed"
                                            @change="toggleChecklistItem(item)"
                                            class="w-4 h-4 text-primary-600 border-gray-300 rounded focus:ring-primary-500 cursor-pointer"
                                        />
                                        <input
                                            v-if="editingChecklistId === item.id"
                                            v-model="editingChecklistTitle"
                                            type="text"
                                            class="form-input py-0 px-2 text-xs flex-1"
                                            @blur="saveChecklistTitle(item)"
                                            @keydown.enter="saveChecklistTitle(item)"
                                            @keydown.esc="editingChecklistId = null"
                                            v-focus
                                        />
                                        <span
                                            v-else
                                            @click="startEditChecklist(item)"
                                            :class="['text-xs cursor-pointer select-none truncate flex-1', item.is_completed ? 'line-through text-gray-400' : 'text-gray-700 hover:text-gray-900']"
                                            title="Klik untuk mengedit"
                                        >
                                            {{ item.title }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-1">
                                        <button
                                            @click="convertChecklistToTask(item)"
                                            title="Konversi ke Task Standalone"
                                            class="text-gray-400 hover:text-primary-600 p-1 hover:bg-primary-50 rounded transition-all shrink-0"
                                        >
                                            <ArrowTopRightOnSquareIcon class="w-3.5 h-3.5" />
                                        </button>
                                        <button
                                            @click="deleteChecklistItem(item.id)"
                                            class="text-gray-400 hover:text-red-500 p-1 hover:bg-gray-100 rounded transition-all shrink-0"
                                        >
                                            <TrashIcon class="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </div>
                                <p v-if="!checklistItems.length" class="text-xs text-gray-400 text-center py-2">Belum ada checklist</p>
                            </div>
                        </div>

                        <!-- Labels & Tags Manager Section -->
                        <div class="pt-2 border-t border-gray-100">
                            <div class="flex items-center justify-between mb-2">
                                <h4 class="text-xs font-semibold text-gray-500 uppercase flex items-center gap-1.5">
                                    <TagIcon class="w-3.5 h-3.5" /> Label & Tag Task
                                </h4>
                                <button @click="showAddLabelForm = !showAddLabelForm" class="text-xs text-primary-600 font-semibold hover:underline">
                                    + Label Baru
                                </button>
                            </div>

                            <!-- Attached labels -->
                            <div class="flex flex-wrap items-center gap-1.5 mb-2">
                                <span 
                                    v-for="l in taskLabels" 
                                    :key="l.id"
                                    class="inline-flex items-center gap-1 text-xs px-2.5 py-0.5 rounded-full font-semibold text-white shadow-xs"
                                    :style="{ backgroundColor: l.color }"
                                >
                                    {{ l.name }}
                                    <button @click="detachTaskLabel(l.id)" class="hover:opacity-75">×</button>
                                </span>
                                <span v-if="!taskLabels.length" class="text-xs text-gray-400">Belum ada label terpasang</span>
                            </div>

                            <!-- Attach existing label dropdown -->
                            <div v-if="availableProjectLabels.length" class="flex items-center gap-2 mt-2">
                                <select v-model="selectedLabelToAttach" class="form-input text-xs py-1">
                                    <option value="">— Pilih Label Proyek —</option>
                                    <option v-for="pl in availableProjectLabels" :key="pl.id" :value="pl.id">
                                        {{ pl.name }}
                                    </option>
                                </select>
                                <button @click="attachTaskLabel" :disabled="!selectedLabelToAttach" class="btn-secondary btn-sm text-xs py-1">
                                    Pasang
                                </button>
                            </div>

                            <!-- Add new label form -->
                            <div v-if="showAddLabelForm" class="flex items-center gap-2 mt-2 bg-gray-50 p-2 rounded-lg border border-gray-200">
                                <input v-model="newLabelName" type="text" placeholder="Nama Label" class="form-input text-xs py-1" />
                                <input v-model="newLabelColor" type="color" class="w-7 h-7 rounded border border-gray-300 cursor-pointer p-0.5" />
                                <button @click="createProjectLabel" :disabled="!newLabelName.trim()" class="btn-primary btn-sm text-xs py-1">Simpan</button>
                            </div>
                        </div>

                        <!-- Comments -->
                        <div class="pt-2 border-t border-gray-100">
                            <h4 class="text-sm font-medium text-gray-700 mb-3">Komentar ({{ task.comments?.length || 0 }})</h4>

                            <!-- Add comment -->
                            <div class="flex gap-3 mb-4">
                                <img :src="authStore.user?.avatar_url" class="w-7 h-7 rounded-full shrink-0 mt-1" />
                                <div class="flex-1">
                                    <textarea
                                        v-model="newComment"
                                        class="form-input resize-none text-sm"
                                        rows="2"
                                        placeholder="Tulis komentar..."
                                        @keydown.ctrl.enter="addComment"
                                    ></textarea>
                                    <div class="flex justify-end mt-2">
                                        <button
                                            @click="addComment"
                                            :disabled="!newComment.trim() || addingComment"
                                            class="btn-primary btn-sm"
                                        >
                                            {{ addingComment ? 'Mengirim...' : 'Kirim' }}
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Comment list -->
                            <div class="space-y-4">
                                <div
                                    v-for="comment in task.comments"
                                    :key="comment.id"
                                    class="flex gap-3"
                                >
                                    <img :src="comment.user.avatar_url" class="w-7 h-7 rounded-full shrink-0 mt-0.5" />
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-sm font-medium text-gray-900">{{ comment.user.name }}</span>
                                            <span class="text-xs text-gray-400">{{ formatRelative(comment.created_at) }}</span>
                                        </div>
                                        <p class="text-sm text-gray-700 mt-0.5 whitespace-pre-wrap">{{ comment.content }}</p>
                                    </div>
                                </div>
                                <p v-if="!task.comments?.length" class="text-sm text-gray-400 text-center py-4">Belum ada komentar</p>
                            </div>
                        </div>

                        <!-- Activity Timeline Feed -->
                        <div class="pt-4 border-t border-gray-100">
                            <h4 class="text-sm font-medium text-gray-700 mb-3 flex items-center gap-1.5">
                                <ClockIcon class="w-4 h-4 text-gray-500" /> Audit Log & Lini Masa Aktivitas
                            </h4>

                            <div class="space-y-3 relative before:absolute before:inset-0 before:left-3 before:w-0.5 before:bg-gray-100 pl-6">
                                <div v-for="act in activityLogs" :key="act.id" class="relative text-xs">
                                    <span class="absolute -left-6 top-1 w-2 h-2 rounded-full bg-primary-500 ring-4 ring-white"></span>
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-gray-800">{{ act.causer?.name || 'Sistem' }}</span>
                                        <span class="text-[10px] text-gray-400">{{ formatRelative(act.created_at) }}</span>
                                    </div>
                                    <p class="text-gray-600 mt-0.5">{{ act.description }}</p>
                                </div>
                                <p v-if="!activityLogs.length" class="text-xs text-gray-400 py-2">Belum ada log aktivitas tercatat</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Confirm Delete -->
        <div v-if="confirmDelete" class="fixed inset-0 z-60 flex items-center justify-center p-4 bg-black/60">
            <div class="bg-white rounded-2xl shadow-2xl p-6 max-w-sm w-full">
                <h4 class="font-semibold text-gray-900 mb-2">Hapus Task</h4>
                <p class="text-sm text-gray-500 mb-5">Apakah kamu yakin ingin menghapus task ini? Tindakan ini tidak bisa dibatalkan.</p>
                <div class="flex gap-3">
                    <button @click="confirmDelete = false" class="btn-secondary flex-1">Batal</button>
                    <button @click="handleDelete" :disabled="deleting" class="btn-danger flex-1">
                        {{ deleting ? 'Menghapus...' : 'Hapus' }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue';
import { 
    XMarkIcon, PencilIcon, TrashIcon, ClipboardDocumentCheckIcon,
    BellIcon, PencilSquareIcon, ArrowPathIcon, ArrowTopRightOnSquareIcon,
    TagIcon, ClockIcon
} from '@heroicons/vue/24/outline';
import { useAuthStore } from '@/stores/auth';
import { useTaskStore } from '@/stores/tasks';
import api from '@/services/api';

const props = defineProps({
    taskId: { type: Number, required: true },
    projectId: { type: Number, required: true },
});

const emit = defineEmits(['close', 'updated', 'deleted']);

const authStore = useAuthStore();
const taskStore = useTaskStore();

const task = ref(null);
const loading = ref(true);
const editing = ref(false);
const updating = ref(false);
const deleting = ref(false);
const confirmDelete = ref(false);
const newComment = ref('');
const addingComment = ref(false);
const members = ref([]);

// Checklist States
const checklistItems = ref([]);
const newChecklistTitle = ref('');
const addingChecklistItem = ref(false);
const editingChecklistId = ref(null);
const editingChecklistTitle = ref('');

// Labels States
const taskLabels = ref([]);
const availableProjectLabels = ref([]);
const selectedLabelToAttach = ref('');
const showAddLabelForm = ref(false);
const newLabelName = ref('');
const newLabelColor = ref('#3b82f6');

// Activity Logs State
const activityLogs = ref([]);

const checklistCompletedCount = computed(() => checklistItems.value.filter(item => item.is_completed).length);
const checklistProgress = computed(() => checklistItems.value.length ? Math.round((checklistCompletedCount.value / checklistItems.value.length) * 100) : 0);

const vFocus = {
    mounted: (el) => el.focus(),
};

// Watchers, Dependencies, and Custom Fields States
const otherTasksList = ref([]);
const newDependencyId = ref(null);
const customFieldValuesForm = ref({});

const editForm = reactive({
    title: '', description: '', status: '', priority: '', deadline: '', assigned_to: '',
});

async function fetchTaskLabels() {
    try {
        const res = await api.get(`/projects/${props.projectId}/labels`);
        availableProjectLabels.value = res.data.data || [];
    } catch (e) {
        console.error('Failed to load project labels:', e);
    }
}

async function fetchActivityLogs() {
    try {
        const res = await api.get(`/tasks/${props.taskId}/activities`);
        activityLogs.value = res.data.data || [];
    } catch (e) {
        console.error('Failed to load activity logs:', e);
    }
}

async function attachTaskLabel() {
    if (!selectedLabelToAttach.value) return;
    try {
        const res = await api.post(`/tasks/${props.taskId}/labels`, { label_id: selectedLabelToAttach.value });
        taskLabels.value = res.data.data || [];
        selectedLabelToAttach.value = '';
    } catch (e) {
        alert('Gagal memasang label');
    }
}

async function detachTaskLabel(labelId) {
    try {
        const res = await api.delete(`/tasks/${props.taskId}/labels/${labelId}`);
        taskLabels.value = res.data.data || [];
    } catch (e) {
        alert('Gagal melepas label');
    }
}

async function createProjectLabel() {
    if (!newLabelName.value.trim()) return;
    try {
        const res = await api.post(`/projects/${props.projectId}/labels`, {
            name: newLabelName.value,
            color: newLabelColor.value,
        });
        availableProjectLabels.value.push(res.data.data);
        newLabelName.value = '';
        showAddLabelForm.value = false;
    } catch (e) {
        alert('Gagal membuat label proyek baru');
    }
}

async function convertChecklistToTask(item) {
    if (!confirm(`Konversi subtask "${item.title}" menjadi task baru?`)) return;
    try {
        await api.post(`/tasks/${props.taskId}/checklist-items/${item.id}/convert`);
        checklistItems.value = checklistItems.value.filter(i => i.id !== item.id);
        emit('updated');
        alert('Subtask berhasil dikonversi menjadi task baru!');
    } catch (e) {
        alert('Gagal mengkonversi subtask');
    }
}

onMounted(async () => {
    try {
        const [taskData, projectData] = await Promise.all([
            taskStore.fetchTask(props.taskId),
            api.get(`/projects/${props.projectId}`),
        ]);
        task.value = taskData;
        members.value = projectData.data.data.members || [];
        checklistItems.value = taskData.checklist_items || [];
        taskLabels.value = taskData.labels || [];
        
        fetchTaskLabels();
        fetchActivityLogs();

        // Initialize custom field values form
        if (task.value.custom_fields) {
            task.value.custom_fields.forEach(f => {
                customFieldValuesForm.value[f.id] = f.value || '';
            });
        }
        
        // Fetch other tasks for dependencies select
        try {
            const resp = await taskStore.fetchTasks(props.projectId, { limit: 100 });
            otherTasksList.value = resp.data || [];
        } catch (err) {
            console.error('Failed to load other project tasks', err);
        }

        Object.assign(editForm, {
            title:       task.value.title,
            description: task.value.description || '',
            status:      task.value.status,
            priority:    task.value.priority,
            deadline:    task.value.deadline || '',
            assigned_to: task.value.assignee?.id || '',
        });
    } finally {
        loading.value = false;
    }
});

async function handleUpdate() {
    updating.value = true;
    try {
        const updated = await taskStore.updateTask(props.taskId, editForm);
        task.value = updated;
        editing.value = false;
        emit('updated', updated);
    } finally {
        updating.value = false;
    }
}

async function handleDelete() {
    deleting.value = true;
    try {
        await taskStore.deleteTask(props.taskId);
        emit('deleted', props.taskId);
    } finally {
        deleting.value = false;
    }
}

async function addComment() {
    if (!newComment.value.trim()) return;
    addingComment.value = true;
    try {
        const comment = await taskStore.addComment(props.taskId, { content: newComment.value });
        task.value.comments = task.value.comments || [];
        task.value.comments.push(comment);
        newComment.value = '';
    } finally {
        addingComment.value = false;
    }
}

// Checklist Actions
async function loadChecklistItems() {
    try {
        checklistItems.value = await taskStore.fetchChecklistItems(props.taskId);
    } catch (e) {
        console.error(e);
    }
}
async function addChecklistItem() {
    if (!newChecklistTitle.value.trim()) return;
    addingChecklistItem.value = true;
    try {
        const newItem = await taskStore.createChecklistItem(props.taskId, { title: newChecklistTitle.value });
        checklistItems.value.push(newItem);
        newChecklistTitle.value = '';
        emit('updated', { ...task.value, checklist_stats: { total: checklistItems.value.length, completed: checklistCompletedCount.value } });
    } catch (e) {
        alert('Gagal menambah item checklist');
    } finally {
        addingChecklistItem.value = false;
    }
}
async function toggleChecklistItem(item) {
    try {
        const updated = await taskStore.updateChecklistItem(props.taskId, item.id, { is_completed: !item.is_completed });
        const index = checklistItems.value.findIndex(i => i.id === item.id);
        if (index !== -1) checklistItems.value[index] = updated;
        emit('updated', { ...task.value, checklist_stats: { total: checklistItems.value.length, completed: checklistCompletedCount.value } });
    } catch (e) {
        alert('Gagal memperbarui status checklist');
    }
}
function startEditChecklist(item) {
    editingChecklistId.value = item.id;
    editingChecklistTitle.value = item.title;
}
async function saveChecklistTitle(item) {
    if (!editingChecklistTitle.value.trim()) {
        editingChecklistId.value = null;
        return;
    }
    if (editingChecklistTitle.value === item.title) {
        editingChecklistId.value = null;
        return;
    }
    try {
        const updated = await taskStore.updateChecklistItem(props.taskId, item.id, { title: editingChecklistTitle.value });
        const index = checklistItems.value.findIndex(i => i.id === item.id);
        if (index !== -1) checklistItems.value[index] = updated;
        editingChecklistId.value = null;
    } catch (e) {
        alert('Gagal memperbarui judul checklist');
    }
}
async function deleteChecklistItem(itemId) {
    if (!confirm('Hapus item checklist ini?')) return;
    try {
        await taskStore.deleteChecklistItem(props.taskId, itemId);
        checklistItems.value = checklistItems.value.filter(i => i.id !== itemId);
        emit('updated', { ...task.value, checklist_stats: { total: checklistItems.value.length, completed: checklistCompletedCount.value } });
    } catch (e) {
        alert('Gagal menghapus item checklist');
    }
}

// Watchers Actions
async function toggleWatchStatus() {
    try {
        const resp = await taskStore.toggleWatch(props.taskId);
        task.value.is_watching = resp.is_watching;
    } catch (e) {
        alert('Gagal mengubah status pengikut tugas');
    }
}

// Dependencies Actions
function isAlreadyDependency(targetId) {
    return task.value.dependencies?.some(d => d.id === targetId);
}
async function addDependency() {
    if (!newDependencyId.value) return;
    try {
        const data = await taskStore.addDependency(props.taskId, newDependencyId.value);
        task.value.dependencies = data;
        newDependencyId.value = null;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menambahkan ketergantungan');
    }
}
async function deleteDependency(dependencyId) {
    if (!confirm('Hapus ketergantungan tugas ini?')) return;
    try {
        const data = await taskStore.removeDependency(props.taskId, dependencyId);
        task.value.dependencies = data;
    } catch (e) {
        alert('Gagal menghapus ketergantungan');
    }
}

// Custom Fields Actions
async function saveCustomFields() {
    try {
        const payload = Object.entries(customFieldValuesForm.value).map(([fieldId, value]) => ({
            field_id: parseInt(fieldId),
            value: value
        }));
        await taskStore.saveCustomFieldValues(props.taskId, payload);
    } catch (e) {
        console.error('Gagal menyimpan nilai kolom kustom', e);
    }
}

function statusLabel(status) {
    return { todo: 'To Do', in_progress: 'In Progress', review: 'Review', done: 'Done' }[status] || status;
}

function statusClass(status) {
    return { todo: 'badge-todo', in_progress: 'badge-in-progress', review: 'badge-review', done: 'badge-done' }[status] || 'badge';
}

function priorityClass(priority) {
    return { low: 'badge-low', medium: 'badge-medium', high: 'badge-high', urgent: 'badge-urgent' }[priority] || 'badge';
}

function formatDate(date) {
    return new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
}

function formatRelative(date) {
    const d = new Date(date);
    const now = new Date();
    const diff = Math.floor((now - d) / 1000);
    if (diff < 60) return 'Baru saja';
    if (diff < 3600) return `${Math.floor(diff / 60)} menit lalu`;
    if (diff < 86400) return `${Math.floor(diff / 3600)} jam lalu`;
    return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
}
</script>
