<script setup lang="ts">
import { useRouter } from 'vue-router';
import IconLogout from '~icons/material-symbols/logout-rounded';
import DropdownMenu from '@/components/ui/DropdownMenu.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import { useAuthStore } from '@/stores/auth';
import { useLookupStore } from '@/stores/lookups';

const auth = useAuthStore();
const lookups = useLookupStore();
const router = useRouter();

async function logout(): Promise<void> {
    await auth.logout();
    lookups.reset();
    await router.push({ name: 'login' });
}
</script>

<template>
    <DropdownMenu width="w-64" label="Cuenta">
        <template #trigger="{ toggle, open }">
            <button
                type="button"
                class="rounded-full p-0.5 ring-2 ring-transparent transition hover:ring-primary/40"
                :aria-expanded="open"
                aria-label="Menú de cuenta"
                @click="toggle"
            >
                <UserAvatar :user="auth.user" size="md" />
            </button>
        </template>
        <template #default="{ close }">
            <div class="flex items-center gap-3 px-3 pt-3 pb-3">
                <UserAvatar :user="auth.user" size="md" />
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold">{{ auth.user?.name }}</p>
                    <p class="truncate text-xs text-ink-soft">{{ auth.user?.email }}</p>
                </div>
            </div>
            <div class="px-3 pb-3">
                <UiLabel :tone="auth.isAdmin ? 'primary' : 'info'">
                    {{ auth.isAdmin ? 'Administrador' : 'Miembro' }}
                </UiLabel>
            </div>
            <div class="border-t border-dashed border-line pt-1">
                <MenuItem
                    danger
                    @select="
                        close();
                        logout();
                    "
                >
                    <IconLogout class="size-5" />
                    Cerrar sesión
                </MenuItem>
            </div>
        </template>
    </DropdownMenu>
</template>
