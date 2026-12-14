# Gestión de Tareas de Equipo

SPA para gestionar proyectos y tareas en equipo: tablero Kanban, comentarios, historial de actividad y actualizaciones en tiempo real.

## Stack

- **Backend:** PHP 8.5.12 · Laravel 13 · JWT · Laravel Reverb
- **Frontend:** Vue 3 + TypeScript · Pinia · Tailwind CSS 4 · Vite
- **Base de datos:** MariaDB 10.11
- **Paquetes:** Composer y pnpm

## Requisitos

- PHP 8.5.12 con `pdo_mysql` (o `pdo_sqlite` si usas SQLite)
- Composer 2
- Node.js 22+ y pnpm
- MariaDB 10.6+, MySQL 8 o SQLite 3

## Instalación

### 1. Dependencias y archivo de entorno

```bash
composer install
pnpm install
cp .env.example .env
php artisan key:generate   # llena APP_KEY
php artisan jwt:secret     # llena JWT_SECRET
```

### 2. Configurar `.env`

**URL de la app:**

```env
APP_URL=http://localhost:8000
```

**Base de datos**, según el motor que uses:

MariaDB (por defecto):

```env
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gestion_tareas
DB_USERNAME=root
DB_PASSWORD=
```

MySQL: igual que MariaDB, cambiando `DB_CONNECTION=mysql`.

SQLite (sin servidor de base de datos):

```env
DB_CONNECTION=sqlite
```

Borra o comenta las demás líneas `DB_*`. Usa el archivo `database/database.sqlite`, que se crea en el paso 3.

**WebSocket (Reverb).** Los valores los inventas tú, porque Reverb corre en tu máquina:

```env
REVERB_APP_ID=123456
REVERB_APP_KEY=clave-local
REVERB_APP_SECRET=secreto-local
REVERB_HOST="localhost"
REVERB_PORT=8080
REVERB_SCHEME=http
```

Las variables `VITE_REVERB_*` ya toman estos valores; no hace falta tocarlas.

Cola, broadcasting y correo ya vienen configurados (`QUEUE_CONNECTION=database`, `BROADCAST_CONNECTION=reverb`, `MAIL_MAILER=log`).

### 3. Crear la base de datos

MariaDB o MySQL:

```bash
mysql -uroot -e "CREATE DATABASE gestion_tareas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
```

SQLite:

```bash
touch database/database.sqlite
```

### 4. Migrar, sembrar datos y compilar

```bash
php artisan migrate --seed
php artisan storage:link
pnpm run build
```

Para reiniciar la base de datos con datos de prueba: `php artisan migrate:fresh --seed`.

Si cambias algo en `.env` con la app corriendo: `php artisan config:clear`. Si cambias `REVERB_*`, vuelve a compilar el frontend.

## Ejecución

Cada comando en su propia terminal:

```bash
php artisan serve        # app en http://localhost:8000
php artisan queue:work   # cola: historial, correos y eventos del tablero
php artisan reverb:start # WebSocket en :8080
pnpm run dev             # Vite
```

O todo junto con `composer run dev`.

## Usuarios de prueba

Contraseña: `password`

| Rol | Correo |
| --- | --- |
| Administrador | admin@qvox.test |
| Miembro | carlos@qvox.test, valentina@qvox.test, andres@qvox.test |
| Miembro desactivado | sofia@qvox.test |

## Qué hace

- **Roles:** el administrador gestiona proyectos, tareas y usuarios. El miembro solo ve y trabaja sus tareas asignadas.
- **Kanban:** las tarjetas se mueven libremente entre columnas con drag & drop.
- **Tareas:** filtros, paginación, comentarios, historial de cambios y exportación a Excel.
- **Tiempo real:** el tablero se actualiza en vivo. Si un admin cambia el rol o desactiva a un usuario, su sesión abierta se actualiza o se cierra al instante.
- **Notificaciones:** cada cambio de estado se registra y se notifica por correo desde una cola (ver `storage/logs/laravel.log`).
- **Extras:** dashboard con gráficas, búsqueda global (`Ctrl + K`) y modo oscuro.

La API vive en `/api/v1` (rutas en `routes/api.php`) y responde los errores de validación en español.

## Calidad

```bash
php artisan test        # tests de Feature y Unit
vendor/bin/pint         # estilo PHP
pnpm run type-check     # vue-tsc
pnpm run lint           # ESLint
pnpm run format:check   # Prettier
```
