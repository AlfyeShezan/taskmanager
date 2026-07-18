import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import api from '@/services/api';

export const useAuthStore = defineStore('auth', () => {
    const user = ref(null);
    const token = ref(localStorage.getItem('auth_token'));
    const isInitialized = ref(false);

    const isAuthenticated = computed(() => !!user.value);

    function hasRole(role) {
        return user.value?.roles?.includes(role) ?? false;
    }

    function isAdmin() {
        return hasRole('admin');
    }

    async function initialize() {
        if (token.value) {
            try {
                const response = await api.get('/auth/me');
                user.value = response.data.user;
            } catch {
                token.value = null;
                localStorage.removeItem('auth_token');
            }
        }
        isInitialized.value = true;
    }

    async function login(credentials) {
        const response = await api.post('/auth/login', credentials);
        const { user: userData, token: userToken } = response.data;
        user.value = userData;
        token.value = userToken;
        localStorage.setItem('auth_token', userToken);
        return response.data;
    }

    async function register(data) {
        const response = await api.post('/auth/register', data);
        const { user: userData, token: userToken } = response.data;
        user.value = userData;
        token.value = userToken;
        localStorage.setItem('auth_token', userToken);
        return response.data;
    }

    async function logout() {
        try {
            await api.post('/auth/logout');
        } catch (e) {
            console.warn('Logout API error:', e);
        } finally {
            user.value = null;
            token.value = null;
            localStorage.removeItem('auth_token');
            window.location.href = '/login';
        }
    }

    async function updateProfile(data) {
        const response = await api.post('/auth/profile', data, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        user.value = response.data.user;
        return response.data;
    }

    return {
        user,
        token,
        isInitialized,
        isAuthenticated,
        hasRole,
        isAdmin,
        initialize,
        login,
        register,
        logout,
        updateProfile,
    };
});
