<script setup lang="ts">
import type { Comment } from '@/types';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import { formatDateTime } from '@/utils/dates';

defineProps<{ comments: Comment[] }>();
</script>

<template>
    <ul class="space-y-5">
        <li v-for="comment in comments" :key="comment.id" class="flex gap-3">
            <UserAvatar :user="comment.user" size="sm" />
            <div class="min-w-0 flex-1">
                <p class="flex flex-wrap items-baseline gap-x-2 text-sm">
                    <span class="font-semibold">{{ comment.user?.name }}</span>
                    <span class="text-xs text-ink-mute">{{ formatDateTime(comment.created_at) }}</span>
                </p>
                <p class="mt-1 text-sm break-words whitespace-pre-line text-ink-soft">{{ comment.body }}</p>
            </div>
        </li>
        <li v-if="comments.length === 0" class="py-6 text-center text-sm text-ink-mute">
            Aún no hay comentarios. Sé el primero en comentar.
        </li>
    </ul>
</template>
