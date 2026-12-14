<script setup lang="ts">
import { useDebounceFn } from '@vueuse/core';
import { storeToRefs } from 'pinia';
import { computed, onMounted, ref, watch } from 'vue';
import IconAdd from '~icons/material-symbols/add-rounded';
import IconExport from '~icons/material-symbols/download-rounded';
import IconSearch from '~icons/material-symbols/search-rounded';
import IconTrash from '~icons/material-symbols/delete-outline-rounded';
import PageHeader from '@/components/layout/PageHeader.vue';
import DueDate from '@/components/tasks/DueDate.vue';
import PriorityIcon from '@/components/tasks/PriorityIcon.vue';
import StatusLabel from '@/components/tasks/StatusLabel.vue';
import TaskDrawer from '@/components/tasks/TaskDrawer.vue';
import AlertMessage from '@/components/ui/AlertMessage.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseInput from '@/components/ui/BaseInput.vue';
import BaseSelect from '@/components/ui/BaseSelect.vue';
import DataTable from '@/components/ui/DataTable.vue';
import TablePagination from '@/components/ui/TablePagination.vue';
import TabsBar from '@/components/ui/TabsBar.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import { useAsync } from '@/composables/useAsync';
import { tasksApi } from '@/services/api';
import { taskEvents } from '@/services/echo';
import { errorMessage } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useLookupStore } from '@/stores/lookups';
import { useNotificationStore } from '@/stores/notifications';
import { useTaskFiltersStore } from '@/stores/taskFilters';
import type { TabItem, TableColumn, Task, TaskStatus } from '@/types';
import { dueOptions, priorityOptions, statusLabels, statusTone, TASK_STATUSES, taskKey } from '@/utils/labels';

const auth = useAuthStore();
const lookups = useLookupStore();
const notify = useNotificationStore();
const filterStore = useTaskFiltersStore();
const { filters, activeCount } = storeToRefs(filterStore);

const currentPage = ref(1);
const perPage = ref(15);
const exporting = ref(false);
const drawerOpen = ref(false);
const selectedTaskId = ref<number | null>(null);

const {
    data: page,
    loading,
    error,
    run,
} = useAsync(() => tasksApi.list({ ...filters.value, page: currentPage.value, per_page: perPage.value }));

const tab = computed<TaskStatus | 'all'>({
    get: () => filters.value.status || 'all',
    set: (value) => {
        filters.value.status = value === 'all' ? '' : value;
    },
});

const tabs = computed<TabItem<TaskStatus | 'all'>[]>(() => [
    { value: 'all', label: 'Todas', count: page.value?.counts.all ?? 0, tone: 'default' },
    ...TASK_STATUSES.map((status) => ({
        value: status,
        label: statusLabels[status],
        count: page.value?.counts[status] ?? 0,
        tone: statusTone[status],
    })),
]);

const columns = computed<TableColumn<Task>[]>(() => [
    { key: 'title', label: 'Tarea' },
    { key: 'project', label: 'Proyecto' },
    { key: 'status', label: 'Estado' },
    ...(auth.isAdmin ? [{ key: 'assignee' as const, label: 'Responsable' }] : []),
    { key: 'due_date', label: 'Vence', align: 'right' as const },
]);

const reload = useDebounceFn(() => {
    currentPage.value = 1;
    void run();
}, 350);

watch(filters, () => void reload(), { deep: true });

onMounted(() => void run());

taskEvents.on(() => void run());

function goToPage(value: number): void {
    currentPage.value = value;
    void run();
}

function changePerPage(value: number): void {
    perPage.value = value;
    currentPage.value = 1;
    void run();
}

function openTask(task: Task | null): void {
    selectedTaskId.value = task?.id ?? null;
    drawerOpen.value = true;
}

async function exportExcel(): Promise<void> {
    exporting.value = true;

    try {
        const blob = await tasksApi.exportExcel(filters.value);
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `tareas-${new Date().toISOString().slice(0, 10)}.xlsx`;
        link.click();
        URL.revokeObjectURL(url);
        notify.success('Exportación generada.');
    } catch (caught) {
        notify.error(errorMessage(caught));
    } finally {
        exporting.value = false;
    }
}
</script>

