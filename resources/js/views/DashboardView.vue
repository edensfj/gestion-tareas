<script setup lang="ts">
import { computed, onMounted } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import IconArrow from '~icons/material-symbols/chevron-right-rounded';
import CardHeader from '@/components/dashboard/CardHeader.vue';
import CompletionChart from '@/components/dashboard/CompletionChart.vue';
import StatusDoughnut from '@/components/dashboard/StatusDoughnut.vue';
import StatWidget from '@/components/dashboard/StatWidget.vue';
import WorkloadList from '@/components/dashboard/WorkloadList.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import DueDate from '@/components/tasks/DueDate.vue';
import PriorityIcon from '@/components/tasks/PriorityIcon.vue';
import StatusLabel from '@/components/tasks/StatusLabel.vue';
import AlertMessage from '@/components/ui/AlertMessage.vue';
import DataTable from '@/components/ui/DataTable.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import { useAsync } from '@/composables/useAsync';
import { dashboardApi } from '@/services/api';
import { taskEvents } from '@/services/echo';
import { useAuthStore } from '@/stores/auth';
import type { TableColumn, Task } from '@/types';
import { relativeDays } from '@/utils/dates';
import { taskKey } from '@/utils/labels';

const auth = useAuthStore();
const router = useRouter();
const { data: stats, loading, error, run } = useAsync(() => dashboardApi.stats());

const firstName = computed(() => auth.user?.name.split(' ')[0] ?? '');
const completedLast14 = computed(() => stats.value?.completed_per_day.reduce((sum, day) => sum + day.total, 0) ?? 0);

const columns: TableColumn<Task>[] = [
    { key: 'title', label: 'Tarea' },
    { key: 'assignee', label: 'Responsable' },
    { key: 'status', label: 'Estado' },
    { key: 'due_date', label: 'Vence', align: 'right' },
];

onMounted(() => void run());

taskEvents.on(() => void run());

function openTask(task: Task): void {
    void router.push({ name: 'project-detail', params: { id: task.project_id }, query: { tarea: task.id } });
}
</script>

