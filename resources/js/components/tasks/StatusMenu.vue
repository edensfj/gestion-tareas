<script setup lang="ts">
import IconChevron from '~icons/material-symbols/keyboard-arrow-down-rounded';
import BaseSpinner from '@/components/ui/BaseSpinner.vue';
import DropdownMenu from '@/components/ui/DropdownMenu.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import type { TaskStatus } from '@/types';
import { softTone, statusLabels, statusTone, toneHex } from '@/utils/labels';

defineProps<{ status: TaskStatus; transitions: TaskStatus[]; loading?: boolean }>();
const emit = defineEmits<{ change: [status: TaskStatus] }>();
</script>

<template>
    <DropdownMenu align="left" width="w-56" label="Cambiar estado">
        <template #trigger="{ toggle, open }">
            <button
                type="button"
                :class="[
                    'inline-flex h-8 items-center gap-1.5 rounded-lg px-2.5 text-xs font-bold tracking-wide uppercase transition',
                    softTone[statusTone[status]],
                    transitions.length ? 'hover:brightness-95' : 'cursor-default',
                ]"
                :aria-expanded="open"
                :disabled="loading || transitions.length === 0"
                aria-haspopup="menu"
                @click="toggle"
            >
                <BaseSpinner v-if="loading" class="size-3.5" />
                {{ statusLabels[status] }}
                <IconChevron v-if="transitions.length" class="size-3.5" />
            </button>
        </template>
        <template #default="{ close }">
            <p class="px-2 pt-1.5 pb-1 text-[11px] font-bold tracking-wider text-ink-mute uppercase">Mover a</p>
            <MenuItem
                v-for="target in transitions"
                :key="target"
                @select="
                    close();
                    emit('change', target);
                "
            >
                <span class="size-2 rounded-full" :style="{ backgroundColor: toneHex[statusTone[target]] }" />
                {{ statusLabels[target] }}
            </MenuItem>
        </template>
    </DropdownMenu>
</template>
