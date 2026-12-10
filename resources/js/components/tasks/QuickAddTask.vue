<script setup lang="ts">
import { nextTick, ref, useTemplateRef } from 'vue';
import IconAdd from '~icons/material-symbols/add-rounded';
import BaseButton from '@/components/ui/BaseButton.vue';

const props = defineProps<{ busy?: boolean }>();
const emit = defineEmits<{ create: [title: string] }>();

const editing = ref(false);
const title = ref('');
const error = ref<string | null>(null);
const field = useTemplateRef<HTMLTextAreaElement>('field');

async function start(): Promise<void> {
    editing.value = true;
    await nextTick();
    field.value?.focus();
}

function cancel(): void {
    editing.value = false;
    title.value = '';
    error.value = null;
}

function submit(): void {
    const value = title.value.replace(/\s+/g, ' ').trim();

    if (value.length < 3) {
        error.value = 'El título debe tener al menos 3 caracteres.';
        return;
    }

    if (!props.busy) {
        emit('create', value);
        title.value = '';
        error.value = null;
    }
}
</script>

<template>
    <div v-if="editing" class="rounded-xl bg-surface p-3 shadow-card">
        <label for="quick-add" class="sr-only">Título de la nueva tarea</label>
        <textarea
            id="quick-add"
            ref="field"
            v-model="title"
            rows="3"
            maxlength="200"
            placeholder="¿Qué hay que hacer?"
            :aria-invalid="!!error"
            :class="[
                'block field-sizing-content max-h-48 min-h-20 w-full resize-none rounded-lg border bg-transparent px-3 py-2 text-sm leading-relaxed font-semibold outline-none placeholder:font-normal placeholder:text-ink-mute focus-visible:outline-none',
                error ? 'border-error' : 'border-line-strong focus:border-ink',
            ]"
            @input="error = null"
            @keydown.enter.ctrl.prevent="submit"
            @keydown.enter.meta.prevent="submit"
            @keydown.esc.stop="cancel"
        />
        <p v-if="error" class="mt-1 text-xs text-error" role="alert">{{ error }}</p>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
            <span class="text-[11px] text-ink-mute">Ctrl + Enter para crear · Esc para cancelar</span>
            <div class="ml-auto flex gap-1">
                <BaseButton size="sm" variant="text" @click="cancel">Cancelar</BaseButton>
                <BaseButton size="sm" :loading="busy" @click="submit">Crear</BaseButton>
            </div>
        </div>
    </div>
    <button
        v-else
        type="button"
        class="flex h-10 w-full items-center gap-2 rounded-lg px-2 text-sm font-semibold text-ink-soft transition-colors hover:bg-grey-500/8 hover:text-ink"
        @click="start"
    >
        <IconAdd class="size-5" />
        Añadir tarea
    </button>
</template>
