<script setup lang="ts" generic="V extends string">
import UiLabel from '@/components/ui/UiLabel.vue';
import type { TabItem } from '@/types';

defineProps<{ tabs: TabItem<V>[]; label: string }>();

const model = defineModel<V>({ required: true });
</script>

<template>
    <div class="overflow-x-auto" role="tablist" :aria-label="label">
        <div class="flex min-w-max gap-6 px-5 shadow-[inset_0_-2px_0_0_var(--line)] sm:gap-10">
            <button
                v-for="tab in tabs"
                :key="tab.value"
                type="button"
                role="tab"
                :aria-selected="model === tab.value"
                :class="[
                    'flex h-12 items-center gap-2 border-b-2 text-sm font-semibold transition-colors',
                    model === tab.value ? 'border-ink text-ink' : 'border-transparent text-ink-soft hover:text-ink',
                ]"
                @click="model = tab.value"
            >
                {{ tab.label }}
                <UiLabel
                    v-if="tab.count !== undefined"
                    :tone="tab.tone ?? 'default'"
                    :variant="model === tab.value ? 'filled' : 'soft'"
                >
                    {{ tab.count }}
                </UiLabel>
            </button>
        </div>
    </div>
</template>
