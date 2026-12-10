<script setup lang="ts">
import { reactive, ref, watch } from 'vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseInput from '@/components/ui/BaseInput.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import BaseSelect from '@/components/ui/BaseSelect.vue';
import BaseTextarea from '@/components/ui/BaseTextarea.vue';
import { rules, useValidation } from '@/composables/useValidation';
import { projectsApi } from '@/services/api';
import { errorMessage } from '@/services/http';
import { useNotificationStore } from '@/stores/notifications';
import type { Project, ProjectPayload } from '@/types';
import { projectStatusOptions } from '@/utils/labels';

const props = defineProps<{ open: boolean; project: Project | null }>();
const emit = defineEmits<{ close: []; saved: [project: Project] }>();

const notify = useNotificationStore();
const saving = ref(false);

const form = reactive<ProjectPayload>({ name: '', description: '', status: 'activo' });

const { errors, validate, validateField, setServerErrors, clear } = useValidation(form, {
    name: [rules.required('El nombre del proyecto es obligatorio.'), rules.minLength(3), rules.maxLength(150)],
    description: [rules.maxLength(2000)],
});

watch(
    () => props.open,
    (open) => {
        if (open) {
            form.name = props.project?.name ?? '';
            form.description = props.project?.description ?? '';
            form.status = props.project?.status ?? 'activo';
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
        const payload: ProjectPayload = {
            name: form.name.trim(),
            description: form.description?.trim() || null,
            status: form.status,
        };
        const saved = props.project
            ? await projectsApi.update(props.project.id, payload)
            : await projectsApi.create(payload);

        notify.success(props.project ? 'Proyecto actualizado.' : 'Proyecto creado.');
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
    <BaseModal :open="open" :title="project ? 'Editar proyecto' : 'Nuevo proyecto'" @close="emit('close')">
        <form id="project-form" class="space-y-6 pt-2" novalidate @submit.prevent="submit">
            <BaseInput
                v-model="form.name"
                label="Nombre"
                required
                :error="errors.name"
                placeholder="Ej: Portal de clientes"
                @blur="validateField('name')"
            />
            <BaseTextarea v-model="form.description" label="Descripción" :error="errors.description" />
            <BaseSelect v-model="form.status" label="Estado" :options="projectStatusOptions" :error="errors.status" />
        </form>
        <template #footer>
            <BaseButton variant="outlined" @click="emit('close')">Cancelar</BaseButton>
            <BaseButton type="submit" form="project-form" :loading="saving">
                {{ project ? 'Guardar cambios' : 'Crear proyecto' }}
            </BaseButton>
        </template>
    </BaseModal>
</template>
