import { defineStore } from 'pinia';
import { ref } from 'vue';

const translations = {
    id: {
        dashboard: 'Dashboard',
        projects: 'Proyek',
        my_tasks: 'Tugas Saya',
        calendar: 'Kalender & Jadwal',
        matrix: 'Matrix Prioritas',
        reports: 'Laporan & Analisis',
        notifications: 'Notifikasi',
        profile: 'Profil Saya',
        manage_users: 'Kelola Pengguna',
        logout: 'Keluar (Logout)',
        active_projects: 'Proyek Aktif',
        search_placeholder: 'Cari tugas atau proyek (Ctrl + K)...',
        create_project: 'Buat Proyek Baru',
        create_task: 'Buat Tugas Baru',
        quick_timer: 'Time Tracker & Pomodoro',
        print_pdf: 'Cetak Laporan PDF',
        dark_mode: 'Mode Gelap',
        light_mode: 'Mode Terang',
        urgent: 'Mendesak (Urgent)',
        high: 'Tinggi (High)',
        medium: 'Sedang (Medium)',
        low: 'Rendah (Low)',
        do_first: 'Kerjakan Segera',
        schedule: 'Jadwalkan',
        delegate: 'Delegasikan',
        eliminate: 'Eliminasi',
    },
    en: {
        dashboard: 'Dashboard',
        projects: 'Projects',
        my_tasks: 'My Tasks',
        calendar: 'Calendar & Schedule',
        matrix: 'Eisenhower Matrix',
        reports: 'Reports & Analytics',
        notifications: 'Notifications',
        profile: 'My Profile',
        manage_users: 'Manage Users',
        logout: 'Sign Out',
        active_projects: 'Active Projects',
        search_placeholder: 'Search tasks or projects (Ctrl + K)...',
        create_project: 'Create New Project',
        create_task: 'Create New Task',
        quick_timer: 'Time Tracker & Pomodoro',
        print_pdf: 'Export PDF Report',
        dark_mode: 'Dark Mode',
        light_mode: 'Light Mode',
        urgent: 'Urgent',
        high: 'High',
        medium: 'Medium',
        low: 'Low',
        do_first: 'Do First',
        schedule: 'Schedule',
        delegate: 'Delegate',
        eliminate: 'Eliminate',
    }
};

export const useI18nStore = defineStore('i18n', () => {
    const locale = ref(localStorage.getItem('locale') || 'id');

    function setLocale(newLocale) {
        if (translations[newLocale]) {
            locale.value = newLocale;
            localStorage.setItem('locale', newLocale);
        }
    }

    function t(key) {
        // Accessing locale.value ensures reactivity in computed properties
        const currentLang = locale.value;
        return translations[currentLang]?.[key] || translations['id']?.[key] || key;
    }

    return {
        locale,
        setLocale,
        t,
    };
});
