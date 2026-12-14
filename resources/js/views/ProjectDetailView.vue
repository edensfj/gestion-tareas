<script setup lang="ts">
import { refDebounced, useLocalStorage } from '@vueuse/core';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import IconAdd from '~icons/material-symbols/add-rounded';
import IconBoard from '~icons/material-symbols/view-kanban-outline-rounded';
import IconList from '~icons/material-symbols/view-list-outline-rounded';
import IconSearch from '~icons/material-symbols/search-rounded';
import PageHeader from '@/components/layout/PageHeader.vue';
import DueDate from '@/components/tasks/DueDate.vue';
import KanbanBoard from '@/components/tasks/KanbanBoard.vue';
import PriorityIcon from '@/components/tasks/PriorityIcon.vue';
import StatusLabel from '@/components/tasks/StatusLabel.vue';
import TaskDrawer from '@/components/tasks/TaskDrawer.vue';
import AlertMessage from '@/components/ui/AlertMessage.vue';
import AvatarGroup from '@/components/ui/AvatarGroup.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseInput from '@/components/ui/BaseInput.vue';
import BaseSelect from '@/components/ui/BaseSelect.vue';
import BaseSpinner from '@/components/ui/BaseSpinner.vue';
import DataTable from '@/components/ui/DataTable.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import { projectsApi, tasksApi } from '@/services/api';
import { subscribeToProject, taskEvents, type TaskBoardEvent } from '@/services/echo';
import { errorMessage } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useLookupStore } from '@/stores/lookups';
import { useNotificationStore } from '@/stores/notifications';
import type { DueFilter, Project, TableColumn, Task, TaskPriority, TaskStatus, User } from '@/types';
import { daysUntil } from '@/utils/dates';
import {
    dueOptions,
    priorityOptions,
    projectStatusLabels,
    projectStatusTone,
    statusLabels,
    taskKey,
} from '@/utils/labels';

const props = defineProps<{ id: number }>();

const auth = useAuthStore();
const lookups = useLookupStore();
const notify = useNotificationStore();
const route = useRoute();
const router = useRouter();

const project = ref<Project | null>(null);
const tasks = ref<Task[]>([]);
const loading = ref(true);
const error = ref<string | null>(null);
const busyIds = ref<number[]>([]);
const creating = ref(false);
const view = useLocalStorage<'kanban' | 'list'>('gt_project_view', 'kanban');
const filters = reactive<{ search: string; priority: TaskPriority | ''; due: DueFilter | ''; assignee: number | '' }>({
    due: '',
    search: '',
    priority: '',
    assignee: '',
});
const debouncedSearch = refDebounced(
    computed(() => filters.search),
    250,
);

const drawerOpen = ref(false);
const selectedTaskId = ref<number | null>(null);
let unsubscribe: () => void = () => undefined;

const columns: TableColumn<Task>[] = [
    { key: 'title', label: 'Tarea' },
    { key: 'status', label: 'Estado' },
    { key: 'assignee', label: 'Responsable' },
    { key: 'due_date', label: 'Vence', align: 'right' },
];

const members = computed<User[]>(() => {
    const map = new Map<number, User>();

    for (const user of project.value?.members ?? []) {
        map.set(user.id, user);
    }

    for (const task of tasks.value) {
        if (task.assignee) {
            map.set(task.assignee.id, task.assignee);
        }
    }

    return [...map.values()];
});

const canCreate = computed(() => auth.isAdmin && project.value?.status === 'activo');

const visibleTasks = computed(() => {
    const term = debouncedSearch.value.trim().toLowerCase();

    return tasks.value.filter(
        (task) =>
            (!term ||
                task.title.toLowerCase().includes(term) ||
                taskKey(project.value?.name, task.id).toLowerCase() === term) &&
            (!filters.priority || task.priority === filters.priority) &&
            (!filters.due || matchesDue(task, filters.due)) &&
            (!filters.assignee || task.assigned_to === filters.assignee),
    );
});

const hasFilters = computed(() => Boolean(filters.search || filters.priority || filters.due || filters.assignee));

function matchesDue(task: Task, due: DueFilter): boolean {
    if (!task.due_date || task.status === 'completada') {
        return false;
    }

    const days = daysUntil(task.due_date);

    return due === 'today' ? days === 0 : days < 0;
}

const progress = computed(() => {
    const total = tasks.value.length;
    return total ? Math.round((tasks.value.filter((task) => task.status === 'completada').length / total) * 100) : 0;
});

