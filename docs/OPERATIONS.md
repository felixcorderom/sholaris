# Operacion de Scholaris

## Seguridad multi-centro

El centro activo se resuelve mediante `App\Support\CurrentSchool`. Las consultas,
escrituras y autorizaciones deben usar este servicio en lugar de leer
directamente `users.school_id` o la sesion.

La API utiliza Laravel Sanctum. Los clientes deben enviar un token Bearer valido
y solamente reciben informacion del centro activo del usuario. Los usuarios con
acceso a varios centros pueden seleccionarlo enviando el encabezado
`X-School-ID`.

## Verificacion

```bash
php composer.phar run test
php vendor/bin/pint --test
npm run build
```

El script de pruebas limpia primero la configuracion cacheada. Esto evita que
`RefreshDatabase` pueda apuntar accidentalmente a la base local. Los tests
corren contra `scholaris_test`, una base Postgres separada de `scholaris`
(ver `tests/TestCase.php`, que rechaza correr si no detecta una base con
sufijo `_test`) — `RefreshDatabase` migra y trunca esa base en cada corrida.

GitHub Actions ejecuta estas verificaciones en cada push y pull request.

## Base de datos

El proyecto usa exclusivamente PostgreSQL (antes SQLite). El cambio se hizo
porque SQLite bloquea el archivo completo en cada escritura, lo cual se
vuelve un cuello de botella cuando varios profesores registran asistencia o
calificaciones al mismo tiempo. PostgreSQL maneja bloqueos a nivel de fila y
soporta conexiones concurrentes reales. No hay ninguna ruta de fallback a
SQLite: `config/database.php` ya no declara esa conexion, y los tests
requieren un servidor Postgres local (ver seccion de Verificacion).

Variables relevantes en `.env`: `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`
(5432 por defecto), `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.

## Desarrollo local rapido

```env
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
LOG_LEVEL=warning
```

Iniciar solamente el servidor y Vite:

```bash
php composer.phar run dev:fast
```

El comando `dev` completo tambien levanta la cola y el visor de logs, y consume
mas recursos.

## Despliegue

```bash
php artisan down
php artisan migrate --force
php artisan optimize
npm ci
npm run build
php artisan up
```

## Respaldos

Respaldar diariamente la base de datos y `storage/app/public`. Las calificaciones
y los registros detallados de asistencia generan entradas en `audit_logs`, por
lo que esa tabla tambien debe incluirse en los respaldos.
