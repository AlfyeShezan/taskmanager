<template>
    <div class="min-h-screen flex bg-gray-50">
        <!-- Backdrop overlay for mobile drawer -->
        <div 
            v-if="sidebarOpen && isMobile" 
            class="fixed inset-0 bg-black/40 z-40 transition-opacity md:hidden"
            @click="sidebarOpen = false"
        ></div>

        <!-- Sidebar -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-50 flex flex-col bg-white border-r border-gray-200 transition-all duration-300 md:translate-x-0',
                isMobile 
                    ? (sidebarOpen ? 'translate-x-0 w-64 shadow-2xl' : '-translate-x-full w-64')
                    : (sidebarOpen ? 'w-64' : 'w-16')
            ]"
        >
            <!-- Logo -->
            <div class="flex items-center gap-3 px-4 py-5 border-b border-gray-100 shrink-0">
                <div class="w-8 h-8 bg-primary-600 rounded-lg flex items-center justify-center shrink-0">
                    <ClipboardDocumentCheckIcon class="w-5 h-5 text-white" />
                </div>
                <span v-if="sidebarOpen || isMobile" class="font-bold text-gray-900 text-lg transition-opacity">TaskFlow</span>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto scrollbar-thin">
                <template v-for="item in navItems" :key="item.name">
                    <RouterLink
                        :to="item.to"
                        :class="['sidebar-link', $route.name === item.name || $route.path.startsWith(item.path) ? 'active' : '']"
                        :title="!sidebarOpen && !isMobile ? item.label : ''"
                    >
                        <component :is="item.icon" class="w-5 h-5 shrink-0" />
                        <span v-if="sidebarOpen || isMobile" class="truncate flex-1">{{ item.label }}</span>

                        <!-- Badge for Notifications -->
                        <span 
                            v-if="item.badge && notifStore.unreadCount > 0 && (sidebarOpen || isMobile)"
                            class="bg-red-500 text-white text-[10px] font-bold px-1.5 py-0.2 rounded-full"
                        >
                            {{ notifStore.unreadCount }}
                        </span>
                    </RouterLink>

                    <!-- Active Projects Submenu under Projects -->
                    <div 
                        v-if="item.name === 'projects' && (sidebarOpen || isMobile) && projectStore.projects.length" 
                        class="pl-3 py-1 space-y-0.5 border-l-2 border-gray-100 ml-5 my-1"
                    >
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider px-2 mb-1">{{ i18nStore.t('active_projects') }}</p>
                        <RouterLink
                            v-for="project in projectStore.projects.slice(0, 5)"
                            :key="project.id"
                            :to="`/projects/${project.id}/kanban`"
                            :class="['sidebar-link text-xs py-1.5 px-2.5', $route.params.id == project.id ? 'active' : '']"
                        >
                            <span class="w-2 h-2 rounded-full shrink-0" :style="{ backgroundColor: project.color || '#3b82f6' }"></span>
                            <span class="truncate">{{ project.name }}</span>
                        </RouterLink>
                    </div>
                </template>

                <!-- Admin section -->
                <div v-if="authStore.isAdmin() && (sidebarOpen || isMobile)" class="pt-4 pb-1">
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3">Admin</p>
                </div>
                <RouterLink
                    v-if="authStore.isAdmin()"
                    to="/users"
                    :class="['sidebar-link', $route.name === 'users' ? 'active' : '']"
                    :title="!sidebarOpen && !isMobile ? i18nStore.t('manage_users') : ''"
                >
                    <UsersIcon class="w-5 h-5 shrink-0" />
                    <span v-if="sidebarOpen || isMobile">{{ i18nStore.t('manage_users') }}</span>
                </RouterLink>
            </nav>

            <!-- Logout button in sidebar footer -->
            <div class="p-2 border-t border-gray-100 dark:border-gray-800 shrink-0">
                <button
                    @click="handleLogout"
                    class="sidebar-link w-full text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30"
                    :title="!sidebarOpen && !isMobile ? i18nStore.t('logout') : ''"
                >
                    <ArrowRightOnRectangleIcon class="w-5 h-5 shrink-0 text-red-500" />
                    <span v-if="sidebarOpen || isMobile">{{ i18nStore.t('logout') }}</span>
                </button>
            </div>

            <!-- Toggle button (desktop only) -->
            <button
                v-if="!isMobile"
                @click="sidebarOpen = !sidebarOpen"
                class="flex items-center justify-center p-3 border-t border-gray-100 dark:border-gray-800 text-gray-400 hover:text-gray-600 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors shrink-0"
            >
                <ChevronLeftIcon v-if="sidebarOpen" class="w-5 h-5" />
                <ChevronRightIcon v-else class="w-5 h-5" />
            </button>
        </aside>

        <!-- Main content -->
        <div :class="['flex flex-col flex-1 min-w-0 transition-all duration-300', isMobile ? 'ml-0' : (sidebarOpen ? 'ml-64' : 'ml-16')]">
            <!-- Top navbar -->
            <header class="sticky top-0 z-40 flex items-center justify-between h-16 px-4 md:px-6 bg-white border-b border-gray-200 shrink-0">
                <div class="flex items-center gap-3">
                    <!-- Hamburger icon on mobile -->
                    <button 
                        @click="sidebarOpen = !sidebarOpen" 
                        class="p-1.5 rounded-lg text-gray-500 hover:bg-gray-100 md:hidden focus:outline-none focus:ring-2 focus:ring-primary-500"
                    >
                        <Bars3Icon class="w-6 h-6" />
                    </button>
                    <h1 class="text-base md:text-lg font-semibold text-gray-900 truncate">{{ pageTitle }}</h1>
                </div>

                <div class="flex items-center gap-3">
                    <!-- Spotlight Search Button -->
                    <button
                        @click="spotlightRef?.open()"
                        class="hidden sm:flex items-center gap-2 px-3 py-1.5 bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white rounded-lg text-xs border border-gray-200 dark:border-gray-700 transition-colors"
                    >
                        <MagnifyingGlassIcon class="w-4 h-4" />
                        <span>{{ i18nStore.t('search_placeholder') }}</span>
                    </button>

                    <!-- Dark Mode Toggle -->
                    <button
                        @click="themeStore.toggleTheme()"
                        class="p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:text-white dark:hover:bg-gray-800 rounded-lg transition-colors"
                        :title="themeStore.isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
                    >
                        <SunIcon v-if="themeStore.isDark" class="w-5 h-5 text-amber-400" />
                        <MoonIcon v-else class="w-5 h-5 text-gray-600" />
                    </button>

                    <!-- Language Switcher -->
                    <div class="flex items-center gap-1 bg-gray-100 dark:bg-gray-800 p-1 rounded-lg text-xs font-bold border border-gray-200 dark:border-gray-700">
                        <button 
                            @click="i18nStore.setLocale('id')" 
                            :class="['px-2 py-1 rounded transition-all', i18nStore.locale === 'id' ? 'bg-white dark:bg-gray-700 text-primary-600 dark:text-primary-400 shadow-xs' : 'text-gray-500 dark:text-gray-400']"
                        >
                            ID
                        </button>
                        <button 
                            @click="i18nStore.setLocale('en')" 
                            :class="['px-2 py-1 rounded transition-all', i18nStore.locale === 'en' ? 'bg-white dark:bg-gray-700 text-primary-600 dark:text-primary-400 shadow-xs' : 'text-gray-500 dark:text-gray-400']"
                        >
                            EN
                        </button>
                    </div>

                    <!-- Notifications -->
                    <button
                        @click="$router.push('/notifications')"
                        class="relative p-2 text-gray-400 hover:text-gray-600 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-800 rounded-lg transition-colors"
                    >
                        <BellIcon class="w-5 h-5" />
                        <span
                            v-if="notifStore.unreadCount > 0"
                            class="absolute -top-0.5 -right-0.5 w-4 h-4 bg-red-500 text-white text-xs rounded-full flex items-center justify-center font-medium"
                        >
                            {{ notifStore.unreadCount > 9 ? '9+' : notifStore.unreadCount }}
                        </span>
                    </button>

                    <!-- User menu -->
                    <div class="relative" v-click-outside="() => userMenuOpen = false">
                        <button
                            @click="userMenuOpen = !userMenuOpen"
                            class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-gray-100 transition-colors"
                        >
                            <img
                                :src="authStore.user?.avatar_url"
                                :alt="authStore.user?.name"
                                class="w-8 h-8 rounded-full object-cover"
                            />
                            <span class="text-sm font-medium text-gray-700 max-w-32 truncate">
                                {{ authStore.user?.name }}
                            </span>
                            <ChevronDownIcon class="w-4 h-4 text-gray-400" />
                        </button>

                        <!-- Dropdown -->
                        <div
                            v-if="userMenuOpen"
                            class="absolute right-0 mt-1 w-48 bg-white rounded-xl shadow-lg border border-gray-200 py-1 z-50 animate-fade-in"
                        >
                            <RouterLink
                                to="/profile"
                                @click="userMenuOpen = false"
                                class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50"
                            >
                                <UserCircleIcon class="w-4 h-4" />
                                {{ i18nStore.t('profile') }}
                            </RouterLink>
                            <hr class="my-1" />
                            <button
                                @click="handleLogout"
                                class="flex items-center gap-2 w-full px-4 py-2 text-sm text-red-600 hover:bg-red-50"
                            >
                                <ArrowRightOnRectangleIcon class="w-4 h-4" />
                                {{ i18nStore.t('logout') }}
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page content -->
            <main class="flex-1 p-6 overflow-auto">
                <RouterView />
            </main>
        </div>

        <!-- Spotlight Command Palette -->
        <SpotlightModal ref="spotlightRef" />
    </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router';
