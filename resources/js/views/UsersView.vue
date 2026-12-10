<script setup lang="ts">
import { useDebounceFn } from '@vueuse/core';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import IconAdd from '~icons/material-symbols/add-rounded';
import IconEdit from '~icons/material-symbols/edit-outline-rounded';
import IconDots from '~icons/material-symbols/more-vert';
import IconActivate from '~icons/material-symbols/how-to-reg-outline-rounded';
import IconDeactivate from '~icons/material-symbols/person-off-outline-rounded';
import IconSearch from '~icons/material-symbols/search-rounded';
import PageHeader from '@/components/layout/PageHeader.vue';
import AlertMessage from '@/components/ui/AlertMessage.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseInput from '@/components/ui/BaseInput.vue';
import BaseSelect from '@/components/ui/BaseSelect.vue';
import DataTable from '@/components/ui/DataTable.vue';
import DropdownMenu from '@/components/ui/DropdownMenu.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import TablePagination from '@/components/ui/TablePagination.vue';
import TabsBar from '@/components/ui/TabsBar.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import UserFormModal from '@/components/users/UserFormModal.vue';
import { useAsync } from '@/composables/useAsync';
import { usersApi } from '@/services/api';
import { subscribeToUsers } from '@/services/echo';
import { errorMessage } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useLookupStore } from '@/stores/lookups';
import { useNotificationStore } from '@/stores/notifications';
import type { SelectOption, TabItem, TableColumn, User, UserFilters, UserRole, UserStatus } from '@/types';
import { formatDate } from '@/utils/dates';

const auth = useAuthStore();
const lookups = useLookupStore();
const notify = useNotificationStore();

const filters = reactive<UserFilters>({ search: '', role: '', status: '', page: 1, per_page: 15 });
const tab = ref<UserStatus | 'all'>('all');
const formOpen = ref(false);
const editing = ref<User | null>(null);
const togglingId = ref<number | null>(null);
let unsubscribe: () => void = () => undefined;

const { data: page, loading, error, run } = useAsync(() => usersApi.list(filters));

const roleOptions: SelectOption<UserRole>[] = [
    { value: 'admin', label: 'Administrador' },
    { value: 'member', label: 'Miembro' },
];

const tabs = computed<TabItem<UserStatus | 'all'>[]>(() => [
    { value: 'all', label: 'Todos', count: page.value?.counts.all ?? 0, tone: 'default' },
    { value: 'active', label: 'Activos', count: page.value?.counts.active ?? 0, tone: 'success' },
    { value: 'inactive', label: 'Inactivos', count: page.value?.counts.inactive ?? 0, tone: 'error' },
]);

const columns: TableColumn<User>[] = [
    { key: 'name', label: 'Usuario' },
    { key: 'role', label: 'Rol' },
    { key: 'open_tasks_count', label: 'Tareas abiertas', align: 'center', class: 'hidden lg:table-cell' },
    { key: 'is_active', label: 'Estado' },
    { key: 'created_at', label: 'Registro', class: 'hidden xl:table-cell' },
    { key: 'actions', label: '', class: 'w-12', align: 'right' },
];

const debouncedReload = useDebounceFn(() => {
    filters.page = 1;
    void run();
}, 350);

watch(() => filters.search, debouncedReload);
watch(
    () => filters.role,
    () => {
        filters.page = 1;
        void run();
    },
);
watch(tab, (value) => {
    filters.status = value === 'all' ? '' : value;
    filters.page = 1;
    void run();
});

onMounted(() => {
    void run();
    unsubscribe = subscribeToUsers(() => {
        void run();
        void lookups.load(true).catch(() => undefined);
    });
});

onBeforeUnmount(() => unsubscribe());

function goToPage(value: number): void {
    filters.page = value;
    void run();
}

function changePerPage(value: number): void {
    filters.per_page = value;
    filters.page = 1;
    void run();
}

function create(): void {
    editing.value = null;
    formOpen.value = true;
}

function edit(user: User): void {
    editing.value = user;
    formOpen.value = true;
}

async function toggleActive(user: User): Promise<void> {
    const activate = user.is_active === false;

    if (!activate && !window.confirm(`¿Desactivar a ${user.name}? Su sesión se cerrará de inmediato.`)) {
        return;
    }

    togglingId.value = user.id;

    try {
        await usersApi.update(user.id, { is_active: activate });
        notify.success(activate ? `${user.name} fue activado.` : `${user.name} fue desactivado.`);
        await run();
        void lookups.load(true).catch(() => undefined);
    } catch (caught) {
        notify.error(errorMessage(caught));
    } finally {
        togglingId.value = null;
    }
}

function onSaved(): void {
    void run();
    void lookups.load(true).catch(() => undefined);
}
</script>

