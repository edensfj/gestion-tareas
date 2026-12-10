<script setup lang="ts">
import { RouterLink, type RouteLocationRaw } from 'vue-router';

defineProps<{ title: string; crumbs?: { label: string; to?: RouteLocationRaw }[]; compact?: boolean }>();
</script>

<template>
    <div :class="['flex flex-wrap items-center gap-x-4 gap-y-3', compact ? 'mb-4' : 'mb-6 lg:mb-10']">
        <div class="min-w-0 flex-1 basis-56">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <h1
                    :class="[
                        'font-heading font-bold tracking-tight',
                        compact ? 'text-xl sm:text-2xl' : 'text-2xl sm:text-[28px]',
                    ]"
                >
                    {{ title }}
                </h1>
                <slot name="badge" />
            </div>
            <nav v-if="crumbs?.length" aria-label="Ruta de navegación" class="mt-1.5">
                <ol class="flex flex-wrap items-center gap-x-3 text-sm">
                    <li v-for="(crumb, index) in crumbs" :key="crumb.label" class="flex items-center gap-3">
                        <span v-if="index > 0" class="size-1 rounded-full bg-ink-mute" aria-hidden="true" />
                        <RouterLink v-if="crumb.to" :to="crumb.to" class="text-ink hover:underline">
                            {{ crumb.label }}
                        </RouterLink>
                        <span v-else class="text-ink-mute" aria-current="page">{{ crumb.label }}</span>
                    </li>
                </ol>
            </nav>
        </div>
        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
