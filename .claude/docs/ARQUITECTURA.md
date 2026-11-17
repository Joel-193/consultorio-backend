# ARQUITECTURA — Estado técnico del proyecto (backend + frontend)

Revisión del director técnico, 2026-11-12. Solo análisis: no se modificó código ni datos.
Fuentes: código de `backend/` y `../frontend/` (solo lectura), `.claude/docs/`, bitácoras de sesiones, `tesis.md` (caps. 1–4)
y consultas de solo lectura a la base `tesis` (PostgreSQL 18.6).

**Convención:** `[V]` = verificado en código, BD o git (con archivo y línea); `[S]` = supuesto o no verificado en esta sesión.

---

## 0. Cobertura del análisis [2ª pasada]

**Primera pasada (2026-11-12, mañana):** documentación (`TITULACION.md`, `API.md`, coordinación, bitácoras 11-09, 11-11 y 11-12),
`routes/api.php`, `bootstrap/app.php`, configuración (`cors`, `sanctum`, `consultorio`, `auth`), los `authorize()` de las 40 FormRequests,
`Gate::authorize` de los controladores, `AuthController`, `AuditLog`, `ReportFunctions`, `Payment::register`, `AppointmentController::saveSlot`,
las dos migraciones con objetos de PostgreSQL, inventario real en `pg_proc`/`pg_trigger`/`pg_constraint`, `composer audit`, cliente HTTP y
guardas de ruta del frontend, lista de endpoints que invoca el frontend, conteo de tests y de peticiones Bruno, caps. 1 y 3 de la tesis.

**Quedó superficial en la primera pasada:** las reglas de negocio de cada RF (solo se verificó que la ruta existiera), el cuerpo de
`AgendaService`, los FormRequests de pacientes, citas, consultas y embarazos (reglas y casos límite), las policies de citas, bloqueos y
embarazos (filtros por autor), los Resources (qué campos ve cada rol), índices y normalización de las tablas, las funciones de PostgreSQL
caso por caso, los formularios y las consultas del frontend (zod, TanStack Query, estados de carga), qué prueba exactamente cada test,
consultas N+1, las bitácoras 10-28 a 11-08 y los capítulos 2 y 4 de la tesis.

**Segunda pasada (2026-11-13):** se cubre lo anterior con CodeGraph y lectura dirigida. Las secciones nuevas o corregidas llevan la
marca **[2ª pasada]**. Lo que no cambió se conserva tal cual.

## 1. Estado actual (resumen)

| Capa | Tecnología | Estado | Evidencia |
|---|---|---|---|
| API REST | Laravel 13.32 (PHP 8.5.12), Sanctum 4.3 tokens Bearer 8 h, dompdf 3.1 | Completa salvo RF22–RF23 y auditoría de accesos | `composer show --direct`, `routes/api.php` |
| Frontend | React 19 + TypeScript + Vite 8, React Router 8, TanStack Query 5, react-hook-form + zod, shadcn, FullCalendar, Recharts | Todos los módulos del backend tienen pantalla | `../frontend/src/features/*`, `../frontend/src/App.tsx` |
| Base de datos | PostgreSQL 18.6, extensiones `plpgsql` y `unaccent` | 8 funciones, 1 procedimiento, 2 triggers, 20 CHECK, 2 índices únicos parciales | `pg_proc`, `pg_trigger`, `pg_constraint` |
| Pruebas | Pest 5.2 sobre `tesis_test` con `RefreshDatabase`; 454 definiciones `it/test` que expanden a 606 casos con datasets [V grep; cifra 606 del log 2026-11-12, no ejecutada hoy] | Buena cobertura por RF; sin CI | `tests/Feature/**`, `phpunit.xml` |
| Pruebas frontend | 5 archivos `*.test.ts` (24 casos, `bun test`) + Playwright local en `e2e-local/` (ignorado por git) | Mínima en unidades; E2E no versionado | `../frontend/src/**/*.test.ts`, `../frontend/e2e-local/README.md` |
| API manual | Bruno: 99 archivos `.bru` (≈ 87 peticiones, 80 líneas de aserciones) | Completa | `bruno/` |
| Despliegue | Nada: sin Dockerfile, sin `.gitlab-ci.yml`, sin script de backup | Pendiente | `ls -a` raíz de ambos repos |
| Documentación | `TITULACION.md`, `API.md` (774 líneas), coordinación y 12 bitácoras | Al día (2 archivos sin commit) | `git status` |

### Arquitectura en capas (verificada)

```
SPA React (localhost:5173) ──fetch JSON + Bearer──▶ routes/api.php
   src/lib/api.ts                                   │  middleware auth:sanctum, throttle:login
   localStorage «sesion»                            ▼
                                              FormRequest (validación + authorize → Policy)
                                                    ▼
                                              Controller (+ Services: AgendaService, ReportFunctions,
                                                    │          ScheduleNotifier, PregnancyNotifier)
                                                    ▼
                                              Eloquent Models / Enums / AuditLog::saveAudited
                                                    ▼
                                              PostgreSQL 18: tablas + CHECK + índices parciales +
                                              fn_* / sp_cerrar_caja / trg_* (reportes e integridad)
                                                    ▼
                                              API Resources → JSON en español; dompdf → PDF
```

- Autorización: 10 policies en `app/Policies/` consultadas desde el `authorize()` de 40 FormRequests o con `Gate::authorize` en los controladores. Todas las acciones de escritura y lectura de datos clínicos pasan por una policy [V, auditoría completa de `app/Http/Requests/*::authorize` y `grep Gate::authorize app/Http/Controllers`].
- Sin autorización por rol (cualquier usuario autenticado): `GET /dashboard`, `GET /reports/payments` (+PDF), `GET /services`, `GET /schedule/settings`, `GET /schedule/blocks[/{id}]` (`ScheduleBlockPolicy::view` devuelve `true`); las notificaciones se filtran por usuario (`NotificationController`, cada consulta con `user_id`).
- [2ª pasada] El middleware `role:` (`EnsureUserHasRole`) está registrado en `bootstrap/app.php:22-24` y probado, pero **ninguna ruta lo usa**: toda la autorización es por policies. `TITULACION.md` lo da por «listo para los módulos siguientes»; conviene quitarlo o usarlo. Es intencional según `API.md` «Permisos por rol», pero está marcado como supuesto a confirmar en la bitácora 2026-11-11 → **DECISIÓN DEL USUARIO**.
- Coherencia API ↔ frontend [V]: las 50 rutas que invoca `../frontend/src/features/*/api.ts` y `auth/` existen en `routes/api.php`; no hay llamadas a endpoints inexistentes ni endpoints usados con un método distinto. Sin uso en el frontend (solo Bruno): `GET /consultation-types/{id}`, `GET /schedule/hours/{id}`.

---

## 2. Problemas por gravedad

### Alta (resolver antes de desplegar o sustentar)

