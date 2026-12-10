import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import { projectsApi, usersApi } from '@/services/api';
import { useAuthStore } from '@/stores/auth';
import type { Project, SelectOption, User } from '@/types';

export const useLookupStore = defineStore('lookups', () => {
    const projects = ref<Project[]>([]);
    const users = ref<User[]>([]);
    const loaded = ref(false);

    const projectOptions = computed<SelectOption<number>[]>(() =>
        projects.value.map((project) => ({ value: project.id, label: project.name })),
    );

    const activeProjectOptions = computed<SelectOption<number>[]>(() =>
        projects.value
            .filter((project) => project.status === 'activo')
            .map((project) => ({ value: project.id, label: project.name })),
    );

    const userOptions = computed<SelectOption<number>[]>(() =>
        users.value.map((user) => ({ value: user.id, label: user.name })),
    );

    async function load(force = false): Promise<void> {
        if (loaded.value && !force) {
            return;
        }

        const auth = useAuthStore();
        const [projectPage, userList] = await Promise.all([
            projectsApi.list({ per_page: 100 }),
            auth.isAdmin
                ? usersApi.list({ status: 'active', per_page: 100 }).then((page) => page.data)
                : Promise.resolve<User[]>([]),
        ]);

        projects.value = projectPage.data;
        users.value = userList;
        loaded.value = true;
    }

    function reset(): void {
        projects.value = [];
        users.value = [];
        loaded.value = false;
    }

    return { projects, users, projectOptions, activeProjectOptions, userOptions, load, reset };
});
