<template>
    <div class="min-h-screen bg-gradient-to-br from-primary-50 to-blue-100 flex items-center justify-center p-4">
        <div class="w-full max-w-md">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-primary-600 rounded-2xl mb-4 shadow-lg">
                    <svg class="w-9 h-9 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                </div>
                <h1 class="text-3xl font-bold text-gray-900">TaskFlow</h1>
                <p class="text-gray-500 mt-1">Buat akun baru</p>
            </div>

            <div class="bg-white rounded-2xl shadow-xl p-8">
                <form @submit.prevent="handleRegister" class="space-y-5">
                    <div>
                        <label class="form-label">Nama Lengkap</label>
                        <input v-model="form.name" type="text" class="form-input" placeholder="Nama Anda" required />
                        <p v-if="errors.name" class="form-error">{{ errors.name[0] }}</p>
                    </div>

                    <div>
                        <label class="form-label">Email</label>
                        <input v-model="form.email" type="email" class="form-input" placeholder="nama@email.com" required />
                        <p v-if="errors.email" class="form-error">{{ errors.email[0] }}</p>
                    </div>

                    <div>
                        <label class="form-label">Password</label>
                        <input v-model="form.password" type="password" class="form-input" placeholder="Min. 8 karakter" required />
                        <p v-if="errors.password" class="form-error">{{ errors.password[0] }}</p>
                    </div>

                    <div>
                        <label class="form-label">Konfirmasi Password</label>
                        <input v-model="form.password_confirmation" type="password" class="form-input" placeholder="Ulangi password" required />
                    </div>

                    <div v-if="serverError" class="bg-red-50 border border-red-200 rounded-lg p-3 text-sm text-red-700">
                        {{ serverError }}
                    </div>

                    <button type="submit" :disabled="loading" class="btn-primary w-full py-2.5">
                        <span v-if="loading">Mendaftar...</span>
                        <span v-else>Daftar Sekarang</span>
                    </button>
                </form>

                <div class="mt-6 text-center">
                    <p class="text-sm text-gray-500">
                        Sudah punya akun?
                        <RouterLink to="/login" class="text-primary-600 font-medium hover:underline">Masuk di sini</RouterLink>
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const authStore = useAuthStore();
const router = useRouter();

const form = reactive({ name: '', email: '', password: '', password_confirmation: '' });
const loading = ref(false);
const errors = ref({});
const serverError = ref('');

async function handleRegister() {
    loading.value = true;
    errors.value = {};
    serverError.value = '';
    try {
        await authStore.register(form);
        router.push('/dashboard');
    } catch (e) {
        if (e.response?.status === 422) {
            errors.value = e.response.data.errors || {};
        } else {
            serverError.value = e.response?.data?.message || 'Terjadi kesalahan.';
        }
    } finally {
        loading.value = false;
    }
}
</script>
