<template>
    <div class="max-w-2xl mx-auto">
        <div class="flex items-center gap-3 mb-6">
            <RouterLink to="/projects" class="text-gray-400 hover:text-gray-600">
                <ArrowLeftIcon class="w-5 h-5" />
            </RouterLink>
            <h2 class="text-2xl font-bold text-gray-900">Buat Project Baru</h2>
        </div>

        <div class="card">
            <div class="card-body">
                <form @submit.prevent="handleSubmit" class="space-y-5">
                    <div>
                        <label class="form-label">Nama Project <span class="text-red-500">*</span></label>
                        <input v-model="form.name" type="text" class="form-input" placeholder="e.g. Website Redesign" required />
                        <p v-if="errors.name" class="form-error">{{ errors.name[0] }}</p>
                    </div>

                    <div>
                        <label class="form-label">Deskripsi</label>
                        <textarea v-model="form.description" class="form-input resize-none" rows="4" placeholder="Jelaskan tujuan dan ruang lingkup project..."></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Warna</label>
                            <div class="flex items-center gap-3">
                                <input v-model="form.color" type="color" class="w-10 h-10 rounded-lg border border-gray-300 cursor-pointer p-0.5" />
                                <div class="flex flex-wrap gap-2">
                                    <button
                                        v-for="color in presetColors"
                                        :key="color"
                                        type="button"
                                        @click="form.color = color"
                                        class="w-6 h-6 rounded-full border-2 transition-transform hover:scale-110"
                                        :style="{ backgroundColor: color, borderColor: form.color === color ? '#374151' : 'transparent' }"
                                    ></button>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="form-label">Deadline</label>
                            <input v-model="form.deadline" type="date" class="form-input" :min="tomorrow" />
                        </div>
                    </div>

                    <!-- Template selection -->
                    <div class="space-y-3 pt-2 border-t border-gray-100">
                        <div>
                            <label class="form-label">Gunakan Template (Opsional)</label>
                            <select v-model="form.template_id" class="form-input">
                                <option value="">Tanpa Template (Proyek Kosong)</option>
                                <option v-for="t in templates" :key="t.id" :value="t.id">
                                    {{ t.name }} ({{ t.tasks_count }} task, {{ t.custom_fields?.length || 0 }} kolom)
                                </option>
                            </select>
                            <p class="text-xs text-gray-400 mt-1">Mengkloning task dan kolom kustom dari template secara otomatis.</p>
                        </div>

                        <label class="flex items-center gap-2 text-sm font-medium text-gray-700 cursor-pointer">
                            <input v-model="form.is_template" type="checkbox" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" />
                            Simpan Proyek Ini Sebagai Template Baru
                        </label>
                    </div>

                    <div v-if="error" class="bg-red-50 border border-red-200 rounded-lg p-3 text-sm text-red-700">
                        {{ error }}
                    </div>

                    <div class="flex gap-3 pt-2">
                        <RouterLink to="/projects" class="btn-secondary flex-1 justify-center">Batal</RouterLink>
                        <button type="submit" :disabled="loading" class="btn-primary flex-1">
                            {{ loading ? 'Membuat...' : 'Buat Project' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { ArrowLeftIcon } from '@heroicons/vue/24/outline';
import { useProjectStore } from '@/stores/projects';
import api from '@/services/api';

const projectStore = useProjectStore();
const router = useRouter();

const form = reactive({ name: '', description: '', color: '#3B82F6', deadline: '', is_template: false, template_id: '' });
const templates = ref([]);
const loading = ref(false);
const error = ref('');
const errors = ref({});

async function fetchTemplates() {
    try {
        const res = await api.get('/projects/templates');
        templates.value = res.data.data || [];
    } catch (e) {
        console.error('Failed to load templates:', e);
    }
}

onMounted(() => {
    fetchTemplates();
});

const presetColors = ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#EC4899', '#06B6D4', '#84CC16'];
const tomorrow = computed(() => {
    const d = new Date();
    d.setDate(d.getDate() + 1);
    return d.toISOString().split('T')[0];
});

async function handleSubmit() {
    loading.value = true;
    error.value = '';
    errors.value = {};
    try {
        const project = await projectStore.createProject({
            name:        form.name,
            description: form.description || null,
            color:       form.color,
            deadline:    form.deadline || null,
        });
        router.push(`/projects/${project.id}/kanban`);
    } catch (e) {
        if (e.response?.status === 422) {
            errors.value = e.response.data.errors || {};
        } else {
            error.value = e.response?.data?.message || 'Gagal membuat project';
        }
    } finally {
        loading.value = false;
    }
}
</script>