async function load(): Promise<void> {
    loading.value = true;
    error.value = null;

    try {
        const [projectData, taskPage] = await Promise.all([
            projectsApi.get(props.id),
            tasksApi.list({ project_id: props.id, per_page: 100, sort: '-priority' }),
        ]);
        project.value = projectData;
        tasks.value = taskPage.data;
    } catch (caught) {
        error.value = errorMessage(caught);
    } finally {
        loading.value = false;
    }
}

function upsert(task: Task): void {
    if (task.project_id !== props.id || (!auth.isAdmin && task.assigned_to !== auth.user?.id)) {
        tasks.value = tasks.value.filter((item) => item.id !== task.id);
        return;
    }

    const index = tasks.value.findIndex((item) => item.id === task.id);

    if (index === -1) {
        if (auth.isAdmin || task.assigned_to === auth.user?.id) {
            tasks.value = [task, ...tasks.value];
        }
    } else {
        tasks.value.splice(index, 1, { ...tasks.value[index], ...task });
    }
}

function removeTask(taskId: number): void {
    tasks.value = tasks.value.filter((task) => task.id !== taskId);
}

function onRealtime(event: TaskBoardEvent): void {
    if (event.action === 'deleted') {
        removeTask(event.task.id);
        return;
    }

    const previous = tasks.value.find((task) => task.id === event.task.id);
    upsert(event.task);

    if (previous && previous.status !== event.task.status && !busyIds.value.includes(event.task.id)) {
        notify.info(`"${event.task.title}" pasó a ${statusLabels[event.task.status]}.`);
    }
}

async function move(task: Task, status: TaskStatus): Promise<void> {
    const snapshot = { ...task };
    busyIds.value.push(task.id);
    upsert({ ...task, status });

    try {
        upsert(await tasksApi.changeStatus(task.id, status));
    } catch (caught) {
        upsert(snapshot);
        notify.error(errorMessage(caught));
    } finally {
        busyIds.value = busyIds.value.filter((id) => id !== task.id);
    }
}

async function quickCreate(title: string): Promise<void> {
    creating.value = true;

    try {
        upsert(
            await tasksApi.create({
                title,
                description: null,
                priority: 'media',
                project_id: props.id,
                assigned_to: null,
                due_date: null,
            }),
        );
    } catch (caught) {
        notify.error(errorMessage(caught));
    } finally {
        creating.value = false;
    }
}

function openTask(task: Task | null): void {
    selectedTaskId.value = task?.id ?? null;
    drawerOpen.value = true;
    void router.replace({ query: { ...route.query, tarea: task?.id } });
}

function closeDrawer(): void {
    drawerOpen.value = false;
    void router.replace({ query: { ...route.query, tarea: undefined } });
}

function resetFilters(): void {
    Object.assign(filters, { search: '', priority: '', due: '', assignee: '' });
}

watch(
    () => route.query.tarea,
    (value) => {
        const taskId = Number(value);

        if (value && Number.isInteger(taskId)) {
            selectedTaskId.value = taskId;
            drawerOpen.value = true;
        }
    },
    { immediate: true },
);

watch(
    () => props.id,
    () => {
        unsubscribe();
        resetFilters();
        void load();
        unsubscribe = subscribeToProject(props.id, onRealtime);
    },
);

onMounted(() => {
    void load();
    unsubscribe = subscribeToProject(props.id, onRealtime);
});

taskEvents.on(onRealtime);

