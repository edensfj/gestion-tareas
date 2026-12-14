<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import IconCheck from '~icons/material-symbols/check-circle-rounded';
import IconClose from '~icons/material-symbols/close-rounded';
import IconTrash from '~icons/material-symbols/delete-outline-rounded';
import CommentComposer from '@/components/tasks/CommentComposer.vue';
import PriorityIcon from '@/components/tasks/PriorityIcon.vue';
import PropertyRow from '@/components/tasks/PropertyRow.vue';
import StatusMenu from '@/components/tasks/StatusMenu.vue';
import TaskActivity from '@/components/tasks/TaskActivity.vue';
import DueDate from '@/components/tasks/DueDate.vue';
import TaskComments from '@/components/tasks/TaskComments.vue';
import AlertMessage from '@/components/ui/AlertMessage.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseDrawer from '@/components/ui/BaseDrawer.vue';
import BaseSpinner from '@/components/ui/BaseSpinner.vue';
import TabsBar from '@/components/ui/TabsBar.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import { rules, useValidation } from '@/composables/useValidation';
import { tasksApi } from '@/services/api';
import { taskEvents } from '@/services/echo';
import { errorMessage } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useNotificationStore } from '@/stores/notifications';
import type { Comment, SelectOption, TabItem, Task, TaskPayload, TaskStatus, User } from '@/types';
import { formatDateTime, todayIso } from '@/utils/dates';
import { priorityOptions, statusLabels, taskKey } from '@/utils/labels';

const props = defineProps<{
    open: boolean;
    taskId: number | null;
    projectId?: number | null;
    projectOptions?: SelectOption<number>[];
    users?: User[];
}>();

const emit = defineEmits<{
    close: [];
    saved: [task: Task];
    deleted: [taskId: number];
}>();

const auth = useAuthStore();
const notify = useNotificationStore();

const task = ref<Task | null>(null);
const loading = ref(false);
const loadError = ref<string | null>(null);
const saving = ref(false);
const savedAt = ref<number | null>(null);
const changingStatus = ref(false);
const deleting = ref(false);
const tab = ref<'comments' | 'activity'>('comments');

const form = reactive<TaskPayload>({
    title: '',
    description: '',
    priority: 'media',
    project_id: null,
    assigned_to: null,
    due_date: null,
});

const { errors, validate, validateField, setServerErrors, clear } = useValidation(form, {
    title: [rules.required('El título es obligatorio.'), rules.minLength(3), rules.maxLength(200)],
    priority: [rules.required('Selecciona una prioridad.')],
    project_id: [rules.required('Selecciona un proyecto.')],
    description: [rules.maxLength(5000)],
});

const isNew = computed(() => props.taskId === null);
const canManage = computed(() => auth.isAdmin);
const userOptions = computed(() => (props.users ?? []).map((user) => ({ value: user.id, label: user.name })));
const assignee = computed(() =>
    form.assigned_to
        ? ((props.users ?? []).find((user) => user.id === form.assigned_to) ?? task.value?.assignee)
        : null,
);
const tabs = computed<TabItem<'comments' | 'activity'>[]>(() => [
    { value: 'comments', label: 'Comentarios', count: task.value?.comments?.length ?? 0 },
    { value: 'activity', label: 'Actividad', count: task.value?.logs?.length ?? 0 },
]);

function fill(source: Task | null): void {
    form.title = source?.title ?? '';
    form.description = source?.description ?? '';
    form.priority = source?.priority ?? 'media';
    form.project_id = source?.project_id ?? props.projectId ?? null;
    form.assigned_to = source?.assigned_to ?? null;
    form.due_date = source?.due_date ?? null;
    clear();
}

async function load(): Promise<void> {
    savedAt.value = null;

    if (props.taskId === null) {
        task.value = null;
        fill(null);
        return;
    }

    loading.value = true;
    loadError.value = null;

    try {
        task.value = await tasksApi.get(props.taskId);
        fill(task.value);
    } catch (error) {
        loadError.value = errorMessage(error);
    } finally {
        loading.value = false;
    }
}

