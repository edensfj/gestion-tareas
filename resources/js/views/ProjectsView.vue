<script setup lang="ts">
import { useDebounceFn } from '@vueuse/core';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import IconAdd from '~icons/material-symbols/add-rounded';
import IconBoard from '~icons/material-symbols/view-kanban-outline-rounded';
import IconDots from '~icons/material-symbols/more-vert';
import IconEdit from '~icons/material-symbols/edit-outline-rounded';
import IconSearch from '~icons/material-symbols/search-rounded';
import IconTrash from '~icons/material-symbols/delete-outline-rounded';
import PageHeader from '@/components/layout/PageHeader.vue';
import ProjectAvatar from '@/components/projects/ProjectAvatar.vue';
import ProjectFormModal from '@/components/projects/ProjectFormModal.vue';
import AlertMessage from '@/components/ui/AlertMessage.vue';
import AvatarGroup from '@/components/ui/AvatarGroup.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseInput from '@/components/ui/BaseInput.vue';
import DataTable from '@/components/ui/DataTable.vue';
import DropdownMenu from '@/components/ui/DropdownMenu.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import TablePagination from '@/components/ui/TablePagination.vue';
import TabsBar from '@/components/ui/TabsBar.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import { useAsync } from '@/composables/useAsync';
import { projectsApi } from '@/services/api';
import { errorMessage } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useLookupStore } from '@/stores/lookups';
import { useNotificationStore } from '@/stores/notifications';
import type { Project, ProjectFilters, ProjectStatus, TabItem, TableColumn } from '@/types';
import { formatDate } from '@/utils/dates';
import { projectStatusLabels, projectStatusTone } from '@/utils/labels';

const auth = useAuthStore();
const lookups = useLookupStore();
const notify = useNotificationStore();
const router = useRouter();

const filters = reactive<ProjectFilters>({ search: '', status: '', page: 1, per_page: 10 });
const tab = ref<ProjectStatus | 'all'>('all');
const formOpen = ref(false);
const editing = ref<Project | null>(null);

const { data: page, loading, error, run } = useAsync(() => projectsApi.list(filters));

const tabs = computed<TabItem<ProjectStatus | 'all'>[]>(() => [
    { value: 'all', label: 'Todos', count: page.value?.counts.all ?? 0, tone: 'default' },
    { value: 'activo', label: 'Activos', count: page.value?.counts.activo ?? 0, tone: 'success' },
    { value: 'archivado', label: 'Archivados', count: page.value?.counts.archivado ?? 0, tone: 'default' },
]);

const columns = computed<TableColumn<Project>[]>(() => [
    { key: 'name', label: 'Proyecto' },
    { key: 'owner', label: 'Responsable', class: 'hidden xl:table-cell' },
    { key: 'members', label: 'Equipo' },
    { key: 'progress', label: 'Progreso' },
    { key: 'status', label: 'Estado' },
    { key: 'created_at', label: 'Creado', class: 'hidden 2xl:table-cell' },
    ...(auth.isAdmin ? [{ key: 'actions', label: '', class: 'w-12', align: 'right' as const }] : []),
]);

const debouncedReload = useDebounceFn(() => {
    filters.page = 1;
    void run();
}, 350);

watch(() => filters.search, debouncedReload);
watch(tab, (value) => {
    filters.status = value === 'all' ? '' : value;
    filters.page = 1;
    void run();
});

onMounted(() => void run());

function progress(project: Project): number {
    return project.tasks_count ? Math.round(((project.completed_tasks_count ?? 0) / project.tasks_count) * 100) : 0;
}

function goToPage(value: number): void {
    filters.page = value;
    void run();
}

function changePerPage(value: number): void {
    filters.per_page = value;
    filters.page = 1;
    void run();
}

function open(project: Project): void {
    void router.push({ name: 'project-detail', params: { id: project.id } });
}

function create(): void {
    editing.value = null;
    formOpen.value = true;
}

function edit(project: Project): void {
    editing.value = project;
    formOpen.value = true;
}

async function remove(project: Project): Promise<void> {
    if (!window.confirm(`¿Eliminar el proyecto "${project.name}" y todas sus tareas?`)) {
        return;
    }

    try {
        await projectsApi.remove(project.id);
        notify.success('Proyecto eliminado.');
        void lookups.load(true);
        await run();
    } catch (caught) {
        notify.error(errorMessage(caught));
    }
}

function onSaved(): void {
    void lookups.load(true);
    void run();
}
</script>

