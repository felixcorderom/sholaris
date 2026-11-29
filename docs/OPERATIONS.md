# Operacion de Scholaris

## Seguridad multi-centro

El centro activo se resuelve mediante `App\Support\CurrentSchool`. Las consultas,
escrituras y autorizaciones deben usar este servicio en lugar de leer
directamente `users.school_id` o la sesion.

La API utiliza Laravel Sanctum. Los clientes deben enviar un token Bearer valido
y solamente reciben informacion del centro activo del usuario. Los usuarios con
acceso a varios centros pueden seleccionarlo enviando el encabezado
`X-School-ID`.

Los endpoints de docentes, estudiantes y estadísticas requieren un centro
activo. La API de docentes devuelve campos de directorio y limita las
materias y secciones al centro activo. Los docentes consultan estudiantes
de sus secciones asignadas.

## Componentes de calificación

Asigna peso cero para desactivar un componente. Sus evaluaciones, puntajes
y notas registradas se conservan para consulta. Volver a asignar un peso
positivo reactiva el mismo componente. Aplica la migración de rúbricas antes
de poner en servicio esta versión.

## Verificacion

```bash
composer validate --strict
composer test
npm run build
```

El script de pruebas limpia primero la configuracion cacheada. Esto evita que
`RefreshDatabase` pueda apuntar accidentalmente a la base local. Los tests
corren contra `scholaris_test`, una base Postgres separada de `scholaris`
(ver `tests/TestCase.php`, que rechaza correr si no detecta una base con
sufijo `_test`) — `RefreshDatabase` migra y trunca esa base en cada corrida.

GitHub Actions ejecuta estas verificaciones en cada push y pull request con su propia instancia de PostgreSQL y la base `scholaris_test`.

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
composer dev:fast
```

El comando `dev` completo tambien levanta la cola y el visor de logs, y consume
mas recursos.

## Despliegue

Para una instalación nueva, ejecuta `php artisan migrate --seed` y luego
`php artisan scholaris:create-admin`. El seeder predeterminado instala los
roles y permisos. El comando solicita la contraseña de forma interactiva y
vincula la cuenta al centro indicado. Los datos de demostración se cargan
por separado con `DemoSeeder` en entornos locales y de prueba.

En una instalación que ya recibió los datos de demostración antiguos, revisa
las cuentas creadas por esos seeders y cambia sus contraseñas o desactívalas
según corresponda.

```bash
composer install --no-dev --optimize-autoloader --no-interaction
php artisan down
php artisan migrate --force
php artisan optimize
npm ci
npm run build
php artisan up
```

## Próxima actualización del framework

Laravel 12 permite mantener los paneles en Filament 3.3 y recibe correcciones
de seguridad hasta el 24 de febrero de 2027. Antes de esa fecha, valida una
versión de Filament compatible con Laravel 13 en una rama de actualización.
Verifica ambos paneles, el selector de centro, el guardado de notas y
asistencia, la API y las exportaciones con una copia de prueba de la base.

[Calendario de soporte de Laravel](https://laravel.com/framework/docs/releases#support-policy)

## Respaldos

Respaldar diariamente la base de datos y `storage/app/public`. Las calificaciones
y los registros detallados de asistencia generan entradas en `audit_logs`, por
lo que esa tabla tambien debe incluirse en los respaldos.
