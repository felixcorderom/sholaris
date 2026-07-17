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

- **Framework**: Laravel 11
- **Interfaz Administrativa**: Filament 3.2
- **Base de Datos**: PostgreSQL
- **Frontend**: Livewire, Tailwind CSS, Alpine.js
- **Seguridad**: Spatie Laravel Permission

## 📦 Instalación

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
4. Ejecutar migraciones y seeders:
   ```bash
   php artisan migrate --seed
   ```
5. Instalar y compilar dependencias de JS:
   ```bash
   npm install
   npm run dev
   ```

## ✅ Pruebas

Los tests corren contra una base de datos Postgres separada (nunca contra `scholaris`):

```bash
createdb scholaris_test
php artisan test
```

## 👥 Usuarios de Prueba (Seeders)

El sistema incluye seeders para generar datos de prueba. Puedes acceder con:
- **Admin**: admin@scholaris.com / password
- **Profesor**: teacher@scholaris.com / password

## 📄 Licencia

Este proyecto es de código abierto bajo la licencia MIT.