| # | Problema | Evidencia | Qué hacer |
|---|---|---|---|
| A1 | **Seeders de datos ficticios corren en cualquier entorno.** `DatabaseSeeder` llama a `UserSeeder` (clave `password` para los tres roles), `PatientSeeder`, `AppointmentSeeder`, `PaymentSeeder` y `AbsenceSeeder` sin comprobar el entorno; solo `PregnancyScenarioSeeder` está protegido. Un `migrate --seed` en producción crea cuentas con clave conocida y pacientes falsos. | [V] `database/seeders/DatabaseSeeder.php:19-27` vs `:29`; `database/seeders/UserSeeder.php:9` | Separar `ProductionSeeder` (solo admin con clave desde `.env`, catálogo y horario) de los seeders de desarrollo, protegidos con `app()->environment(['local','testing'])`. |
| A2 | **10 avisos de seguridad en dependencias** (`symfony/http-foundation`: CVE-2026-118514 y 2 más; `league/commonmark`: 2, una de severidad alta). | [V] `composer audit` 2026-11-12 | `composer update` acotado (symfony/*, league/commonmark), correr la suite, commit propio. |
| A3 | **`.env` con permisos `-rwxrwxrwx`** (legible y escribible por cualquier usuario del sistema). No está en el historial de git [V `git log --all -- .env` vacío]. No se leyó su contenido. | [V] `ls -la .env` | `chmod 600 .env .env.example`; en producción, variables del servidor. |
| A4 | **Auditoría incompleta frente al alcance.** `TITULACION.md` promete «bitácora de auditoría de accesos y cambios a datos clínicos (LOPDP)». Hoy solo se registran cambios (crear/actualizar) de historia, consultas, embarazos y controles; no hay registro de inicios de sesión ni de lecturas de datos clínicos, no hay endpoint para consultar `audit_logs`, y la tabla no es inmutable a nivel de BD. | [V] `app/Models/AuditLog.php:63-90`; llamadas en `MedicalHistoryController.php:37`, `ConsultationController.php:108`, `PregnancyController.php:79,99`, `PrenatalControlController.php:66`; `routes/api.php` sin ruta `audit` | Ver PLAN B-03/B-04 y BD-02. |
| A5 | **RF22 y RF23 sin implementar** (reportes de pacientes registrados y de citas por período). Son RF del documento de tesis (§4.4.1.1) y de `TITULACION.md`. | [V] `routes/api.php:66-70` solo `reports/payments` y `reports/availability` | PLAN BD-01 + B-01 + F-01. |
| A6 | **Sin despliegue ni respaldo.** RNF de la tesis exige respaldo diario; no hay Dockerfile, CI, script de backup ni cron (`schedule:run` es necesario para purgas y avisos). | [V] raíz de ambos repos; `routes/console.php:12-14` | **Fuera de alcance (2026-11-17):** tesis de un solo autor, solo desarrollo. En el documento, despliegue y respaldo van como recomendación. |
| A7 [2ª pasada] | **El admin ve la identidad de las pacientes en pagos, cierre de caja y recibos.** `PaymentPolicy::viewAny/view` admite al admin y `PaymentResource` devuelve `nombre_completo`, `cedula` y `numero_historia`; el PDF del cierre lista los pagos con paciente. `TITULACION.md` dice «admin: usuarios y configuración» y «sin acceso a pacientes», y la LOPDP pide minimizar. Coherente con `API.md` (que ya lo documenta), pero no con el alcance de la tesis. | [V] `app/Policies/PaymentPolicy.php:19-29`; `app/Http/Resources/PaymentResource.php:17-23`; `app/Http/Controllers/CashClosingController.php:50-62` | **DECISIÓN DEL USUARIO:** (a) el admin solo ve totales (reporte y cierre sin lista de pagos ni recibos) o (b) se amplía el alcance en el documento. PLAN B-15. |

### Media

| # | Problema | Evidencia | Qué hacer |
|---|---|---|---|
| M1 | **Barrera de BD incompleta contra citas cruzadas.** El índice único parcial solo impide dos citas `programada` con el mismo `hora_inicio`; una cita 09:00–10:00 y otra 09:15–09:45 solo las detiene la validación con bloqueo consultivo en la aplicación. | [V] índice `appointments_programada_slot_unique (fecha, hora_inicio) WHERE estado='programada'` (pg_indexes); `app/Http/Controllers/AppointmentController.php:158-182` | **Resuelto (2026-11-17, BD-04):** restricción `appointments_sin_solape` (`EXCLUDE USING gist` con `btree_gist`). Buen argumento para el tribunal. |
| M2 | **Token Bearer en `localStorage`.** Expuesto ante XSS; no hay refresh ni CSP. Aceptable para el alcance, pero hay que poder explicarlo. | [V] `../frontend/src/auth/storage.ts:12-29`; `config/cors.php:18-32` | Documentar la decisión; en producción añadir cabeceras CSP/HSTS (PLAN D-02). |
| M3 | **Sin límite de peticiones global en la API autenticada.** Solo `login` (5/min), `check-cedula` (30/min) y `me/password` (6/min). | [V] `routes/api.php:25,29,38`; `app/Providers/AppServiceProvider.php:31-37` | `throttle:api` (p. ej. 120/min por usuario) en el grupo `auth:sanctum`. |
| M4 | **Reporte de ingresos y dashboard visibles para los tres roles**, incluida la secretaria (ingresos anuales). `TITULACION.md` le asigna «reportes administrativos»; la bitácora lo marca como supuesto. | [V] `app/Http/Requests/PaymentsReportRequest.php:61-64` (`return true`); `app/Http/Controllers/DashboardController.php` sin policy | **DECISIÓN DEL USUARIO** (preguntar al doctor). |
| M5 | **Número de historia con carrera.** `nextNumeroHistoria()` hace «buscar y luego insertar»; dos altas simultáneas pueden chocar con la restricción única y devolver 500. Poco probable (una secretaria). | [V] `app/Models/Patient.php:53-61` | Secuencia de PostgreSQL o reintento ante `UniqueConstraintViolationException` (como ya hace `AppointmentController.php:179`). |
| M6 | **`trg_pagos_inmutables` no protege `metodo_pago`, `referencia` ni `banco`.** Un `UPDATE` directo podría convertir un efectivo en transferencia. La API no lo intenta. | [V] migración `2026_11_11_230224:128-133` (lista de columnas) | **Resuelto (2026-11-17, BD-03):** el trigger fija `metodo_pago`, `referencia` y `banco`. |
| M7 | **Frontend con pruebas unitarias mínimas y E2E fuera de git.** 24 casos de lógica pura; Playwright en `e2e-local/` ignorado. No hay evidencia versionada de pruebas de interfaz. | [V] `../frontend/e2e-local/README.md:3` | Versionar una versión reducida o documentar capturas (PLAN E-07). |
| M8 | **Datos del recibo vacíos** (`CONSULTORIO_DIRECCION`, `TELEFONO`, `RUC`). | [V] `config/consultorio.php:27-29`; bitácoras 11-11 y 11-12 | **DECISIÓN DEL USUARIO:** pedirlos al doctor. |
| M9 [2ª pasada] | **Ocho claves foráneas sin índice:** `payments.consultation_id` (lo usa `estado_pago` de cada consulta y el filtro `consultation_id`), `payments.service_id` (`por_servicio`), `consultations.medico_id`, `appointments.consultation_type_id`, `appointments.registrado_por`, `schedule_blocks.registrado_por`, `notifications.creado_por`, `cash_closings.cerrado_por`. Tablas pequeñas hoy, pero es una pregunta típica del tribunal de BD. | [V] consulta a `pg_constraint`/`pg_index` (columna `indexada = false`) | PLAN BD-08. |
| M10 [2ª pasada] | **`whereDate()` en 29 sitios anula los índices por fecha.** Sobre columnas `date` (`appointments.fecha`, `consultations.fecha`, `pregnancies.fum`, `schedule_blocks.fecha_*`) genera `date("fecha") = ?`, y PostgreSQL no usa `appointments_fecha_estado_index`, `consultations_patient_id_fecha_index` ni `schedule_blocks_fecha_inicio_fecha_fin_index`; sobre `payments.fecha_pago` (timestamp) pasa lo mismo con `payments_fecha_pago_estado_index`. | [V] `grep -rn whereDate app/` (AppointmentController 5, ReportController 5, ScheduleBlock 5, AgendaService 3, Payment/CashClosing 4, …) | Columnas `date`: `where('fecha', …)`. `fecha_pago`: rango `>= inicio` y `< fin + 1 día`. PLAN B-14. |
| M11 [2ª pasada] | **Restricciones de BD que faltan:** `patients.estado_civil` es el único enum sin `CHECK`; `payments.monto` y `services.precio` sin `CHECK (> 0)`; `appointments.hora_inicio/hora_fin` sin `CHECK` de múltiplos de 15 min (regla solo en `AgendaService`). | [V] `pg_constraint` (lista de 20 CHECK en §3) | PLAN BD-08. |
| M12 [2ª pasada] | **Antecedentes G-P-A-C no se sincronizan con los embarazos registrados.** Cerrar un embarazo con `parto` o `aborto_espontaneo` no toca `medical_histories.partos/abortos`; la historia puede contradecir la lista de embarazos. | [V] `PregnancyController::close:94-99` solo guarda el embarazo; `UpdateMedicalHistoryRequest::after` valida solo la suma | **DECISIÓN DEL USUARIO (doctor):** ¿la historia guarda los antecedentes previos al sistema y el sistema calcula el total? Candidato `fn_gpac` (PLAN BD-09). |
| M13 [2ª pasada] | **N+1 en `GET /schedule/blocks`:** `citas_por_reprogramar` ejecuta `appointmentsInsideBlock()` por cada bloqueo de la página (consulta de citas + carga de pacientes): hasta 40 consultas por página de 20. | [V] `app/Http/Controllers/ScheduleBlockController.php:66-68` → `AgendaService::appointmentsInsideBlock:200-211` | Una sola consulta con `whereBetween` por el rango de la página y conteo en PHP, o subconsulta `withCount`. PLAN B-18. |
| M14 [2ª pasada] | **El reporte de disponibilidad usa el horario actual para meses pasados** (no hay historial de `business_hours`): si se edita un turno, cambian los porcentajes de meses ya cerrados. Documentado solo en la migración. | [V] migración `2026_11_12_002820` (docblock) y `fn_disponibilidad_por_dia` (`JOIN business_hours` sin vigencia) | Documentar en `API.md` y en la tesis; a futuro, `business_hours.vigente_desde/hasta` (PLAN BD-10). |
| M15 [2ª pasada] | **Los pagos solo se registran con la fecha y hora del servidor** (`fecha_pago = now()`): un cobro olvidado de ayer entra en la caja de hoy, y el cierre de ayer solo se corrige anulando. | [V] `app/Http/Controllers/PaymentController.php:56`; `StorePaymentRequest` sin `fecha_pago` | **DECISIÓN DEL USUARIO:** aceptar (recomendado: es la regla de caja) o permitir `fecha_pago` solo para la secretaria dentro del día actual. |
| M16 [2ª pasada] | **Sin «olvidé mi contraseña».** El admin restablece claves (`PUT /users/{id}` con `password`); si el admin la olvida, hay que hacerlo por consola. | [V] `routes/api.php` sin rutas de recuperación; `UpdateUserRequest.php:23-25` | Aceptable para un consultorio; dejar el comando `php artisan tinker` documentado en D-01 o agregar `users:reset-password`. |

### Baja

| # | Problema | Evidencia |
|---|---|---|
| B1 | Cabecera de `API.md` dice «Revisado: 2026-11-06» aunque el contenido llega al 2026-11-12. | [V] `.claude/docs/API.md:7` |
| B2 | Tests de ejemplo del esqueleto siguen en la suite. | [V] `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php` |
| B3 | Comando `inspire` del esqueleto. | [V] `routes/console.php:8-10` |
| B4 | Foto de usuario como `data:` base64 en columna `text` (máx. 1 MB validado, SPA envía 256×256). Funciona; crece la tabla `users`. | [V] `information_schema.columns users.foto`; `API.md` «Usuarios» |
| B5 | Cambios sin commit: `TITULACION.md` y `sesiones/2026-11-12.md` (backend); bitácora 11-12 y 4 planes en `../frontend/docs/superpowers/plans/`. Por indicación del usuario esperan al próximo commit con código. | [V] `git status` en ambos repos |
| B6 | `fn_bloqueo_citas_afectadas` cuenta citas `programada` del pasado que nunca cambiaron de estado (no filtra por hora actual, a diferencia de `AgendaService`). Diferencia menor entre el número guardado y el de la respuesta `citas_afectadas`. | [V] migración `2026_11_12_002820:104-112` vs `API.md` «Bloqueos» |
| B7 [2ª pasada] | `PATCH /appointments/{id}/status` acepta `atendida` o `no_asistio` para una cita de **hoy** aunque su hora no haya llegado: solo compara la fecha. | [V] `app/Http/Requests/UpdateAppointmentStatusRequest.php:53` (`$appointment->fecha->isFuture()`) |
| B8 [2ª pasada] | Se pueden registrar controles prenatales a una paciente **eliminada** (consultas y embarazos sí lo impiden con `withoutTrashed`). | [V] `app/Http/Requests/StorePrenatalControlRequest.php:28-33` sin comprobar `patient.deleted_at` |
| B9 [2ª pasada] | Consultas, controles y FUM sin cota inferior de fecha (se acepta 1900 o una fecha anterior al nacimiento). | [V] `StoreConsultationRequest.php:66`, `StorePrenatalControlRequest.php:30`, `StorePregnancyRequest::clinicalRules` |
| B10 [2ª pasada] | Mensaje genérico «El valor seleccionado en patient id no es válido.» en citas: `lang/es/validation.php` no define el atributo `patient_id` y `StoreAppointmentRequest::messages` no lo cubre (pendiente desde la bitácora 2026-11-03). | [V] `grep patient_id lang/es/validation.php` vacío; `StoreAppointmentRequest.php:46-52` |
| B11 [2ª pasada] | Los cambios administrativos (cédula, nombres, teléfono de pacientes; usuarios) no se auditan; solo lo clínico. | [V] `PatientController::update:85-90`, `UserController::update` sin `AuditLog` |
| B12 [2ª pasada] | Ramas `feature/*` ya integradas sin borrar: 4 en el backend y 5 en el frontend; `main` lleva 11 (backend) y 12 (frontend) commits sin `git push`. | [V] `git branch --merged main`, `git rev-list --count origin/main..main` |
| B13 [2ª pasada] | Bloqueos solapados permitidos (dos cierres el mismo día, o cierre sobre ausencia). La BD no los cuenta dos veces (`range_agg`), pero la lista puede confundir. | [V] `SaveScheduleBlockRequest` sin regla de solape |
| B14 [2ª pasada] | Tres bitácoras dejan pendientes que nunca se cerraron: «pacientes extranjeras sin cédula», «¿el médico registra pacientes?», «ejecutar Bruno `Pregnancies/`» y «borrar ramas integradas». | [V] `sesiones/2026-10-28.md`, `2026-11-08-v2.md` |

### Lo que está bien (para decirlo en la sustentación)

- Inyección SQL: todo SQL crudo usa marcadores (`?`) y `unaccent(...) ilike unaccent(?)` envuelve la columna con la gramática [V `app/Models/Concerns/SearchesByWords.php:24`; `app/Services/ReportFunctions.php` completo]. La única interpolación (`$period` en `ReportFunctions.php:94`) proviene de un ternario interno, no de la petición. Las columnas de orden se validan en los FormRequest (`sort` con `in:`).
- Contraseñas con bcrypt (`password => 'hashed'`, `User.php:49`), `PASSWORD_STRICT` opcional, límite de intentos por email+IP, tokens con vencimiento y purga diaria.
- Errores 401/403/404/422/429 uniformes y en español (`bootstrap/app.php:27-60`, `lang/es/`).
- Concurrencia: bloqueo consultivo por día en la agenda (`AppointmentController.php:163`), `LOCK TABLE` para el correlativo de recibos (`Payment.php:65`), índices únicos parciales, transacciones en auditoría y en consulta + control prenatal.
- Reglas de negocio en un solo lugar (`AgendaService`) reutilizado por validación, agenda, horarios libres y citas afectadas.
- Datos ficticios: nunca datos reales de pacientes (LOPDP) [V seeders con Faker].
- [2ª pasada] Transacciones verificadas: consulta + cambio de estado de la cita + control prenatal (`ConsultationController::store:58-85`), pago + correlativo con `LOCK TABLE` (`Payment::register:62-70`), auditoría + modelo (`AuditLog::saveAudited:63-90`), bloqueo + notificación (`ScheduleBlockController::store/update`, `BusinessHourController:58-81`), corrección de FUM + recálculo de controles (`PregnancyController::update:72-83`). Las violaciones de índices únicos se convierten en 422 (`UniqueConstraintViolationException` en citas, consultas, embarazos y controles).
- [2ª pasada] Resources que filtran por rol: `AffectedAppointmentResource` (admin solo fecha y hora), `NotificationResource` (admin sin `paciente`), `AppointmentResource` (`consultation_id` solo médico), `ConsultationResource` (`estado_pago` solo si se cargó). Policies con filtro por autor: `ConsultationPolicy::update` (`medico_id`), `ScheduleBlockPolicy::update/delete` (`registrado_por` en ausencias), `UserPolicy::delete` (`isNot`), `UpdateUserRequest` (`prohibitedIf` sobre `rol`, `activo`, `password` propios).
- [2ª pasada] Frontend: errores centralizados (`lib/api.ts` → `ApiError`; `query-client.ts` muestra un toast salvo 401/422/429; `applyApiErrors` en 30 formularios copia los 422 bajo cada campo), `retry` solo para fallos de red o 5xx, `ErrorState` con reintentar y `EmptyState` en 70 usos, `RequireAuth` por rol en `App.tsx`, cierre de sesión por temporizador al vencer el token (`AuthProvider.tsx:62-73`) y `GET /me` al recargar. Sin `dangerouslySetInnerHTML` propio (solo el `chart.tsx` de shadcn), sin `console.log`, TypeScript con `noUnusedLocals/Parameters`, 241 atributos `aria-*`/`htmlFor`.

### Correcciones a la primera pasada [2ª pasada]

- No se encontraron errores de hecho. Se matizan tres puntos: (1) las notificaciones **sí** tienen control de acceso (por usuario), aunque no por rol; (2) `TITULACION.md` presenta el middleware `role:` como «listo», pero no se usa en ninguna ruta; (3) los 606 casos siguen sin ejecutarse en esta revisión (cifra de la bitácora 2026-11-12).
- M1 se confirma con los tests: `AppointmentControllerTest` cubre «another booking takes the slot first» solo para el **mismo** inicio; no hay test de solape parcial concurrente (ver §7).

---

## 2a. Verificación de los RF, uno por uno [2ª pasada]

Fuente: §4.4.1.1 del documento (RF01–RF25) y RF26–RF27 de `TITULACION.md`. «Regla verificada» cita el código; «Casos límite» lo que se probó por lectura; «Hueco» lo que falta o conviene decidir.

| RF | Regla verificada (archivo:línea) | Casos límite y errores cubiertos | Hueco |
|---|---|---|---|
| RF01 Login | `AuthController::login:22-40`: email + bcrypt + `activo`; token 8 h; 5 intentos/min por email+IP (`AppServiceProvider:31-33`) | Inactivo y clave mala dan el **mismo** 422 (no se enumeran cuentas); 429 probado; token vencido → 401 | Sin registro de accesos (A4) |
| RF02 Usuarios | `UserController` + `UserPolicy` (solo admin); `DELETE` desactiva y revoca tokens (`:70-77`); cambiar clave o desactivar revoca tokens (`:60-66`) | No puede desactivarse a sí mismo (403) ni cambiar su rol/clave por `/users` (422); email único; celular `^09\d{8}$` | Puede desactivar a **otro** admin aunque sea el último (sin regla «al menos un admin activo»); sin «olvidé mi contraseña» (M16) |
| RF03 Roles y permisos | Enum `UserRole`, 10 policies, `authorize()` en 40 FormRequests | Un usuario = un rol; sin permisos finos | La tesis dice «asignar roles **y permisos**»: aclarar que los permisos son fijos por rol |
| RF04 Restricción por rol | Policies en cada acción (ver §2b) | 401/403/404 en español; `AffectedAppointmentResource` reduce datos por defecto | Middleware `role:` sin uso |
| RF05 Registrar paciente | `StorePatientRequest:39-53`: cédula ecuatoriana (`CedulaEcuatoriana`), única sin eliminados, `fecha_nacimiento ≤ hoy`, `numero_historia` opcional único o `HC-000001` (`Patient:53-61`) | Cédula de eliminado → 422 `paciente_eliminado` + `patient_id` si puede restaurar; `check-cedula` 30/min | Carrera en `numero_historia` (M5); **pacientes extranjeras sin cédula** no se pueden registrar (bitácora 10-28, sin decidir) |
| RF06 Editar paciente | `UpdatePatientRequest:26-42` (`sometimes`); cédula única **incluyendo eliminados** (`ignore($patient)` sin `withoutTrashed`) | Editar eliminado → 404 | Cambios no auditados (B11) |
| RF07 Buscar | `SearchesByWords` (`unaccent`, por palabra, `ilike`, escapa `%_\`), filtros `numero_historia`, `cedula`, `estado_civil`, `sort` con lista blanca (`IndexPatientRequest:18,40`) | Comodines literales; orden estable | — |
| RF08 Ficha | `PatientController::show:71-80`: eliminado → 200 solo al médico, 404 a los demás | Edad calculada | — |
| RF09 Antecedentes | `UpdateMedicalHistoryRequest:25-41` (rangos) y `after:62-78` (gestas ≥ partos+abortos+cesáreas); crea o actualiza; auditado (`MedicalHistoryController:32-40`) | Paciente eliminado → 404 al editar, 200 al leer | G-P-A-C no se sincroniza con `pregnancies` (M12); los contadores no aceptan `null` (`sometimes|integer`) |
| RF10–RF11 Motivo, diagnóstico, tratamiento | `StoreConsultationRequest:61-78`: `motivo` y `diagnostico` obligatorios, CIE-10 por regex y en mayúsculas, `fecha ≤ hoy`; `medico_id` = usuario | Cita vinculada: mismo paciente, `programada`/`atendida`, no futura, sin consulta previa, fecha coincide (`after:80-105`); carrera → 422 (`ConsultationController:83-85`) | Sin cota inferior de fecha (B9) |
| RF12 Consultar historial | `GET /patients/{id}/consultations` (`forPatient:45-48`, con eliminados) y `GET /consultations?patient_id=&from=&to=` paginados, orden fecha e id desc | Solo médico (403 a los demás, probado) | — |
| RF13 Nuevas atenciones y correcciones | `PUT` solo autor (`ConsultationPolicy::update:43-46`), solo campos clínicos (`UpdateConsultationRequest:33-43`), auditado con valores anteriores | Sin cambios → no se escribe auditoría; rollback si falla la auditoría (probado) | — |
| RF14 Registrar cita | `StoreAppointmentRequest` + `AgendaService::appointmentRangeError:69-84` (pasos de 15, mín. 15, pasado, bloqueo, turno, cruce) + bloqueo consultivo + índice parcial (`AppointmentController::saveSlot:158-182`) | Paciente eliminado → 422; tipo inactivo → 422; «otro ocupó el horario» → 422 | Índice solo cubre el mismo inicio (M1) |
| RF15 Modificar cita | `UpdateAppointmentRequest:33-46,64-90`: solo `programada`; horas van juntas; su propio rango no cuenta como ocupado; acepta el tipo actual aunque esté inactivo | Reprogramar a día bloqueado → 422 | — |
| RF16 Cancelar | `PATCH status` (`UpdateAppointmentStatusRequest:29-58`): solo desde `programada`; `atendida`/`no_asistio` no en fecha futura; cancelar siempre | Al cancelar se libera el hueco (índice parcial por estado) | Hoy antes de la hora → `atendida` aceptada (B7); una cita cancelada no se puede «descancelar» (decisión implícita: se crea otra) |
| RF17 Filtrar | `IndexAppointmentRequest` (`date`, `from`, `to`, `status`, `patient_id`, `sort` con lista blanca, `per_page ≤ 100`) | Orden estable con id | — |
| RF18 Agenda | `AgendaRequest::MAX_DIAS = 62`; devuelve citas no canceladas, bloqueos y turnos (`AppointmentController::agenda:68-90`) | Rango mayor → 422 | — |
| RF19 Registrar pago | `StorePaymentRequest:28-40,56-88`: paciente activo, servicio activo, `monto` 0,01–99 999,99 con 2 decimales, `referencia` obligatoria en transferencia; cita solo `atendida` del mismo paciente; `appointment_id` o `consultation_id`, no ambos; correlativo con `LOCK TABLE` | Efectivo nace `pagado`, transferencia `pendiente`; `confirm` solo pendiente (409); `void` con motivo 5–500, no dos veces (409); trigger de inmutabilidad | `fecha_pago` siempre `now()` (M15); un mismo servicio se puede cobrar dos veces a la misma consulta (sin regla; probablemente correcto) |
| RF20 Historial por paciente | `GET /payments?patient_id=` (+ búsqueda por nombre, cédula, historia o n.º de recibo) | Paciente eliminado sigue visible (`Payment::patient` con `withTrashed`) | — |
| RF21 Valor y estado | `estado` + `estado_pago` en la consulta (`Consultation::paymentStatus:77-84`), cierre de caja diario y `sp_cerrar_caja` con `desactualizado` (`CashClosingController:70-135`) | Día futuro → 422; día sin pagos → ceros | — |
| RF22 Reporte de pacientes | — | — | **Falta** (A5) |
| RF23 Reporte de citas por período | — (`fn_citas_por_estado` solo alimenta el dashboard) | — | **Falta** (A5) |
| RF24 Reporte de pagos | `ReportController::payments/paymentsPdf` + `fn_ingresos_por_periodo`; `PaymentsReportRequest` valida año y mes no futuros | `sin_vacios` solo en el PDF | Visible para los tres roles (M4) |
| RF25 Resumen | `DashboardController` con 3 funciones de BD | Siempre 4 estados | Un solo test (ver §7) |
| RF26 Horario | `SaveBusinessHourRequest:30-80`: día 1–7, fin > inicio, máx. 8 turnos, sin cruces (contiguos permitidos); `PUT`/`DELETE` devuelven `citas_afectadas` y notifican en la misma transacción | Mover a otro día revisa el día anterior (probado) | — |
| RF27 Bloqueos | `SaveScheduleBlockRequest:33-104`: tipo fijado por rol, cierres sin horas, ausencia ≤ 1 mes, inicio no pasado al crear, en curso no cambia inicio ni termina en el pasado; 409 en pasado; `end-now` redondea a 15 min (`ScheduleBlock::endNow:57-77`) | `preview` antes de guardar; trigger guarda `citas_afectadas` | Solapes permitidos (B13) |

Flujos de error transversales verificados: 401 sin token o vencido; 403 con mensaje de la policy; 404 de modelo o ruta en español; 409 en estados que no aplican (restaurar, confirmar, anular, bloqueos); 422 con `errors` por campo; 429 en login, `check-cedula` y cambio de clave. Excepciones de BD no previstas (p. ej. el trigger `P0001`) llegarían como 500: la API nunca ejecuta esas sentencias.

## 2b. Autorización verificada rol por rol [2ª pasada]

Lectura completa de las 10 policies, los 40 `authorize()` y los Resources. ✔ = correcto y probado; ⚠ = correcto pero discutible; ✖ = brecha.

| Recurso | admin | medico | secretaria | Observación |
|---|---|---|---|---|
| Usuarios (`UserPolicy`) | CRUD, no se desactiva a sí mismo ✔ | solo su foto y perfil ✔ | solo su foto y perfil ✔ | `GET /users/{id}` de otro usuario → 403 para no admin ✔ |
| Pacientes (`PatientPolicy`) | 403 en todo ✔ | lectura; eliminados visibles ✔ | CRUD + restaurar + `check-cedula` ✔ | — |
| Historia (`MedicalHistoryPolicy`) | 403 ✔ | ver y editar ✔ | 403 ✔ | Editar paciente eliminado → 404 (ruta sin `withTrashed`) ✔ |
| Consultas (`ConsultationPolicy`) | 403 ✔ | ver, crear; corregir **solo las propias** ✔ | 403 ✔ | Otro médico → 403 (probado) ✔ |
| Embarazos y controles (`PregnancyPolicy`) | 403 ✔ | todo ✔ | 403 ✔ | Control de otro embarazo → 404 por `scoped` ✔ |
| Citas (`AppointmentPolicy`) | 403 ✔ | ver, cambiar estado, por reprogramar ✔ | ver, crear, reprogramar, estado ✔ | `consultation_id` solo médico ✔ |
| Horario (`BusinessHourPolicy`) | CRUD ✔ | CRUD ✔ | ver ✔ | — |
| Bloqueos (`ScheduleBlockPolicy`) | cierres CRUD; ausencias solo ver ✔ | ausencias **propias** CRUD; cierres ver ✔ | ver ✔ | `view` es `true` para todos: el admin lee el `motivo` de las ausencias del médico ⚠ (el usuario ya decidió no categorizar motivos) |
| Citas afectadas y por reprogramar | `preview` solo número; `citas_afectadas` solo fecha/hora ✔ | completo ✔ | completo ✔ | — |
| Notificaciones | propias ✔ (sin `paciente`) | propias ✔ | propias ✔ | 404 para ajenas (probado) ✔ |
| Pagos (`PaymentPolicy`) | **ver lista, detalle, recibo y cierre con identidad de pacientes** ✖/⚠ (A7) | 403; solo `estado_pago` ✔ | todo + cerrar caja ✔ | — |
| Reportes e ingresos | ver ✔ | ver ⚠ | ver ⚠ (M4) | `PaymentsReportRequest::authorize` = `true` |
| Disponibilidad | ver ✔ | ver ✔ | 403 ✔ | — |
| Tipos de consulta, servicios, settings | admin edita tipos; todos leen ✔ | leer ✔ | leer ✔ | `services` sin gestión (seeder) |

Filtros por usuario o paciente verificados: `NotificationController` (todas las consultas con `user_id`), `IndexScheduleBlockRequest` (`mias=1` por `registrado_por`), `ConsultationPolicy::update` (`medico_id`), `ScheduleBlockPolicy::update` (`registrado_por`), `PrenatalControlController` (`scoped` por embarazo), `Appointment::patient()->withTrashed()` (la secretaria ve el nombre de la paciente eliminada en citas pasadas: correcto, no es dato clínico).

Exposición de datos de otros: no se encontró ningún endpoint que devuelva registros de otro usuario sin pasar por policy o filtro, salvo A7 (admin ↔ identidad de pacientes en pagos), que es una decisión de alcance y no un fallo de código.

---

## 3. Base de datos: procedimientos, funciones y triggers

### Motor

PostgreSQL **18.6** (`SELECT version()`), base `tesis` (desarrollo) y `tesis_test` (pruebas). Extensiones: `plpgsql 1.0`, `unaccent 1.1`.
Soporta: funciones en SQL y PL/pgSQL (escalares, de tabla y de trigger), **procedimientos** con `CALL` y control transaccional, triggers por fila/sentencia, vistas y vistas materializadas, tipos rango y **multirango** (`tsmultirange`, `range_agg`, operadores `*` y `-`), restricciones `CHECK`, `EXCLUDE` (con `btree_gist`), índices parciales, bloqueos consultivos, `generate_series`, agregados con `FILTER`, JSON (`jsonb`). El proyecto usa todo lo anterior salvo vistas, `EXCLUDE` y vistas materializadas.

### Inventario (verificado en `pg_proc` y `pg_trigger` de la base `tesis`, 2026-11-12)

| Objeto | Tipo / lenguaje | Qué hace | Definido en | Lo usa el backend |
|---|---|---|---|---|
| `fn_ingresos_por_periodo(desde, hasta, agrupacion)` | Función de tabla, PL/pgSQL, STABLE | Ingresos por día o por mes: cantidades y totales de efectivo, transferencias, pendientes y anulados; una fila por período aunque no haya pagos; valida agrupación y rango con `RAISE EXCEPTION` | `database/migrations/2026_11_11_230224_create_report_functions_and_payments_trigger.php:28-77` | Sí: `ReportFunctions::incomeByPeriod` → `ReportController::payments/paymentsPdf`, `DashboardController` (6 meses); también desde `fn_resumen_dashboard` y `sp_cerrar_caja` |
| `fn_citas_por_estado(desde, hasta)` | Función de tabla, SQL, STABLE | Citas del período por estado, siempre los 4 estados en orden | misma migración `:79-88` | Sí: `ReportFunctions::appointmentsByState` → `DashboardController` |
| `fn_resumen_dashboard(fecha)` | Función de tabla, SQL, STABLE | Contadores del día y del mes: citas, pacientes activos y nuevos, ingresos de hoy y del mes, transferencias pendientes | `:90-117` | Sí: `ReportFunctions::dashboardSummary` → `DashboardController` |
| `fn_pagos_inmutables()` + **`trg_pagos_inmutables`** | Función de trigger PL/pgSQL; `BEFORE UPDATE OR DELETE ON payments` | Prohíbe borrar un pago, cambiar recibo, monto, paciente, servicio, fecha o autor, y reactivar un anulado (`ERRCODE P0001`) | `:119-147` | Segunda barrera: la API nunca lo intenta. Solo se desactiva en `PaymentSeeder::renumberReceipts` (`database/seeders/PaymentSeeder.php:240-243`) |
| **`sp_cerrar_caja(fecha, usuario, cerrado_en)`** | Procedimiento PL/pgSQL | Toma la fila de `fn_ingresos_por_periodo` del día y la inserta/actualiza en `cash_closings` (`ON CONFLICT (fecha)`) | `:149-183` | Sí: `ReportFunctions::closeCash` (`CALL`) → `CashClosingController::store` (`POST /cash-closing`) |
| `fn_horas(tsmultirange)` | Función escalar, SQL, IMMUTABLE | Horas cubiertas por un conjunto de rangos | `database/migrations/2026_11_12_002820_create_availability_functions_and_blocks_trigger.php:36-42` | Indirecto: la usan las dos siguientes |
| `fn_disponibilidad_por_dia(desde, hasta)` | Función de tabla, SQL, STABLE | Por día: horas de turno, horas de cierre y horas de ausencia, con `range_agg`, intersección y diferencia de multirangos (sin contar solapes dos veces; el cierre gana a la ausencia) | `:44-79` | Sí: `ReportFunctions::availability` → `ReportController::availability/availabilityPdf` |
| `fn_horas_de_bloqueo(bloqueo, desde, hasta)` | Función escalar, SQL, STABLE | Horas de turno que un bloqueo cubre dentro de un período | `:81-100` | Sí: `ReportFunctions::blockHours` → reporte de disponibilidad (lista de bloqueos) |
| `fn_bloqueo_citas_afectadas()` + **`trg_bloqueo_citas_afectadas`** | Función de trigger PL/pgSQL; `BEFORE INSERT OR UPDATE OF fecha_inicio, fecha_fin, hora_inicio, hora_fin ON schedule_blocks` | Guarda en `schedule_blocks.citas_afectadas` cuántas citas programadas cubría el bloqueo al registrarlo | `:102-121` | Sí: columna leída por el reporte de disponibilidad (`ReportController::availabilityReport`) |
| Vistas / vistas materializadas | — | **Ninguna** | — | — |

Otros objetos de integridad en la BD [V `pg_constraint`, `pg_indexes`]:
- 20 restricciones `CHECK`: estados y enums (`users_rol`, `appointments_estado`, `payments_estado/metodo_pago`, `pregnancies_estado/riesgo/motivo_cierre`, `schedule_blocks_tipo`, `notifications_tipo`), coherencia de horas y fechas (`appointments_horas`, `business_hours_horas/dia_semana`, `schedule_blocks_fechas/horas`, `consultation_types_duracion`), reglas de pagos (`payments_referencia`, `payments_pendiente`, `payments_anulacion`) y de cierre de embarazo (`pregnancies_cierre`, `pregnancies_fecha_cierre`).
- Índices únicos parciales: `appointments_programada_slot_unique (fecha, hora_inicio) WHERE estado='programada'` y `pregnancies_patient_en_curso_unique (patient_id) WHERE estado='en_curso' AND deleted_at IS NULL`.
- FKs con `restrictOnDelete`, soft delete en las cinco tablas clínicas (`Consultation`, `MedicalHistory`, `Patient`, `Pregnancy`, `PrenatalControl`).
- Extensión `unaccent` para búsqueda sin tildes (migración `2026_11_09_223325`).

Pruebas que los cubren [V]: `tests/Feature/DatabaseObjectsTest.php` (trigger de pagos: 3; `fn_ingresos_por_periodo`: 2), `tests/Feature/Http/Controllers/AvailabilityReportTest.php` (multirangos, trigger de bloqueos, permisos + PDF), `tests/Feature/Http/Controllers/CashClosingTest.php` (`sp_cerrar_caja` y `desactualizado`), `DashboardControllerTest.php`, `ReportControllerTest.php`.

### Revisión de cada función y procedimiento [2ª pasada]

| Objeto | Manejo de errores | Casos límite revisados | Observación |
|---|---|---|---|
| `fn_ingresos_por_periodo` | `RAISE EXCEPTION` (22023) si `p_agrupacion ∉ {dia, mes}` o `p_hasta < p_desde` (probado) | Pago a las 23:59:59 del último día cuenta, al segundo siguiente no (probado); `mes` con `p_desde` a mitad de mes etiqueta el período con el 1.º del mes pero solo suma desde `p_desde`; sin pagos → fila con ceros | `STABLE`; no llama a `now()`: la fecha siempre llega desde Laravel (buena práctica, evita depender de la zona horaria del servidor de BD) |
| `fn_citas_por_estado` | Sin validación de rango (rango invertido → 4 filas en cero, sin error) | Siempre devuelve los 4 estados en orden fijo | Suficiente: el único llamador pasa mes actual |
| `fn_resumen_dashboard` | Sin validación (fecha nula → `NULL`s) | `ingresos_mes` suma `fn_ingresos_por_periodo` desde el 1.º del mes; `pacientes_nuevos_mes` usa `created_at` | Reutiliza la función de ingresos: una sola definición de «cobrado» |
| `fn_pagos_inmutables` / `trg_pagos_inmutables` | `P0001` con mensaje en español | `IS DISTINCT FROM` maneja `NULL`; permite `pendiente → pagado`, `→ anulado`, nunca `anulado → otro` | No protege `metodo_pago`, `referencia`, `banco`, `observaciones` (M6) |
| `sp_cerrar_caja` | Sin `EXCEPTION`; FK de `cerrado_por` y `NOT NULL` protegen la inserción | Día sin pagos → ceros; cerrar dos veces → `ON CONFLICT (fecha) DO UPDATE` (probado con `desactualizado`) | `p_cerrado_en` lo pasa Laravel; el `DEFAULT LOCALTIMESTAMP(0)` solo aplicaría a llamadas manuales |
| `fn_horas` | `IMMUTABLE`; `COALESCE(…, 0)` | Multirango vacío → 0 | — |
| `fn_disponibilidad_por_dia` | Sin validación: rango invertido → 0 filas (`generate_series` vacío); Laravel lo evita porque el request valida año y mes | Día sin turnos → 0/0/0; bloqueo de varios días con horas → esas horas cada día; cierre y ausencia solapados → el cierre gana (`(t.rango - b.cierre) * b.ausencia`); dos ausencias solapadas → `range_agg` las une (probado «without counting overlaps twice») | Usa el horario **actual** (M14) |
| `fn_horas_de_bloqueo` | `COALESCE(sum, 0)`; id inexistente → 0 | Bloqueo que entra y sale del período → `GREATEST/LEAST` recortan | `generate_series` con `timestamp`: correcto para `date` |
| `fn_bloqueo_citas_afectadas` / `trg_bloqueo_citas_afectadas` | Sin errores posibles (solo cuenta) | Horas `NULL` = día completo; dispara solo al cambiar fechas u horas; `UPDATE … SET fecha_inicio = fecha_inicio` en la migración rellena los existentes | Cuenta citas pasadas en `programada` (B6); no considera `estado = atendida` (correcto: ya ocurrió) |

Patrón común: ninguna función llama a `now()`/`CURRENT_DATE`; todas reciben la fecha desde Laravel (zona `America/Guayaquil`). Las columnas son `timestamp without time zone` y Laravel escribe hora local, así que el sistema es coherente siempre que la aplicación tenga la zona correcta; en producción conviene fijar también `timezone = 'America/Guayaquil'` en PostgreSQL (D-01).

### Índices, restricciones y normalización [2ª pasada]

- **Índices existentes (44, `pg_indexes`):** además de PK y únicos, `appointments (fecha, estado)`, `(patient_id)`; `consultations (patient_id, fecha)`; `payments (fecha_pago, estado)`, `(patient_id)`; `pregnancies (patient_id, estado)`; `prenatal_controls (pregnancy_id, fecha)`; `schedule_blocks (fecha_inicio, fecha_fin)`, `(tipo)`; `notification_recipients (user_id, leida_en)`; `notifications (created_at)`; `audit_logs (user_id, created_at)`, `(auditable_type, auditable_id)`; `patients (apellidos, nombres)`; `business_hours (dia_semana)`.
- **Faltan (M9, M10):** índices en 8 FKs; un índice de expresión `((datos->>'embarazo_id')::bigint)` en `notifications` para `PregnancyNotifier::pendingPregnancies` (`whereNotExists` con cast, `:55`); y que las consultas dejen de usar `whereDate` para aprovechar los existentes. La búsqueda `unaccent(col) ilike` no puede usar índice B-tree: aceptable para < 10 000 pacientes; si creciera, índice `GIN pg_trgm` sobre `unaccent(...)` (requiere función `IMMUTABLE` envolvente).
- **Restricciones:** 20 `CHECK`, 2 únicos parciales, FKs `RESTRICT`. Faltan `CHECK` en `patients.estado_civil`, `payments.monto > 0`, `services.precio >= 0` (M11). `EXCLUDE` para solapes (BD-04).
- **Normalización:** el esquema está en 3FN con tres desnormalizaciones deliberadas y defendibles: `cash_closings` (foto histórica de totales, por diseño), `notifications.datos` (jsonb con la foto de las citas al momento del cambio, porque luego se reprograman) y `schedule_blocks.citas_afectadas` (misma razón, rellenado por trigger). `users.foto` como base64 en `text` es una decisión de entorno (bitácora 11-08-v3: NTFS sin symlinks, sin GD). `medical_histories` 1–1 con `patients` se justifica por la separación administrativo/clínico y la policy distinta. `pregnancies.fpp` y `prenatal_controls.semanas_gestacion` son derivados almacenados (calculados en el modelo y recalculados al corregir la FUM): explicarlo como «derivado controlado» si el tribunal pregunta por redundancia.
- **Tipos:** `numeric` para dinero ✔; `smallint` para contadores clínicos ✔; `time without time zone` para horas ✔; `varchar` + `CHECK` para enums (en lugar de tipos `ENUM` de PostgreSQL: más fácil de migrar) ✔.

### Transacciones y concurrencia [2ª pasada]

| Flujo | Mecanismo | Estado |
|---|---|---|
| Dos citas en el mismo hueco | `pg_advisory_xact_lock(hashtext('agenda:YYYY-MM-DD'))` + revalidación + índice parcial `(fecha, hora_inicio)` | ✔ mismo inicio; ⚠ solape parcial solo por el lock (M1) |
| Dos consultas para la misma cita | `consultations.appointment_id UNIQUE` → 422 y rollback del estado `atendida` (probado) | ✔ |
| Dos embarazos en curso | índice parcial `pregnancies_patient_en_curso_unique` → 422 (probado «even if validation is bypassed») | ✔ |
| Dos controles para la misma consulta | `prenatal_controls.consultation_id UNIQUE` → 422 | ✔ |
| Dos recibos con el mismo número | `LOCK TABLE payments IN SHARE ROW EXCLUSIVE MODE` + `max+1` + `UNIQUE` (probado «keeps receipt numbers unique») | ✔ (el lock serializa todos los cobros: aceptable con una secretaria) |
| Cerrar caja dos veces / mientras entra un pago | `sp_cerrar_caja` con `ON CONFLICT`; `desactualizado` compara la foto con el día (`CashClosingController::isOutdated`) | ✔ |
| Confirmar o anular dos veces | `UPDATE` único; segunda llamada → 409 por estado | ✔ (sin `SELECT … FOR UPDATE`, pero el trigger impide `anulado → pagado`) |
| Dos pacientes con el mismo `numero_historia` generado | «buscar y luego insertar» sin bloqueo | ✖ 500 posible (M5) |
| Bloqueo + notificación + citas afectadas | `DB::transaction` en `store`, `update`, `endNow` y en turnos | ✔ |
| Desactivar usuario + revocar tokens | dos sentencias sin transacción (`UserController:60-66`) | ⚠ inofensivo (si falla la segunda, el usuario queda inactivo y el token se rechaza al vencer o en la próxima revisión; **nota:** `activo` solo se comprueba en el login, por eso se revocan los tokens) |

### ¿Coincide con la tesis?

- **Capítulo 3 (Marco investigativo)** no menciona objetos de base de datos: habla de entrevista, observación y la Tabla 4 de procesos. No hay contradicción, pero tampoco respaldo.
- **Capítulo 2 §2.3.3.3** describe PostgreSQL como motor con «procedimientos almacenados, funciones definidas por el usuario» en abstracto.
- **Capítulo 4 §4.4.1.4** describe el backend como **MVC** y a PostgreSQL solo como almacenamiento. `TITULACION.md` pide describirlo como «API en capas (rutas → FormRequest → Controller → Model/Service)». **Diferencia a corregir en el documento.**
- Conclusión: el proyecto tiene más objetos de BD de los que el documento declara. Falta en la tesis una sección «Objetos de la base de datos» con la tabla de arriba y la regla de división: reglas de negocio en Laravel; agregaciones, integridad y operaciones transaccionales en PostgreSQL (ya anotado como pendiente en `TITULACION.md`).

### Candidatos reales para nuevos objetos (no inventados: cada uno cubre una necesidad existente)

| Prioridad | Objeto propuesto | Necesidad que cubre | Por qué en la BD |
|---|---|---|---|
| P0 | `fn_pacientes_por_periodo(desde, hasta, agrupacion)` y `fn_citas_por_periodo(desde, hasta, agrupacion)` (filas por día/mes con cantidades por estado) | RF22 y RF23, los dos RF que faltan | Mismo patrón y misma justificación que `fn_ingresos_por_periodo`; el reporte es agregación pura |
| P0 | `trg_auditoria_inmutable` sobre `audit_logs` (`BEFORE UPDATE OR DELETE` → excepción) | LOPDP: la bitácora no puede alterarse ni desde la aplicación ni con SQL directo | Es integridad, no lógica de negocio; replica el patrón de `trg_pagos_inmutables` |
| P1 | `trg_clinico_sin_borrado` sobre `consultations`, `medical_histories`, `pregnancies`, `prenatal_controls` (`BEFORE DELETE` → excepción; opcional: impedir cambiar `patient_id`) | Regla «los registros clínicos no se borran» hoy solo garantizada por soft delete en Eloquent | Segunda barrera igual que en pagos |
| P1 | Restricción `EXCLUDE USING gist (fecha WITH =, tsrange(fecha+hora_inicio, fecha+hora_fin) WITH &&) WHERE (estado IN ('programada','atendida'))` con `btree_gist` | Cierra M1: dos citas solapadas no pueden coexistir aunque falle la aplicación | Solo la BD puede garantizarlo ante concurrencia |
| P1 | `fn_registrar_acceso(...)` o, más simple, insertar en `audit_logs` desde `AuthController::login` (sin objeto nuevo) | Auditoría de accesos (A4) | Decidir en PLAN B-03 (recomendado: en Laravel; el trigger no conoce al usuario HTTP) |
| P2 | `fn_ingresos_por_servicio(desde, hasta)` | Hoy `ReportController::incomeReport` (`:82-99`) agrega por servicio con Eloquent; mover a la BD deja el principio «agregaciones en la BD» sin excepciones | Coherencia; permite reutilizarla en el PDF y en el dashboard |
| P2 | `sp_registrar_pago(...)` que tome el bloqueo de tabla y asigne el correlativo | Hoy en `Payment::register` (`Payment.php:62-70`) | Operación transaccional de ejemplo para el tribunal; no urgente |
| P2 | Vista `v_resumen_paciente` (último control, embarazo en curso, última consulta, deuda) | Ficha del paciente para el médico | Solo si el frontend la necesita; evitar objetos sin uso |
| P1 [2ª pasada] | Índices en las 8 FKs sin índice + índice de expresión en `notifications` + `CHECK` de `estado_civil`, `monto`, `precio` | M9, M11 | Son objetos de BD baratos y visibles para el tribunal |
| P2 [2ª pasada] | `fn_gpac(patient_id)` → `(gestas, partos, abortos, cesareas)` = antecedentes de `medical_histories` + embarazos cerrados del sistema por `motivo_cierre` | M12 (coherencia clínica) | Cálculo puro sobre dos tablas; evita duplicar la regla en PHP. **DECISIÓN del doctor** sobre la semántica |
| P2 [2ª pasada] | `business_hours.vigente_desde/vigente_hasta` y `fn_disponibilidad_por_dia` que elija el turno vigente en cada día | M14 | Solo si el reporte de disponibilidad se usará para meses pasados |
| No recomendado | `fn_horarios_libres(fecha)` | — | Duplicaría `AgendaService` (reglas de negocio en dos sitios) |

---

## 4. Diferencias entre tesis y proyecto

Estado: **completo** / **parcial** / **falta** / **excede** (hay más de lo prometido: hay que agregarlo al documento).

| Objetivo o requisito (tesis.md / TITULACION.md) | Dónde se implementa | Estado |
|---|---|---|
| OE1 Analizar y modelar procesos → requisitos | Cap. 3 y §4.4.1.1 (RF01–RF25); `TITULACION.md` añade RF26–RF27 | **Parcial**: la tesis no tiene RF26 (horario), RF27 (bloqueos) ni los módulos de notificaciones, tipos de consulta, embarazos y controles, cierre de caja; Tabla 4 no refleja horario/bloqueos |
| OE2 Infraestructura y herramientas (rendimiento, escalabilidad, seguridad) | §4.4.1.3–4.4.1.4; `composer.json`, `package.json`, `config/` | **Parcial**: faltan en la tesis Sanctum, Pest, dompdf, Bruno (sí está), bun, TanStack, zod, objetos de PostgreSQL; §4.4.1.4 dice MVC (corregir a API en capas); sin despliegue ni medición de rendimiento |
| OE3 Diseñar, desarrollar y evaluar (aceptación por RF + SUS) | Código + 606 tests; evaluación no hecha | **Parcial**: desarrollo hecho; faltan pruebas de aceptación con el médico y la secretaria y el cuestionario SUS |
| RF01–RF04 Auth, usuarios, roles, restricción por rol | `AuthController`, `UserController`, `UserPolicy`, `EnsureUserHasRole`, 10 policies | **Completo** (+ perfil propio, foto y `PASSWORD_STRICT`: excede) |
| RF05–RF08 Pacientes | `PatientController`, `PatientPolicy`, búsqueda `unaccent` | **Completo** (+ soft delete, restaurar, verificar cédula: excede) |
| RF09 Antecedentes | `MedicalHistoryController` | **Completo** (campos pendientes de validar con el doctor) |
| RF10–RF13 Consultas y nuevas atenciones | `ConsultationController`, `ConsultationPolicy` | **Completo** (+ embarazos y controles prenatales, cierre con motivo, aviso a las 44 semanas: excede) |
| RF14–RF18 Citas y agenda | `AppointmentController`, `AgendaService`, `AvailableSlotController` | **Completo** (+ rangos de 15 min, tipos de consulta, por reprogramar) |
| RF19–RF21 Pagos | `PaymentController`, recibo PDF, `CashClosingController` | **Completo** (+ transferencias, anulación, cierre de caja con `sp_cerrar_caja`: excede; la tesis §2.3.2.3 solo menciona efectivo) |
| RF22 Reporte de pacientes | — | **Falta** |
| RF23 Reporte de citas por período | — (`fn_citas_por_estado` solo sirve al dashboard) | **Falta** |
| RF24 Reporte de pagos | `ReportController::payments` + PDF, `fn_ingresos_por_periodo` | **Completo** |
| RF25 Resumen de actividad | `DashboardController`, `fn_resumen_dashboard` | **Completo** (+ disponibilidad de la agenda con multirangos: excede) |
| RF26 Horario de atención (solo TITULACION) | `BusinessHourController`, notificaciones | **Completo**; **falta en tesis.md** |
| RF27 Días no laborables (solo TITULACION) | `ScheduleBlockController`, `trg_bloqueo_citas_afectadas` | **Completo**; **falta en tesis.md** |
| RNF03–RNF06 Seguridad (hash, auth/autorización, confidencialidad, CIA) | bcrypt, Sanctum, policies, CORS, errores en español | **Parcial**: sin HTTPS/CSP (no hay despliegue), auditoría de accesos pendiente, avisos de `composer audit` |
| Auditoría LOPDP de accesos y cambios clínicos (TITULACION, no está como RNF en la tesis) | `AuditLog::saveAudited` en 4 controladores | **Parcial** (solo cambios; sin consulta; sin accesos) |
| RNF07–RNF11 Usabilidad y compatibilidad (responsiva, navegadores, móvil) | Frontend React con layout móvil, tema claro/oscuro | **Completo** [S: verificado solo por bitácoras y capturas descritas, no ejecutado hoy] |
| RNF12–RNF14 Mantenibilidad, escalabilidad, PostgreSQL | Capas, FormRequests, Resources, Enums, Services; PostgreSQL 18 | **Completo** |
| Respaldo de BD al menos diario (TITULACION) | — | **Falta** |
| Metodología Scrum (sprints de 1 semana) | Bitácoras diarias en `.claude/docs/sesiones/` (12) y planes en `../frontend/docs/superpowers/` | **Parcial**: hay trazabilidad por sesión, no por sprint (sin backlog ni burndown documentado) |
| Entrega por pruebas de aceptación por RF | Tests Pest por RF; sin actas de aceptación con usuarios | **Parcial** |
| [2ª pasada] §2.3.3.4 cita JWT (Fastly) como mecanismo de tokens | Sanctum emite tokens **opacos** (hash en `personal_access_tokens`), no JWT | **Diferencia de redacción**: corregir la tesis («tokens de acceso personal», no JWT) |
| [2ª pasada] §2.3.3.4 y Tabla 1 (Ramírez & Moreno): cifrado AES-256, MFA, anonimización | Sin cifrado en reposo, sin MFA, sin seudonimización; solo bcrypt, HTTPS (pendiente) y policies | **Falta / fuera de alcance**: decirlo explícitamente en la tesis como trabajo futuro, o el tribunal lo preguntará |
| [2ª pasada] §2.3.3.5 accesibilidad WCAG | 241 `aria-*`/`htmlFor`, `role="alert"`; sin auditoría WCAG formal | **Parcial**: una pasada con Lighthouse/axe sería evidencia barata (PLAN E-14) |
| [2ª pasada] §2.3.3.3 GitLab con CI/CD «automatización de pruebas» | Repos en **GitHub** (`origin` de ambos), sin CI | **Decidido (2026-11-17): GitHub.** Corregir la tesis a GitHub y añadir CI con GitHub Actions (D-05) |
| [2ª pasada] §2.3.2.3 «notificación automática al profesional sobre las citas programadas» | Notificaciones solo por cambios de horario, bloqueos y embarazos; el médico ve la agenda, pero no recibe aviso de citas nuevas | **Falta (menor)**: o se implementa `cita_creada` al médico (barato, mismo mecanismo) o se acota en la tesis |
| [2ª pasada] §2.3.2.2 maniobras de Leopold (situación, presentación fetal) y Tabla 1 (Vélez: indicadores de anemia) | `prenatal_controls` no tiene presentación fetal ni hemoglobina | **DECISIÓN del doctor** (entrevista pendiente desde 10-28): campos mínimos del control |
| [2ª pasada] Tabla 1 (Zevallos): tiempos antes/después (atención −50 %, acceso a HCE 7 → 1 min) y `TITULACION.md` paso 1 «mediciones de línea base» | Sin mediciones | **Falta**: medir 3 tareas en papel y en el sistema (PLAN E-12) |
| [2ª pasada] §4.4.2 Fase II (Scrum) vacía | 12 bitácoras con fechas y commits = 3 sprints reales (10-28→11-02, 11-03→11-08, 11-09→11-12) | **Parcial**: redactar los sprints a partir de las bitácoras (PLAN E-13) |
| [2ª pasada] Bitácora 10-28: «se quitó `payments.metodo_pago`: solo efectivo» | Repuesto el 11-10 con transferencias | Decisión revertida sin reflejar en §2.3.2.3 de la tesis |
| [2ª pasada] Bitácora 11-08-v2: «se permiten controles en embarazos finalizados» | Revertido el 11-09: embarazo cerrado → 422 | Coherente con `API.md`; mencionar en la tesis como regla |
| [2ª pasada] Bitácora 10-28: ¿el médico registra pacientes? ¿pacientes extranjeras sin cédula? | Solo la secretaria; solo cédula ecuatoriana | **DECISIÓN DEL USUARIO** nunca cerrada |

---

## 4b. Frontend a fondo [2ª pasada]

| Aspecto | Verificado | Hueco |
|---|---|---|
| Validación | zod en 7 archivos de esquema; replica reglas del backend: cédula (`lib/cedula.ts` = `CedulaEcuatoriana`), fechas no futuras/pasadas, CIE-10 por regex, monto > 0 con 2 decimales, referencia obligatoria en transferencia (`PaymentSheet.tsx:35`), presión diastólica < sistólica (`control-schema.ts:33`), contraseña según `VITE_PASSWORD_STRICT` | Las reglas viven dos veces (backend y zod): si cambia una, hay que cambiar la otra. `GET /schedule/settings` ya centraliza los límites de agenda; no hay equivalente para el resto |
| Errores de la API | `ApiError` con `status`, `errors`, `body`; 401 → `clearSession` + redirección; 403 → mensaje; 422 → `applyApiErrors` (30 formularios); 409 manejado donde aplica (`DeletePatientButton.tsx:51`, bloqueos); `meta.handledStatuses/silent/notifyOnce` en consultas; toast único por código | **Sin `ErrorBoundary`** de React: un error de render deja la pantalla en blanco (PLAN F-07) |
| Estados de carga y vacíos | 86 usos de `isPending/isLoading`, 70 de `EmptyState/ErrorState`; `FullScreenLoader` al restaurar sesión; botones deshabilitados durante `isPending`; `AgendaPage` cargado bajo demanda | — |
| Rutas protegidas | `RequireAuth` (sin sesión → `/login` con `from`; rol → `ForbiddenPage`); `canAccess` evita volver a una ruta prohibida tras el login; menú por rol (`navigation.ts`) | — (el backend sigue siendo la barrera real) |
| Token | `localStorage` «sesion» (token + `expiresAt` + user); temporizador que cierra la sesión al vencer; `GET /me` al recargar (si falla por red, conserva la sesión); logout revoca en el servidor y limpia aunque falle; `queryClient.clear()` al entrar y salir (no se mezclan datos entre usuarios) | Token legible por cualquier script del origen (M2); sin renovación: a las 8 h se cierra la sesión en medio de un formulario (aceptable: avisar en la tesis) |
| PDFs | `openPdf` abre la pestaña antes del `fetch` (evita bloqueo de pop-ups), `blob` + `createObjectURL`, revoca a los 60 s | — |
| Configuración | `VITE_API_URL` y `VITE_PASSWORD_STRICT` en `.env.example`; TypeScript estricto; ESLint con `react-hooks` | `vite.config.ts` sin `build.sourcemap=false` explícito ni `base` (revisar en D-04) |
| Pruebas | 5 archivos `bun test` (lógica pura: dinero, cierre de embarazo, serie de presión, esquema de control, enlaces de notificaciones); Playwright local con API simulada y «recorrido real» por rol que falla ante cualquier escritura | Ningún test de `api.ts`, `storage.ts`, `RequireAuth` ni formularios (PLAN F-08) |

## 4c. Pruebas: qué hay y qué falta [2ª pasada]

**Qué hay (454 `it/test`, 606 casos con datasets):** 23 archivos de controladores con la matriz 401/403 por rol en cada módulo, reglas de agenda (20 casos en `AgendaServiceTest`), transacciones y rollback (consultas, historia, embarazos), carreras simuladas (cita, consulta), objetos de BD (trigger de pagos, `fn_ingresos_por_periodo`, trigger de bloqueos, multirangos, `sp_cerrar_caja`), seeders (11), policies (10), purga y aviso programados, PDFs (recibo, cierre, reportes), migraciones de datos (rangos de citas, tipos de bloqueo).

**Rutas críticas sin prueba o con una sola (orden de prioridad):**

1. **Solape parcial concurrente de citas** (M1): dos peticiones con el mismo día y rangos 09:00–10:00 y 09:15–09:45 fuera del lock → hoy la BD lo aceptaría. Test que documente la brecha y que BD-04 debe volver verde.
2. **`GET /dashboard`**: un solo test; faltan: día sin datos, mes sin citas, los tres roles.
3. **Objetos de BD sin test propio:** `fn_citas_por_estado` (rango invertido, estados en orden), `fn_resumen_dashboard` (día vacío), `fn_horas_de_bloqueo` (bloqueo que cruza el período, id inexistente), `sp_cerrar_caja` directo (día vacío, doble cierre). Hoy se prueban solo a través de los endpoints.
4. **Admin y datos de pacientes en pagos** (A7): un test por rol sobre `PaymentResource` cuando se decida B-15.
5. **Seeders en producción** (B-01): `app()->environment('production')` → sin cuentas ni pacientes ficticios.
6. **Auditoría**: inmutabilidad de `audit_logs` (BD-02), accesos (B-05), consulta por el admin (B-06).
7. **Control prenatal a paciente eliminada** (B8) y **`atendida` antes de la hora** (B7): dos tests pequeños que fijan la regla.
8. **Reportes RF22–RF23** cuando existan (período vacío, roles, PDF).
9. **Límite global** (B-07): 429 tras N peticiones autenticadas.
10. **Frontend**: `api.ts` (401 limpia sesión y llama al manejador; 422 llena `errors`; `blob`), `storage.ts` (sesión vencida → `null`), `cedula.ts` (ya existe la regla, no el test). Con `bun test` y sin dependencias nuevas.

## 4d. Rendimiento [2ª pasada]

- **Sin N+1 en los listados principales** [V]: `AppointmentController::index/agenda` (`with patient, consultationType, consultation:id`), `PaymentController::index` (5 relaciones), `ConsultationController::paginated` (`patient, medico, payments`), `PregnancyController::index` (`with patient`, `withCount`), `NotificationController::index` (`creadoPor`), `UserController`. El test «loads the consultations with a fixed number of queries» lo fija para citas.
- **N+1 confirmados:** `ScheduleBlockController::index` (M13) y `ReportController::availabilityReport` (`blockHours` por bloqueo, `:184`; aceptable: ≤ 30 bloqueos por período).
- **Trabajo en PHP que podría ser SQL:** `AgendaService::appointmentsToReschedule` carga **todas** las citas pendientes y las filtra en memoria (`:275-318`); `firstOverlapping` carga todos los embarazos de la paciente. Volúmenes de un consultorio (cientos de citas futuras): aceptable, documentar.
- **Índices no aprovechados por `whereDate`** (M10): hoy invisible; con 50 000 citas se notaría en agenda y reportes.
- **Paginación:** todos los listados grandes paginan (`per_page ≤ 100`, bloqueos ≤ 100, notificaciones ≤ 50); sin paginar y acotados: agenda (≤ 62 días), horarios libres (1 día), turnos, tipos, servicios, controles por embarazo, citas afectadas y por reprogramar (sin límite de fechas, pero son citas pendientes).
- **Reportes:** funciones `STABLE` con `generate_series` (≤ 366 filas) y joins por índice de fecha (cuando no se usa `whereDate`); el reporte anual de disponibilidad llama a `fn_disponibilidad_por_dia` dos veces (día y mes): una sola llamada agrupada en PHP ahorraría la mitad.
- **PDF:** dompdf síncrono (A4/A5, sin imágenes salvo nada): < 1 s esperado [S]. **Front:** FullCalendar con `lazy()`; Recharts en Reportes; sin medición de bundle (E-11).

---

## 5. Preparación para la sustentación

### 5.1 Quince preguntas probables del tribunal (con la respuesta corta)

1. **¿Por qué Laravel sin vistas, si dice MVC en el capítulo 4?** Porque el frontend es una SPA React; Laravel expone solo una API REST en capas (ruta → FormRequest → Controller → Model/Service → Resource). Corregir el documento (§4.4.1.4).
2. **¿Dónde está la lógica de negocio y dónde la base de datos?** Reglas de negocio en Laravel (`AgendaService`, FormRequests, policies); agregaciones, integridad y operaciones transaccionales en PostgreSQL (8 funciones, 1 procedimiento, 2 triggers, 20 CHECK, 2 índices parciales). Mostrar la tabla de la sección 3.
3. **¿Qué hace el procedimiento almacenado y por qué es un procedimiento y no una función?** `sp_cerrar_caja` escribe (inserta o reemplaza la foto del cierre); se invoca con `CALL`. Las funciones solo leen (`STABLE`).
4. **¿Cómo evita que dos citas se crucen?** Validación en `AgendaService`, bloqueo consultivo por día en la transacción y un índice único parcial; punto débil: el índice solo cubre el mismo inicio (ver M1; si se implementa `EXCLUDE`, responder con eso).
5. **¿Cómo protege los datos clínicos (LOPDP)?** Roles con policies (la secretaria recibe 403 en historia, consultas y embarazos), soft delete, auditoría de cambios con valores anteriores y nuevos, purga de notificaciones a 90 días, datos ficticios en desarrollo. Punto débil: auditoría de accesos y consulta de la bitácora (A4).
6. **¿Cómo se autentica el frontend y por qué tokens y no cookies?** Sanctum con tokens Bearer de 8 h porque la SPA vive en otro origen; CORS restringido a `FRONTEND_URL`. Riesgo conocido: token en `localStorage` (M2).
7. **¿Qué pasa si se cae la conexión a mitad de un registro?** Transacciones: consulta + control prenatal, pago + correlativo, auditoría + modelo. Mostrar `AuditLog::saveAudited` y `Payment::register`.
8. **¿Cómo garantiza que un recibo no se altere?** Pagos sin `PUT`/`DELETE`; se anulan con motivo; `trg_pagos_inmutables` lo impide incluso por SQL directo; correlativo con `LOCK TABLE`.
9. **¿Cómo probó el sistema?** 606 casos automatizados (Pest sobre PostgreSQL real, por RF), colección Bruno con aserciones, pruebas E2E locales con Playwright, y (pendiente) aceptación con los usuarios + SUS.
10. **¿Por qué PostgreSQL y no MySQL?** Multirangos, índices parciales, `EXCLUDE`, PL/pgSQL, `unaccent`, `FILTER`; requisito del proyecto (RNF14). Mostrar `fn_disponibilidad_por_dia`.
11. **¿Qué significa «Scrum» en un proyecto de una persona?** Sprints semanales con backlog priorizado (`TITULACION.md` «Próximos pasos»), bitácora por sesión y revisión con el doctor. Punto débil: formalizar sprints en el documento.
12. **¿Cómo escala si el consultorio crece a dos médicos?** No está en el alcance (un médico). Explicar qué cambiaría: `medico_id` en citas y ausencias, horario por médico.
13. **¿Dónde se despliega y cómo se respalda?** Fuera de alcance: la tesis (un solo autor) abarca el desarrollo, no la implementación. Respuesta como recomendación: VPS con Nginx + PHP-FPM + PostgreSQL, `pg_dump` diario por cron, HTTPS con Let's Encrypt.
14. **¿Qué pasa con las citas cuando el médico registra una ausencia?** El trigger guarda cuántas quedaron dentro; la API responde `citas_afectadas`; se notifica a los otros roles; la secretaria tiene la lista «por reprogramar» (calculada, no es un estado).
15. **¿Qué mide el reporte de disponibilidad y de qué sirve al consultorio?** Horas de atención perdidas por ausencias y cierres, sin contar solapes, con multirangos; apoya decisiones de agenda y no es control de asistencia.

Preguntas adicionales que la segunda pasada hace probables [2ª pasada]: **(16)** «¿Los datos están cifrados?» (no en reposo; bcrypt para claves, HTTPS en tránsito, acceso por rol; cifrado de columnas es trabajo futuro). **(17)** «¿Por qué la cédula es obligatoria si hay pacientes extranjeras?» (decisión pendiente; alternativa: pasaporte con otra validación). **(18)** «¿Qué pasa si el admin olvida su contraseña?» (comando de consola; sin flujo por correo porque no hay servidor de correo en el alcance). **(19)** «¿Por qué `whereDate` si la columna ya es `date`?» (hallazgo propio: corregido en B-14). **(20)** «¿Los reportes de meses pasados cambian si cambia el horario?» (sí: M14; se explica como limitación).

### 5.2 Puntos débiles a corregir antes de sustentar (orden)

1. A1 seeders en producción, A2 dependencias, A3 permisos de `.env` (una sesión, bajo riesgo).
2. A5 RF22–RF23 con funciones de PostgreSQL (dos sesiones) → cierra la tabla de RF.
3. A4 auditoría: trigger de inmutabilidad, registro de accesos, endpoint de consulta para el admin (dos sesiones).
4. M1 restricción `EXCLUDE` (una sesión) → respuesta sólida a la pregunta 4.
5. ~~A6 despliegue + backup + cron~~ — fuera de alcance (2026-11-17): la tesis solo abarca el desarrollo.
6. Documento: RF26–RF27, módulos que exceden, sección de objetos de BD, MVC → API en capas, transferencias en §2.3.2.3.
7. Evaluación: pruebas de aceptación por RF con el doctor y la secretaria + SUS.
8. [2ª pasada] A7: decidir qué ve el admin de los pagos antes de escribir la sección de permisos de la tesis.
9. [2ª pasada] M9–M11: índices de FK, `whereDate` y `CHECK` faltantes (una sesión; el tribunal de BD lo revisa).
10. [2ª pasada] Cerrar las decisiones abiertas desde el 10-28 (cédula extranjera, médico y pacientes, campos del control) en la entrevista con el doctor, y corregir JWT/GitLab/cifrado en la tesis para no prometer lo que no está.

### 5.3 Resumen de la arquitectura para diagramar

**Componentes (diagrama de despliegue/arquitectura):**
- Navegador (PC y móvil) → SPA React/TypeScript (Vite build estático) → HTTPS/JSON → API Laravel (PHP-FPM) → PostgreSQL 18.
- Dentro de Laravel: `routes/api.php` → middleware (`auth:sanctum`, `throttle`) → FormRequest (validación + `authorize` → Policy) → Controller → Services (`AgendaService`, `ReportFunctions`, `ScheduleNotifier`, `PregnancyNotifier`) → Models/Enums (+ `AuditLog`) → PostgreSQL (tablas, `fn_*`, `sp_cerrar_caja`, `trg_*`) → API Resource / dompdf.
- Procesos programados (`schedule:run`): purga de tokens (diario), purga de notificaciones > 90 días (diario), aviso de embarazos sin cierre (07:00).

**Módulos (casos de uso por actor):** Admin: usuarios, tipos de consulta, horario, cierres, reportes. Médico: pacientes (lectura), historia, consultas, embarazos y controles, estado de citas, ausencias, horario, reportes y disponibilidad. Secretaria: pacientes, citas y agenda, pagos, recibos, cierre de caja, por reprogramar, reportes administrativos. Sistema: notificaciones y avisos programados.

**Entidades (ER):** `users`, `patients` 1–1 `medical_histories`, 1–N `appointments` (N–0..1 `consultation_types`), 1–N `consultations` (0..1 ← `appointments`), 1–N `pregnancies` 1–N `prenatal_controls` (0..1 ← `consultations`), 1–N `payments` (N–1 `services`, 0..1 → `consultations`), `cash_closings`, `business_hours`, `schedule_blocks` (→ `users`), `notifications` 1–N `notification_recipients` (→ `users`), `audit_logs` (polimórfica → clínicas, → `users`), `personal_access_tokens`.

**Secuencias que vale la pena dibujar:** (1) login y token; (2) crear cita con `available-slots`, validación, bloqueo consultivo e índice; (3) registrar consulta con control prenatal y auditoría en una transacción; (4) registrar pago → correlativo → recibo PDF → `sp_cerrar_caja`; (5) crear bloqueo → trigger `citas_afectadas` → notificación → por reprogramar.

---

## 6. Supuestos y límites de esta revisión

- No se ejecutaron la suite de tests, `bun run build` ni migraciones (indicación del usuario). Las cifras de tests provienen de `grep` y de la bitácora del 2026-11-12.
- No se leyó el contenido de `.env`; solo sus permisos y su ausencia del historial de git.
- La base `tesis_test` no se inspeccionó; se asume que `RefreshDatabase` la deja igual que `tesis` [S].
- El comportamiento responsivo y el tema oscuro se dan por hechos según las bitácoras del frontend [S].
- `tesis.md` se revisó según lo indicado en la primera pasada (cap. 1 y 3 completos; caps. 2 y 4 por encima) y en la segunda con detalle (caps. 1, 2 y 4: definiciones, Tabla 1 de antecedentes, herramientas, RF/RNF y Fase II).
- [2ª pasada] Sigue sin ejecutarse la suite ni el build del frontend; los hallazgos de rendimiento son por lectura (`whereDate`, N+1) y consultas al catálogo de PostgreSQL, no por medición.
- [2ª pasada] La revisión del frontend se hizo sobre `api.ts`, `AuthProvider`, `query-client`, `RequireAuth`, `navigation`, `LoginPage`, `open-pdf`, `cedula`, los esquemas zod de 9 formularios y conteos con `grep`; no se leyó cada página.
