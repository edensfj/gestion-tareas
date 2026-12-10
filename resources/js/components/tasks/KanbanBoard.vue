<script setup lang="ts">
import { computed, ref } from 'vue';
import IconLock from '~icons/material-symbols/block-rounded';
import QuickAddTask from '@/components/tasks/QuickAddTask.vue';
import TaskCard from '@/components/tasks/TaskCard.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import type { Task, TaskStatus } from '@/types';
import { statusLabels, statusTone, TASK_STATUSES, toneHex } from '@/utils/labels';

const props = withDefaults(
    defineProps<{ tasks: Task[]; projectName?: string; busyIds?: number[]; canCreate?: boolean; creating?: boolean }>(),
    { busyIds: () => [], canCreate: false, creating: false },
);

const emit = defineEmits<{
    open: [task: Task];
    move: [task: Task, status: TaskStatus];
    create: [title: string];
}>();

const dragged = ref<Task | null>(null);
const hovered = ref<TaskStatus | null>(null);

const columns = computed(() =>
    TASK_STATUSES.map((status) => ({
        status,
        tasks: props.tasks.filter((task) => task.status === status),
    })),
);

function canDrop(status: TaskStatus): boolean {
    return dragged.value !== null && dragged.value.allowed_transitions.includes(status);
}

function isLocked(status: TaskStatus): boolean {
    return dragged.value !== null && !canDrop(status) && dragged.value.status !== status;
}

function onDragStart(event: DragEvent, task: Task): void {
    dragged.value = task;

    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(task.id));
    }
}

function onDragOver(event: DragEvent, status: TaskStatus): void {
    if (canDrop(status)) {
        event.preventDefault();

        if (event.dataTransfer) {
            event.dataTransfer.dropEffect = 'move';
        }

        hovered.value = status;
    }
}

function onDragLeave(event: DragEvent, status: TaskStatus): void {
    const next = event.relatedTarget as Node | null;

    if (!(event.currentTarget as HTMLElement).contains(next) && hovered.value === status) {
        hovered.value = null;
    }
}

function onDrop(status: TaskStatus): void {
    if (dragged.value && canDrop(status)) {
        emit('move', dragged.value, status);
    }

    reset();
}

function reset(): void {
    dragged.value = null;
    hovered.value = null;
}
</script>

<template>
    <div
        class="-mx-4 flex min-h-0 flex-1 snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 pb-2 sm:-mx-6 sm:scroll-px-6 sm:px-6 lg:mx-0 lg:snap-none lg:px-0"
    >
        <section
            v-for="column in columns"
            :key="column.status"
            :aria-label="`${statusLabels[column.status]}, ${column.tasks.length} tareas`"
            :class="[
                'flex max-h-full w-[85vw] shrink-0 snap-start flex-col rounded-2xl bg-grey-500/8 transition-colors sm:w-[300px] xl:w-auto xl:min-w-[232px] xl:flex-1',
                hovered === column.status ? 'bg-primary/8 ring-2 ring-primary/48 ring-inset' : '',
                isLocked(column.status) ? 'opacity-48' : '',
            ]"
            @dragover="onDragOver($event, column.status)"
            @dragleave="onDragLeave($event, column.status)"
            @drop.prevent="onDrop(column.status)"
        >
            <header class="flex shrink-0 items-center gap-2 px-4 pt-4 pb-3">
                <span class="size-2.5 rounded-full" :style="{ backgroundColor: toneHex[statusTone[column.status]] }" />
                <h2 class="flex-1 text-sm font-bold">{{ statusLabels[column.status] }}</h2>
                <IconLock
                    v-if="isLocked(column.status)"
                    class="size-4 text-ink-mute"
                    aria-label="Transición no permitida"
                />
                <UiLabel size="sm">{{ column.tasks.length }}</UiLabel>
            </header>

            <div class="flex min-h-24 flex-1 flex-col gap-3 overflow-y-auto px-3 pb-3">
                <TransitionGroup move-class="transition-transform duration-200">
                    <TaskCard
                        v-for="task in column.tasks"
                        :key="task.id"
                        :task="task"
                        :project-name="projectName"
                        draggable
                        :busy="busyIds.includes(task.id)"
                        :dragging="dragged?.id === task.id"
                        @open="emit('open', $event)"
                        @dragstart="onDragStart($event, task)"
                        @dragend="reset"
                    />
                </TransitionGroup>
                <p
                    v-if="column.tasks.length === 0 && !(canCreate && column.status === 'pendiente')"
                    class="rounded-xl border border-dashed border-line-strong px-4 py-6 text-center text-xs text-ink-mute"
                >
                    {{ dragged && canDrop(column.status) ? 'Suelta aquí' : 'Sin tareas' }}
                </p>
                <QuickAddTask
                    v-if="canCreate && column.status === 'pendiente'"
                    :busy="creating"
                    @create="emit('create', $event)"
                />
            </div>
        </section>
    </div>
</template>
