import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const routes = [
    // Public routes
    {
        path: '/login',
        name: 'login',
        component: () => import('@/pages/auth/LoginPage.vue'),
        meta: { guest: true },
    },
    {
        path: '/register',
        name: 'register',
        component: () => import('@/pages/auth/RegisterPage.vue'),
        meta: { guest: true },
    },
    {
        path: '/forgot-password',
        name: 'forgot-password',
        component: () => import('@/pages/auth/ForgotPasswordPage.vue'),
        meta: { guest: true },
    },

    // App routes (authenticated)
    {
        path: '/',
        component: () => import('@/layouts/AppLayout.vue'),
        meta: { requiresAuth: true },
        children: [
            {
                path: '',
                redirect: '/dashboard',
            },
            {
                path: 'dashboard',
                name: 'dashboard',
                component: () => import('@/pages/DashboardPage.vue'),
            },
            {
                path: 'projects',
                name: 'projects',
                component: () => import('@/pages/projects/ProjectListPage.vue'),
            },
            {
                path: 'projects/create',
                name: 'projects.create',
                component: () => import('@/pages/projects/ProjectCreatePage.vue'),
            },
            {
                path: 'projects/:id',
                name: 'projects.show',
                component: () => import('@/pages/projects/ProjectShowPage.vue'),
            },
            {
                path: 'projects/:id/kanban',
                name: 'projects.kanban',
                component: () => import('@/pages/projects/KanbanPage.vue'),
            },
            {
                path: 'projects/:id/settings',
                name: 'projects.settings',
                component: () => import('@/pages/projects/ProjectSettingsPage.vue'),
            },
            {
                path: 'projects/:id/analytics',
                name: 'projects.analytics',
                component: () => import('@/pages/projects/ProjectAnalyticsPage.vue'),
            },
            {
                path: 'tasks',
                name: 'tasks',
                component: () => import('@/pages/tasks/TaskListPage.vue'),
            },
            {
                path: 'tasks/:id',
                name: 'tasks.show',
                component: () => import('@/pages/tasks/TaskDetailPage.vue'),
            },
            {
                path: 'reports',
                name: 'reports',
                component: () => import('@/pages/ReportsPage.vue'),
            },
            {
                path: 'calendar',
                name: 'calendar',
                component: () => import('@/pages/CalendarPage.vue'),
            },
            {
                path: 'matrix',
                name: 'matrix',
                component: () => import('@/pages/MatrixPage.vue'),
            },
            {
                path: 'users',
                name: 'users',
                component: () => import('@/pages/UsersPage.vue'),
                meta: { role: 'admin' },
            },
            {
                path: 'profile',
                name: 'profile',
                component: () => import('@/pages/ProfilePage.vue'),
            },
            {
                path: 'notifications',
                name: 'notifications',
                component: () => import('@/pages/NotificationsPage.vue'),
            },
        ],
    },

    // 404
    {
        path: '/:pathMatch(.*)*',
        redirect: '/dashboard',
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to, from, savedPosition) {
        if (savedPosition) return savedPosition;
        return { top: 0 };
    },
});

router.beforeEach(async (to, from, next) => {
    const authStore = useAuthStore();

    if (!authStore.isInitialized) {
        await authStore.initialize();
    }

    if (to.meta.requiresAuth && !authStore.isAuthenticated) {
        next({ name: 'login', query: { redirect: to.fullPath } });
        return;
    }

    if (to.meta.guest && authStore.isAuthenticated) {
        next({ name: 'dashboard' });
        return;
    }

    if (to.meta.role && !authStore.hasRole(to.meta.role)) {
        next({ name: 'dashboard' });
        return;
    }

    next();
});

export default router;
