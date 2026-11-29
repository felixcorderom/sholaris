# Scholaris 🎓

**Scholaris** es un sistema integral de gestión escolar diseñado para simplificar la administración de centros educativos, el seguimiento académico y el control de asistencia.

## 🚀 Características Principales

- **Gestión Multi-centro**: Soporte para múltiples escuelas dentro de una misma plataforma.
- **Panel Administrativo**: Control total sobre estudiantes, profesores, secciones (cursos) y materias.
- **Panel del Profesor**: Espacio dedicado para que los docentes gestionen sus clases, registren asistencia y califiquen a sus estudiantes.
- **Control de Asistencia**: Registro detallado de presencia, ausencias y llegadas tardías.
- **Gestión Académica**: Control de calificaciones por períodos y materias.
- **Seguridad y Roles**: Sistema robusto de permisos (Super Admin, Admin, Profesor, Estudiante) basado en Spatie Permission.
- **Reportes**: Visualización de rendimiento académico mediante gráficos dinámicos y exportación de datos a CSV.
- **Notificaciones Inteligentes**: Alertas automáticas para ausencias y bajo rendimiento académico.

## 🛠️ Stack Tecnológico

- **Framework**: Laravel 12
- **Interfaz Administrativa**: Filament 3.3
- **Base de Datos**: PostgreSQL
- **Frontend**: Livewire, Tailwind CSS, Alpine.js
- **Seguridad**: Spatie Laravel Permission

## 📦 Instalación

Requisitos de desarrollo y CI: PHP 8.3 con GD, Intl, PDO PostgreSQL y ZIP, Composer 2, Node.js 24 y PostgreSQL.

1. Clonar el repositorio:
   ```bash
   git clone https://github.com/tu-usuario/scholaris.git
   ```
2. Instalar dependencias de PHP:
   ```bash
   composer install
   ```
3. Configurar el archivo `.env`:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Crear la base de datos en PostgreSQL y ajustar `DB_DATABASE`, `DB_USERNAME` y
   `DB_PASSWORD` en `.env` segun tu instalacion local:
   ```bash
   createdb scholaris
   ```
4. Ejecutar las migraciones, instalar los roles y crear la primera cuenta de superadministración:
   ```bash
   php artisan migrate --seed
   php artisan scholaris:create-admin
   ```
5. Instalar y compilar dependencias de JS:
   ```bash
   npm ci
   composer dev:fast
   ```

Abre http://127.0.0.1:8000 e inicia sesión con el número de identificación que registraste.

## ✅ Pruebas

Los tests corren contra una base de datos Postgres separada (nunca contra `scholaris`):

```bash
createdb scholaris_test
composer test
```

## 👥 Datos de demostración

Para probar con un centro ficticio, ejecuta `php artisan db:seed --class=DemoSeeder` después de migrar una base de datos local. También está disponible en el entorno `testing`.

| Cuenta | Identificación | Contraseña |
| --- | --- | --- |
| Administración | `900000001` | `password` |
| Docente | `112345678` | `password` |

## 📄 Licencia

Este proyecto es de código abierto bajo la licencia MIT.
