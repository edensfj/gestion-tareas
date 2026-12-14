import { http } from '@/services/http';
import type {
    AuthResponse,
    Comment,
    CountedPage,
    DashboardStats,
    LoginPayload,
    Project,
    ProjectFilters,
    ProjectPayload,
    ProjectStatus,
    Resource,
    Task,
    TaskFilters,
    TaskPayload,
    TaskStatus,
    User,
    UserFilters,
    UserPayload,
    UserStatus,
} from '@/types';

function cleanParams<T extends object>(params: T): Partial<T> {
    return Object.fromEntries(
        Object.entries(params).filter(([, value]) => value !== '' && value !== null && value !== undefined),
    ) as Partial<T>;
}

export const authApi = {
    async login(payload: LoginPayload): Promise<AuthResponse> {
        const { data } = await http.post<AuthResponse>('/auth/login', payload);
        return data;
    },
    async me(): Promise<User> {
        const { data } = await http.get<Resource<User>>('/auth/me');
        return data.data;
    },
    async logout(): Promise<void> {
        await http.post('/auth/logout');
    },
};

export const dashboardApi = {
    async stats(): Promise<DashboardStats> {
        const { data } = await http.get<Resource<DashboardStats>>('/dashboard');
        return data.data;
    },
};

export const projectsApi = {
    async list(filters: ProjectFilters = {}): Promise<CountedPage<Project, ProjectStatus>> {
        const { data } = await http.get<CountedPage<Project, ProjectStatus>>('/projects', {
            params: cleanParams(filters),
        });
        return data;
    },
    async get(id: number): Promise<Project> {
        const { data } = await http.get<Resource<Project>>(`/projects/${id}`);
        return data.data;
    },
    async create(payload: ProjectPayload): Promise<Project> {
        const { data } = await http.post<Resource<Project>>('/projects', payload);
        return data.data;
    },
    async update(id: number, payload: Partial<ProjectPayload>): Promise<Project> {
        const { data } = await http.put<Resource<Project>>(`/projects/${id}`, payload);
        return data.data;
    },
    async remove(id: number): Promise<void> {
        await http.delete(`/projects/${id}`);
    },
};

export const tasksApi = {
    async list(filters: TaskFilters = {}): Promise<CountedPage<Task, TaskStatus>> {
        const { data } = await http.get<CountedPage<Task, TaskStatus>>('/tasks', { params: cleanParams(filters) });
        return data;
    },
    async get(id: number): Promise<Task> {
        const { data } = await http.get<Resource<Task>>(`/tasks/${id}`);
        return data.data;
    },
    async create(payload: TaskPayload): Promise<Task> {
        const { data } = await http.post<Resource<Task>>('/tasks', payload);
        return data.data;
    },
    async update(id: number, payload: Partial<TaskPayload>): Promise<Task> {
        const { data } = await http.put<Resource<Task>>(`/tasks/${id}`, payload);
        return data.data;
    },
    async changeStatus(id: number, status: TaskStatus): Promise<Task> {
        const { data } = await http.patch<Resource<Task>>(`/tasks/${id}/status`, { status });
        return data.data;
    },
    async remove(id: number): Promise<void> {
        await http.delete(`/tasks/${id}`);
    },
    async addComment(taskId: number, body: string): Promise<Comment> {
        const { data } = await http.post<Resource<Comment>>(`/tasks/${taskId}/comments`, { body });
        return data.data;
    },
    async exportExcel(filters: TaskFilters = {}): Promise<Blob> {
        const { data } = await http.get<Blob>('/tasks/export', {
            params: cleanParams({ ...filters, page: undefined }),
            responseType: 'blob',
        });
        return data;
    },
};

export const usersApi = {
    async list(filters: UserFilters = {}): Promise<CountedPage<User, UserStatus>> {
        const { data } = await http.get<CountedPage<User, UserStatus>>('/users', { params: cleanParams(filters) });
        return data;
    },
    async create(payload: UserPayload): Promise<User> {
        const { data } = await http.post<Resource<User>>('/users', payload);
        return data.data;
    },
    async update(id: number, payload: Partial<UserPayload>): Promise<User> {
        const { data } = await http.patch<Resource<User>>(`/users/${id}`, payload);
        return data.data;
    },
};
