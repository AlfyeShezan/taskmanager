<template>
    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center gap-3">
            <RouterLink :to="`/projects/${projectId}/kanban`" class="text-gray-400 hover:text-gray-600">
                <ArrowLeftIcon class="w-5 h-5" />
            </RouterLink>
            <h2 class="text-2xl font-bold text-gray-900">Pengaturan Project</h2>
        </div>

        <div v-if="loading" class="card p-8 text-center">
            <div class="w-8 h-8 border-2 border-primary-500 border-t-transparent rounded-full animate-spin mx-auto"></div>
        </div>

        <div v-else-if="project" class="space-y-6">
            <!-- Edit project form -->
            <div class="card">
                <div class="card-header">
                    <h3 class="font-semibold text-gray-900">Info Project</h3>
                </div>
                <div class="card-body">
                    <form @submit.prevent="handleUpdate" class="space-y-4">
                        <div>
                            <label class="form-label">Nama Project</label>
                            <input v-model="form.name" type="text" class="form-input" required />
                        </div>
                        <div>
                            <label class="form-label">Deskripsi</label>
                            <textarea v-model="form.description" class="form-input resize-none" rows="3"></textarea>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">Status</label>
                                <select v-model="form.status" class="form-input">
                                    <option value="active">Aktif</option>
                                    <option value="completed">Selesai</option>
                                    <option value="archived">Diarsipkan</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Deadline</label>
                                <input v-model="form.deadline" type="date" class="form-input" />
                            </div>
                        </div>
                        <div v-if="updateSuccess" class="bg-green-50 border border-green-200 rounded-lg p-3 text-sm text-green-700">
                            Project berhasil diperbarui!
                        </div>
                        <button type="submit" :disabled="updating" class="btn-primary">
                            {{ updating ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                    </form>
                </div>
            </div>

            <!-- Sprints Management -->
            <div class="card">
                <div class="card-header flex items-center justify-between">
                    <h3 class="font-semibold text-gray-900">Sprint / Milestone ({{ sprints.length }})</h3>
                    <button @click="showAddSprint = !showAddSprint" class="btn-secondary btn-sm flex items-center gap-1">
                        <PlusIcon class="w-4 h-4" />
                        Tambah Sprint
                    </button>
                </div>

                <!-- Add Sprint Form -->
                <div v-if="showAddSprint" class="px-6 py-4 border-b border-gray-100 bg-gray-50 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Nama Sprint</label>
                            <input v-model="sprintForm.name" type="text" class="form-input" placeholder="Contoh: Sprint 1" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Status</label>
                            <select v-model="sprintForm.status" class="form-input">
                                <option value="planned">Direncanakan</option>
                                <option value="active">Aktif</option>
                                <option value="completed">Selesai</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Tanggal Mulai</label>
                            <input v-model="sprintForm.start_date" type="date" class="form-input" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Tanggal Selesai</label>
                            <input v-model="sprintForm.end_date" type="date" class="form-input" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Deskripsi</label>
                        <textarea v-model="sprintForm.description" rows="2" class="form-input resize-none" placeholder="Tulis tujuan/fokus sprint..."></textarea>
                    </div>
                    <div class="flex justify-end gap-2 mt-3">
                        <button @click="showAddSprint = false" class="btn-sm bg-white border border-gray-200 text-gray-700 rounded-lg">Batal</button>
                        <button @click="handleAddSprint" :disabled="addingSprint || !sprintForm.name" class="btn-sm btn-primary rounded-lg">
                            {{ addingSprint ? 'Menyimpan...' : 'Simpan Sprint' }}
                        </button>
                    </div>
                </div>

                <!-- Sprints List -->
                <div class="divide-y divide-gray-50 max-h-[300px] overflow-y-auto">
                    <div v-for="sprint in sprints" :key="sprint.id" class="flex items-center justify-between px-6 py-3 hover:bg-gray-50">
                        <div class="min-w-0">
                            <p class="font-semibold text-gray-900">{{ sprint.name }}</p>
                            <p v-if="sprint.description" class="text-xs text-gray-500 truncate max-w-[400px]">{{ sprint.description }}</p>
                            <p class="text-[10px] text-gray-400 mt-0.5">
                                {{ sprint.start_date ? formatDate(sprint.start_date) : '—' }} s/d {{ sprint.end_date ? formatDate(sprint.end_date) : '—' }}
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span :class="sprintStatusClass(sprint.status)">{{ sprintStatusLabel(sprint.status) }}</span>
                            <button @click="handleDeleteSprint(sprint.id)" class="text-gray-300 hover:text-red-500 transition-colors">
                                <TrashIcon class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                    <p v-if="!sprints.length" class="text-sm text-gray-400 text-center py-6">Belum ada sprint untuk proyek ini</p>
                </div>
            </div>

            <!-- Members -->
            <div class="card">
                <div class="card-header flex items-center justify-between">
                    <h3 class="font-semibold text-gray-900">Anggota ({{ project.members?.length || 0 }})</h3>
                    <button @click="showAddMember = !showAddMember" class="btn-secondary btn-sm">
                        <PlusIcon class="w-4 h-4" />
                        Tambah
                    </button>
                </div>

                <!-- Add member form -->
                <div v-if="showAddMember" class="px-6 py-4 border-b border-gray-100 bg-gray-50">
                    <div class="flex gap-3">
                        <input v-model="newMember.email" type="email" class="form-input flex-1" placeholder="Email anggota" />
                        <select v-model="newMember.role" class="form-input w-32">
                            <option value="manager">Manager</option>
                            <option value="member">Member</option>
                            <option value="viewer">Viewer</option>
                        </select>
                        <button @click="handleAddMember" :disabled="addingMember" class="btn-primary btn-sm">
                            {{ addingMember ? '...' : 'Tambah' }}
                        </button>
                    </div>
                    <p v-if="memberError" class="form-error mt-1">{{ memberError }}</p>
                </div>

                <div class="divide-y divide-gray-50">
                    <div v-for="member in project.members" :key="member.id" class="flex items-center gap-3 px-6 py-3">
                        <img :src="member.avatar_url" class="w-8 h-8 rounded-full" />
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-gray-900">{{ member.name }}</p>
                            <p class="text-xs text-gray-400">{{ member.email }}</p>
                        </div>
                        <span :class="roleClass(member.role)">{{ member.role }}</span>
                        <button
                            v-if="member.role !== 'owner'"
                            @click="handleRemoveMember(member.id)"
                            class="text-gray-300 hover:text-red-500 transition-colors"
                        >
                            <XMarkIcon class="w-4 h-4" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Kolom Kustom (Custom Fields) -->
            <div class="card">
                <div class="card-header flex items-center justify-between">
                    <h3 class="font-semibold text-gray-900">Kolom Kustom / Custom Fields ({{ customFieldsList.length }})</h3>
                    <button @click="showAddCustomField = !showAddCustomField" class="btn-secondary btn-sm flex items-center gap-1">
                        <PlusIcon class="w-4 h-4" />
                        Tambah Kolom
                    </button>
                </div>

                <!-- Add Custom Field Form -->
                <div v-if="showAddCustomField" class="px-6 py-4 border-b border-gray-100 bg-gray-50 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Nama Kolom</label>
                            <input v-model="customFieldForm.name" type="text" class="form-input text-sm" placeholder="Contoh: Staging Link" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Tipe Input</label>
                            <select v-model="customFieldForm.type" class="form-input text-sm">
                                <option value="text">Teks Bebas</option>
                                <option value="number">Angka</option>
                                <option value="select">Dropdown (Pilihan)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Dropdown Options input if type === 'select' -->
                    <div v-if="customFieldForm.type === 'select'">
                        <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Pilihan Dropdown (Pisahkan dengan koma)</label>
                        <input v-model="customFieldForm.optionsText" type="text" class="form-input text-sm" placeholder="Contoh: Low, Medium, High" />
                    </div>

                    <div class="flex justify-end gap-2 mt-3">
                        <button @click="showAddCustomField = false" class="btn-sm bg-white border border-gray-200 text-gray-700 rounded-lg">Batal</button>
                        <button 
                            @click="handleAddCustomField" 
                            :disabled="addingCustomField || !customFieldForm.name" 
                            class="btn-sm btn-primary rounded-lg"
                        >
                            {{ addingCustomField ? 'Menyimpan...' : 'Simpan Kolom' }}
                        </button>
                    </div>
                </div>

                <!-- Custom Fields List -->
                <div class="divide-y divide-gray-50">
                    <div v-for="cf in customFieldsList" :key="cf.id" class="flex items-center justify-between px-6 py-3.5 hover:bg-gray-50">
                        <div>
                            <p class="font-bold text-gray-900 text-sm">{{ cf.name }}</p>
                            <p class="text-xs text-gray-400 capitalize mt-0.5">Tipe: {{ cf.type }}</p>
                            <p v-if="cf.options?.length" class="text-[10px] text-gray-500 mt-1 bg-gray-100/80 px-2 py-0.5 rounded inline-block font-medium">Pilihan: {{ cf.options.join(', ') }}</p>
                        </div>
                        <button @click="handleDeleteCustomField(cf.id)" class="text-gray-300 hover:text-red-500 transition-colors">
                            <TrashIcon class="w-4 h-4" />
                        </button>
                    </div>
                    <p v-if="!customFieldsList.length" class="text-sm text-gray-400 text-center py-6">Belum ada kolom kustom yang didefinisikan</p>
                </div>
            </div>

            <!-- Danger zone -->
            <div class="card border-red-200">
                <div class="card-header bg-red-50">
                    <h3 class="font-semibold text-red-800">Zona Berbahaya</h3>
                </div>
                <div class="card-body">
                    <p class="text-sm text-gray-500 mb-4">Menghapus project akan menghapus semua task dan data terkait secara permanen.</p>
                    <button
                        @click="confirmDelete = true"
                        class="btn-danger btn-sm"
                    >
                        <TrashIcon class="w-4 h-4" />
                        Hapus Project
                    </button>
                </div>
            </div>
        </div>

        <!-- Confirm delete dialog -->
        <div v-if="confirmDelete" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50">
            <div class="bg-white rounded-2xl shadow-2xl p-6 max-w-sm w-full">
                <h4 class="font-semibold text-gray-900 mb-2">Hapus Project?</h4>
                <p class="text-sm text-gray-500 mb-5">Semua task dan komentar akan ikut terhapus. Tindakan ini tidak bisa dibatalkan.</p>
                <div class="flex gap-3">
                    <button @click="confirmDelete = false" class="btn-secondary flex-1">Batal</button>
                    <button @click="handleDelete" :disabled="deleting" class="btn-danger flex-1">
                        {{ deleting ? 'Menghapus...' : 'Ya, Hapus' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { ArrowLeftIcon, PlusIcon, XMarkIcon, TrashIcon, PencilSquareIcon } from '@heroicons/vue/24/outline';
import { useProjectStore } from '@/stores/projects';
import { useTaskStore } from '@/stores/tasks';

const route = useRoute();
const router = useRouter();
const projectStore = useProjectStore();
const taskStore = useTaskStore();

const projectId = parseInt(route.params.id);
const project = ref(null);
const loading = ref(true);
const updating = ref(false);
const updateSuccess = ref(false);
const showAddMember = ref(false);
const addingMember = ref(false);
const memberError = ref('');
const confirmDelete = ref(false);
const deleting = ref(false);

// Sprints
const sprints = ref([]);
const showAddSprint = ref(false);
const addingSprint = ref(false);
const sprintForm = reactive({ name: '', description: '', start_date: '', end_date: '', status: 'planned' });

const form = reactive({ name: '', description: '', status: 'active', deadline: '' });
const newMember = reactive({ email: '', role: 'member' });

// Custom Fields
const customFieldsList = ref([]);
const showAddCustomField = ref(false);
const addingCustomField = ref(false);
const customFieldForm = reactive({ name: '', type: 'text', optionsText: '' });

onMounted(async () => {
    try {
        const p = await projectStore.fetchProject(projectId);
        project.value = p;
        customFieldsList.value = p.custom_fields || [];
        Object.assign(form, {
            name: p.name, description: p.description || '', status: p.status, deadline: p.deadline || '',
        });
        
        await loadSprints();
    } finally {
        loading.value = false;
    }
});

async function loadSprints() {
    try {
        sprints.value = await taskStore.fetchSprints(projectId);
    } catch (e) {
        console.error('Gagal mengambil data sprint', e);
    }
}

async function handleAddSprint() {
    addingSprint.value = true;
    try {
        await taskStore.createSprint(projectId, sprintForm);
        showAddSprint.value = false;
        Object.assign(sprintForm, { name: '', description: '', start_date: '', end_date: '', status: 'planned' });
        await loadSprints();
    } catch (e) {
        alert('Gagal membuat sprint');
    } finally {
        addingSprint.value = false;
    }
}

async function handleDeleteSprint(sprintId) {
    if (!confirm('Hapus sprint ini? Semua tugas di dalam sprint ini akan terlepas dari sprint.')) return;
    try {
        await taskStore.deleteSprint(projectId, sprintId);
        await loadSprints();
    } catch (e) {
        alert('Gagal menghapus sprint');
    }
}

async function handleUpdate() {
    updating.value = true;
    updateSuccess.value = false;
    try {
        const updated = await projectStore.updateProject(projectId, form);
        project.value = { ...project.value, ...updated };
        updateSuccess.value = true;
        setTimeout(() => { updateSuccess.value = false; }, 3000);
    } finally {
        updating.value = false;
    }
}

async function handleAddMember() {
    if (!newMember.email) {
        memberError.value = 'Masukkan alamat email anggota';
        return;
    }
    addingMember.value = true;
    memberError.value = '';
    try {
        const data = await projectStore.addMember(projectId, newMember);
        project.value.members.push(data.data);
        showAddMember.value = false;
        newMember.email = '';
    } catch (e) {
        if (e.response?.data?.errors?.email) {
            memberError.value = 'Email tidak ditemukan dalam sistem. Pastikan user sudah memiliki akun.';
        } else {
            memberError.value = e.response?.data?.message || 'Gagal menambahkan anggota.';
        }
    } finally {
        addingMember.value = false;
    }
}

async function handleRemoveMember(userId) {
    await projectStore.removeMember(projectId, userId);
    project.value.members = project.value.members.filter(m => m.id !== userId);
}

async function handleDelete() {
    deleting.value = true;
    try {
        await projectStore.deleteProject(projectId);
        router.push('/projects');
    } finally {
        deleting.value = false;
    }
}

// Custom Field Actions
async function handleAddCustomField() {
    if (!customFieldForm.name.trim()) return;
    addingCustomField.value = true;
    try {
        const options = customFieldForm.type === 'select' 
            ? customFieldForm.optionsText.split(',').map(o => o.trim()).filter(Boolean) 
            : null;
            
        const data = await projectStore.createCustomField(projectId, {
            name: customFieldForm.name,
            type: customFieldForm.type,
            options: options
        });
        
        customFieldsList.value.push(data);
        showAddCustomField.value = false;
        Object.assign(customFieldForm, { name: '', type: 'text', optionsText: '' });
    } catch (e) {
        alert('Gagal menambahkan kolom kustom');
    } finally {
        addingCustomField.value = false;
    }
}

async function handleDeleteCustomField(fieldId) {
    if (!confirm('Hapus kolom kustom ini? Nilai kolom ini pada semua tugas proyek juga akan terhapus.')) return;
    try {
        await projectStore.deleteCustomField(projectId, fieldId);
        customFieldsList.value = customFieldsList.value.filter(cf => cf.id !== fieldId);
    } catch (e) {
        alert('Gagal menghapus kolom kustom');
    }
}

function formatDate(date) {
    return new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}

function sprintStatusLabel(status) {
    return { planned: 'Direncanakan', active: 'Aktif', completed: 'Selesai' }[status] || status;
}

function sprintStatusClass(status) {
    return {
        planned: 'badge bg-gray-100 text-gray-600',
        active: 'badge bg-green-100 text-green-700',
        completed: 'badge bg-blue-100 text-blue-700',
    }[status] || 'badge';
}

function roleClass(role) {
    return {
        owner:   'badge bg-purple-100 text-purple-700',
        manager: 'badge bg-blue-100 text-blue-700',
        member:  'badge bg-gray-100 text-gray-600',
        viewer:  'badge bg-gray-50 text-gray-500',
    }[role] || 'badge';
}
</script>
