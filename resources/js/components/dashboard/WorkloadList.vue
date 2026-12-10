<script setup lang="ts">
import ProjectAvatar from '@/components/projects/ProjectAvatar.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import type { WorkloadItem } from '@/types';

defineProps<{ items: WorkloadItem[]; type: 'assignee' | 'project' }>();

function percent(item: WorkloadItem): number {
    const total = item.open + item.completed;
    return total > 0 ? Math.round((item.completed / total) * 100) : 0;
}
</script>

<template>
    <ul class="space-y-5">
        <li v-for="item in items" :key="item.id" class="flex items-center gap-3">
            <UserAvatar
                v-if="type === 'assignee'"
                :user="{ id: item.id, name: item.label, avatar: item.avatar }"
                size="md"
            />
            <ProjectAvatar v-else :id="item.id" :name="item.label" />
            <div class="min-w-0 flex-1">
                <div class="flex items-baseline justify-between gap-2">
                    <p class="truncate text-sm font-semibold">{{ item.label }}</p>
                    <p class="shrink-0 text-xs text-ink-soft">
                        <span class="font-bold text-ink">{{ item.open }}</span>
                        abiertas
                    </p>
                </div>
                <div
                    class="mt-2 h-1.5 overflow-hidden rounded-full bg-grey-500/16"
                    role="progressbar"
                    :aria-valuenow="percent(item)"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    :aria-label="`${item.label}: ${percent(item)}% completado`"
                >
                    <div
                        class="h-full rounded-full bg-primary transition-[width] duration-700"
                        :style="{ width: `${percent(item)}%` }"
                    />
                </div>
                <p class="mt-1 text-[11px] text-ink-mute">{{ item.completed }} completadas · {{ percent(item) }}%</p>
            </div>
        </li>
        <li v-if="items.length === 0" class="py-6 text-center text-sm text-ink-mute">Sin datos todavía.</li>
    </ul>
</template>
