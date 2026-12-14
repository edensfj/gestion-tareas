export type UserRole = 'admin' | 'member';
export type ProjectStatus = 'activo' | 'archivado';
export type TaskStatus = 'pendiente' | 'en_progreso' | 'en_revision' | 'completada';
export type TaskPriority = 'baja' | 'media' | 'alta' | 'critica';

export interface User {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    avatar: string | null;
    is_active?: boolean;
    open_tasks_count?: number;
    created_at?: string;
}

export type UserStatus = 'active' | 'inactive';

export interface UserFilters {
    search?: string;
    role?: UserRole | '';
    status?: UserStatus | '';
    page?: number;
    per_page?: number;
}

export interface UserPayload {
    name: string;
    email: string;
    role: UserRole;
    password?: string | null;
    is_active?: boolean;
}

export type UserAccessAction = 'created' | 'updated' | 'activated' | 'deactivated' | 'role_changed';

export interface UserAccessEvent {
    action: UserAccessAction;
    user: User;
}

export interface Project {
    id: number;
    name: string;
    description: string | null;
    status: ProjectStatus;
    owner_id: number;
    owner?: User;
    members?: User[];
    tasks_count?: number;
    completed_tasks_count?: number;
    created_at: string;
    updated_at: string;
}

export interface Comment {
    id: number;
    body: string;
    task_id: number;
    user_id: number;
    user?: User;
    created_at: string;
}

export interface TaskLog {
    id: number;
    task_id: number;
    action: 'created' | 'status_changed';
    from_status: TaskStatus | null;
    to_status: TaskStatus | null;
    user?: User | null;
    created_at: string;
}

export interface Task {
    id: number;
    title: string;
    description: string | null;
    status: TaskStatus;
    priority: TaskPriority;
    project_id: number;
    assigned_to: number | null;
    due_date: string | null;
    completed_at: string | null;
    is_overdue: boolean;
    allowed_transitions: TaskStatus[];
    project?: Project;
    assignee?: User | null;
    comments?: Comment[];
    logs?: TaskLog[];
    comments_count?: number;
    created_at: string;
    updated_at: string;
}

export interface PaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
}

export interface Paginated<T> {
    data: T[];
    meta: PaginationMeta;
}

export type StatusCounts<K extends string> = Record<K | 'all', number>;

export interface CountedPage<T, K extends string> extends Paginated<T> {
    counts: StatusCounts<K>;
}

export interface Resource<T> {
    data: T;
}

export interface LoginPayload {
    email: string;
    password: string;
}

export interface AuthResponse {
    access_token: string;
    token_type: 'bearer';
    expires_in: number;
    user: User;
}

export interface ProjectFilters {
    search?: string;
    status?: ProjectStatus | '';
    page?: number;
    per_page?: number;
}

export type DueFilter = 'today' | 'overdue';

export interface TaskFilters {
    status?: TaskStatus | '';
    priority?: TaskPriority | '';
    project_id?: number | '';
    assigned_to?: number | '';
    due?: DueFilter | '';
    search?: string;
    sort?: string;
    page?: number;
    per_page?: number;
}

export interface ProjectPayload {
    name: string;
    description: string | null;
    status: ProjectStatus;
}

export interface TaskPayload {
    title: string;
    description: string | null;
    priority: TaskPriority;
    project_id: number | null;
    assigned_to: number | null;
    due_date: string | null;
}

export interface DashboardStats {
    by_status: Record<TaskStatus, number>;
    by_priority: Record<TaskPriority, number>;
    completed_per_day: { date: string; total: number }[];
    overdue: number;
    due_soon: Task[];
    total: number;
    workload_type: 'assignee' | 'project';
    workload: WorkloadItem[];
}

export interface WorkloadItem {
    id: number;
    label: string;
    avatar: string | null;
    open: number;
    completed: number;
}

export type Tone = 'default' | 'primary' | 'secondary' | 'info' | 'success' | 'warning' | 'error';

export interface SelectOption<T extends string | number = string | number> {
    value: T;
    label: string;
}

export type ValidationErrors = Record<string, string[]>;

export interface TableColumn<T> {
    key: keyof T | string;
    label: string;
    class?: string;
    align?: 'left' | 'right' | 'center';
}

export interface TabItem<V extends string = string> {
    value: V;
    label: string;
    count?: number;
    tone?: Tone;
}

export type ToastType = 'success' | 'error' | 'info';

export interface Toast {
    id: number;
    type: ToastType;
    message: string;
}