import {
    HomeIcon, FolderIcon, ClipboardDocumentCheckIcon, ChartBarIcon,
    BellIcon, UserCircleIcon, ArrowRightOnRectangleIcon,
    ChevronLeftIcon, ChevronRightIcon, ChevronDownIcon, UsersIcon,
    Bars3Icon, CalendarDaysIcon, SunIcon, MoonIcon, Squares2X2Icon,
    MagnifyingGlassIcon
} from '@heroicons/vue/24/outline';
import { useAuthStore } from '@/stores/auth';
import { useNotificationStore } from '@/stores/notifications';
import { useProjectStore } from '@/stores/projects';
import { useThemeStore } from '@/stores/theme';
import { useI18nStore } from '@/stores/i18n';

import SpotlightModal from '@/components/SpotlightModal.vue';

const spotlightRef = ref(null);

const authStore = useAuthStore();
const notifStore = useNotificationStore();
const projectStore = useProjectStore();
const themeStore = useThemeStore();
const i18nStore = useI18nStore();

const route = useRoute();
const router = useRouter();

const sidebarOpen = ref(true);
const userMenuOpen = ref(false);
const isMobile = ref(false);

function handleResize() {
    isMobile.value = window.innerWidth < 768;
    if (isMobile.value) {
        sidebarOpen.value = false;
    } else {
        sidebarOpen.value = true;
    }
}

