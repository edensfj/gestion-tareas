<script setup lang="ts">
import { onClickOutside, useEventListener } from '@vueuse/core';
import { nextTick, ref, useTemplateRef } from 'vue';

const props = withDefaults(defineProps<{ align?: 'left' | 'right'; width?: string; label?: string }>(), {
    align: 'right',
    width: 'w-48',
    label: 'Opciones',
});

const GAP = 6;
const MARGIN = 8;

const open = ref(false);
const placement = ref<'bottom' | 'top'>('bottom');
const position = ref<Record<string, string>>({});
const root = useTemplateRef<HTMLElement>('root');
const panel = useTemplateRef<HTMLElement>('panel');

onClickOutside(root, () => close(), { ignore: [panel] });

function updatePosition(): void {
    const trigger = root.value?.getBoundingClientRect();

    if (!trigger) {
        return;
    }

    const panelHeight = panel.value?.offsetHeight ?? 0;
    const panelWidth = panel.value?.offsetWidth ?? 0;
    const spaceBelow = window.innerHeight - trigger.bottom;
    const spaceAbove = trigger.top;

    placement.value = spaceBelow < panelHeight + GAP + MARGIN && spaceAbove > spaceBelow ? 'top' : 'bottom';

    const top =
        placement.value === 'bottom'
            ? Math.min(trigger.bottom + GAP, window.innerHeight - panelHeight - MARGIN)
            : Math.max(trigger.top - panelHeight - GAP, MARGIN);

    const preferredLeft = props.align === 'right' ? trigger.right - panelWidth : trigger.left;
    const left = Math.min(Math.max(preferredLeft, MARGIN), window.innerWidth - panelWidth - MARGIN);

    position.value = { top: `${Math.max(top, MARGIN)}px`, left: `${left}px` };
}

async function toggle(): Promise<void> {
    if (open.value) {
        close();
        return;
    }

    open.value = true;
    await nextTick();
    updatePosition();
}

function close(): void {
    open.value = false;
}

useEventListener(
    window,
    'scroll',
    () => {
        if (open.value) {
            updatePosition();
        }
    },
    { capture: true, passive: true },
);

useEventListener(window, 'resize', () => {
    if (open.value) {
        updatePosition();
    }
});
</script>

<template>
    <div ref="root" class="relative inline-flex" @keydown.esc.stop="close">
        <slot name="trigger" :toggle="toggle" :open="open" />
        <Teleport to="body">
            <Transition
                enter-active-class="transition-[opacity,transform] duration-150 ease-out"
                enter-from-class="scale-95 opacity-0"
                leave-active-class="transition-[opacity,transform] duration-100 ease-in"
                leave-to-class="scale-95 opacity-0"
            >
                <div
                    v-if="open"
                    ref="panel"
                    role="menu"
                    :aria-label="label"
                    :style="position"
                    :class="[
                        'fixed z-[70] rounded-xl bg-paper p-1 shadow-dropdown ring-1 ring-line',
                        placement === 'bottom' ? 'origin-top' : 'origin-bottom',
                        width,
                    ]"
                    @click.stop
                    @keydown.esc.stop="close"
                >
                    <slot :close="close" />
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
