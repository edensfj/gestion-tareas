<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseInput from '@/components/ui/BaseInput.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import BaseSelect from '@/components/ui/BaseSelect.vue';
import { rules, useValidation } from '@/composables/useValidation';
import { usersApi } from '@/services/api';
import { errorMessage } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useNotificationStore } from '@/stores/notifications';
import type { SelectOption, User, UserRole } from '@/types';

const props = defineProps<{ open: boolean; user: User | null }>();
const emit = defineEmits<{ close: []; saved: [user: User] }>();

const auth = useAuthStore();
const notify = useNotificationStore();
const saving = ref(false);

const roleOptions: SelectOption<UserRole>[] = [
    { value: 'member', label: 'Miembro' },
    { value: 'admin', label: 'Administrador' },
];

const form = reactive<{ name: string; email: string; role: UserRole; password: string; is_active: boolean }>({
    name: '',
    email: '',
    role: 'member',
    password: '',
    is_active: true,
});

const isSelf = computed(() => props.user !== null && props.user.id === auth.user?.id);

const { errors, validate, validateField, setServerErrors, clear } = useValidation(form, {
    name: [rules.required('El nombre es obligatorio.'), rules.minLength(3), rules.maxLength(120)],
    email: [rules.required('El correo electrónico es obligatorio.'), rules.email()],
    password: [
        (value) =>
            props.user !== null ||
            (typeof value === 'string' && value.trim() !== '') ||
            'La contraseña es obligatoria.',
        (value) =>
            typeof value !== 'string' ||
            value.length === 0 ||
            value.length >= 8 ||
            'La contraseña debe tener al menos 8 caracteres.',
    ],
});

watch(
    () => props.open,
    (open) => {
        if (open) {
            form.name = props.user?.name ?? '';
            form.email = props.user?.email ?? '';
            form.role = props.user?.role ?? 'member';
            form.password = '';
            form.is_active = props.user?.is_active ?? true;
            clear();
        }
    },
    { immediate: true },
);

async function submit(): Promise<void> {
    if (!validate()) {
        return;
    }

    saving.value = true;

    try {
        const payload = {
            name: form.name.trim(),
            email: form.email.trim(),
            role: form.role,
            is_active: form.is_active,
            ...(form.password ? { password: form.password } : {}),
        };
        const saved = props.user ? await usersApi.update(props.user.id, payload) : await usersApi.create(payload);

        notify.success(props.user ? 'Usuario actualizado.' : 'Usuario creado.');
        emit('saved', saved);
        emit('close');
    } catch (error) {
        if (!setServerErrors(error)) {
            notify.error(errorMessage(error));
        }
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <BaseModal :open="open" :title="user ? 'Editar usuario' : 'Nuevo usuario'" @close="emit('close')">
        <form id="user-form" class="space-y-6 pt-2" novalidate @submit.prevent="submit">
            <BaseInput
                v-model="form.name"
                label="Nombre completo"
                required
                autocomplete="off"
                :error="errors.name"
                @blur="validateField('name')"
            />
            <BaseInput
                v-model="form.email"
                label="Correo electrónico"
                type="email"
                required
                autocomplete="off"
                :error="errors.email"
                @blur="validateField('email')"
            />
            <div class="grid gap-6 sm:grid-cols-2">
                <BaseSelect
                    v-model="form.role"
                    label="Rol"
                    :options="roleOptions"
                    :disabled="isSelf"
                    :error="errors.role"
                />
                <BaseInput
                    v-model="form.password"
                    :label="user ? 'Nueva contraseña' : 'Contraseña'"
                    type="password"
                    autocomplete="new-password"
                    :required="!user"
                    :hint="user ? 'Déjala vacía para mantener la actual.' : 'Mínimo 8 caracteres.'"
                    :error="errors.password"
                    @blur="validateField('password')"
                />
            </div>
            <label
                :class="[
                    'flex items-start gap-3 rounded-xl border border-dashed border-line-strong p-4',
                    isSelf ? 'opacity-60' : 'cursor-pointer',
                ]"
            >
                <input
                    v-model="form.is_active"
                    type="checkbox"
                    class="mt-0.5 size-5 accent-primary"
                    :disabled="isSelf"
                />
                <span>
                    <span class="block text-sm font-semibold">Cuenta activa</span>
                    <span class="block text-xs text-ink-soft">
                        {{
                            isSelf
                                ? 'No puedes desactivar tu propia cuenta ni quitarte el rol de administrador.'
                                : 'Si la desactivas, la sesión del usuario se cerrará de inmediato.'
                        }}
                    </span>
                </span>
            </label>
            <p v-if="errors.is_active" class="text-xs text-error" role="alert">{{ errors.is_active }}</p>
        </form>
        <template #footer>
            <BaseButton variant="outlined" @click="emit('close')">Cancelar</BaseButton>
            <BaseButton type="submit" form="user-form" :loading="saving">
                {{ user ? 'Guardar cambios' : 'Crear usuario' }}
            </BaseButton>
        </template>
    </BaseModal>
</template>