onBeforeUnmount(() => unsubscribe());
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col">
        <div v-if="loading && !project" class="flex flex-1 items-center justify-center">
            <BaseSpinner class="size-8 text-primary" />
        </div>

        <AlertMessage v-else-if="error" retry @retry="load">{{ error }}</AlertMessage>

        <template v-else-if="project">
            <PageHeader
                compact
                :title="project.name"
                :crumbs="[{ label: 'Proyectos', to: { name: 'projects' } }, { label: `${progress}% completado` }]"
            >
                <template #badge>
                    <UiLabel :tone="projectStatusTone[project.status]">
                        {{ projectStatusLabels[project.status] }}
                    </UiLabel>
                </template>
                <template #actions>
                    <div class="flex rounded-lg bg-grey-500/8 p-1" role="group" aria-label="Tipo de vista">
                        <button
                            v-for="option in [
                                { key: 'kanban', label: 'Tablero', icon: IconBoard },
                                { key: 'list', label: 'Lista', icon: IconList },
                            ] as const"
                            :key="option.key"
                            type="button"
                            :aria-pressed="view === option.key"
                            :class="[
                                'flex h-8 items-center gap-1.5 rounded-md px-2.5 text-[13px] font-bold transition',
                                view === option.key ? 'bg-surface text-ink shadow-z8' : 'text-ink-soft hover:text-ink',
                            ]"
                            @click="view = option.key"
                        >
                            <component :is="option.icon" class="size-[18px]" />
                            <span class="hidden sm:inline">{{ option.label }}</span>
                        </button>
                    </div>
                    <BaseButton v-if="canCreate" @click="openTask(null)">
                        <IconAdd class="size-5" />
                        <span class="hidden sm:inline">Nueva tarea</span>
                    </BaseButton>
                </template>
            </PageHeader>

            <div class="mb-4 flex shrink-0 flex-wrap items-center gap-3">
                <BaseInput
                    v-model="filters.search"
                    type="search"
                    size="sm"
                    placeholder="Buscar en el tablero…"
                    aria-label="Buscar en el tablero"
                    class="min-w-40 flex-1 sm:w-64 sm:flex-none"
                >
                    <template #start><IconSearch class="size-[18px]" /></template>
                </BaseInput>
                <BaseSelect
                    v-model="filters.priority"
                    size="sm"
                    :options="priorityOptions"
                    placeholder="Prioridad"
                    aria-label="Filtrar por prioridad"
                    class="w-32 sm:w-40"
                />
                <BaseSelect
                    v-model="filters.due"
                    size="sm"
                    :options="dueOptions"
                    placeholder="Vencimiento"
                    aria-label="Filtrar por vencimiento"
                    class="w-32 sm:w-40"
                />
                <AvatarGroup
                    v-if="members.length"
                    :users="members"
                    :max="6"
                    size="sm"
                    selectable
                    :selected="filters.assignee"
                    @select="filters.assignee = $event"
                />
                <BaseButton v-if="hasFilters" size="sm" variant="text" @click="resetFilters">
                    Limpiar filtros
                </BaseButton>
                <span class="ml-auto hidden text-xs text-ink-mute xl:inline">
                    {{ visibleTasks.length }} de {{ tasks.length }} tareas
                </span>
            </div>

            <KanbanBoard
                v-if="view === 'kanban'"
                :tasks="visibleTasks"
                :project-name="project.name"
                :busy-ids="busyIds"
                :can-create="canCreate"
                :creating="creating"
                @open="openTask"
                @move="move"
                @create="quickCreate"
            />

            <div v-else class="min-h-0 flex-1 overflow-auto card">
                <DataTable
                    :columns="columns"
                    :rows="visibleTasks"
                    caption="Tareas del proyecto"
                    empty-title="No hay tareas que coincidan"
                    clickable
                    sticky-header
                    @row-click="openTask"
                >
                    <template #cell-title="{ row }">
                        <div class="flex items-center gap-3">
                            <PriorityIcon :priority="row.priority" />
                            <span class="w-14 shrink-0 text-xs font-bold text-ink-mute">
                                {{ taskKey(project.name, row.id) }}
                            </span>
                            <span class="truncate font-semibold">{{ row.title }}</span>
                        </div>
                    </template>
                    <template #cell-status="{ row }"><StatusLabel :status="row.status" /></template>
                    <template #cell-assignee="{ row }">
                        <div class="flex items-center gap-2">
                            <UserAvatar :user="row.assignee" size="xs" />
                            <span class="truncate">{{ row.assignee?.name ?? 'Sin asignar' }}</span>
                        </div>
                    </template>
                    <template #cell-due_date="{ row }">
                        <DueDate :date="row.due_date" :completed="row.status === 'completada'" chip />
                    </template>
                    <template #mobile="{ row }">
                        <div class="flex items-start gap-3">
                            <PriorityIcon :priority="row.priority" />
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold">{{ row.title }}</p>
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <StatusLabel :status="row.status" size="sm" />
                                    <DueDate :date="row.due_date" :completed="row.status === 'completada'" chip />
                                </div>
                            </div>
                            <UserAvatar :user="row.assignee" size="sm" />
                        </div>
                    </template>
                </DataTable>
            </div>
        </template>

        <TaskDrawer
            :open="drawerOpen"
            :task-id="selectedTaskId"
            :project-id="id"
            :project-options="lookups.activeProjectOptions"
            :users="lookups.users"
            @close="closeDrawer"
            @saved="upsert"
            @deleted="removeTask"
        />
    </div>
</template>