<template>
    <div>
        <PageHeader :title="`Hola, ${firstName}`">
            <template #actions>
                <p class="text-sm text-ink-soft">
                    {{ auth.isAdmin ? 'Resumen de todo el equipo' : 'Resumen de tus tareas asignadas' }}
                </p>
            </template>
        </PageHeader>

        <AlertMessage v-if="error" retry class="mb-6" @retry="run">{{ error }}</AlertMessage>

        <div class="grid grid-cols-12 gap-6">
            <section class="col-span-12 grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4" aria-label="Indicadores">
                <StatWidget
                    title="Pendientes"
                    :value="stats?.by_status.pendiente ?? 0"
                    :total="stats?.total ?? 0"
                    tone="default"
                    :loading="loading && !stats"
                />
                <StatWidget
                    title="En progreso"
                    :value="stats?.by_status.en_progreso ?? 0"
                    :total="stats?.total ?? 0"
                    tone="info"
                    :loading="loading && !stats"
                />
                <StatWidget
                    title="En revisión"
                    :value="stats?.by_status.en_revision ?? 0"
                    :total="stats?.total ?? 0"
                    tone="warning"
                    :loading="loading && !stats"
                />
                <StatWidget
                    title="Completadas"
                    :value="stats?.by_status.completada ?? 0"
                    :total="stats?.total ?? 0"
                    tone="success"
                    :loading="loading && !stats"
                />
            </section>

            <section class="col-span-12 card lg:col-span-8" aria-labelledby="productivity-title">
                <CardHeader
                    title-id="productivity-title"
                    title="Productividad"
                    :subheader="`${completedLast14} tareas completadas en los últimos 14 días`"
                />
                <div class="p-3 pt-6 sm:p-6">
                    <div v-if="loading && !stats" class="h-72 animate-pulse rounded-xl bg-grey-500/8" />
                    <CompletionChart v-else-if="stats" :data="stats.completed_per_day" />
                </div>
            </section>

            <section class="col-span-12 card sm:col-span-6 lg:col-span-4" aria-labelledby="status-title">
                <CardHeader title-id="status-title" title="Estado de las tareas" />
                <div class="p-6">
                    <div v-if="loading && !stats" class="mx-auto size-56 animate-pulse rounded-full bg-grey-500/8" />
                    <StatusDoughnut v-else-if="stats" :data="stats.by_status" />
                </div>
            </section>

            <section class="col-span-12 overflow-hidden card lg:col-span-8" aria-labelledby="due-title">
                <CardHeader
                    title-id="due-title"
                    title="Próximas a vencer"
                    subheader="Tareas abiertas que vencen en los próximos 7 días"
                >
                    <template #action>
                        <UiLabel v-if="stats?.overdue" tone="error">
                            {{ stats.overdue }} vencida{{ stats.overdue === 1 ? '' : 's' }}
                        </UiLabel>
                    </template>
                </CardHeader>
                <div class="mt-6">
                    <DataTable
                        :columns="columns"
                        :rows="stats?.due_soon ?? []"
                        :loading="loading"
                        caption="Tareas próximas a vencer"
                        empty-title="Nada por vencer"
                        empty-description="No hay tareas abiertas con vencimiento en los próximos 7 días."
                        clickable
                        @row-click="openTask"
                    >
                        <template #cell-title="{ row }">
                            <div class="flex max-w-[220px] items-center gap-3 xl:max-w-[300px] 2xl:max-w-md">
                                <PriorityIcon :priority="row.priority" />
                                <div class="min-w-0">
                                    <p class="truncate font-semibold">{{ row.title }}</p>
                                    <p class="truncate text-xs text-ink-soft">
                                        {{ taskKey(row.project?.name, row.id) }} · {{ row.project?.name }}
                                    </p>
                                </div>
                            </div>
                        </template>
                        <template #cell-assignee="{ row }">
                            <div class="flex items-center gap-2">
                                <UserAvatar :user="row.assignee" size="xs" />
                                <span class="hidden truncate whitespace-nowrap xl:inline">
                                    {{ row.assignee?.name ?? 'Sin asignar' }}
                                </span>
                            </div>
                        </template>
                        <template #cell-status="{ row }"><StatusLabel :status="row.status" /></template>
                        <template #cell-due_date="{ row }">
                            <div class="flex flex-col items-end gap-0.5">
                                <DueDate :date="row.due_date" chip />
                                <span class="text-[11px] text-ink-mute">{{ relativeDays(row.due_date) }}</span>
                            </div>
                        </template>
                        <template #mobile="{ row }">
                            <div class="flex items-start gap-3">
                                <PriorityIcon :priority="row.priority" />
                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold">{{ row.title }}</p>
                                    <p class="text-xs text-ink-soft">{{ row.project?.name }}</p>
                                    <div class="mt-2 flex flex-wrap items-center gap-2">
                                        <StatusLabel :status="row.status" size="sm" />
                                        <DueDate :date="row.due_date" chip />
                                    </div>
                                </div>
                                <UserAvatar :user="row.assignee" size="sm" />
                            </div>
                        </template>
                    </DataTable>
                </div>
                <div class="flex justify-end border-t border-dashed border-line p-2">
                    <RouterLink
                        :to="{ name: 'tasks' }"
                        class="inline-flex h-8 items-center gap-1 rounded-lg px-2.5 text-[13px] font-bold hover:bg-hover"
                    >
                        Ver todas
                        <IconArrow class="size-4" />
                    </RouterLink>
                </div>
            </section>

            <section class="col-span-12 card sm:col-span-6 lg:col-span-4" aria-labelledby="workload-title">
                <CardHeader
                    title-id="workload-title"
                    :title="stats?.workload_type === 'project' ? 'Mis proyectos' : 'Carga del equipo'"
                    :subheader="
                        stats?.workload_type === 'project' ? 'Tus tareas por proyecto' : 'Tareas por responsable'
                    "
                />
                <div class="p-6">
                    <div v-if="loading && !stats" class="space-y-5">
                        <div v-for="n in 4" :key="n" class="flex items-center gap-3">
                            <div class="size-10 animate-pulse rounded-full bg-grey-500/16" />
                            <div class="h-3 flex-1 animate-pulse rounded bg-grey-500/12" />
                        </div>
                    </div>
                    <WorkloadList v-else-if="stats" :items="stats.workload" :type="stats.workload_type" />
                </div>
            </section>
        </div>
    </div>
</template>
