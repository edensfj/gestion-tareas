# Gestión de Tareas de Equipo

Aplicación SPA para gestionar proyectos y tareas de equipos de trabajo: tablero Kanban con drag & drop, comentarios, log de actividad, notificaciones en cola y actualizaciones en tiempo real.

## Stack

| Capa | Tecnología |
| --- | --- |
| Backend | PHP 8.3+ · Laravel 13 · JWT (`php-open-source-saver/jwt-auth`) |
| Frontend | Vue 3 (Composition API, `<script setup lang="ts">`) · TypeScript estricto · Pinia · Vue Router |
| Estilos | Tailwind CSS 4 (responsive + dark mode) |
| Base de datos | MariaDB 10.11 |
| Build | Vite 8 · pnpm |
| Tiempo real | Laravel Reverb + Laravel Echo |
| Calidad | PHPUnit · Laravel Pint · ESLint · Prettier · vue-tsc |

## Requisitos

- PHP 8.3+ con `pdo_mysql`
- Composer 2
- Node.js 22+ y pnpm 10+
- MariaDB 10.6+ (o MySQL 8)

## Instalación

```bash
git clone <repo> gestion-tareas && cd gestion-tareas
cp .env.example .env
```

Configura en `.env` las credenciales de base de datos y genera las llaves de Reverb (`REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`) con cualquier valor aleatorio. Luego:

```bash
mysql -uroot -e "CREATE DATABASE gestion_tareas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
composer run setup
```

`composer run setup` instala dependencias, genera `APP_KEY` y `JWT_SECRET`, ejecuta migraciones con seeders y compila el frontend.

## Ejecución en desarrollo

```bash
composer run dev
```

Levanta en paralelo: servidor HTTP (`:8000`), worker de colas, servidor Reverb (`:8080`) y Vite. Abre http://localhost:8000.

### Usuarios de demostración

Contraseña para todos: `password`

| Rol | Correo |
| --- | --- |
| Administrador | admin@qvox.test |
| Miembro | carlos@qvox.test |
| Miembro | valentina@qvox.test |
| Miembro | andres@qvox.test |
| Miembro (desactivado) | sofia@qvox.test |

## Modelo de datos

- **users**: `role` (`admin` \| `member`), `is_active`, `avatar` opcional.
- **projects**: `status` (`activo` \| `archivado`), `owner_id` → users.
- **tasks**: `status` (`pendiente` \| `en_progreso` \| `en_revision` \| `completada`), `priority` (`baja` \| `media` \| `alta` \| `critica`), `project_id`, `assigned_to` (nullable), `due_date`, `completed_at`, soft deletes.
- **comments**: `task_id`, `user_id`, `body`.
- **task_logs**: historial de actividad (`created`, `status_changed`) con `from_status` / `to_status`.

Índices compuestos en `tasks(project_id, status)`, `tasks(assigned_to, status)`, `comments(task_id, created_at)` y `task_logs(task_id, created_at)`, además de `priority`, `due_date` y `projects.status`, alineados con los filtros y ordenamientos de la API.

Los valores de estado y prioridad están modelados como *backed enums* de PHP (`app/Enums`) y se castean en los modelos.

## Flujo de estados

Las tarjetas se mueven libremente entre `pendiente`, `en_progreso`, `en_revision` y `completada`. El endpoint solo rechaza estados inexistentes o mover una tarea al estado en el que ya está. La regla vive en `TaskStatus::allowedTransitions()` y la valida `ChangeTaskStatusRequest`; el frontend usa `allowed_transitions` de cada tarea para resaltar solo las columnas válidas del Kanban.

## Autorización

- Middleware `role:admin` (`EnsureUserHasRole`) protege la creación, edición y eliminación de proyectos, y la creación y eliminación de tareas.
- Middleware `active` (`EnsureUserIsActive`) en todas las rutas autenticadas: si la cuenta fue desactivada, invalida el token y responde `403` con `code: account_disabled`. Un usuario desactivado tampoco puede iniciar sesión.
- La gestión de usuarios (listar, crear, editar rol, activar/desactivar) es solo para administradores; un admin no puede quitarse su propio rol ni desactivarse.
- Policies (`ProjectPolicy`, `TaskPolicy`): el admin gestiona todo; un miembro solo ve y gestiona las tareas asignadas a él (editar, cambiar estado, comentar) y no puede reasignarlas ni moverlas de proyecto.

