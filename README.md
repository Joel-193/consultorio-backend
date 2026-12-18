<div align="center">

# Consultorio Dr. Freddy Pin P. — Backend

**API REST para la gestión administrativa y clínica de un consultorio gineco-obstétrico.**

![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-4169E1?logo=postgresql&logoColor=white)
![Sanctum](https://img.shields.io/badge/Auth-Sanctum-FF2D20)
![Pest](https://img.shields.io/badge/Tests-Pest-4A2FBD)
![Bruno](https://img.shields.io/badge/API-Bruno-F4AA41)

</div>

---

## Descripción

Backend del sistema web desarrollado como tesis de Ingeniería en Tecnologías de la Información (ULEAM) para el consultorio gineco-obstétrico del **Dr. Freddy Pin P.**.

Expone una API REST en Laravel consumida por la SPA en React ubicada en `../frontend`. Gestiona autenticación con tokens Bearer, usuarios y roles (`admin`, `medico`, `secretaria`), pacientes, historia clínica gineco-obstétrica, agenda de citas, horarios y bloqueos, pagos con recibos en PDF, cierre de caja, reportes, notificaciones internas y auditoría de accesos y cambios a datos clínicos.

## Características principales

| Módulo | Incluye |
|---|---|
| **Autenticación y seguridad** | Login con tokens Bearer de Sanctum, expiración configurable, limitación de intentos, cambio de contraseña, roles y políticas, bitácora de auditoría (LOPDP), validación estricta opcional de contraseñas |
| **Usuarios** | Alta, edición, desactivación y foto de perfil; control de acceso por rol |
| **Pacientes** | CRUD con búsqueda por nombre, cédula o historia clínica; verificación de cédula; eliminación lógica y restauración |
| **Historia clínica** | Antecedentes, consultas médicas, embarazos, controles prenatales, cierre de embarazo y avisos de embarazos sin cierre |
| **Agenda y citas** | Creación y reprogramación de citas, estados de cita, agenda por día, horarios disponibles, horarios de atención y bloqueos por días no laborables |
| **Pagos y caja** | Pagos en efectivo o transferencia, confirmación, anulación, recibo en PDF y cierre de caja diario en PDF |
| **Reportes** | Ingresos, pacientes, citas y disponibilidad por período, con exportación en PDF; tablero resumen |
| **Notificaciones** | Notificaciones internas dirigidas por rol, con marcado de leídas |
| **Auditoría** | Registro de accesos, intentos fallidos y cambios en datos sensibles |

## Stack tecnológico

| Capa | Tecnología |
|---|---|
| Lenguaje | PHP 8.3+ |
| Framework | Laravel 13 |
| Base de datos | PostgreSQL |
| Autenticación | Laravel Sanctum (tokens Bearer) |
| PDF | barryvdh/laravel-dompdf |
| Pruebas | Pest |
| Formato de código | Laravel Pint |
| Pruebas de API | Bruno |
| Documentación de apoyo | Laravel Boost / MCP |

## Estructura del proyecto

```text
backend/
├── app/
│   ├── Console/Commands/     # Comando pregnancies:notify-without-closure
│   ├── Enums/                # Roles, estados de cita, pago, embarazo, bloqueo
│   ├── Http/
│   │   ├── Controllers/      # Endpoints REST
│   │   ├── Requests/         # Validación de entrada
│   │   └── Resources/        # Respuestas JSON
│   ├── Models/               # Modelos Eloquent
│   ├── Policies/             # Autorización por rol
│   ├── Rules/                # Reglas de validación propias
│   └── Services/             # Lógica de agenda, pagos, reportes, etc.
├── bruno/                    # Colección de peticiones para probar la API
├── config/                   # Configuración (consultorio.php, auth.php, etc.)
├── database/
│   ├── factories/            # Datos ficticios para tests
│   ├── migrations/           # Esquema y procedimientos almacenados
│   └── seeders/              # Datos locales de demostración y de producción
├── docs/tesis/               # Diagramas, casos de prueba y documentación de tesis
├── routes/
│   ├── api.php               # Contrato REST
│   └── console.php           # Tareas programadas
├── scripts/                  # Scripts de medición de endpoints
├── tests/
│   ├── Feature/              # Pruebas de integración HTTP
│   └── Unit/                 # Pruebas unitarias
└── phpunit.xml               # Configuración de pruebas (PostgreSQL tesis_test)
```

## Requisitos previos

- **PHP 8.3 o superior** con extensiones `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `fileinfo`, `curl` y `zip`.
- **Composer 2**.
- **PostgreSQL** (probado con PostgreSQL 18) con dos bases de datos:
  - `tesis` para desarrollo local.
  - `tesis_test` para la suite de pruebas.
- Opcional: **Bruno** para ejecutar la colección de la API.

## Instalación y configuración

```powershell
# 1. Clonar e ingresar al proyecto
git clone <url-del-repositorio> backend
cd backend

# 2. Instalar dependencias PHP
composer install

# 3. Crear el archivo de entorno y generar la clave de la aplicación
Copy-Item .env.example .env
php artisan key:generate

# 4. Configurar la conexión a PostgreSQL en .env (DB_*)

# 5. Crear las bases de datos tesis y tesis_test en PostgreSQL

# 6. Migrar y cargar datos de demostración (entorno local/testing)
php artisan migrate:fresh --seed

# 7. Iniciar el servidor de desarrollo
php artisan serve
```

La API queda disponible en `http://localhost:8000/api`. El chequeo de salud está en `GET /up`.

> **Nota:** después de modificar `.env`, ejecute `php artisan config:clear` o `php artisan config:cache` según corresponda.

## Credenciales de desarrollo

La semilla `DatabaseSeeder` (solo en entornos `local` y `testing`) crea datos ficticios de demostración, incluidos los siguientes usuarios:

| Rol | Nombre | Correo | Contraseña | Estado |
|---|---|---|---|---|
| Admin | Administrador | `admin@consultorio.com` | `$admin-193` | Activo |
| Médico | Dr. Freddy Pin | `medico@consultorio.com` | `$medico-193` | Activo |
| Secretaria | María Secretaria | `secretaria@consultorio.com` | `$secretaria-193` | Activo |
| Secretaria | Secretaria Anterior | `anterior@consultorio.com` | `$secretaria-193` | Inactiva |

- Las contraseñas del seed se asignan directamente con `Hash::make(...)`, por lo que no pasan por la validación estricta y sirven para iniciar sesión.
- La cuenta inactiva no puede autenticarse aunque sus credenciales coincidan.
- `PASSWORD_STRICT=true` exige, al **crear o cambiar** contraseñas, mínimo 8 caracteres con mayúscula, minúscula, número y símbolo. Mantener en sincronía con `VITE_PASSWORD_STRICT` del frontend.
- En producción (`ProductionSeeder`) no se crean cuentas de prueba: solo se crea el administrador definido en `.env`, el catálogo y el horario.

## Variables de entorno principales

Todas las variables están documentadas en `.env.example`.

| Variable | Descripción | Valor por defecto |
|---|---|---|
| `APP_ENV` | Entorno de ejecución (`local`, `testing`, `production`) | `local` |
| `APP_URL` | URL pública del backend | `http://localhost:8000` |
| `FRONTEND_URL` | Origen permitido del frontend (CORS) | `http://localhost:5173` |
| `DB_CONNECTION` | Motor de base de datos | `pgsql` |
| `DB_DATABASE` | Nombre de la base de datos | `tesis` |
| `SANCTUM_EXPIRATION` | Minutos de vigencia del token Bearer | `480` (8 h) |
| `PASSWORD_STRICT` | Activa reglas estrictas de contraseña | `true` |
| `CONSULTORIO_DURACION_CITA` | Duración de cada cita en minutos | `30` |
| `CONSULTORIO_NOMBRE` | Encabezado del recibo | `Consultorio Dr. Freddy Pin P.` |
| `CONSULTORIO_DIRECCION` | Dirección impresa en el recibo | — |
| `CONSULTORIO_TELEFONO` | Teléfono impreso en el recibo | — |
| `CONSULTORIO_RUC` | RUC impreso en el recibo | — |
| `ADMIN_NOMBRE` | Nombre del administrador inicial | `Administrador` |
| `ADMIN_EMAIL` | Correo del administrador inicial (obligatorio en producción) | — |
| `ADMIN_PASSWORD` | Contraseña del administrador inicial (obligatorio en producción) | — |
| `MAIL_MAILER` | Driver de correo (por defecto `log`) | `log` |

## Roles y permisos

El backend es la fuente de verdad de la autorización; el frontend solo oculta la interfaz no permitida.

- **Admin:** gestión de usuarios, horarios, bloqueos, tipos de consulta, tablero, reportes y auditoría.
- **Médico:** historia clínica, consultas, embarazos y controles prenatales, estados de citas, reportes clínicos y disponibilidad.
- **Secretaria:** pacientes, agenda y citas, pagos, recibos, cierre de caja y reportes de pacientes/citas sin montos.

Las restricciones se aplican con middleware de rol, policies y Form Requests.

## Pruebas y calidad de código

La suite usa **Pest** y base de datos PostgreSQL `tesis_test` (configurada en `phpunit.xml`).

```powershell
# Ejecutar todas las pruebas
php artisan test --compact

# Ejecutar un archivo o filtro específico
php artisan test --compact tests/Feature/DatabaseSeederTest.php
php artisan test --compact --filter="creates the staff accounts"

# Formatear código modificado con Pint
vendor/bin/pint --dirty --format agent
```

> `phpunit.xml` fija `PASSWORD_STRICT=false` para que las pruebas no dependan del `.env` local; los casos de validación estricta se cubren configurando el valor dentro del test.

## Colección Bruno

La carpeta `bruno/` contiene peticiones listas para probar el contrato REST (auth, pacientes, citas, pagos, usuarios, horarios, reportes, etc.).

1. Abrir la carpeta `bruno/` en Bruno.
2. Seleccionar el entorno `local` (`bruno/environments/local.bru`).
3. Ejecutar los request de login por rol para guardar los tokens (`token_admin`, `token_medico`, `token_secretaria`).

## Tareas programadas y despliegue en producción

Tareas registradas en `routes/console.php` (ver `php artisan schedule:list`):

| Frecuencia | Comando | Propósito |
|---|---|---|
| Diaria | `sanctum:prune-expired --hours=24` | Purgar tokens vencidos |
| Diaria | `model:prune` (`Notification`) | Eliminar notificaciones de más de 90 días |
| Diaria 07:00 | `pregnancies:notify-without-closure` | Avisar embarazos sin cierre |

Pasos de despliegue:

```bash
# 1. Configurar .env de producción (APP_ENV=production, APP_DEBUG=false, etc.)
# 2. Instalar dependencias optimizadas
composer install --no-dev --optimize-autoloader

# 3. Migrar y sembrar datos de producción
php artisan migrate --force
php artisan db:seed --force

# 4. Generar cachés
php artisan optimize

# 5. Cron del usuario del servicio (una sola línea)
# * * * * * cd /ruta/al/backend && php artisan schedule:run >> /dev/null 2>&1
```

Requisitos de producción:

- Variables obligatorias: `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `FRONTEND_URL`, `DB_*`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` y `CONSULTORIO_NOMBRE`.
- En Linux, restringir el acceso al archivo de entorno: `chmod 600 .env`.
- Servir bajo HTTPS y configurar respaldo periódico de la base de datos (al menos diario).
- El recibo imprime vacíos los campos `CONSULTORIO_DIRECCION`, `CONSULTORIO_TELEFONO` y `CONSULTORIO_RUC` hasta que se definan.

## Alcance y trabajo futuro

Este backend **no** implementa facturación electrónica con el SRI, cobros en línea o con tarjeta, portal de pacientes, recordatorios automáticos por WhatsApp/SMS/correo, telemedicina, integración HL7/FHIR, inventario, nómina, contabilidad ni soporte para varios consultorios o médicos. Son líneas de trabajo futuro del proyecto de tesis.

## Documentación relacionada

- **Frontend:** [`../frontend/README.md`](../frontend/README.md)
- **Contrato de API:** `.claude/docs/API.md`
- **Documentación de tesis:** `docs/tesis/` (diagramas en PlantUML, PNG y SVG; casos de prueba por RF; diccionario de datos; métricas)
- **Guía de instalación del entorno:** `C:\Users\HP\Documents\Guia-Setup-Tesis-Laravel-Frontend-Windows.md`
- **Convenciones para asistentes de código:** `AGENTS.md`, `CLAUDE.md`