<template>
    <div>
        <PageHeader
            title="Proyectos"
            :crumbs="[{ label: 'Dashboard', to: { name: 'dashboard' } }, { label: 'Proyectos' }]"
        >
            <template #actions>
                <BaseButton v-if="auth.isAdmin" @click="create">
                    <IconAdd class="size-5" />
                    Nuevo proyecto
                </BaseButton>
            </template>
        </PageHeader>

        <section class="overflow-hidden card" aria-label="Listado de proyectos">
            <TabsBar v-model="tab" :tabs="tabs" label="Filtrar por estado" />

            <div class="p-5">
                <BaseInput
                    v-model="filters.search"
                    type="search"
                    placeholder="Buscar proyecto…"
                    class="max-w-md"
                    aria-label="Buscar proyecto"
                >
                    <template #start><IconSearch class="size-5" /></template>
                </BaseInput>
            </div>

            <AlertMessage v-if="error" retry class="mx-5 mb-5" @retry="run">{{ error }}</AlertMessage>

            <DataTable
                :columns="columns"
                :rows="page?.data ?? []"
                :loading="loading"
                caption="Proyectos"
                empty-title="No se encontraron proyectos"
                empty-description="Ajusta la búsqueda o cambia de pestaña."
                clickable
                @row-click="open"
            >
                <template #cell-name="{ row }">
                    <div class="flex max-w-[260px] items-center gap-3 2xl:max-w-sm">
                        <ProjectAvatar :id="row.id" :name="row.name" />
                        <div class="min-w-0">
                            <p class="truncate font-semibold">{{ row.name }}</p>
                            <p class="truncate text-xs text-ink-soft">{{ row.description || 'Sin descripción' }}</p>
                        </div>
                    </div>
                </template>
                <template #cell-owner="{ row }">
                    <div class="flex items-center gap-2">
                        <UserAvatar :user="row.owner" size="xs" />
                        <span class="whitespace-nowrap">{{ row.owner?.name ?? '—' }}</span>
                    </div>
                </template>
                <template #cell-members="{ row }">
                    <AvatarGroup v-if="row.members?.length" :users="row.members" :max="3" size="xs" />
                    <span v-else class="text-xs text-ink-mute">Sin asignaciones</span>
                </template>
                <template #cell-progress="{ row }">
                    <div class="flex items-center gap-3">
                        <div class="h-1.5 w-24 shrink-0 overflow-hidden rounded-full bg-grey-500/16">
                            <div class="h-full rounded-full bg-primary" :style="{ width: `${progress(row)}%` }" />
                        </div>
                        <span class="w-10 text-right text-xs text-ink-soft tabular-nums">
                            {{ row.completed_tasks_count ?? 0 }}/{{ row.tasks_count ?? 0 }}
                        </span>
                    </div>
                </template>
                <template #cell-status="{ row }">
                    <UiLabel :tone="projectStatusTone[row.status]">{{ projectStatusLabels[row.status] }}</UiLabel>
                </template>
                <template #cell-created_at="{ row }">
                    <span class="whitespace-nowrap text-ink-soft">{{ formatDate(row.created_at) }}</span>
                </template>
                <template #cell-actions="{ row }">
                    <div class="flex justify-end" @click.stop>
                        <DropdownMenu width="w-44" label="Acciones del proyecto">
                            <template #trigger="{ toggle, open: menuOpen }">
                                <BaseButton
                                    icon
                                    variant="text"
                                    :aria-expanded="menuOpen"
                                    aria-label="Acciones"
                                    @click="toggle"
                                >
                                    <IconDots class="size-5" />
                                </BaseButton>
                            </template>
                            <template #default="{ close }">
                                <MenuItem
                                    @select="
                                        close();
                                        open(row);
                                    "
                                >
                                    <IconBoard class="size-5" />
                                    Ver tablero
                                </MenuItem>
                                <MenuItem
                                    @select="
                                        close();
                                        edit(row);
                                    "
                                >
                                    <IconEdit class="size-5" />
                                    Editar
                                </MenuItem>
                                <div class="my-1 border-t border-dashed border-line" />
                                <MenuItem
                                    danger
                                    @select="
                                        close();
                                        remove(row);
                                    "
                                >
                                    <IconTrash class="size-5" />
                                    Eliminar
                                </MenuItem>
                            </template>
                        </DropdownMenu>
                    </div>
                </template>
                <template #mobile="{ row }">
                    <div class="flex items-start gap-3">
                        <ProjectAvatar :id="row.id" :name="row.name" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <p class="font-semibold">{{ row.name }}</p>
                                <UiLabel :tone="projectStatusTone[row.status]" size="sm">
                                    {{ projectStatusLabels[row.status] }}
                                </UiLabel>
                            </div>
                            <p class="line-clamp-2 text-xs text-ink-soft">{{ row.description }}</p>
                            <div class="mt-3 flex items-center gap-3">
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-grey-500/16">
                                    <div
                                        class="h-full rounded-full bg-primary"
                                        :style="{ width: `${progress(row)}%` }"
                                    />
                                </div>
                                <span class="text-xs text-ink-soft">{{ progress(row) }}%</span>
                                <AvatarGroup v-if="row.members?.length" :users="row.members" :max="3" size="xs" />
                            </div>
                        </div>
                    </div>
                </template>
            </DataTable>

            <TablePagination v-if="page" :meta="page.meta" @page="goToPage" @per-page="changePerPage" />
        </section>

        <ProjectFormModal :open="formOpen" :project="editing" @close="formOpen = false" @saved="onSaved" />
    </div>
</template>
