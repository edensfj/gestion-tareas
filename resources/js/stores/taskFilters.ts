import { useLocalStorage } from '@vueuse/core';
import { defineStore } from 'pinia';
import { computed } from 'vue';
import type { TaskFilters } from '@/types';

const defaults: Required<Pick<TaskFilters, 'status' | 'priority' | 'project_id' | 'assigned_to' | 'search' | 'sort'>> =
    {
        status: '',
        priority: '',
        project_id: '',
        assigned_to: '',
        search: '',
        sort: '-created_at',
    };

export const useTaskFiltersStore = defineStore('taskFilters', () => {
    const filters = useLocalStorage<TaskFilters>('gt_task_filters', { ...defaults }, { mergeDefaults: true });

    const activeCount = computed(
        () =>
            (['status', 'priority', 'project_id', 'assigned_to', 'search'] as const).filter(
                (key) => filters.value[key] !== '' && filters.value[key] !== undefined,
            ).length,
    );

    function reset(): void {
        filters.value = { ...defaults };
    }

    return { filters, activeCount, reset };
});