watch(
    () => [props.open, props.taskId] as const,
    ([open]) => {
        if (open) {
            tab.value = 'comments';
            void load();
        }
    },
    { immediate: true },
);

taskEvents.on((event) => {
    if (!props.open || event.task.id !== props.taskId) {
        return;
    }

    const lostAccess = event.action === 'deleted' || (!auth.isAdmin && event.task.assigned_to !== auth.user?.id);

    if (lostAccess) {
        notify.info(event.action === 'deleted' ? 'La tarea fue eliminada.' : 'Esta tarea ya no está asignada a ti.');
        emit('close');
    }
});

function merge(saved: Task): void {
    if (task.value) {
        task.value = { ...saved, comments: task.value.comments, logs: task.value.logs };
    }
}

async function persist(fields: Partial<TaskPayload>): Promise<void> {
    if (isNew.value || !task.value) {
        return;
    }

    saving.value = true;

    try {
        const saved = await tasksApi.update(task.value.id, fields);
        merge(saved);
        savedAt.value = Date.now();
        emit('saved', saved);
    } catch (error) {
        if (!setServerErrors(error)) {
            notify.error(errorMessage(error));
        }

        fill(task.value);
    } finally {
        saving.value = false;
    }
}

function commitText(field: 'title' | 'description'): void {
    if (isNew.value || !task.value) {
        validateField(field);
        return;
    }

    const value = (form[field] ?? '').trim();
    const current = (task.value[field] ?? '').trim();

    if (value === current || !validateField(field)) {
        return;
    }

    void persist({ [field]: field === 'description' && value === '' ? null : value });
}

function commitField(field: 'priority' | 'assigned_to' | 'due_date' | 'project_id'): void {
    if (!isNew.value && validateField(field)) {
        void persist({ [field]: form[field] || null });
    }
}

async function create(): Promise<void> {
    if (!validate()) {
        return;
    }

    saving.value = true;

    try {
        const created = await tasksApi.create({
            title: form.title.trim(),
            description: form.description?.trim() || null,
            priority: form.priority,
            project_id: form.project_id,
            assigned_to: form.assigned_to || null,
            due_date: form.due_date || null,
        });
        notify.success('Tarea creada.');
        emit('saved', created);
        emit('close');
    } catch (error) {
        if (!setServerErrors(error)) {
            notify.error(errorMessage(error));
        }
    } finally {
        saving.value = false;
    }
}

async function changeStatus(status: TaskStatus): Promise<void> {
    if (!task.value) {
        return;
    }

    changingStatus.value = true;

    try {
        const updated = await tasksApi.changeStatus(task.value.id, status);
        emit('saved', updated);
        notify.success(`Movida a ${statusLabels[status]}.`);
        task.value = await tasksApi.get(task.value.id);
    } catch (error) {
        notify.error(errorMessage(error));
    } finally {
        changingStatus.value = false;
    }
}

function onComment(comment: Comment): void {
    if (task.value) {
        task.value = { ...task.value, comments: [comment, ...(task.value.comments ?? [])] };
    }
}

async function remove(): Promise<void> {
    if (!task.value || !window.confirm(`¿Eliminar la tarea "${task.value.title}"? Esta acción no se puede deshacer.`)) {
        return;
    }

    deleting.value = true;

    try {
        await tasksApi.remove(task.value.id);
        notify.success('Tarea eliminada.');
        emit('deleted', task.value.id);
        emit('close');
    } catch (error) {
        notify.error(errorMessage(error));
    } finally {
        deleting.value = false;
    }
}

const inlineControl =
    'h-9 w-full min-w-0 cursor-pointer rounded-lg border border-transparent bg-transparent px-2 text-sm font-medium outline-none transition-colors hover:bg-hover focus:border-ink focus-visible:outline-none disabled:cursor-default disabled:hover:bg-transparent';
</script>

