# Guía de contribución

## Flujo de ramas

- `main`: rama estable, siempre desplegable.
- `develop`: integración de funcionalidades.
- `feature/<descripcion-corta>`: nuevas funcionalidades (desde `develop`).
- `fix/<descripcion-corta>`: correcciones.
- `chore/<descripcion-corta>`: configuración, dependencias o tooling.

Cada cambio entra por Pull Request hacia `develop`, con al menos una revisión aprobada y el pipeline de calidad en verde.

## Commits

Se usa [Conventional Commits](https://www.conventionalcommits.org/es/):

```
<tipo>(<alcance>): <descripción en imperativo>
```

Tipos: `feat`, `fix`, `refactor`, `test`, `docs`, `style`, `chore`, `perf`.

Ejemplos:

```
feat(tasks): validar transiciones de estado
fix(kanban): revertir movimiento si la API responde con error
test(auth): cubrir login con credenciales inválidas
```

## Antes de abrir un Pull Request

```bash
php artisan test
vendor/bin/pint --test
pnpm run type-check
pnpm run lint:check
pnpm run format:check
```

## Convenciones

### Backend

- Validación siempre en Form Requests, con mensajes en español.
- Autorización en Policies; el middleware `role:` solo para restricciones por rol a nivel de ruta.
- Respuestas mediante API Resources.
- Estados y prioridades como enums de PHP en `app/Enums`.
- Toda nueva regla de negocio debe tener un test Feature.

### Frontend

- Componentes con `<script setup lang="ts">` y props/emits tipados.
- Llamadas HTTP solo a través de `services/api.ts`.
- Reutilizar los componentes de `components/ui` antes de crear nuevos.
- Clases de Tailwind ordenadas por Prettier (`prettier-plugin-tailwindcss`).
- Cada vista debe manejar estados de carga, error y vacío.
