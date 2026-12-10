<script setup lang="ts">
import { useLocalStorage } from '@vueuse/core';
import { computed, onMounted, ref, watch } from 'vue';
import { RouterView, useRoute } from 'vue-router';
import IconMenu from '~icons/material-symbols/menu-rounded';
import AccountMenu from '@/components/layout/AccountMenu.vue';
import ForbiddenState from '@/components/layout/ForbiddenState.vue';
import NavSidebar from '@/components/layout/NavSidebar.vue';
import SearchDialog from '@/components/layout/SearchDialog.vue';
import ThemeToggle from '@/components/layout/ThemeToggle.vue';
import { useAccessWatcher } from '@/composables/useAccessWatcher';
import { useAuthStore } from '@/stores/auth';
import { useLookupStore } from '@/stores/lookups';

const route = useRoute();
const lookups = useLookupStore();
const auth = useAuthStore();
const { version } = useAccessWatcher();
const mini = useLocalStorage('gt_nav_mini', false);
const mobileOpen = ref(false);

const forbidden = computed(() => route.meta.admin === true && !auth.isAdmin);
const fullHeight = computed(() => route.meta.fullHeight === true && !forbidden.value);

watch(
    () => route.fullPath,
    () => {
        mobileOpen.value = false;
    },
);

onMounted(() => {
    void lookups.load().catch(() => undefined);
});
</script>

<template>
    <div class="min-h-dvh">
        <a
            href="#main"
            class="sr-only z-[70] rounded-lg bg-primary px-3 py-2 text-white focus:not-sr-only focus:fixed focus:top-2 focus:left-2"
        >
            Saltar al contenido
        </a>

        <aside
            :class="[
                'fixed inset-y-0 left-0 z-30 hidden border-r border-dashed border-line bg-canvas transition-[width] duration-200 lg:block',
                mini ? 'w-[88px]' : 'w-[280px]',
            ]"
        >
            <NavSidebar :mini="mini" @toggle="mini = !mini" />
        </aside>

        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            leave-active-class="transition-opacity duration-150"
            leave-to-class="opacity-0"
        >
            <div
                v-if="mobileOpen"
                class="fixed inset-0 z-40 bg-grey-800/48 lg:hidden"
                aria-hidden="true"
                @click="mobileOpen = false"
            />
        </Transition>
        <Transition
            enter-active-class="transition-transform duration-200 ease-out"
            enter-from-class="-translate-x-full"
            leave-active-class="transition-transform duration-150 ease-in"
            leave-to-class="-translate-x-full"
        >
            <aside v-if="mobileOpen" class="fixed inset-y-0 left-0 z-50 w-[280px] bg-paper shadow-dropdown lg:hidden">
                <NavSidebar :mini="false" mobile />
            </aside>
        </Transition>

        <div
            :class="[
                'flex flex-col transition-[padding] duration-200',
                fullHeight ? 'h-dvh overflow-hidden' : 'min-h-dvh',
                mini ? 'lg:pl-[88px]' : 'lg:pl-[280px]',
            ]"
        >
            <header
                class="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-2 bg-canvas/80 px-4 backdrop-blur-md sm:px-6 lg:h-[72px] lg:px-10"
            >
                <button
                    type="button"
                    class="-ml-2 rounded-full p-2 text-ink-soft hover:bg-hover lg:hidden"
                    aria-label="Abrir menú"
                    :aria-expanded="mobileOpen"
                    @click="mobileOpen = true"
                >
                    <IconMenu class="size-6" />
                </button>
                <SearchDialog />
                <div class="ml-auto flex items-center gap-1 sm:gap-2">
                    <ThemeToggle />
                    <AccountMenu />
                </div>
            </header>

            <main
                id="main"
                :class="[
                    'w-full flex-1 px-4 sm:px-6 lg:px-10',
                    fullHeight ? 'flex min-h-0 flex-col overflow-hidden pt-2 pb-4' : 'pt-2 pb-16',
                ]"
            >
                <ForbiddenState v-if="forbidden" />
                <RouterView v-else :key="`${route.path}-${version}`" />
            </main>
        </div>
    </div>
</template>
