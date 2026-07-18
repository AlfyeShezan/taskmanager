<template>
    <Teleport to="body">
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 animate-fade-in" @click.self="$emit('close')">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg animate-slide-up">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                    <h3 class="font-semibold text-gray-900">Buat Task Baru</h3>
                    <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100">
                        <XMarkIcon class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="handleSubmit" class="p-6 space-y-4">
                    <div>
                        <label class="form-label">Judul Task <span class="text-red-500">*</span></label>
                        <input
                            v-model="form.title"
                            type="text"
                            class="form-input"
                            placeholder="Masukkan judul task"
                            required
                            autofocus
                        />
                    </div>

                    <div>
                        <label class="form-label">Deskripsi</label>
                        <textarea
                            v-model="form.description"
                            class="form-input resize-none"
                            rows="3"
                            placeholder="Deskripsi task (opsional)"
                        ></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Status</label>
                            <select v-model="form.status" class="form-input">
                                <option value="todo">To Do</option>
                                <option value="in_progress">In Progress</option>
                                <option value="review">Review</option>
                                <option value="done">Done</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Prioritas</label>
                            <select v-model="form.priority" class="form-input">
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
                            <input v-model="form.deadline" type="date" class="form-input" />
                        </div>
                        <div>
                            <label class="form-label">Estimasi (jam)</label>
                            <input v-model="form.estimated_hours" type="number" min="1" class="form-input" placeholder="0" />
                        </div>
                    </div>

                    <div>
                        <label class="form-label">Assign To</label>
                        <select v-model="form.assigned_to" class="form-input">
                            <option value="">— Tidak ditugaskan —</option>
                            <option v-for="member in members" :key="member.id" :value="member.id">
                                {{ member.name }}
                            </option>
                        </select>
                    </div>

                    <div v-if="error" class="bg-red-50 border border-red-200 rounded-lg p-3 text-sm text-red-700">
                        {{ error }}
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button type="button" @click="$emit('close')" class="btn-secondary flex-1">Batal</button>
                        <button type="submit" :disabled="loading" class="btn-primary flex-1">
                            {{ loading ? 'Menyimpan...' : 'Buat Task' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import { XMarkIcon } from '@heroicons/vue/24/outline';
import { useTaskStore } from '@/stores/tasks';
import api from '@/services/api';

const props = defineProps({
    projectId: { type: Number, required: true },
    defaultStatus: { type: String, default: 'todo' },
});

const emit = defineEmits(['close', 'created']);

const taskStore = useTaskStore();
const loading = ref(false);
const error = ref('');
const members = ref([]);

const form = reactive({
    title: '',
    description: '',
    status: props.defaultStatus,
    priority: 'medium',
    deadline: '',
    estimated_hours: '',
    assigned_to: '',
});

onMounted(async () => {
    try {
        const response = await api.get(`/projects/${props.projectId}`);
        members.value = response.data.data.members || [];
    } catch (e) {
        // ignore
    }
});

async function handleSubmit() {
    loading.value = true;
    error.value = '';
    try {
        const data = { ...form };
        if (!data.assigned_to) delete data.assigned_to;
        if (!data.deadline) delete data.deadline;
        if (!data.estimated_hours) delete data.estimated_hours;

        const task = await taskStore.createTask(props.projectId, data);
        emit('created', task);
    } catch (e) {
        error.value = e.response?.data?.message || 'Gagal membuat task';
    } finally {
        loading.value = false;
    }
}
</script>
