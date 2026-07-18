<template>
    <div class="max-w-2xl mx-auto space-y-6">
        <h2 class="text-2xl font-bold text-gray-900">Profil Saya</h2>

        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-gray-900">Informasi Profil</h3>
            </div>
            <div class="card-body">
                <form @submit.prevent="handleUpdate" class="space-y-5">
                    <!-- Avatar -->
                    <div class="flex items-center gap-4">
                        <img :src="authStore.user?.avatar_url" class="w-20 h-20 rounded-full object-cover ring-2 ring-gray-100" />
                        <div>
                            <label class="btn-secondary btn-sm cursor-pointer">
                                <CameraIcon class="w-4 h-4" />
                                Ganti Foto
                                <input type="file" class="hidden" accept="image/*" @change="handleAvatarChange" />
                            </label>
                            <p class="text-xs text-gray-400 mt-1">JPG, PNG, GIF. Maks 2MB</p>
                        </div>
                    </div>

                    <div>
                        <label class="form-label">Nama Lengkap</label>
                        <input v-model="form.name" type="text" class="form-input" required />
                    </div>

                    <div>
                        <label class="form-label">Email</label>
                        <input :value="authStore.user?.email" type="email" class="form-input bg-gray-50" disabled />
                        <p class="form-error">Email tidak bisa diubah</p>
                    </div>

                    <div>
                        <label class="form-label">Bio</label>
                        <textarea v-model="form.bio" class="form-input resize-none" rows="3" placeholder="Ceritakan tentang diri Anda..."></textarea>
                    </div>

                    <div v-if="success" class="bg-green-50 border border-green-200 rounded-lg p-3 text-sm text-green-700">
                        {{ success }}
                    </div>
                    <div v-if="error" class="bg-red-50 border border-red-200 rounded-lg p-3 text-sm text-red-700">
                        {{ error }}
                    </div>

                    <button type="submit" :disabled="loading" class="btn-primary">
                        {{ loading ? 'Menyimpan...' : 'Simpan Perubahan' }}
                    </button>
                </form>
            </div>
        </div>

        <!-- Change Password -->
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-gray-900">Ubah Password</h3>
            </div>
            <div class="card-body">
                <form @submit.prevent="handleChangePassword" class="space-y-4">
                    <div>
                        <label class="form-label">Password Lama</label>
                        <input v-model="pwForm.current_password" type="password" class="form-input" required />
                    </div>
                    <div>
                        <label class="form-label">Password Baru</label>
                        <input v-model="pwForm.password" type="password" class="form-input" required />
                    </div>
                    <div>
                        <label class="form-label">Konfirmasi Password Baru</label>
                        <input v-model="pwForm.password_confirmation" type="password" class="form-input" required />
                    </div>

                    <div v-if="pwSuccess" class="bg-green-50 border border-green-200 rounded-lg p-3 text-sm text-green-700">
                        {{ pwSuccess }}
                    </div>
                    <div v-if="pwError" class="bg-red-50 border border-red-200 rounded-lg p-3 text-sm text-red-700">
                        {{ pwError }}
                    </div>

                    <button type="submit" :disabled="pwLoading" class="btn-primary">
                        {{ pwLoading ? 'Mengubah...' : 'Ubah Password' }}
                    </button>
                </form>
            </div>
        </div>

        <!-- Productivity stats -->
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-gray-900">Statistik Saya</h3>
            </div>
            <div class="card-body">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
                    <div class="p-4 bg-gray-50 rounded-xl">
                        <p class="text-2xl font-bold text-gray-900">{{ stats.total_assigned }}</p>
                        <p class="text-xs text-gray-500 mt-1">Total Tasks</p>
                    </div>
                    <div class="p-4 bg-green-50 rounded-xl">
                        <p class="text-2xl font-bold text-green-600">{{ stats.completed }}</p>
                        <p class="text-xs text-gray-500 mt-1">Selesai</p>
                    </div>
                    <div class="p-4 bg-red-50 rounded-xl">
                        <p class="text-2xl font-bold text-red-600">{{ stats.overdue }}</p>
                        <p class="text-xs text-gray-500 mt-1">Overdue</p>
                    </div>
                    <div class="p-4 bg-primary-50 rounded-xl">
                        <p class="text-2xl font-bold text-primary-600">{{ stats.completion_rate }}%</p>
                        <p class="text-xs text-gray-500 mt-1">Rate</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import { CameraIcon } from '@heroicons/vue/24/outline';
import { useAuthStore } from '@/stores/auth';
import api from '@/services/api';

const authStore = useAuthStore();

const form = reactive({ name: authStore.user?.name || '', bio: authStore.user?.bio || '', avatar: null });
const pwForm = reactive({ current_password: '', password: '', password_confirmation: '' });
const loading = ref(false);
const error = ref('');
const success = ref('');
const pwLoading = ref(false);
const pwError = ref('');
const pwSuccess = ref('');
const stats = ref({ total_assigned: 0, completed: 0, overdue: 0, completion_rate: 0 });

onMounted(async () => {
    try {
        const resp = await api.get(`/users/${authStore.user.id}`);
        stats.value = resp.data.stats;
    } catch (e) { /* ignore */ }
});

function handleAvatarChange(event) {
    form.avatar = event.target.files[0];
}

async function handleUpdate() {
    loading.value = true;
    error.value = '';
    success.value = '';
    try {
        const fd = new FormData();
        fd.append('name', form.name);
        fd.append('bio', form.bio);
        if (form.avatar) fd.append('avatar', form.avatar);
        await authStore.updateProfile(fd);
        success.value = 'Profil berhasil diperbarui!';
    } catch (e) {
        error.value = e.response?.data?.message || 'Gagal memperbarui profil';
    } finally {
        loading.value = false;
    }
}

async function handleChangePassword() {
    pwLoading.value = true;
    pwError.value = '';
    pwSuccess.value = '';
    try {
        await api.post('/auth/change-password', pwForm);
        pwSuccess.value = 'Password berhasil diubah! Silakan login kembali.';
        Object.assign(pwForm, { current_password: '', password: '', password_confirmation: '' });
        setTimeout(() => authStore.logout().then(() => window.location.href = '/login'), 2000);
    } catch (e) {
        pwError.value = e.response?.data?.message || 'Gagal mengubah password';
    } finally {
        pwLoading.value = false;
    }
}
</script>
