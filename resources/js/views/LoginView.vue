<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import IconEye from '~icons/material-symbols/visibility-rounded';
import IconEyeClosed from '~icons/material-symbols/visibility-off-rounded';
import IconTasks from '~icons/material-symbols/checklist-rounded';
import ThemeToggle from '@/components/layout/ThemeToggle.vue';
import AlertMessage from '@/components/ui/AlertMessage.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseInput from '@/components/ui/BaseInput.vue';
import { rules, useValidation } from '@/composables/useValidation';
import { errorMessage } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import type { LoginPayload } from '@/types';

const auth = useAuthStore();
const router = useRouter();
const route = useRoute();

const form = reactive<LoginPayload>({ email: '', password: '' });
const submitting = ref(false);
const generalError = ref<string | null>(null);
const showPassword = ref(false);

const sessionExpired = computed(() => route.query.expired === '1');
const accountDisabled = computed(() => route.query.reason === 'disabled');

const { errors, validate, validateField, setServerErrors } = useValidation(form, {
    email: [rules.required('El correo electrónico es obligatorio.'), rules.email()],
    password: [
        rules.required('La contraseña es obligatoria.'),
        rules.minLength(6, 'La contraseña debe tener al menos 6 caracteres.'),
    ],
});

async function submit(): Promise<void> {
    generalError.value = null;

    if (!validate()) {
        return;
    }

    submitting.value = true;

    try {
        await auth.login({ email: form.email.trim(), password: form.password });
        const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/dashboard';
        await router.replace(redirect.startsWith('/') ? redirect : '/dashboard');
    } catch (error) {
        if (!setServerErrors(error)) {
            generalError.value = errorMessage(error);
        }
    } finally {
        submitting.value = false;
    }
}

const demoUsers = [
    { label: 'Administrador', email: 'admin@qvox.test' },
    { label: 'Miembro', email: 'carlos@qvox.test' },
];

function fillDemo(email: string): void {
    form.email = email;
    form.password = 'password';
}
</script>

<template>
    <div class="flex min-h-dvh">
        <section
            class="relative hidden w-[480px] shrink-0 flex-col items-center justify-center gap-10 overflow-hidden bg-grey-500/8 px-12 lg:flex xl:w-[560px]"
            aria-hidden="true"
        >
            <div class="absolute -top-24 -left-24 size-72 rounded-full bg-primary/16 blur-3xl" />
            <div class="absolute -right-16 -bottom-24 size-72 rounded-full bg-info/16 blur-3xl" />
            <div class="relative text-center">
                <h2 class="font-heading text-[32px] leading-tight font-bold">Hola, bienvenido de nuevo</h2>
                <p class="mt-3 text-ink-soft">
                    Organiza el trabajo de tu equipo con tableros, prioridades y actividad en tiempo real.
                </p>
            </div>
            <div class="relative grid w-full max-w-sm grid-cols-3 gap-3">
                <div
                    v-for="(column, index) in [
                        { title: 'Pendiente', color: 'bg-grey-500', cards: 3 },
                        { title: 'En progreso', color: 'bg-info', cards: 2 },
                        { title: 'Completada', color: 'bg-success', cards: 1 },
                    ]"
                    :key="index"
                    class="rounded-xl bg-grey-500/8 p-2.5"
                >
                    <div class="mb-2 flex items-center gap-1.5">
                        <span :class="['size-2 rounded-full', column.color]" />
                        <span class="text-[10px] font-bold">{{ column.title }}</span>
                    </div>
                    <div class="space-y-2">
                        <div v-for="card in column.cards" :key="card" class="rounded-lg bg-surface p-2 shadow-card">
                            <div class="h-1.5 w-4/5 rounded-full bg-grey-500/24" />
                            <div class="mt-1.5 h-1.5 w-1/2 rounded-full bg-grey-500/16" />
                            <div class="mt-2.5 flex items-center justify-between">
                                <span class="h-2.5 w-6 rounded bg-primary/24" />
                                <span class="size-3.5 rounded-full bg-warning/48" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <main class="relative flex flex-1 flex-col">
            <header class="flex h-16 items-center justify-between px-4 sm:px-6 lg:h-[72px] lg:px-10">
                <span class="flex items-center gap-2.5">
                    <span class="flex size-9 items-center justify-center rounded-xl bg-primary text-white shadow-z8">
                        <IconTasks class="size-5" />
                    </span>
                    <span class="font-heading text-lg font-extrabold tracking-tight">Gestión de Tareas</span>
                </span>
                <ThemeToggle />
            </header>

            <div class="flex flex-1 items-center justify-center px-4 pt-6 pb-16 sm:px-6">
                <div class="w-full max-w-[420px]">
                    <div class="mb-10">
                        <h1 class="font-heading text-2xl font-bold">Inicia sesión en tu cuenta</h1>
                        <p class="mt-2 text-sm text-ink-soft">Ingresa tus credenciales para continuar.</p>
                    </div>

                    <AlertMessage tone="info" class="mb-6">
                        <p>
                            Usa una cuenta de demostración. Contraseña:
                            <strong>password</strong>
                        </p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <button
                                v-for="demo in demoUsers"
                                :key="demo.email"
                                type="button"
                                class="rounded-md bg-paper/72 px-2 py-1 text-xs font-semibold text-ink transition hover:bg-paper"
                                @click="fillDemo(demo.email)"
                            >
                                {{ demo.label }}
                            </button>
                        </div>
                    </AlertMessage>

                    <AlertMessage v-if="accountDisabled && !generalError" class="mb-6">
                        Tu cuenta fue desactivada por un administrador. Si crees que es un error, contáctalo.
                    </AlertMessage>
                    <AlertMessage v-if="sessionExpired && !generalError" tone="info" class="mb-6">
                        Tu sesión expiró. Vuelve a iniciar sesión.
                    </AlertMessage>
                    <AlertMessage v-if="generalError" class="mb-6">{{ generalError }}</AlertMessage>

                    <form class="space-y-6" novalidate @submit.prevent="submit">
                        <BaseInput
                            v-model="form.email"
                            label="Correo electrónico"
                            type="email"
                            autocomplete="email"
                            placeholder="tu@empresa.com"
                            required
                            :error="errors.email"
                            @blur="validateField('email')"
                        />
                        <BaseInput
                            v-model="form.password"
                            label="Contraseña"
                            :type="showPassword ? 'text' : 'password'"
                            autocomplete="current-password"
                            placeholder="6+ caracteres"
                            required
                            :error="errors.password"
                            @blur="validateField('password')"
                        >
                            <template #end>
                                <button
                                    type="button"
                                    class="flex size-9 items-center justify-center rounded-full text-ink-soft hover:bg-hover"
                                    :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                                    :aria-pressed="showPassword"
                                    @click="showPassword = !showPassword"
                                >
                                    <component :is="showPassword ? IconEye : IconEyeClosed" class="size-5" />
                                </button>
                            </template>
                        </BaseInput>
                        <BaseButton type="submit" size="lg" block :loading="submitting">Iniciar sesión</BaseButton>
                    </form>
                </div>
            </div>
        </main>
    </div>
</template>
