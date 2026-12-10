<script setup lang="ts">
import { computed } from 'vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import type { User } from '@/types';

const props = withDefaults(
    defineProps<{
        users: User[];
        max?: number;
        size?: 'xs' | 'sm' | 'md';
        selectable?: boolean;
        selected?: number | '';
    }>(),
    { max: 4, size: 'sm', selectable: false, selected: '' },
);

const emit = defineEmits<{ select: [userId: number | ''] }>();

const visible = computed(() => props.users.slice(0, props.max));
const extra = computed(() => props.users.length - visible.value.length);
const extraSize = { xs: 'size-6 text-[10px]', sm: 'size-8 text-xs', md: 'size-10 text-sm' } as const;

function toggle(userId: number): void {
    emit('select', props.selected === userId ? '' : userId);
}
</script>

<template>
    <div
        :class="['flex items-center', size === 'xs' ? '-space-x-1' : '-space-x-2']"
        :role="selectable ? 'group' : undefined"
        aria-label="Miembros"
    >
        <template v-for="user in visible" :key="user.id">
            <button
                v-if="selectable"
                type="button"
                :aria-pressed="selected === user.id"
                :title="`Filtrar por ${user.name}`"
                :class="[
                    'relative rounded-full bg-paper ring-2 transition-transform hover:z-10 hover:-translate-y-0.5',
                    selected === user.id ? 'z-10 ring-primary' : 'ring-paper',
                ]"
                @click="toggle(user.id)"
            >
                <UserAvatar :user="user" :size="size" />
            </button>
            <span v-else class="relative rounded-full bg-paper ring-2 ring-paper">
                <UserAvatar :user="user" :size="size" />
            </span>
        </template>
        <span
            v-if="extra > 0"
            :class="[
                'relative inline-flex items-center justify-center rounded-full bg-primary-lighter font-bold text-primary-dark ring-2 ring-paper',
                extraSize[size],
            ]"
        >
            +{{ extra }}
        </span>
    </div>
</template>
