<script setup lang="ts">
import { RouterLink } from 'vue-router';
import IconLock from '~icons/material-symbols/lock-person-outline-rounded';
</script>

<template>
    <section class="flex flex-col items-center justify-center px-4 py-20 text-center" aria-labelledby="forbidden-title">
        <span class="flex size-20 items-center justify-center rounded-full bg-error/16 text-error">
            <IconLock class="size-10" />
        </span>
        <h1 id="forbidden-title" class="mt-6 font-heading text-2xl font-bold">No tienes acceso a esta sección</h1>
        <p class="mt-2 max-w-md text-ink-soft">
            Esta página es solo para administradores. Si crees que es un error, pide a un administrador que revise tus
            permisos.
        </p>
        <RouterLink
            :to="{ name: 'dashboard' }"
            class="mt-8 inline-flex h-11 items-center rounded-lg bg-grey-800 px-5 text-sm font-bold text-white transition hover:bg-grey-700 dark:bg-white dark:text-grey-800 dark:hover:bg-grey-300"
        >
            Ir al dashboard
        </RouterLink>
    </section>
</template>
