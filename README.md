# NexusOps

Plataforma de gestión de operaciones y mantenimiento para organizaciones con varios edificios e instalaciones. La aplicación está construida como un proyecto independiente dentro del portfolio.

## Funcionalidades

- Organizaciones y espacios de trabajo con miembros, invitaciones, roles y permisos separados por tenant.
- Registro de edificios, plantas, habitaciones, activos, QR, documentos e historial de intervenciones.
- Órdenes de trabajo con prioridades, fechas/SLA, responsables, comentarios, adjuntos, estados configurables y vista Kanban.
- Planes recurrentes que generan órdenes; detección programada de vencimientos y SLA.
- Inventario con entradas/salidas, relación con órdenes, costes de material, proveedores e histórico de movimientos.
- Dashboard operativo, analítica, exportación CSV y reporte PDF.
- Recordatorios de mantenimiento por correo y en el centro de notificaciones, más avisos de órdenes asignadas.
- Trabajos en cola con Horizon, eventos privados en tiempo real con Reverb y ejecución del Scheduler.

## Stack

Laravel 13, PHP 8.3+, Vue 3, TypeScript, Inertia 3, PostgreSQL 18, Redis, Horizon, Scheduler, Reverb, Pest y Docker Compose/Sail.

## Arranque recomendado con Docker

Requiere Docker Desktop o Docker Engine con Compose.

```bash
cd nexusops
cp .env.example .env
./vendor/bin/sail up -d --build
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate:fresh --seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

Abre [http://localhost:8000](http://localhost:8000). Compose inicia Laravel, PostgreSQL, Redis, Horizon, Reverb y el Scheduler.

### Datos de demostración

- Email: `demo@nexusops.app`
- Contraseña: `NexusOps2026!`
- Organización: Nova Center

La base de datos se crea y se rellena con datos de ejemplo al ejecutar `migrate:fresh --seed`. Usa esas credenciales solo para desarrollo local.

## Desarrollo sin Docker

El `.env` local del proyecto está configurado con SQLite para facilitar el arranque en esta máquina. Si preparas otro entorno, crea el archivo a partir de `.env.example`, configura su base de datos y ejecuta:

```bash
composer install
npm install
php artisan key:generate
php artisan migrate --seed
npm run dev
```

En terminales adicionales ejecuta `php artisan serve`, `php artisan queue:work` y `php artisan schedule:work`. Para tiempo real, configura las variables de Reverb y ejecuta `php artisan reverb:start`.

## Notas de configuración

- En desarrollo, Mailpit captura los correos de registro, invitación y recordatorios. Abre `http://localhost:8025` para verlos y seguir sus enlaces. Para enviar correo real, configura un SMTP externo.
- Los adjuntos usan el disco local. En despliegues con varias instancias, configura un almacenamiento compartido como S3.
- La pantalla de planes guarda el plan seleccionado para la organización. El cobro recurrente requiere integrar Stripe u otro proveedor antes de activar pagos.
- Cambia la clave demo, secretos de Reverb, credenciales de base de datos y `APP_DEBUG` antes de desplegar.

## Comandos útiles

```bash
./vendor/bin/sail artisan horizon
./vendor/bin/sail artisan schedule:work
./vendor/bin/sail artisan reverb:start --host=0.0.0.0 --port=8080
./vendor/bin/sail artisan nexusops:generate-preventive
./vendor/bin/sail artisan nexusops:check-sla
```