<template>
    <div>
        <PageHeader
            :title="auth.isAdmin ? 'Tareas' : 'Mis tareas'"
            :crumbs="[{ label: 'Dashboard', to: { name: 'dashboard' } }, { label: 'Tareas' }]"
        >
            <template #actions>
                <BaseButton variant="outlined" :loading="exporting" @click="exportExcel">
                    <IconExport class="size-5" />
                    Exportar Excel
                </BaseButton>
                <BaseButton v-if="auth.isAdmin" @click="openTask(null)">
                    <IconAdd class="size-5" />
                    Nueva tarea
                </BaseButton>
            </template>
        </PageHeader>

        <section class="overflow-hidden card" aria-label="Listado de tareas">
            <TabsBar v-model="tab" :tabs="tabs" label="Filtrar por estado" />

            <div class="grid grid-cols-2 gap-3 p-4 sm:p-5 lg:grid-cols-[1fr_200px_160px_160px_200px_auto]">
                <BaseInput
                    v-model="filters.search"
                    type="search"
                    placeholder="Buscar tarea…"
                    aria-label="Buscar tarea"
                    class="col-span-2 lg:col-span-1"
                >
                    <template #start><IconSearch class="size-5" /></template>
                </BaseInput>
                <BaseSelect
                    v-model="filters.project_id"
                    label="Proyecto"
                    class="col-span-2 sm:col-span-1"
                    placeholder="Todos"
                    :options="lookups.projectOptions"
                />
                <BaseSelect
                    v-model="filters.priority"
                    label="Prioridad"
                    placeholder="Todas"
                    :options="priorityOptions"
                />
                <BaseSelect v-model="filters.due" label="Vencimiento" placeholder="Todas" :options="dueOptions" />
                <BaseSelect
                    v-if="auth.isAdmin"
                    v-model="filters.assigned_to"
                    label="Responsable"
                    placeholder="Todos"
                    :options="lookups.userOptions"
                />
                <BaseButton
                    v-if="activeCount"
                    variant="text"
                    class="self-center !text-error"
                    @click="filterStore.reset()"
                >
                    <IconTrash class="size-5" />
                    Limpiar
                </BaseButton>
            </div>

            <AlertMessage v-if="error" retry class="mx-5 mb-5" @retry="run">{{ error }}</AlertMessage>

            <DataTable
                :columns="columns"
                :rows="page?.data ?? []"
                :loading="loading"
                caption="Listado de tareas"
                empty-title="No hay tareas que coincidan"
                empty-description="Prueba con otros filtros o cambia de pestaña."
                clickable
                @row-click="openTask"
            >
                <template #cell-title="{ row }">
                    <div class="flex max-w-md items-center gap-3">
                        <PriorityIcon :priority="row.priority" />
                        <div class="min-w-0">
                            <p class="truncate font-semibold">{{ row.title }}</p>
                            <p class="text-xs font-bold text-ink-mute">{{ taskKey(row.project?.name, row.id) }}</p>
                        </div>
                    </div>
                </template>
                <template #cell-project="{ row }">
                    <span class="whitespace-nowrap text-ink-soft">{{ row.project?.name }}</span>
                </template>
                <template #cell-status="{ row }"><StatusLabel :status="row.status" /></template>
                <template #cell-assignee="{ row }">
                    <div class="flex items-center gap-2">
                        <UserAvatar :user="row.assignee" size="xs" />
                        <span class="whitespace-nowrap">{{ row.assignee?.name ?? 'Sin asignar' }}</span>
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
                            <p class="text-xs text-ink-soft">
                                {{ taskKey(row.project?.name, row.id) }} · {{ row.project?.name }}
                            </p>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <StatusLabel :status="row.status" size="sm" />
                                <DueDate :date="row.due_date" :completed="row.status === 'completada'" chip />
                            </div>
                        </div>
                        <UserAvatar :user="row.assignee" size="sm" />
                    </div>
                </template>
            </DataTable>

            <TablePagination v-if="page" :meta="page.meta" @page="goToPage" @per-page="changePerPage" />
        </section>

        <TaskDrawer
            :open="drawerOpen"
            :task-id="selectedTaskId"
            :project-options="lookups.activeProjectOptions"
            :users="lookups.users"
            @close="drawerOpen = false"
            @saved="run"
            @deleted="run"
        />
    </div>
</template>