<template>
    <BaseDrawer :open="open" :label="isNew ? 'Nueva tarea' : 'Detalle de la tarea'" @close="emit('close')">
        <header class="flex h-16 shrink-0 items-center gap-2 border-b border-line px-4 sm:px-5">
            <template v-if="task">
                <StatusMenu
                    :status="task.status"
                    :transitions="task.allowed_transitions"
                    :loading="changingStatus"
                    @change="changeStatus"
                />
                <span class="ml-1 text-xs font-bold text-ink-mute">{{ taskKey(task.project?.name, task.id) }}</span>
            </template>
            <h2 v-else class="font-heading text-lg font-bold">{{ isNew ? 'Nueva tarea' : 'Cargando…' }}</h2>

            <span class="ml-auto flex items-center gap-1.5 text-xs text-ink-mute" aria-live="polite">
                <template v-if="saving && !isNew">
                    <BaseSpinner class="size-3.5" />
                    Guardando…
                </template>
                <template v-else-if="savedAt">
                    <IconCheck class="size-4 text-success" />
                    Guardado
                </template>
            </span>

            <BaseButton
                v-if="task && canManage"
                icon
                variant="text"
                class="!text-error"
                :loading="deleting"
                aria-label="Eliminar tarea"
                @click="remove"
            >
                <IconTrash class="size-5" />
            </BaseButton>
            <BaseButton icon variant="text" aria-label="Cerrar" @click="emit('close')">
                <IconClose class="size-5" />
            </BaseButton>
        </header>

        <div v-if="loading" class="flex flex-1 items-center justify-center">
            <BaseSpinner class="size-8 text-primary" />
        </div>

        <div v-else-if="loadError" class="p-5">
            <AlertMessage retry @retry="load">{{ loadError }}</AlertMessage>
        </div>

        <template v-else>
            <div class="flex-1 overflow-y-auto">
                <form
                    class="space-y-5 px-4 pt-5 pb-6 sm:px-6"
                    novalidate
                    @submit.prevent="isNew ? create() : undefined"
                >
                    <div>
                        <label for="task-title" class="sr-only">Título</label>
                        <textarea
                            id="task-title"
                            v-model="form.title"
                            rows="1"
                            placeholder="Título de la tarea"
                            maxlength="200"
                            :aria-invalid="!!errors.title"
                            :class="[
                                '-mx-2 block field-sizing-content w-[calc(100%+1rem)] resize-none rounded-lg border bg-transparent px-2 py-1 font-heading text-xl leading-snug font-bold outline-none placeholder:text-ink-mute hover:bg-hover focus:bg-transparent focus-visible:outline-none',
                                errors.title ? 'border-error' : 'border-transparent focus:border-ink',
                            ]"
                            @blur="commitText('title')"
                            @keydown.enter.prevent="($event.target as HTMLTextAreaElement).blur()"
                        />
                        <p v-if="errors.title" class="mt-1 text-xs text-error" role="alert">{{ errors.title }}</p>
                    </div>

                    <div class="space-y-1">
                        <PropertyRow label="Responsable" for-id="task-assignee">
                            <UserAvatar :user="assignee" size="xs" />
                            <select
                                v-if="canManage"
                                id="task-assignee"
                                v-model="form.assigned_to"
                                :class="inlineControl"
                                @change="commitField('assigned_to')"
                            >
                                <option :value="null" class="bg-paper">Sin asignar</option>
                                <option
                                    v-for="option in userOptions"
                                    :key="option.value"
                                    :value="option.value"
                                    class="bg-paper"
                                >
                                    {{ option.label }}
                                </option>
                            </select>
                            <span v-else class="px-2 text-sm font-medium">{{ assignee?.name ?? 'Sin asignar' }}</span>
                        </PropertyRow>

                        <PropertyRow label="Prioridad" for-id="task-priority">
                            <PriorityIcon :priority="form.priority" />
                            <select
                                id="task-priority"
                                v-model="form.priority"
                                :class="inlineControl"
                                @change="commitField('priority')"
                            >
                                <option
                                    v-for="option in priorityOptions"
                                    :key="option.value"
                                    :value="option.value"
                                    class="bg-paper"
                                >
                                    {{ option.label }}
                                </option>
                            </select>
                        </PropertyRow>

                        <PropertyRow label="Fecha límite" for-id="task-due">
                            <input
                                id="task-due"
                                v-model="form.due_date"
                                type="date"
                                :min="isNew ? todayIso() : undefined"
                                :class="[inlineControl, errors.due_date ? '!border-error' : '']"
                                @change="commitField('due_date')"
                            />
                            <DueDate
                                v-if="!isNew"
                                :date="form.due_date || null"
                                :completed="task?.status === 'completada'"
                                label-only
                                class="shrink-0"
                            />
                        </PropertyRow>
                        <p v-if="errors.due_date" class="pl-32 text-xs text-error sm:pl-36" role="alert">
                            {{ errors.due_date }}
                        </p>

                        <PropertyRow label="Proyecto" for-id="task-project">
                            <select
                                v-if="canManage"
                                id="task-project"
                                v-model="form.project_id"
                                :class="[inlineControl, errors.project_id ? '!border-error' : '']"
                                @change="commitField('project_id')"
                            >
                                <option :value="null" disabled class="bg-paper">Selecciona un proyecto</option>
                                <option
                                    v-for="option in projectOptions ?? []"
                                    :key="option.value"
                                    :value="option.value"
                                    class="bg-paper"
                                >
                                    {{ option.label }}
                                </option>
                            </select>
                            <span v-else class="px-2 text-sm font-medium">{{ task?.project?.name }}</span>
                        </PropertyRow>
                        <p v-if="errors.project_id" class="pl-32 text-xs text-error sm:pl-36" role="alert">
                            {{ errors.project_id }}
                        </p>

                        <PropertyRow v-if="task" label="Creada">
                            <span class="px-2 text-sm text-ink-soft">{{ formatDateTime(task.created_at) }}</span>
                        </PropertyRow>
                    </div>

                    <div>
                        <label for="task-description" class="mb-2 block text-sm font-bold">Descripción</label>
                        <textarea
                            id="task-description"
                            v-model="form.description"
                            rows="4"
                            placeholder="Añade contexto, criterios de aceptación o enlaces…"
                            :class="[
                                'block field-sizing-content min-h-28 w-full resize-none rounded-xl border px-3.5 py-3 text-sm leading-relaxed outline-none placeholder:text-ink-mute focus:border-ink focus-visible:outline-none',
                                errors.description ? 'border-error' : 'border-line-strong',
                            ]"
                            @blur="commitText('description')"
                        />
                        <p v-if="errors.description" class="mt-1 text-xs text-error" role="alert">
                            {{ errors.description }}
                        </p>
                    </div>
                </form>

                <section v-if="task" aria-label="Comentarios y actividad" class="pb-6">
                    <TabsBar v-model="tab" :tabs="tabs" label="Secciones de la tarea" class="sm:[&>div]:px-6" />
                    <div class="px-4 pt-5 sm:px-6">
                        <TaskComments v-if="tab === 'comments'" :comments="task.comments ?? []" />
                        <TaskActivity v-else :logs="task.logs ?? []" />
                    </div>
                </section>
            </div>

            <footer v-if="isNew" class="flex shrink-0 justify-end gap-2 border-t border-line px-4 py-3 sm:px-6">
                <BaseButton variant="outlined" @click="emit('close')">Cancelar</BaseButton>
                <BaseButton :loading="saving" @click="create">Crear tarea</BaseButton>
            </footer>
            <footer v-else-if="task && tab === 'comments'" class="shrink-0 border-t border-line px-4 py-3 sm:px-6">
                <CommentComposer :task-id="task.id" @added="onComment" />
            </footer>
        </template>
    </BaseDrawer>
</template>
