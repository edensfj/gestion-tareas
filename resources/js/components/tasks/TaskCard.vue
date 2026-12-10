<script setup lang="ts">
import IconComments from '~icons/material-symbols/chat-bubble-outline-rounded';
import DueDate from '@/components/tasks/DueDate.vue';
import PriorityIcon from '@/components/tasks/PriorityIcon.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import type { Task } from '@/types';
import { taskKey } from '@/utils/labels';

defineProps<{ task: Task; projectName?: string; draggable?: boolean; busy?: boolean; dragging?: boolean }>();

const emit = defineEmits<{ open: [task: Task] }>();
</script>

<template>
    <article
        :draggable="draggable"
        :aria-busy="busy"
        :aria-label="task.title"
        tabindex="0"
        :class="[
            'group relative rounded-xl bg-surface p-4 shadow-card transition-all outline-none hover:shadow-z8 focus-visible:ring-2 focus-visible:ring-primary',
            draggable ? 'cursor-grab active:cursor-grabbing' : 'cursor-pointer',
            busy ? 'pointer-events-none opacity-60' : '',
            dragging ? 'rotate-2 opacity-40' : '',
        ]"
        @click="emit('open', task)"
        @keydown.enter="emit('open', task)"
    >
        <h3
            :class="[
                'line-clamp-3 text-sm leading-snug font-semibold',
                task.status === 'completada' ? 'text-ink-soft' : 'text-ink',
            ]"
        >
            {{ task.title }}
        </h3>

        <div class="mt-3 flex items-center gap-2">
            <DueDate :date="task.due_date" :completed="task.status === 'completada'" chip />
            <span
                v-if="task.comments_count"
                class="inline-flex items-center gap-0.5 text-xs font-semibold text-ink-mute"
            >
                <IconComments class="size-3.5" aria-hidden="true" />
                {{ task.comments_count }}
                <span class="sr-only">comentarios</span>
            </span>
        </div>

        <div class="mt-3 flex items-center justify-between gap-2">
            <div class="flex min-w-0 items-center gap-1.5">
                <PriorityIcon :priority="task.priority" />
                <span
                    :class="[
                        'truncate text-xs font-bold',
                        task.status === 'completada' ? 'text-ink-mute line-through' : 'text-ink-soft',
                    ]"
                >
                    {{ taskKey(projectName ?? task.project?.name, task.id) }}
                </span>
            </div>
            <UserAvatar :user="task.assignee" size="xs" />
        </div>
    </article>
</template>
