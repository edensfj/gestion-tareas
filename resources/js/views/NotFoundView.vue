<script setup lang="ts">
import { RouterLink } from 'vue-router';
</script>

<template>
    <main class="flex min-h-dvh flex-col items-center justify-center px-4 py-16 text-center">
        <h1 class="font-heading text-3xl font-bold">¡Lo sentimos, página no encontrada!</h1>
        <p class="mt-4 max-w-md text-ink-soft">
            No pudimos encontrar la página que buscas. ¿Quizás escribiste mal la URL? Revisa la ortografía.
        </p>
        <p
            class="my-12 font-heading text-[120px] leading-none font-extrabold text-primary/24 sm:text-[160px]"
            aria-hidden="true"
        >
            404
        </p>
        <RouterLink
            :to="{ name: 'dashboard' }"
            class="inline-flex h-12 items-center rounded-lg bg-grey-800 px-6 text-[15px] font-bold text-white transition hover:bg-grey-700 dark:bg-white dark:text-grey-800 dark:hover:bg-grey-300"
        >
            Volver al inicio
        </RouterLink>
    </main>
</template>
