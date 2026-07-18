<template>
    <div class="min-h-screen bg-gradient-to-br from-primary-50 to-blue-100 flex items-center justify-center p-4">
        <div class="w-full max-w-md">
            <!-- Logo -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-primary-600 rounded-2xl mb-4 shadow-lg">
                    <svg class="w-9 h-9 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                </div>
                <h1 class="text-3xl font-bold text-gray-900">Lupa Password</h1>
                <p class="text-gray-500 mt-1">Pulihkan akses ke akun TaskFlow Anda</p>
            </div>

            <!-- Form Card -->
            <div class="bg-white rounded-2xl shadow-xl p-8">
                <!-- Step 1: Verify Email -->
                <form v-if="step === 1" @submit.prevent="handleVerifyEmail" class="space-y-5">
                    <div>
                        <label class="form-label">Alamat Email Terdaftar</label>
                        <input
                            v-model="email"
                            type="email"
                            class="form-input"
                            placeholder="nama@email.com"
                            required
                        />
                        <p class="text-xs text-gray-400 mt-1">Masukkan email akun Anda untuk memverifikasi permintaan reset password.</p>
                    </div>

                    <div v-if="error" class="bg-red-50 border border-red-200 rounded-lg p-3 text-sm text-red-700">
                        {{ error }}
                    </div>

                    <button
                        type="submit"
                        :disabled="loading"
                        class="btn-primary w-full py-2.5"
                    >
                        <span v-if="loading" class="flex items-center justify-center gap-2">
                            <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                            </svg>
                            Verifikasi Email...
                        </span>
                        <span v-else>Verifikasi Email</span>
                    </button>
                </form>

                <!-- Step 2: Set New Password -->
                <form v-else-if="step === 2" @submit.prevent="handleResetPassword" class="space-y-5">
                    <div class="p-3 bg-blue-50 border border-blue-200 rounded-lg text-xs text-blue-800">
                        Membuat password baru untuk <strong>{{ email }}</strong>
                    </div>

                    <div>
                        <label class="form-label">Password Baru</label>
                        <input
                            v-model="password"
                            type="password"
                            class="form-input"
                            placeholder="Minimal 8 karakter"
                            required
                        />
                    </div>

                    <div>
                        <label class="form-label">Konfirmasi Password Baru</label>
                        <input
                            v-model="passwordConfirmation"
                            type="password"
                            class="form-input"
                            placeholder="Ulangi password baru"
                            required
                        />
                    </div>

                    <div v-if="error" class="bg-red-50 border border-red-200 rounded-lg p-3 text-sm text-red-700">
                        {{ error }}
                    </div>

                    <button
                        type="submit"
                        :disabled="loading"
                        class="btn-primary w-full py-2.5"
                    >
                        <span v-if="loading">Memperbarui Password...</span>
                        <span v-else>Simpan Password Baru</span>
                    </button>
                </form>

                <!-- Step 3: Success Banner -->
                <div v-else-if="step === 3" class="text-center py-4 space-y-4">
                    <div class="w-12 h-12 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto text-xl">
                        ✓
                    </div>
                    <h3 class="text-lg font-bold text-gray-900">Password Berhasil Diperbarui!</h3>
                    <p class="text-sm text-gray-600">Anda sekarang dapat masuk menggunakan password baru Anda.</p>
                    <RouterLink to="/login" class="btn-primary inline-block w-full py-2.5 text-center">
                        Masuk Sekarang
                    </RouterLink>
                </div>

                <!-- Back to Login -->
                <div v-if="step !== 3" class="mt-6 text-center">
                    <RouterLink to="/login" class="text-sm text-gray-500 hover:text-gray-700 flex items-center justify-center gap-1">
                        ← Kembali ke Login
                    </RouterLink>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import api from '@/services/api';

const step = ref(1);
const email = ref('');
const password = ref('');
const passwordConfirmation = ref('');
const loading = ref(false);
const error = ref('');

async function handleVerifyEmail() {
    loading.value = true;
    error.value = '';
    try {
        await api.post('/auth/forgot-password', { email: email.value });
        step.value = 2;
    } catch (e) {
        error.value = e.response?.data?.message || 'Email tidak terdaftar atau terjadi kesalahan.';
    } finally {
        loading.value = false;
    }
}

async function handleResetPassword() {
    if (password.value !== passwordConfirmation.value) {
        error.value = 'Konfirmasi password tidak cocok.';
        return;
    }
    loading.value = true;
    error.value = '';
    try {
        await api.post('/auth/reset-password', {
            email: email.value,
            password: password.value,
            password_confirmation: passwordConfirmation.value,
        });
        step.value = 3;
    } catch (e) {
        error.value = e.response?.data?.message || 'Gagal memperbarui password. Pastikan minimal 8 karakter.';
    } finally {
        loading.value = false;
    }
}
</script>