onMounted(() => {
    themeStore.initTheme();
    handleResize();
    window.addEventListener('resize', handleResize);
    projectStore.fetchProjects();
});

onUnmounted(() => {
    window.removeEventListener('resize', handleResize);
});

// Close sidebar on link click on mobile
router.afterEach(() => {
    if (isMobile.value) {
        sidebarOpen.value = false;
    }
});

const navItems = computed(() => [
    { name: 'dashboard',     label: i18nStore.t('dashboard'),   to: '/dashboard',     path: '/dashboard',     icon: HomeIcon },
    { name: 'projects',      label: i18nStore.t('projects'),    to: '/projects',      path: '/projects',      icon: FolderIcon },
    { name: 'tasks',         label: i18nStore.t('my_tasks'),    to: '/tasks',         path: '/tasks',         icon: ClipboardDocumentCheckIcon },
    { name: 'calendar',      label: i18nStore.t('calendar'),    to: '/calendar',      path: '/calendar',      icon: CalendarDaysIcon },
    { name: 'matrix',        label: i18nStore.t('matrix'),      to: '/matrix',        path: '/matrix',        icon: Squares2X2Icon },
    { name: 'reports',       label: i18nStore.t('reports'),     to: '/reports',       path: '/reports',       icon: ChartBarIcon },
    { name: 'notifications', label: i18nStore.t('notifications'), to: '/notifications', path: '/notifications', icon: BellIcon, badge: true },
    { name: 'profile',       label: i18nStore.t('profile'),     to: '/profile',       path: '/profile',       icon: UserCircleIcon },
]);

const pageTitleMap = computed(() => ({
    dashboard:          i18nStore.t('dashboard'),
    projects:           i18nStore.t('projects'),
    'projects.show':    'Detail Project',
    'projects.kanban':  'Kanban Board',
    'projects.create':  i18nStore.t('create_project'),
    'projects.settings':'Pengaturan Project',
    tasks:              i18nStore.t('my_tasks'),
    'tasks.show':       'Detail Task',
    calendar:           i18nStore.t('calendar'),
    matrix:             i18nStore.t('matrix'),
    reports:            i18nStore.t('reports'),
    users:              i18nStore.t('manage_users'),
    profile:            i18nStore.t('profile'),
    notifications:      i18nStore.t('notifications'),
}));

const pageTitle = computed(() => pageTitleMap.value[route.name] || 'TaskFlow');

async function handleLogout() {
    userMenuOpen.value = false;
    await authStore.logout();
}

// Load notifications count
notifStore.fetchNotifications();

// Click outside directive
const vClickOutside = {
    mounted(el, binding) {
        el._clickOutside = (event) => {
            if (!el.contains(event.target)) {
                binding.value(event);
            }
        };
        document.addEventListener('click', el._clickOutside);
    },
    unmounted(el) {
        document.removeEventListener('click', el._clickOutside);
    },
};
</script>
