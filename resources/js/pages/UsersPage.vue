<template>
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Kelola Users</h2>
                <p class="text-sm text-gray-500 mt-1">Manajemen pengguna sistem</p>
            </div>
        </div>

        <!-- Search -->
        <input v-model="search" type="text" class="form-input w-64" placeholder="Cari user..." @input="debouncedFetch" />

        <!-- Table -->
        <div class="card overflow-hidden">
            <div v-if="loading" class="p-8 text-center">
                <div class="w-8 h-8 border-2 border-primary-500 border-t-transparent rounded-full animate-spin mx-auto"></div>
            </div>
            <table v-else class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="text-left px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                        <th class="text-left px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                        <th class="text-left px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="text-left px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Bergabung</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <tr v-for="user in users" :key="user.id" class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <img :src="user.avatar_url" class="w-8 h-8 rounded-full" />
                                <div>
                                    <p class="font-medium text-gray-900">{{ user.name }}</p>
                                    <p class="text-xs text-gray-400">{{ user.email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span :class="user.roles?.includes('admin') ? 'badge bg-purple-100 text-purple-700' : 'badge bg-gray-100 text-gray-700'">
                                {{ user.roles?.[0] || 'member' }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <span :class="user.is_active ? 'badge bg-green-100 text-green-700' : 'badge bg-red-100 text-red-700'">
                                {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-400">
                            {{ formatDate(user.created_at) }}
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2 justify-end">
                                <button
                                    @click="toggleActive(user)"
                                    :class="['btn-sm', user.is_active ? 'btn-ghost text-red-500' : 'btn-ghost text-green-500']"
                                >
                                    {{ user.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!users.length">
                        <td colspan="5" class="px-6 py-8 text-center text-gray-400">Tidak ada user ditemukan</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import api from '@/services/api';

const users = ref([]);
const loading = ref(true);
const search = ref('');
let debounceTimer;

onMounted(fetchUsers);

async function fetchUsers() {
    loading.value = true;
    try {
        const resp = await api.get('/users', { params: { search: search.value || undefined } });
        users.value = resp.data.data;
    } finally {
        loading.value = false;
    }
}

function debouncedFetch() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(fetchUsers, 400);
}

async function toggleActive(user) {
    await api.put(`/users/${user.id}`, { is_active: !user.is_active });
    user.is_active = !user.is_active;
}

function formatDate(date) {
    return new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}
</script>