<template>
    <div>
        <PageHeader
            title="Usuarios"
            :crumbs="[{ label: 'Dashboard', to: { name: 'dashboard' } }, { label: 'Usuarios' }]"
        >
            <template #actions>
                <BaseButton @click="create">
                    <IconAdd class="size-5" />
                    Nuevo usuario
                </BaseButton>
            </template>
        </PageHeader>

        <section class="overflow-hidden card" aria-label="Listado de usuarios">
            <TabsBar v-model="tab" :tabs="tabs" label="Filtrar por estado" />

            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-[1fr_220px] sm:p-5">
                <BaseInput
                    v-model="filters.search"
                    type="search"
                    placeholder="Buscar por nombre o correo…"
                    aria-label="Buscar usuario"
                >
                    <template #start><IconSearch class="size-5" /></template>
                </BaseInput>
                <BaseSelect v-model="filters.role" label="Rol" placeholder="Todos" :options="roleOptions" />
            </div>

            <AlertMessage v-if="error" retry class="mx-5 mb-5" @retry="run">{{ error }}</AlertMessage>

            <DataTable
                :columns="columns"
                :rows="page?.data ?? []"
                :loading="loading"
                caption="Usuarios"
                empty-title="No se encontraron usuarios"
                empty-description="Ajusta la búsqueda o cambia de pestaña."
            >
                <template #cell-name="{ row }">
                    <div :class="['flex items-center gap-3', row.is_active === false ? 'opacity-60' : '']">
                        <UserAvatar :user="row" size="md" />
                        <div class="min-w-0">
                            <p class="truncate font-semibold">
                                {{ row.name }}
                                <span v-if="row.id === auth.user?.id" class="ml-1 text-xs font-normal text-ink-mute">
                                    (tú)
                                </span>
                            </p>
                            <p class="truncate text-xs text-ink-soft">{{ row.email }}</p>
                        </div>
                    </div>
                </template>
                <template #cell-role="{ row }">
                    <UiLabel :tone="row.role === 'admin' ? 'primary' : 'info'">
                        {{ row.role === 'admin' ? 'Administrador' : 'Miembro' }}
                    </UiLabel>
                </template>
                <template #cell-open_tasks_count="{ row }">
                    <span class="font-semibold tabular-nums">{{ row.open_tasks_count ?? 0 }}</span>
                </template>
                <template #cell-is_active="{ row }">
                    <UiLabel :tone="row.is_active === false ? 'error' : 'success'">
                        {{ row.is_active === false ? 'Inactivo' : 'Activo' }}
                    </UiLabel>
                </template>
                <template #cell-created_at="{ row }">
                    <span class="whitespace-nowrap text-ink-soft">
                        {{ row.created_at ? formatDate(row.created_at) : '—' }}
                    </span>
                </template>
                <template #cell-actions="{ row }">
                    <div class="flex justify-end">
                        <DropdownMenu width="w-48" label="Acciones del usuario">
                            <template #trigger="{ toggle, open }">
                                <BaseButton
                                    icon
                                    variant="text"
                                    :loading="togglingId === row.id"
                                    :aria-expanded="open"
                                    :aria-label="`Acciones para ${row.name}`"
                                    @click="toggle"
                                >
                                    <IconDots class="size-5" />
                                </BaseButton>
                            </template>
                            <template #default="{ close }">
                                <MenuItem
                                    @select="
                                        close();
                                        edit(row);
                                    "
                                >
                                    <IconEdit class="size-5" />
                                    Editar
                                </MenuItem>
                                <template v-if="row.id !== auth.user?.id">
                                    <div class="my-1 border-t border-dashed border-line" />
                                    <MenuItem
                                        :danger="row.is_active !== false"
                                        @select="
                                            close();
                                            toggleActive(row);
                                        "
                                    >
                                        <component
                                            :is="row.is_active === false ? IconActivate : IconDeactivate"
                                            class="size-5"
                                        />
                                        {{ row.is_active === false ? 'Activar' : 'Desactivar' }}
                                    </MenuItem>
                                </template>
                            </template>
                        </DropdownMenu>
                    </div>
                </template>
                <template #mobile="{ row }">
                    <div class="flex items-center gap-3">
                        <UserAvatar :user="row" size="md" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold">{{ row.name }}</p>
                            <p class="truncate text-xs text-ink-soft">{{ row.email }}</p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <UiLabel size="sm" :tone="row.role === 'admin' ? 'primary' : 'info'">
                                    {{ row.role === 'admin' ? 'Administrador' : 'Miembro' }}
                                </UiLabel>
                                <UiLabel size="sm" :tone="row.is_active === false ? 'error' : 'success'">
                                    {{ row.is_active === false ? 'Inactivo' : 'Activo' }}
                                </UiLabel>
                            </div>
                        </div>
                        <BaseButton size="sm" variant="outlined" @click="edit(row)">Editar</BaseButton>
                    </div>
                </template>
            </DataTable>

            <TablePagination v-if="page" :meta="page.meta" @page="goToPage" @per-page="changePerPage" />
        </section>

        <UserFormModal :open="formOpen" :user="editing" @close="formOpen = false" @saved="onSaved" />
    </div>
</template>
