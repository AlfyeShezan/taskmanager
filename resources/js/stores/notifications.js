import { defineStore } from 'pinia';
import { ref } from 'vue';
import api from '@/services/api';

export const useNotificationStore = defineStore('notifications', () => {
    const notifications = ref([]);
    const unreadCount = ref(0);
    const loading = ref(false);

    async function fetchNotifications() {
        loading.value = true;
        try {
            const response = await api.get('/notifications');
            notifications.value = response.data.data;
            unreadCount.value = response.data.unread_count;
            return response.data;
        } finally {
            loading.value = false;
        }
    }

    async function markAsRead(id) {
        await api.post(`/notifications/${id}/read`);
        const notif = notifications.value.find(n => n.id === id);
        if (notif) {
            notif.read_at = new Date().toISOString();
            unreadCount.value = Math.max(0, unreadCount.value - 1);
        }
    }

    async function markAllAsRead() {
        await api.post('/notifications/read-all');
        notifications.value.forEach(n => { n.read_at = new Date().toISOString(); });
        unreadCount.value = 0;
    }

    async function deleteNotification(id) {
        await api.delete(`/notifications/${id}`);
        notifications.value = notifications.value.filter(n => n.id !== id);
    }

    function addNotification(notification) {
        notifications.value.unshift(notification);
        unreadCount.value++;
    }

    return {
        notifications,
        unreadCount,
        loading,
        fetchNotifications,
        markAsRead,
        markAllAsRead,
        deleteNotification,
        addNotification,
    };
});