## API (`/api/v1`)

| Método | Ruta | Descripción |
| --- | --- | --- |
| POST | `/auth/login` | Login, devuelve JWT |
| GET | `/auth/me` | Usuario autenticado |
| POST | `/auth/refresh` · `/auth/logout` | Refrescar / invalidar token |
| GET | `/dashboard` | Contadores, próximas a vencer y estadísticas |
| GET | `/projects?search=&status=&page=` | Listado paginado |
| POST/PUT/DELETE | `/projects/{id}` | CRUD (admin) |
| GET | `/tasks?status=&priority=&project_id=&assigned_to=&search=&sort=` | Listado paginado con filtros |
| POST/PUT/DELETE | `/tasks/{id}` | CRUD |
| PATCH | `/tasks/{id}/status` | Cambio de estado con validación de transición |
| GET/POST | `/tasks/{id}/comments` | Comentarios |
| GET | `/tasks/export` | Exportación CSV con los filtros activos |
| GET | `/users?search=&role=&status=` | Listado paginado con contadores por estado (admin) |
| POST/PATCH | `/users/{id}` | Crear usuario, cambiar rol o activar/desactivar (admin) |

Todos los errores de validación se devuelven en español (Form Requests con `messages()` y `lang/es`).

## Eventos, colas y tiempo real

1. `PATCH /tasks/{id}/status` dispara `TaskStatusChanged`.
2. El listener `RecordTaskStatusChange` (`ShouldQueue`, driver `database`) registra el cambio en `task_logs`, escribe en el log y envía `TaskStatusChangedNotification` por correo (driver `log`) al responsable del proyecto y al asignado.
3. `TaskBoardUpdated` se emite por Reverb en el canal privado `projects.{id}`; el tablero Kanban de otros usuarios se actualiza en vivo.
4. `UserAccessChanged` se emite al instante al crear o editar un usuario, en su canal privado `App.Models.User.{id}` y en el canal `users` (solo admins). Si al usuario le cambian el rol, la sesión abierta se actualiza sin recargar: el menú y los permisos cambian, y si estaba en una página solo para admins ve un aviso de "sin acceso". Si lo desactivan, su sesión se cierra y vuelve al login con el motivo.

Los canales privados se autorizan con el mismo JWT en `POST /api/broadcasting/auth` (`routes/channels.php`): `projects.{id}` para admins o miembros con tareas en el proyecto, `users` solo para admins.

Para ver las notificaciones simuladas revisa `storage/logs/laravel.log`.

## Frontend

```
resources/js
├── components
│   ├── ui          BaseInput, BaseSelect, BaseTextarea, BaseButton, BaseModal, DataTable, PaginationBar…
│   ├── tasks       KanbanBoard, TaskCard, TaskModal, TaskComments, TaskActivity, TaskFiltersBar…
│   ├── projects    ProjectFormModal
│   ├── dashboard   StatCard, StatusDoughnut, CompletionChart (Chart.js)
│   └── layout      AppLayout, GlobalSearch, ThemeToggle
├── composables     useAsync, useValidation, useTheme
├── services        http (axios + JWT), api (endpoints tipados), echo (Reverb)
├── stores          auth, notifications, taskFilters (persistido), lookups
├── types           interfaces de dominio (User, Project, Task, Comment…)
└── views           Login, Dashboard, Projects, ProjectDetail, Tasks
```

## Calidad

```bash
php artisan test          # 25 tests (Feature + Unit)
vendor/bin/pint           # estilo PHP
pnpm run type-check       # vue-tsc
pnpm run lint             # ESLint
pnpm run format:check     # Prettier
```

## Funcionalidades adicionales implementadas

- Tiempo real con Laravel Reverb en el tablero Kanban.
- Dashboard con gráficas (Chart.js): distribución por estado y productividad de 14 días.
- Exportación de tareas a CSV respetando los filtros.
- Pruebas automatizadas de creación de tareas, cambio de estado, autorización, eventos y notificaciones.
- Búsqueda global con debounce (`Ctrl + K`).
- Dark mode con Tailwind, persistido y respetando la preferencia del sistema.
- Drag & drop nativo en el Kanban con actualización optimista y reversión ante errores.
