<script setup lang="ts">
import StatusLabel from '@/components/tasks/StatusLabel.vue';
import type { TaskLog } from '@/types';
import { formatDateTime } from '@/utils/dates';
import { statusTone, toneHex } from '@/utils/labels';

defineProps<{ logs: TaskLog[] }>();
</script>

<template>
    <ol class="relative">
        <li v-for="(log, index) in logs" :key="log.id" class="relative flex gap-4 pb-6 last:pb-0">
            <div class="flex flex-col items-center">
                <span
                    class="mt-1 size-3 shrink-0 rounded-full"
                    :style="{ backgroundColor: log.to_status ? toneHex[statusTone[log.to_status]] : '#919EAB' }"
                    aria-hidden="true"
                />
                <span v-if="index < logs.length - 1" class="mt-1 w-px flex-1 bg-line-strong" aria-hidden="true" />
            </div>
            <div class="min-w-0 flex-1 pb-1">
                <p class="text-sm">
                    <span class="font-semibold">{{ log.user?.name ?? 'Sistema' }}</span>
                    <span class="text-ink-soft">
                        {{ log.action === 'created' ? ' creó la tarea' : ' cambió el estado' }}
                    </span>
                </p>
                <div v-if="log.action !== 'created'" class="mt-1.5 flex flex-wrap items-center gap-1.5">
                    <StatusLabel v-if="log.from_status" :status="log.from_status" size="sm" />
                    <span class="text-ink-mute" aria-hidden="true">→</span>
                    <span class="sr-only">a</span>
                    <StatusLabel v-if="log.to_status" :status="log.to_status" size="sm" />
                </div>
                <p class="mt-1 text-xs text-ink-mute">{{ formatDateTime(log.created_at) }}</p>
            </div>
        </li>
        <li v-if="logs.length === 0" class="py-6 text-center text-sm text-ink-mute">Sin actividad registrada.</li>
    </ol>
</template>
