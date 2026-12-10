import { nextTick, onBeforeUnmount, watch, type Ref } from 'vue';

let lockCount = 0;

export function useOverlay(open: () => boolean, panel: Ref<HTMLElement | null>, onClose: () => void): void {
    let previousFocus: HTMLElement | null = null;
    let locked = false;

    function onKeydown(event: KeyboardEvent): void {
        if (event.key === 'Escape') {
            event.stopPropagation();
            onClose();
        }
    }

    function lock(): void {
        if (!locked) {
            locked = true;
            lockCount++;
            document.body.style.overflow = 'hidden';
        }
    }

    function unlock(): void {
        if (locked) {
            locked = false;
            lockCount = Math.max(0, lockCount - 1);

            if (lockCount === 0) {
                document.body.style.overflow = '';
            }
        }
    }

    watch(
        open,
        async (isOpen) => {
            if (isOpen) {
                previousFocus = document.activeElement as HTMLElement | null;
                document.addEventListener('keydown', onKeydown);
                lock();
                await nextTick();
                panel.value?.focus();
            } else {
                document.removeEventListener('keydown', onKeydown);
                unlock();
                previousFocus?.focus();
            }
        },
        { immediate: true },
    );

    onBeforeUnmount(() => {
        document.removeEventListener('keydown', onKeydown);
        unlock();
    });
}
