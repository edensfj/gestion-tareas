<script setup lang="ts">
import { useDebounceFn, useEventListener } from '@vueuse/core';
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';
import { useRouter } from 'vue-router';
import IconSearch from '~icons/material-symbols/search-rounded';
import ProjectAvatar from '@/components/projects/ProjectAvatar.vue';
import StatusLabel from '@/components/tasks/StatusLabel.vue';
import BaseSpinner from '@/components/ui/BaseSpinner.vue';
import { useOverlay } from '@/composables/useOverlay';
import { projectsApi, tasksApi } from '@/services/api';
import type { Project, Task } from '@/types';
import { taskKey } from '@/utils/labels';

type Result = { kind: 'project'; item: Project } | { kind: 'task'; item: Task };

const router = useRouter();

const open = ref(false);
const query = ref('');
const loading = ref(false);
const tasks = ref<Task[]>([]);
const projects = ref<Project[]>([]);
const highlighted = ref(0);
const panel = useTemplateRef<HTMLElement>('panel');
const input = useTemplateRef<HTMLInputElement>('input');
let requestId = 0;

const results = computed<Result[]>(() => [
    ...projects.value.map((item) => ({ kind: 'project' as const, item })),
    ...tasks.value.map((item) => ({ kind: 'task' as const, item })),
]);

useOverlay(
    () => open.value,
    panel,
    () => close(),
);

useEventListener(document, 'keydown', (event: KeyboardEvent) => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        void show();
    }
});

async function show(): Promise<void> {
    open.value = true;
    await nextTick();
    input.value?.focus();
}

function close(): void {
    open.value = false;
    query.value = '';
    tasks.value = [];
    projects.value = [];
}

const search = useDebounceFn(async (term: string) => {
    const current = ++requestId;

    if (term.length < 2) {
        tasks.value = [];
        projects.value = [];
        loading.value = false;
        return;
    }

    try {
        const [taskPage, projectPage] = await Promise.all([
            tasksApi.list({ search: term, per_page: 6 }),
            projectsApi.list({ search: term, per_page: 3 }),
        ]);

        if (current === requestId) {
            tasks.value = taskPage.data;
            projects.value = projectPage.data;
            highlighted.value = 0;
        }
    } catch {
        if (current === requestId) {
            tasks.value = [];
            projects.value = [];
        }
    } finally {
        if (current === requestId) {
            loading.value = false;
        }
    }
}, 300);

watch(query, (term) => {
    loading.value = term.trim().length >= 2;
    void search(term.trim());
});

function go(result: Result | undefined): void {
    if (!result) {
        return;
    }

    close();

    if (result.kind === 'project') {
        void router.push({ name: 'project-detail', params: { id: result.item.id } });
    } else {
        void router.push({
            name: 'project-detail',
            params: { id: result.item.project_id },
            query: { tarea: result.item.id },
        });
    }
}

function move(step: number): void {
    const total = results.value.length;

    if (total > 0) {
        highlighted.value = (highlighted.value + step + total) % total;
    }
}

defineExpose({ show });
</script>

<template>
    <button
        type="button"
        class="flex h-10 items-center gap-2 rounded-xl px-2 text-ink-soft transition-colors hover:bg-hover sm:w-64 sm:bg-grey-500/8 sm:px-3"
        aria-label="Abrir búsqueda"
        @click="show"
    >
        <IconSearch class="size-5" />
        <span class="hidden text-sm sm:inline">Buscar…</span>
        <kbd
            class="ml-auto hidden rounded-md bg-surface px-1.5 py-0.5 text-[11px] font-bold text-ink shadow-z8 sm:inline"
        >
            Ctrl K
        </kbd>
    </button>

    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0"
            leave-active-class="transition duration-100 ease-in"
            leave-to-class="opacity-0"
        >
            <div v-if="open" class="fixed inset-0 z-50 flex justify-center px-4 pt-[10vh]">
                <div class="absolute inset-0 bg-grey-800/48 dark:bg-grey-900/72" aria-hidden="true" @click="close" />
                <div
                    ref="panel"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Búsqueda global"
                    tabindex="-1"
                    class="relative flex max-h-[70vh] w-full max-w-xl flex-col overflow-hidden rounded-2xl bg-paper shadow-dropdown outline-none"
                >
                    <div class="flex items-center gap-3 border-b border-line px-5">
                        <IconSearch class="size-5 text-ink-mute" />
                        <input
                            ref="input"
                            v-model="query"
                            type="search"
                            autocomplete="off"
                            placeholder="Buscar tareas y proyectos…"
                            class="h-16 flex-1 bg-transparent text-base outline-none placeholder:text-ink-mute focus-visible:outline-none"
                            role="combobox"
                            aria-controls="search-results"
                            :aria-expanded="results.length > 0"
                            @keydown.down.prevent="move(1)"
                            @keydown.up.prevent="move(-1)"
                            @keydown.enter.prevent="go(results[highlighted])"
                        />
                        <BaseSpinner v-if="loading" class="size-5 text-primary" />
                        <kbd class="rounded-md bg-grey-500/16 px-1.5 py-0.5 text-[11px] font-bold">Esc</kbd>
                    </div>

                    <div id="search-results" class="overflow-y-auto p-2" role="listbox">
                        <p v-if="query.trim().length < 2" class="px-3 py-8 text-center text-sm text-ink-mute">
                            Escribe al menos 2 caracteres para buscar.
                        </p>
                        <p
                            v-else-if="!loading && results.length === 0"
                            class="px-3 py-8 text-center text-sm text-ink-mute"
                        >
                            Sin resultados para “{{ query }}”.
                        </p>
                        <button
                            v-for="(result, index) in results"
                            :key="`${result.kind}-${result.item.id}`"
                            type="button"
                            role="option"
                            :aria-selected="highlighted === index"
                            :class="[
                                'flex w-full items-center gap-3 rounded-lg border border-dashed px-3 py-2.5 text-left transition-colors',
                                highlighted === index
                                    ? 'border-primary bg-primary/8'
                                    : 'border-transparent hover:bg-hover',
                            ]"
                            @mouseenter="highlighted = index"
                            @click="go(result)"
                        >
                            <template v-if="result.kind === 'project'">
                                <ProjectAvatar :id="result.item.id" :name="result.item.name" size="sm" />
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold">{{ result.item.name }}</span>
                                    <span class="block text-xs text-ink-soft">Proyecto</span>
                                </span>
                            </template>
                            <template v-else>
                                <span class="w-16 shrink-0 text-xs font-bold text-ink-mute">
                                    {{ taskKey(result.item.project?.name, result.item.id) }}
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold">{{ result.item.title }}</span>
                                    <span class="block truncate text-xs text-ink-soft">
                                        {{ result.item.project?.name }}
                                    </span>
                                </span>
                                <StatusLabel :status="result.item.status" />
                            </template>
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
