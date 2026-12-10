<script setup lang="ts">
import { computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import IconCollapse from '~icons/material-symbols/chevron-left-rounded';
import IconExpand from '~icons/material-symbols/chevron-right-rounded';
import IconTasks from '~icons/material-symbols/checklist-rounded';
import IconProjects from '~icons/material-symbols/folder-outline-rounded';
import IconUsers from '~icons/material-symbols/group-outline-rounded';
import IconDashboard from '~icons/material-symbols/space-dashboard-outline-rounded';
import ProjectAvatar from '@/components/projects/ProjectAvatar.vue';
import { useAuthStore } from '@/stores/auth';
import { useLookupStore } from '@/stores/lookups';

const props = defineProps<{ mini: boolean; mobile?: boolean }>();
const emit = defineEmits<{ toggle: [] }>();

const lookups = useLookupStore();
const auth = useAuthStore();
const route = useRoute();

const sections = computed(() => [
    {
        title: 'General',
        items: [{ name: 'dashboard', label: 'Dashboard', icon: IconDashboard }],
    },
    {
        title: 'Gestión',
        items: [
            { name: 'projects', label: 'Proyectos', icon: IconProjects },
            { name: 'tasks', label: 'Tareas', icon: IconTasks },
        ],
    },
    ...(auth.isAdmin
        ? [{ title: 'Administración', items: [{ name: 'users', label: 'Usuarios', icon: IconUsers }] }]
        : []),
]);

const recentProjects = computed(() => lookups.projects.filter((project) => project.status === 'activo').slice(0, 6));
const collapsed = computed(() => props.mini && !props.mobile);

function isActive(name: string): boolean {
    if (name === 'projects') {
        return route.name === 'projects' || route.name === 'project-detail';
    }

    return route.name === name;
}
</script>

<template>
    <div class="relative flex h-full flex-col">
        <div :class="['flex h-[72px] shrink-0 items-center', collapsed ? 'justify-center' : 'px-6']">
            <RouterLink :to="{ name: 'dashboard' }" class="flex items-center gap-2.5" aria-label="Ir al inicio">
                <span class="flex size-9 items-center justify-center rounded-xl bg-primary text-white shadow-z8">
                    <IconTasks class="size-5" />
                </span>
                <span v-if="!collapsed" class="font-heading text-lg font-extrabold tracking-tight">
                    Gestión de Tareas
                </span>
            </RouterLink>
        </div>

        <button
            v-if="!mobile"
            type="button"
            class="absolute top-6 -right-3.5 z-10 hidden size-7 items-center justify-center rounded-full border border-dashed border-line-strong bg-canvas text-ink-soft backdrop-blur hover:text-ink lg:flex"
            :aria-label="mini ? 'Expandir menú' : 'Contraer menú'"
            @click="emit('toggle')"
        >
            <component :is="mini ? IconExpand : IconCollapse" class="size-3.5" />
        </button>

        <nav
            class="flex-1 overflow-y-auto pb-6"
            :class="collapsed ? 'px-1.5' : 'px-4'"
            aria-label="Navegación principal"
        >
            <div v-for="section in sections" :key="section.title" class="mb-2">
                <p
                    v-if="!collapsed"
                    class="px-3 pt-4 pb-2 text-[11px] font-bold tracking-wider text-ink-mute uppercase"
                >
                    {{ section.title }}
                </p>
                <ul :class="collapsed ? 'space-y-1 pt-2' : 'space-y-1'">
                    <li v-for="item in section.items" :key="item.name">
                        <RouterLink
                            :to="{ name: item.name }"
                            :aria-current="isActive(item.name) ? 'page' : undefined"
                            :title="collapsed ? item.label : undefined"
                            :class="[
                                'flex rounded-lg transition-colors',
                                collapsed
                                    ? 'flex-col items-center gap-1 px-1 py-2.5 text-[10px] font-semibold'
                                    : 'h-11 items-center gap-3 px-3 text-sm font-medium',
                                isActive(item.name)
                                    ? 'bg-primary/8 font-semibold text-primary-dark hover:bg-primary/16 dark:text-primary-light'
                                    : 'text-ink-soft hover:bg-hover hover:text-ink',
                            ]"
                        >
                            <component :is="item.icon" :class="collapsed ? 'size-6' : 'size-6'" />
                            <span :class="collapsed ? 'leading-tight' : ''">{{ item.label }}</span>
                        </RouterLink>
                    </li>
                </ul>
            </div>

            <div v-if="!collapsed && recentProjects.length" class="mt-2">
                <p class="px-3 pt-4 pb-2 text-[11px] font-bold tracking-wider text-ink-mute uppercase">Tableros</p>
                <ul class="space-y-0.5">
                    <li v-for="project in recentProjects" :key="project.id">
                        <RouterLink
                            :to="{ name: 'project-detail', params: { id: project.id } }"
                            :class="[
                                'flex h-9 items-center gap-3 rounded-lg px-3 text-sm transition-colors',
                                route.name === 'project-detail' && Number(route.params.id) === project.id
                                    ? 'bg-hover font-semibold text-ink'
                                    : 'text-ink-soft hover:bg-hover hover:text-ink',
                            ]"
                        >
                            <ProjectAvatar :id="project.id" :name="project.name" size="xs" />
                            <span class="truncate">{{ project.name }}</span>
                        </RouterLink>
                    </li>
                </ul>
            </div>
        </nav>
    </div>
</template>
