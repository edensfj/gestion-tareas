<script setup lang="ts" generic="T extends { id: number | string }">
import EmptyState from '@/components/ui/EmptyState.vue';
import type { TableColumn } from '@/types';

withDefaults(
    defineProps<{
        columns: TableColumn<T>[];
        rows: T[];
        loading?: boolean;
        emptyTitle?: string;
        emptyDescription?: string;
        caption?: string;
        clickable?: boolean;
        dense?: boolean;
        stickyHeader?: boolean;
    }>(),
    { loading: false, emptyTitle: 'Sin resultados', clickable: false, dense: false, stickyHeader: false },
);

const emit = defineEmits<{ rowClick: [row: T] }>();

const alignClass = { left: 'text-left', right: 'text-right', center: 'text-center' } as const;

function cellValue(row: T, key: TableColumn<T>['key']): unknown {
    return (row as Record<string, unknown>)[String(key)];
}
</script>

<template>
    <div class="relative">
        <div v-if="loading && rows.length === 0" class="divide-y divide-dashed divide-line" aria-busy="true">
            <div v-for="n in 6" :key="n" class="flex items-center gap-4 px-5 py-4">
                <div class="size-10 animate-pulse rounded-full bg-grey-500/16" />
                <div class="flex-1 space-y-2">
                    <div class="h-3 w-1/3 animate-pulse rounded bg-grey-500/16" />
                    <div class="h-3 w-1/5 animate-pulse rounded bg-grey-500/12" />
                </div>
                <div class="h-6 w-20 animate-pulse rounded-md bg-grey-500/12" />
            </div>
        </div>

        <EmptyState v-else-if="rows.length === 0" :title="emptyTitle" :description="emptyDescription" class="py-16" />

        <template v-else>
            <div :class="['hidden overflow-x-auto md:block', loading ? 'opacity-60 transition-opacity' : '']">
                <table class="w-full min-w-[720px] text-sm">
                    <caption v-if="caption" class="sr-only">{{ caption }}</caption>
                    <thead :class="stickyHeader ? 'sticky top-0 z-10' : ''">
                        <tr class="bg-neutral">
                            <th
                                v-for="column in columns"
                                :key="String(column.key)"
                                scope="col"
                                :class="[
                                    'px-4 py-3.5 text-[13px] font-semibold whitespace-nowrap text-ink-soft first:pl-5 last:pr-5',
                                    alignClass[column.align ?? 'left'],
                                    column.class,
                                ]"
                            >
                                {{ column.label }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in rows"
                            :key="row.id"
                            :class="[
                                'border-b border-dashed border-line last:border-0',
                                clickable ? 'cursor-pointer transition-colors hover:bg-hover' : '',
                            ]"
                            :tabindex="clickable ? 0 : undefined"
                            @click="clickable && emit('rowClick', row)"
                            @keydown.enter="clickable && emit('rowClick', row)"
                        >
                            <td
                                v-for="column in columns"
                                :key="String(column.key)"
                                :class="[
                                    'px-4 align-middle first:pl-5 last:pr-5',
                                    dense ? 'py-2' : 'py-4',
                                    alignClass[column.align ?? 'left'],
                                    column.class,
                                ]"
                            >
                                <slot
                                    :name="`cell-${String(column.key)}`"
                                    :row="row"
                                    :value="cellValue(row, column.key)"
                                >
                                    {{ cellValue(row, column.key) ?? '—' }}
                                </slot>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <ul :class="['divide-y divide-dashed divide-line md:hidden', loading ? 'opacity-60' : '']">
                <li
                    v-for="row in rows"
                    :key="row.id"
                    :class="['px-4 py-3.5', clickable ? 'cursor-pointer active:bg-hover' : '']"
                    :tabindex="clickable ? 0 : undefined"
                    @click="clickable && emit('rowClick', row)"
                    @keydown.enter="clickable && emit('rowClick', row)"
                >
                    <slot name="mobile" :row="row">
                        <dl class="space-y-1.5 text-sm">
                            <div v-for="column in columns" :key="String(column.key)" class="flex justify-between gap-3">
                                <dt class="text-ink-soft">{{ column.label }}</dt>
                                <dd class="text-right">
                                    <slot
                                        :name="`cell-${String(column.key)}`"
                                        :row="row"
                                        :value="cellValue(row, column.key)"
                                    >
                                        {{ cellValue(row, column.key) ?? '—' }}
                                    </slot>
                                </dd>
                            </div>
                        </dl>
                    </slot>
                </li>
            </ul>
        </template>
    </div>
</template>
