<template>
    <div class="max-w-2xl mx-auto space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Notifikasi</h2>
                <p class="text-sm text-gray-500 mt-1">{{ notifStore.unreadCount }} belum dibaca</p>
            </div>
            <button
                v-if="notifStore.unreadCount > 0"
                @click="notifStore.markAllAsRead()"
                class="btn-secondary btn-sm"
            >
                Tandai Semua Dibaca
            </button>
        </div>

        <div v-if="notifStore.loading" class="space-y-2">
            <div v-for="i in 5" :key="i" class="card p-4 animate-pulse h-16"></div>
        </div>

        <div v-else-if="notifStore.notifications.length" class="space-y-2">
            <div
                v-for="notif in notifStore.notifications"
                :key="notif.id"
                :class="['card p-4 flex items-start gap-3 cursor-pointer hover:shadow-md transition-all', !notif.read_at ? 'border-primary-200 bg-primary-50' : '']"
                @click="handleNotifClick(notif)"
            >
                <div :class="['w-2.5 h-2.5 rounded-full mt-1.5 shrink-0', !notif.read_at ? 'bg-primary-500' : 'bg-gray-200']"></div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm text-gray-900">{{ notif.data.message }}</p>
                    <p class="text-xs text-gray-400 mt-1">{{ formatRelative(notif.created_at) }}</p>
                </div>
                <button
                    @click.stop="notifStore.deleteNotification(notif.id)"
                    class="text-gray-300 hover:text-gray-500 shrink-0"
                >
                    <XMarkIcon class="w-4 h-4" />
                </button>
            </div>
        </div>

        <div v-else class="text-center py-16">
            <BellIcon class="w-16 h-16 mx-auto text-gray-200 mb-4" />
            <h3 class="text-gray-500 font-medium">Tidak ada notifikasi</h3>
        </div>
    </div>
</template>

<script setup>
import { onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { BellIcon, XMarkIcon } from '@heroicons/vue/24/outline';
import { useNotificationStore } from '@/stores/notifications';

const notifStore = useNotificationStore();
const router = useRouter();

onMounted(() => notifStore.fetchNotifications());

async function handleNotifClick(notif) {
    if (!notif.read_at) {
        await notifStore.markAsRead(notif.id);
    }
    if (notif.data.task_id) {
        router.push(`/tasks/${notif.data.task_id}`);
    }
}

function formatRelative(date) {
    const diff = Math.floor((new Date() - new Date(date)) / 1000);
    if (diff < 60) return 'Baru saja';
    if (diff < 3600) return `${Math.floor(diff / 60)} menit lalu`;
    if (diff < 86400) return `${Math.floor(diff / 3600)} jam lalu`;
    return new Date(date).toLocaleDateString('id-ID');
}
</script>
