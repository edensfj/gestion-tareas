<script setup lang="ts">
import { useId } from 'vue';
import IconLeft from '~icons/material-symbols/chevron-left-rounded';
import IconRight from '~icons/material-symbols/chevron-right-rounded';
import type { PaginationMeta } from '@/types';

withDefaults(defineProps<{ meta: PaginationMeta; perPageOptions?: number[] }>(), {
    perPageOptions: () => [10, 15, 25, 50],
});

const emit = defineEmits<{ page: [page: number]; perPage: [perPage: number] }>();

const id = useId();
</script>

<template>
    <nav
        class="flex flex-wrap items-center justify-end gap-x-6 gap-y-2 border-t border-line px-3 py-2 text-sm"
        aria-label="Paginación"
    >
        <div class="flex items-center gap-2">
            <label :for="id" class="text-ink-soft">Filas por página:</label>
            <select
                :id="id"
                :value="meta.per_page"
                class="cursor-pointer rounded-md bg-transparent py-1 pr-1 font-semibold outline-none"
                @change="emit('perPage', Number(($event.target as HTMLSelectElement).value))"
            >
                <option v-for="option in perPageOptions" :key="option" :value="option" class="bg-paper">
                    {{ option }}
                </option>
            </select>
        </div>
        <p class="tabular-nums">{{ meta.from ?? 0 }}–{{ meta.to ?? 0 }} de {{ meta.total }}</p>
        <div class="flex items-center">
            <button
                type="button"
                class="rounded-full p-2 hover:bg-hover disabled:text-ink-mute disabled:hover:bg-transparent"
                :disabled="meta.current_page <= 1"
                aria-label="Página anterior"
                @click="emit('page', meta.current_page - 1)"
            >
                <IconLeft class="size-5" />
            </button>
            <button
                type="button"
                class="rounded-full p-2 hover:bg-hover disabled:text-ink-mute disabled:hover:bg-transparent"
                :disabled="meta.current_page >= meta.last_page"
                aria-label="Página siguiente"
                @click="emit('page', meta.current_page + 1)"
            >
                <IconRight class="size-5" />
            </button>
        </div>
    </nav>
</template>
