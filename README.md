# CRM Empresas

CRM ligero construido en **Laravel 13** para gestionar empresas, sus sectores, sus teléfonos de contacto y los *callbacks* (llamadas pendientes) asociados a cada contacto. Pensado para flujos de prospección comercial donde se importan listados de empresas y se trabaja contacto a contacto hasta cerrar el ciclo.

## Stack

- **PHP 8.3** + **Laravel 13**
- **MySQL** como base de datos
- **Tailwind CSS v4** + **Vite 8** para el front (Blade tradicional, sin SPA)
- **PHPUnit 12** para testing
- **Laravel Pint** para formateo
- **Laravel Boost** como MCP server de apoyo en desarrollo

## Funcionalidades

- **Empresas**: CRUD completo con estado (`No contactado`, `En proceso`, `Contactado`), asignación a múltiples sectores e importación masiva desde Excel/CSV vía `CompanyImportService`.
- **Sectores**: CRUD y relación *many-to-many* con empresas para segmentar la cartera.
- **Teléfonos**: cada empresa puede tener varios teléfonos con su propio estado de contacto, alternable desde la UI.
- **Callbacks**: programación de llamadas de vuelta sobre un teléfono concreto, con vistas de próximos, realizados y resumen, además de marcado de "recordado" y "completado".
- **Notificaciones en cabecera** con campana de callbacks pendientes.

## Estructura principal

```
app/
├── Enums/              CompanyStatus, PhoneStatus
├── Http/Controllers/   Companies, Sectors, Phones, Callbacks
├── Models/             Company, Sector, Phone, Callback, User
├── Observers/          Hooks de modelo (estado, cascadas)
├── Services/           CompanyImportService (importación masiva)
└── Providers/
resources/views/        Blade + Tailwind (companies, sectors, callbacks, layouts)
routes/web.php          Rutas resource + acciones específicas
database/migrations/    Schema completo del CRM
```

## Puesta en marcha local

Requisitos: PHP 8.3, Composer, Node 20+, MySQL.

```bash
# 1. Dependencias
composer install
npm install

# 2. Entorno
cp .env.example .env
php artisan key:generate
# editar .env y ajustar DB_DATABASE / DB_USERNAME / DB_PASSWORD

# 3. Base de datos
php artisan migrate --seed

# 4. Levantar dev (Laravel + Vite en paralelo)
composer run dev
```

Por defecto la raíz redirige a `/companies`.

## Comandos útiles

```bash
# Tests
php artisan test --compact

# Formateo
vendor/bin/pint --dirty --format agent

# Build de assets para producción
npm run build

# Listado de rutas
php artisan route:list --except-vendor
```

## Rutas clave

| Método | URI                                   | Acción                                |
| ------ | ------------------------------------- | ------------------------------------- |
| GET    | `/companies`                          | Listado y filtros de empresas         |
| GET    | `/sectors`                            | Gestión de sectores                   |
| PATCH  | `/phones/{phone}/toggle`              | Alternar estado de un teléfono        |
| GET    | `/callbacks`                          | Bandeja de callbacks                  |
| POST   | `/phones/{phone}/callbacks`           | Programar callback sobre un teléfono  |
| PATCH  | `/callbacks/{callback}/complete`      | Marcar callback como realizado        |
| GET    | `/callbacks/upcoming`                 | Próximos callbacks                    |
| GET    | `/callbacks/summary`                  | Resumen agregado                      |

## Convenciones

Este proyecto sigue las directrices de **Laravel Boost** definidas en `CLAUDE.md`: uso de `php artisan make:*` para nuevos artefactos, factories para tests, Pint antes de commitear, y consultas vía Eloquent en lugar de SQL crudo.

## Licencia

Proyecto privado de uso interno. Basado en el framework Laravel ([MIT](https://opensource.org/licenses/MIT)).
