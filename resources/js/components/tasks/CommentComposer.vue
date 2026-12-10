<script setup lang="ts">
import { ref } from 'vue';
import IconSend from '~icons/material-symbols/send-rounded';
import BaseSpinner from '@/components/ui/BaseSpinner.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import { tasksApi } from '@/services/api';
import { errorMessage } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import type { Comment } from '@/types';

const props = defineProps<{ taskId: number }>();
const emit = defineEmits<{ added: [comment: Comment] }>();

const auth = useAuthStore();
const body = ref('');
const error = ref<string | null>(null);
const sending = ref(false);

async function submit(): Promise<void> {
    const text = body.value.trim();

    if (text.length < 2) {
        error.value = 'El comentario debe tener al menos 2 caracteres.';
        return;
    }

    if (text.length > 2000) {
        error.value = 'El comentario no debe superar 2000 caracteres.';
        return;
    }

    sending.value = true;
    error.value = null;

    try {
        emit('added', await tasksApi.addComment(props.taskId, text));
        body.value = '';
    } catch (caught) {
        error.value = errorMessage(caught);
    } finally {
        sending.value = false;
    }
}
</script>

<template>
    <form class="flex items-start gap-3" novalidate @submit.prevent="submit">
        <UserAvatar :user="auth.user" size="sm" class="mt-1.5" />
        <div class="min-w-0 flex-1">
            <div
                :class="[
                    'flex items-end gap-1 rounded-xl border bg-paper pr-1.5 transition-colors focus-within:border-ink',
                    error ? 'border-error' : 'border-line-strong',
                ]"
            >
                <label for="comment-body" class="sr-only">Escribe un comentario</label>
                <textarea
                    id="comment-body"
                    v-model="body"
                    rows="1"
                    placeholder="Escribe un comentario…"
                    class="block field-sizing-content max-h-40 min-h-11 flex-1 resize-none bg-transparent px-3.5 py-2.5 text-sm outline-none placeholder:text-ink-mute focus-visible:outline-none"
                    :aria-invalid="!!error"
                    @keydown.enter.ctrl.prevent="submit"
                    @keydown.enter.meta.prevent="submit"
                />
                <button
                    type="submit"
                    class="mb-1.5 flex size-8 shrink-0 items-center justify-center rounded-full text-primary transition hover:bg-primary/8 disabled:text-ink-mute"
                    :disabled="sending || body.trim().length === 0"
                    aria-label="Enviar comentario"
                >
                    <BaseSpinner v-if="sending" class="size-4" />
                    <IconSend v-else class="size-5" />
                </button>
            </div>
            <p v-if="error" class="mt-1 px-1 text-xs text-error" role="alert">{{ error }}</p>
            <p v-else class="mt-1 px-1 text-[11px] text-ink-mute">Ctrl + Enter para enviar</p>
        </div>
    </form>
</template>
