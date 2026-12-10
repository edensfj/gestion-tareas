import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router';
import AppLayout from '@/components/layout/AppLayout.vue';
import { useAuthStore } from '@/stores/auth';

declare module 'vue-router' {
    interface RouteMeta {
        title?: string;
        guest?: boolean;
        admin?: boolean;
        fullHeight?: boolean;
    }
}

const routes: RouteRecordRaw[] = [
    {
        path: '/login',
        name: 'login',
        component: () => import('@/views/LoginView.vue'),
        meta: { title: 'Iniciar sesión', guest: true },
    },
    {
        path: '/',
        component: AppLayout,
        children: [
            { path: '', redirect: { name: 'dashboard' } },
            {
                path: 'dashboard',
                name: 'dashboard',
                component: () => import('@/views/DashboardView.vue'),
                meta: { title: 'Dashboard' },
            },
            {
                path: 'proyectos',
                name: 'projects',
                component: () => import('@/views/ProjectsView.vue'),
                meta: { title: 'Proyectos' },
            },
            {
                path: 'proyectos/:id(\\d+)',
                name: 'project-detail',
                component: () => import('@/views/ProjectDetailView.vue'),
                props: (route) => ({ id: Number(route.params.id) }),
                meta: { title: 'Tablero', fullHeight: true },
            },
            {
                path: 'tareas',
                name: 'tasks',
                component: () => import('@/views/TasksView.vue'),
                meta: { title: 'Tareas' },
            },
            {
                path: 'usuarios',
                name: 'users',
                component: () => import('@/views/UsersView.vue'),
                meta: { title: 'Usuarios', admin: true },
            },
        ],
    },
    {
        path: '/:pathMatch(.*)*',
        name: 'not-found',
        component: () => import('@/views/NotFoundView.vue'),
        meta: { title: 'Página no encontrada', guest: true },
    },
];

export const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior: () => ({ top: 0 }),
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();
    await auth.restore();

    if (to.name === 'not-found') {
        return true;
    }

    if (to.meta.guest && auth.isAuthenticated) {
        return { name: 'dashboard' };
    }

    if (!to.meta.guest && !auth.isAuthenticated) {
        return { name: 'login', query: to.fullPath !== '/' ? { redirect: to.fullPath } : {} };
    }

    return true;
});

router.afterEach((to) => {
    document.title = to.meta.title ? `${to.meta.title} · Gestión de Tareas` : 'Gestión de Tareas';
});

router.onError((error: unknown, to) => {
    const message = error instanceof Error ? error.message : '';

    if (/dynamically imported module|Importing a module script failed/i.test(message)) {
        window.location.assign(to.fullPath);
    }
});
