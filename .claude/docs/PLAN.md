# PLAN — Tareas hasta la sustentación

Elaborado el 2026-11-12 a partir de `ARQUITECTURA.md` (leerlo primero: ahí están las evidencias con archivo y línea).
Actualizado el 2026-11-13 con la segunda pasada: las tareas nuevas llevan **[2ª pasada]**; los IDs anteriores no cambian.
Cada tarea cabe en una sesión. Al terminarla: marcar `[x]`, anotar el hash del commit y actualizar la bitácora del día.

**Prioridad:** P0 = necesario antes de sustentar · P1 = importante · P2 = opcional.
**Modelo sugerido:** `sonnet` para tareas que siguen un patrón ya existente en el repo; `opus` para diseño, migraciones con datos o decisiones con varios caminos.
**DECISIÓN DEL USUARIO** = depende del tutor, del tribunal o del doctor; no avanzar sin respuesta.

Orden recomendado (por dependencias): B-01 → B-02 → BD-01 → B-03 → B-04 → F-01 → F-02 → BD-02 → B-05 → B-06 → F-03 → **BD-08 → B-14** → BD-04 → **B-15 (tras decidir A7)** → F-07 → fase E. (Despliegue D-01…D-04: fuera de alcance.)
Las tareas pequeñas de la segunda pasada (B-16, B-18, B-19) caben al final de cualquier sesión.

---

## Backend

### P0

- [x] **B-01 Seeders seguros para producción** — Hecho 2026-12-09 (`266c9bf`): `ProductionSeeder` (admin desde `ADMIN_EMAIL`/`ADMIN_PASSWORD`, catálogo, horario), `BusinessHoursSeeder`; pruebas en `tests/Feature/ProductionSeederTest.php`.
  - Objetivo: que `php artisan migrate --seed` en producción no cree usuarios con clave `password` ni pacientes ficticios (A1).
  - Archivos: `database/seeders/DatabaseSeeder.php`, nuevo `database/seeders/ProductionSeeder.php` (admin con `ADMIN_EMAIL`/`ADMIN_PASSWORD` del `.env`, catálogo `CatalogSeeder`, horario `ScheduleSeeder`), `.env.example`, `tests/Feature/DatabaseSeederTest.php`, `TITULACION.md`.
  - Aceptación: `DatabaseSeeder` solo llama a los seeders ficticios en `local`/`testing`; test que, simulando `production`, verifica que no existen pacientes ni `secretaria@consultorio.test`; la suite completa pasa.
  - Modelo: `sonnet` (patrón ya existe en `DatabaseSeeder.php:29`).

- [x] **B-02 Dependencias y permisos** — Hecho 2026-12-09: symfony/* y league/commonmark en `5fbede6` (Symfony 8.2.0 aceptado por el usuario); `laravel/framework` 13.46.0 en `0efded4` (composer audit sin avisos, suite en verde). Permisos de `.env`: omitidos en Windows por decisión del usuario; en el servidor Linux va `chmod 600 .env` (anotado en `README.md`).
  - Objetivo: cerrar los 10 avisos de `composer audit` (A2) y los permisos de `.env` (A3).
  - Archivos: `composer.lock` (solo `symfony/*` y `league/commonmark`, sin cambiar versiones mayores), permisos de `.env` y `.env.example` (`chmod 600`).
  - Aceptación: `composer audit` sin avisos; suite completa en verde; commit propio «Actualiza dependencias con avisos de seguridad».
  - Modelo: `sonnet`.

- [x] **B-03 RF22 Reporte de pacientes por período** — Hecho 2026-11-23 (`669c7c0`): `GET /reports/patients` + `/pdf`; los tres roles (supuesto: la pregunta 3 seguía sin respuesta, se usó el criterio del reporte de ingresos: solo totales); distribuciones sobre los pacientes activos al final del período; `ReportFunctions::patientsByPeriod/patientsDistribution`, `PatientsReportRequest`, vista `reports.patients`. Queda la tarea original abajo como referencia.
  - Objetivo: `GET /reports/patients?period=month|year&year=&month=` + `/pdf`: pacientes registrados por día o mes, total acumulado, por estado civil y por rango de edad; sin datos personales (solo totales).
  - Archivos: `app/Http/Requests/PatientsReportRequest.php` (copiar de `PaymentsReportRequest`), `app/Services/ReportFunctions.php` (`patientsByPeriod`), `app/Http/Controllers/ReportController.php`, `resources/views/reports/patients.blade.php`, `routes/api.php`, `tests/Feature/Http/Controllers/ReportControllerTest.php`, `bruno/Reports/`, `.claude/docs/API.md`, `cambios-para-frontend.md`.
  - Aceptación: JSON con `filas`, `totales`, `por_estado_civil`, `por_edad`; PDF A4; permisos (**DECISIÓN DEL USUARIO**: ¿los tres roles o solo admin y secretaria?); tests de contenido, de período vacío y de permisos.
  - Modelo: `sonnet` (patrón de `ReportController::incomeReport`).

- [x] **B-04 RF23 Reporte de citas por período** — Hecho 2026-11-23 (`669c7c0`): `GET /reports/appointments` + `/pdf`; llega al final del período (lo agendado); tasa de inasistencia = no asistió / (atendidas + no asistió); desglose por tipo de consulta.
  - Objetivo: `GET /reports/appointments?period=...` + `/pdf`: citas por día o mes y por estado (programadas, atendidas, no asistió, canceladas), tasa de inasistencia, por tipo de consulta.
  - Archivos: `AppointmentsReportRequest.php`, `ReportFunctions::appointmentsByPeriod`, `ReportController`, `resources/views/reports/appointments.blade.php`, `routes/api.php`, tests, Bruno, `API.md`, `cambios-para-frontend.md`.
  - Aceptación: igual que B-03; el dashboard sigue usando `fn_citas_por_estado` sin cambios.
  - Modelo: `sonnet`.

- [x] **B-05 Auditoría de accesos** (depende de BD-02) — Hecho 2026-12-09 (`28d1117`): `AuditLog::record`; login, login_fallido, logout y lectura de historia, consulta y embarazo (`ver`); listados no auditados. Decisión tuya aplicada (ver preguntas).
  - Objetivo: cumplir «auditoría de accesos» (A4): registrar en `audit_logs` el inicio de sesión (éxito y fallo, con email e IP), el cierre de sesión y la **lectura** de datos clínicos (ver historia, consulta, embarazo) con `accion` = `login`, `login_fallido`, `logout`, `ver`.
  - Archivos: `app/Models/AuditLog.php` (método `record(string $accion, ?Model $auditable, Request $request, array $datos = [])`), `app/Http/Controllers/AuthController.php`, `MedicalHistoryController::show`, `ConsultationController::show`, `PregnancyController::show`, tests nuevos `tests/Feature/AuditAccessTest.php`, `API.md` (sección Auditoría).
  - Aceptación: cada acción listada crea una fila; un login fallido no revela si el email existe; la lectura de listados paginados **no** se audita (volumen); suite en verde.
  - **DECISIÓN DEL USUARIO:** qué cuenta como «acceso»: solo login/logout (mínimo) o también lecturas clínicas (recomendado para LOPDP).
  - Modelo: `opus` (decisión de alcance y diseño del registro; luego `sonnet` puede extenderlo).

- [x] **B-06 Consulta de la bitácora de auditoría** — Hecho 2026-12-09 (`1b47237`): `GET /audit-logs` solo admin; muestra campos cambiados, no valores (decisión respondida). Pruebas en `AuditLogControllerTest.php`.
  - Objetivo: `GET /audit-logs?user_id=&accion=&auditable_type=&from=&to=&per_page=` para el **admin** (solo lectura; sin contenido clínico: muestra campos cambiados, no valores, salvo **DECISIÓN DEL USUARIO**).
  - Archivos: `app/Http/Requests/IndexAuditLogRequest.php`, `app/Http/Controllers/AuditLogController.php`, `app/Http/Resources/AuditLogResource.php`, `app/Policies/AuditLogPolicy.php`, `routes/api.php`, tests, Bruno `Audit/`, `API.md`, `cambios-para-frontend.md`.
  - Aceptación: admin 200 paginado y filtrado; médico y secretaria 403; test de que `valores_anteriores/nuevos` no se exponen a quien no corresponde.
  - Modelo: `sonnet`.

### P1

- [x] **B-07 Límite global de peticiones** — Hecho 2026-12-09 (`e4beb6c`): `throttle:api` 120/min por usuario; `API.md` (convenciones); pruebas en `tests/Feature/Http/Middleware/ApiRateLimitTest.php`. — `throttle:api` (p. ej. 120/min por usuario, definido en `AppServiceProvider`) en el grupo `auth:sanctum` de `routes/api.php`; test en `tests/Feature/Http/Middleware/`. `sonnet`.
- [x] **B-08 Permisos de reportes e ingresos** — Hecho 2026-12-09 (`4a02c1d`), **provisional — confirmar con el doctor**: reporte de ingresos y dashboard solo admin y médico (403 a la secretaria); pacientes y citas para los tres. `API.md` y pruebas por rol actualizados.
- [ ] **B-09 Datos del recibo** — rellenar `CONSULTORIO_DIRECCION`, `CONSULTORIO_TELEFONO`, `CONSULTORIO_RUC` y confirmar `CONSULTORIO_NOMBRE`. **DECISIÓN DEL USUARIO** (pedirlos al doctor); no requiere modelo.
- [ ] **B-10 Cron y comandos en producción** — documentar en `README.md` del backend: `* * * * * php artisan schedule:run`, `php artisan optimize`, variables obligatorias; verificar `php artisan schedule:list`. `sonnet`.
- [x] **B-14 [2ª pasada] Reemplazar `whereDate` por comparaciones directas** — Hecho 2026-12-09 (`e8c0d7f`): sin `whereDate` en `app/`; suite 689/689 sin tocar tests. EXPLAIN (bitácora): `appointments_fecha_estado_index` se usa con `fecha = ?`; el cierre de caja usa `payments_fecha_pago_estado_index` con el rango del día. Con la base de desarrollo (87 filas) el planificador elige escaneo secuencial salvo que se fuerce; anotado en la bitácora.
  - Objetivo: que las consultas por fecha usen los índices (M10).
  - Archivos: `AppointmentController` (5), `ReportController` (5), `ScheduleBlock` (5), `AgendaService` (3), `CashClosingController` (2), `PaymentController` (2), `ConsultationController` (2), `Appointment::pending`, `Pregnancy::firstOverlapping`, `UpdatePregnancyRequest`, `PregnancyNotifier`. Columnas `date` → `where('fecha', op, $fecha)`; `fecha_pago` → `where('fecha_pago', '>=', $dia)->where('fecha_pago', '<', $dia->addDay())`.
  - Aceptación: suite completa en verde sin cambiar ningún test; `EXPLAIN` de `GET /appointments?date=` y del cierre de caja usa el índice (anotar la salida en la bitácora).
  - Modelo: `sonnet` (cambio mecánico, pero tocar `pending()` y los bordes de día exige correr toda la suite).
- [x] **B-15 [2ª pasada] Qué ve el admin de los pagos** — Hecho 2026-12-09 (`4a02c1d`), **provisional — confirmar con el doctor** (opción a): el admin no ve lista ni recibos de pagos (403), solo totales del cierre de caja (`pagos: []`). Frontend pendiente: F-09 en `cambios-para-frontend.md`.

### P2

- [ ] **B-11 Correlativo de historia sin carrera** — en `Patient::nextNumeroHistoria` capturar `UniqueConstraintViolationException` y reintentar (o secuencia `patients_numero_historia_seq`); test con dos creaciones. `sonnet`.
- [x] **B-12 Limpieza** — Hecho 2026-12-09 (`10f7929`): borrados `tests/Feature/ExampleTest.php` y `tests/Unit/ExampleTest.php` (aprobado por el usuario); comando `inspire` eliminado; `API.md` revisado 2026-12-09.
- [ ] **B-13 `fn_ingresos_por_servicio`** (depende de BD-05) — reemplazar la agregación Eloquent de `ReportController::incomeReport:82-99` por la función. `sonnet`.
- [ ] **B-16 [2ª pasada] Reglas pequeñas pendientes** — un commit: (a) `StorePrenatalControlRequest` rechaza pacientes eliminadas (B8); (b) `UpdateAppointmentStatusRequest` compara fecha **y hora de fin** para `atendida`/`no_asistio` (B7; **DECISIÓN**: ¿se permite marcar atendida al empezar la cita?); (c) cota inferior de fecha en consultas, controles y FUM (`after_or_equal:` nacimiento de la paciente o `1900-01-01`) (B9); (d) atributo `patient_id` y afines en `lang/es/validation.php` (B10). Un test por regla. `sonnet`.
- [x] **B-17 [2ª pasada] Auditar cambios administrativos** — Hecho 2026-12-09 (`34c94cb`): cambios de pacientes y usuarios (`actualizar`), `eliminar` y `restaurar` de pacientes; contraseña y foto solo por nombre de campo. Pruebas en `tests/Feature/AuditAdminChangesTest.php`. Frontend: entrada pendiente en `cambios-para-frontend.md`. — `AuditLog::saveAudited` en `PatientController::update/destroy/restore` y `UserController::update/destroy` (B11), sin valores de contraseña ni foto. Tests. `sonnet`.
- [ ] **B-18 [2ª pasada] Quitar el N+1 de `GET /schedule/blocks`** — calcular `citas_por_reprogramar` con una sola consulta por página (citas pendientes entre la menor `fecha_inicio` y la mayor `fecha_fin`) y asignar en PHP; test «fixed number of queries» como el de citas (M13). `sonnet`.
- [x] **B-19 [2ª pasada] Higiene del repositorio** — Hecho 2026-12-09: ramas `feature/*` ya integradas borradas con `git branch -d` (backend: 4; frontend: 5). Sin push.
- [x] **B-20 [2ª pasada] Notificar al médico las citas nuevas** — Hecho 2026-12-09 (`8665136`), **provisional — confirmar con el doctor**: tipo `cita_creada` al agendar y al reprogramar; solo médicos activos. Sin tablas nuevas; diagramas: el modelo no cambia, el texto de §2.3.2.3 sí puede mencionarlo. Frontend pendiente (`cambios-para-frontend.md`).

- [x] **B-21 Monto de pago no mayor al precio del servicio** (P1) — Hecho 2026-12-09 (`a474e66`). Respondida: sí, la API rechaza con 422.
- [x] **B-22 Bug: `GET /schedule/available-slots` responde 500 cuando el día tiene bloqueos** — Hecho 2026-12-09 (`9ae5e8c`): `AgendaService::freeIntervals` pasa a colección base antes de `map()`/`merge()`. Prueba: `AvailableSlotControllerTest` («answers the free slots of a day with a partial block…»). Lo encontró E-07. Verificado 2026-12-09: sin `toBase()` la prueba falla (500) y con él pasa.
  - Problema: `StorePaymentRequest` solo exige `monto` entre 0,01 y 99 999,99; la interfaz ya no deja cobrar más que el precio (`PaymentSheet.tsx`), pero la API sí lo acepta.
  - Archivos: `app/Http/Requests/StorePaymentRequest.php` (regla en `after()` comparando con `services.precio`), `tests/Feature/Http/Controllers/PaymentControllerTest.php`, `API.md`, `cambios-para-frontend.md`.
  - Aceptación: monto > precio → 422 en `monto`; monto menor (descuento) y monto igual → 201; suite en verde.
  - Modelo: `sonnet`.

### Backend / infraestructura (despliegue)

> **Fuera de alcance (decidido 2026-11-17):** la tesis es de **un solo autor** y abarca solo el **desarrollo**; la implementación (despliegue en un servidor) corresponde a tesis de dos personas. No preguntar más por hosting. D-01 a D-04 quedan descartadas como tareas; en la tesis se describen como recomendación para una implementación futura (entorno sugerido: VPS con Nginx + PHP-FPM + PostgreSQL, HTTPS con Let's Encrypt, `pg_dump` diario por cron).

- [-] **D-01 Elegir hosting y preparar el entorno** — Descartado: fuera de alcance (solo desarrollo).
- [-] **D-02 HTTPS y cabeceras** — Descartado: fuera de alcance (solo desarrollo).
- [-] **D-03 Respaldo diario** — Descartado: fuera de alcance (solo desarrollo). El RNF de respaldo pasa a la tesis como recomendación para la implementación.
- [-] **D-04 Build y publicación del frontend** — Descartado: fuera de alcance (solo desarrollo). El build ya se verifica en el CI (D-05).
- [x] **D-05 CI en GitHub Actions** — `.github/workflows/ci.yml` en cada repo: backend con servicio PostgreSQL 18 y PHP 8.5, `composer install`, Pint, Pest; frontend con bun 1.4.4, `bun run lint`, `bun run build`, `bun test`. P1. Hecho el 2026-11-17: primer run en verde en ambos repos (CI #1, backend `d7492c0` en 1 min 6 s, frontend `668d20e` en 33 s).

---

## Frontend

### P0

- [x] **F-01 Reportes › Pacientes** — Hecho 2026-11-23 (frontend sin commit): `PatientsReportPage`, `DistributionList`, pestaña en `ReportsTabs`, ruta en `App.tsx`.
  - Objetivo: pestaña nueva en `ReportsTabs.tsx` con selector de período compartido (`ReportPeriod.tsx`), indicadores, gráfico de altas por período, tablas por estado civil y edad, botón PDF (`open-pdf.ts`).
  - Archivos: `../frontend/src/features/reports/api.ts`, `types/report.ts`, `features/reports/PatientsReportPage.tsx`, `ReportsTabs.tsx`, `App.tsx`, `layouts/navigation.ts` (si cambia el rol), `.claude/docs/cambios-para-backend.md` (estado `Aplicado`).
  - Aceptación: lint y build en verde; estados vacío, cargando y error (`ListStates.tsx`); PC y móvil; roles según B-03.
  - Modelo: `sonnet` (copiar `IncomeReportPage.tsx`).

- [x] **F-02 Reportes › Citas** — Hecho 2026-11-23 (frontend sin commit): `AppointmentsReportPage`, `AppointmentsBars` (barras apiladas con los colores de `--cita-*`). Original: — igual que F-01 con barras apiladas por estado y tasa de inasistencia; reutilizar `status-colors.ts` de citas. `sonnet`.

### P1

- [x] **F-03 Auditoría (admin)** (depende de B-06) — Hecho 2026-12-09 (frontend `f560582`): `/audit` con filtros y paginación; solo admin. — página `/audit` en el menú del admin: tabla paginada con filtros (usuario, acción, fechas), sin mostrar valores clínicos. `sonnet`.
- [ ] **F-04 Pruebas E2E versionadas** — mover a `../frontend/e2e/` una versión reducida de `e2e-local/` (3 recorridos: login por rol, crear cita, registrar pago) con API simulada, script `bun run e2e`, y excluir capturas de git. Evidencia para el cap. 4. `sonnet`.
- [x] **F-05 Manejo de sesión documentado** — Hecho 2026-12-09 (solo documentación, sin commit: repo frontend): sección «Qué ve cada rol» en `../frontend/README.md`, marcada provisional.

### P2

- [ ] **F-06 Pantalla de verificación rápida** — página `/estado` solo admin que muestre versión, `expires_at` del token y últimos avisos programados (útil en la demo). `sonnet`.
- [x] **F-07 [2ª pasada] `ErrorBoundary` global** (P1) — Hecho 2026-12-09 (frontend `d8b8a4f`): `ErrorBoundary` en `main.tsx` y por página en `AppLayout`; pruebas con bun test. — componente propio (sin dependencias nuevas) que envuelva `<App />` en `main.tsx` y cada página en `AppLayout`, con mensaje en español y botón «Recargar»; un test con `bun test` que renderice un hijo que lance. `sonnet`.
- [ ] **F-08 [2ª pasada] Tests del núcleo del cliente** (P1) — con `bun test` y `fetch` simulado: `api.ts` (401 limpia la sesión y llama al manejador, 422 llena `errors`, `blob`, error de red → `status 0`), `storage.ts` (vencida → `null`), `cedula.ts`, `navigation.canAccess`. Sin añadir librerías (si se quiere testing-library, pedir aprobación). `sonnet`.
- [x] **F-09 [2ª pasada] Aplicar B-15 y B-08 en la interfaz** — Hecho 2026-12-09, **sin commit** (el repo frontend no se commitea desde aquí; lint, build y 54 tests en verde): `can.viewPaymentList` y `can.viewIncome`; admin redirigido de `/payments` al cierre de caja, cierre sin detalle de pagos; secretaria con reportes de pacientes y citas sin montos; `/reports/income` solo admin y médico.

---

## Base de datos

### P0

- [x] **BD-01 Funciones para RF22 y RF23** — Hecho 2026-11-23 (`669c7c0`): migración `2026_11_23_100000` con `fn_pacientes_por_periodo`, `fn_pacientes_distribucion`, `fn_citas_por_periodo` y `fn_citas_por_tipo`; pruebas en `tests/Feature/ReportFunctionsTest.php`.
  - Objetivo: `fn_pacientes_por_periodo(p_desde date, p_hasta date, p_agrupacion text)` → `(periodo, nuevos, acumulados)` y `fn_citas_por_periodo(p_desde, p_hasta, p_agrupacion)` → `(periodo, programadas, atendidas, no_asistio, canceladas, total)`; una fila por período aunque esté vacío; validación con `RAISE EXCEPTION ... ERRCODE '22023'`.
  - Archivos: nueva migración `create_patient_and_appointment_report_functions` (con `dropObjects()` como en `2026_11_11_230224`), `tests/Feature/DatabaseObjectsTest.php` (agregar 2–3 casos: período vacío, agrupación inválida, conteo por estado), `TITULACION.md` (lista de objetos).
  - Aceptación: `SELECT * FROM fn_citas_por_periodo('2026-11-01','2026-11-30','dia')` devuelve 30 filas; tests en verde; `php artisan migrate:fresh` limpio (lo ejecuta el usuario o el modelo con su permiso).
  - Modelo: `sonnet` (copiar la estructura de `fn_ingresos_por_periodo`).

- [x] **BD-02 Bitácora inmutable** — Hecho 2026-11-17 (`ca7ec77`): migración `2026_11_17_100000`, también bloquea `TRUNCATE`. — `fn_auditoria_inmutable()` + `trg_auditoria_inmutable BEFORE UPDATE OR DELETE ON audit_logs` que lance `P0001`; test en `DatabaseObjectsTest` (patrón de «never lets a payment be deleted»). Nota: `model:prune` no toca `audit_logs`; si algún día se purga, hacerlo deshabilitando el trigger en un comando explícito. `sonnet`.

### P1

- [x] **BD-03 Triggers de protección clínica y de pagos** — Hecho 2026-11-17 (`ca7ec77`): migración `2026_11_17_100100`; además de `metodo_pago` fija `referencia` y `banco`. `PaymentSeeder::keepOnePendingTransfer` ya no convierte un efectivo en transferencia: registra un cobro nuevo. — (a) agregar `metodo_pago` a `fn_pagos_inmutables` (M6); (b) `trg_clinico_sin_borrado` en `consultations`, `medical_histories`, `pregnancies`, `prenatal_controls`: `BEFORE DELETE` → excepción, salvo `current_setting('app.permitir_borrado', true) = '1'` para `RefreshDatabase`/`migrate:fresh` (verificar que `TRUNCATE ... CASCADE` de `RefreshDatabase` no dispara triggers por fila: no lo hace, pero probarlo). Tests. `opus` (interacción con la suite de pruebas y los seeders).
- [x] **BD-04 Citas sin solape garantizado por la BD** — Hecho 2026-11-17 (`ca7ec77`): migración `2026_11_17_100200`; se conserva el índice único parcial; la base de desarrollo no tenía solapes; `AppointmentFactory` reparte horas en turnos sin solape (antes, al azar). T-01 cubierto en `DatabaseObjectsTest` y `AppointmentControllerTest`. — extensión `btree_gist`; `ALTER TABLE appointments ADD CONSTRAINT appointments_sin_solape EXCLUDE USING gist (fecha WITH =, tsrange(fecha + hora_inicio, fecha + hora_fin, '[)') WITH &&) WHERE (estado IN ('programada','atendida'))`; capturar `QueryException` 23P01 en `AppointmentController::saveSlot` con el mismo 422 que hoy; decidir si se conserva el índice único parcial (sí, es más barato) y qué pasa con citas `atendida` históricas solapadas del seeder (revisar `AppointmentSeeder`). Tests de concurrencia simulada. `opus`.

### P2

- [ ] **BD-05 `fn_ingresos_por_servicio(p_desde, p_hasta)`** — `(service_id, servicio, cantidad, total)` de pagos `pagado`; test. `sonnet`.
- [ ] **BD-06 `sp_registrar_pago`** — procedimiento que toma el `LOCK TABLE`, calcula el correlativo e inserta; `Payment::register` pasa a llamarlo con `CALL` y devuelve el id por parámetro `INOUT`. Solo si el tutor quiere otro procedimiento visible; de lo contrario, descartar. **DECISIÓN DEL USUARIO.** `opus`.
- [ ] **BD-07 Vista `v_resumen_paciente`** — solo si el frontend la necesita para la ficha del médico (último control, embarazo en curso, última consulta, pagos pendientes). `sonnet`.

### P1 [2ª pasada]

- [x] **BD-08 Índices y restricciones que faltan** — Hecho 2026-12-09 (`47e99ca`): migración `2026_12_09_140722`; 8 índices, expresión sobre `notifications.datos`, 3 CHECK; 5 pruebas en `DomainModelTest.php`. Validado en la base de desarrollo con `migrate` y `migrate:fresh --seed` (autorizado por el usuario).
  - Objetivo: cerrar M9 y M11 con una migración.
  - Contenido: índices en `payments(consultation_id)`, `payments(service_id)`, `consultations(medico_id)`, `appointments(consultation_type_id)`, `appointments(registrado_por)`, `schedule_blocks(registrado_por)`, `notifications(creado_por)`, `cash_closings(cerrado_por)`; índice de expresión `notifications (((datos->>'embarazo_id')::bigint))`; `CHECK` `patients_estado_civil_check IN (...)`, `payments_monto_check (monto > 0)`, `services_precio_check (precio >= 0)`.
  - Archivos: nueva migración `add_missing_indexes_and_checks`, `tests/Feature/DomainModelTest.php` (un test por CHECK: la BD rechaza), `TITULACION.md` (sección de BD), `ARQUITECTURA.md` §3 (marcar M9/M11 resueltos).
  - Aceptación: `migrate:fresh --seed` limpio (con permiso del usuario); suite en verde; consulta a `pg_constraint`/`pg_index` muestra los objetos.
  - Modelo: `sonnet`.

### P2 [2ª pasada]

- [ ] **BD-09 `fn_gpac(p_patient_id)`** — devuelve `(gestas, partos, abortos, cesareas)` = valores de `medical_histories` (antecedentes previos al sistema) + embarazos `finalizado` del sistema por `motivo_cierre` (`parto`→partos, `cesarea`→cesáreas, `aborto_*`/`ectopico`/`mola`→abortos; todos suman gestas). `MedicalHistoryResource` expone `gpac_calculado`. **DECISIÓN del doctor** sobre si la historia guarda solo lo previo. `opus` (semántica clínica + impacto en la validación `gestas ≥ suma`).
- [ ] **BD-10 Historial de turnos** — `business_hours.vigente_desde/vigente_hasta`, `BusinessHour::forDate` por vigencia, `fn_disponibilidad_por_dia` y `fn_horas_de_bloqueo` filtran por vigencia; `PUT/DELETE` cierran la vigencia en vez de modificar. Solo si el reporte de disponibilidad se usará históricamente (M14). `opus`.

---

## Pruebas prioritarias [2ª pasada]

Qué pruebas escribir primero y en qué archivo (detalle en `ARQUITECTURA.md` §4c). Cada una cabe en la sesión de la tarea que la motiva; las que no dependen de código nuevo (T-01, T-02, T-03, T-07) pueden hacerse ya.

| # | Prueba | Archivo | Motiva / depende |
|---|---|---|---|
| T-01 | Dos citas con solape **parcial** el mismo día (09:00–10:00 y 09:15–09:45) insertadas sin pasar por `AgendaService` → hoy la BD las acepta; tras BD-04 debe rechazar | `tests/Feature/DomainModelTest.php` | M1 / BD-04 |
| T-02 (hecho 2026-12-09, `29f5d5f`, `DashboardControllerTest.php`) | `GET /dashboard`: día sin datos, mes sin citas, los tres roles, `ingresos_ultimos_meses` con exactamente 6 filas | `tests/Feature/Http/Controllers/DashboardControllerTest.php` | RF25 |
| T-03 (hecho 2026-12-09, `29f5d5f`, `DatabaseObjectsTest.php`) | `fn_citas_por_estado` (rango invertido, orden fijo), `fn_resumen_dashboard` (día vacío), `fn_horas_de_bloqueo` (bloqueo que cruza el período; id inexistente → 0), `sp_cerrar_caja` directo (día vacío; doble cierre reemplaza) | `tests/Feature/DatabaseObjectsTest.php` | §3 (E-07) |
| T-04 | Seeders en producción no crean cuentas ni pacientes ficticios | `tests/Feature/DatabaseSeederTest.php` | B-01 |
| T-05 | `audit_logs` inmutable (UPDATE y DELETE fallan); login, logout y lecturas clínicas quedan registrados; `GET /audit-logs` solo admin | `DatabaseObjectsTest.php`, nuevo `AuditAccessTest.php`, `AuditLogControllerTest.php` | BD-02, B-05, B-06 |
| T-06 | `PaymentResource` por rol según la decisión de B-15 | `PaymentControllerTest.php` | B-15 |
| T-07 | Control prenatal a paciente eliminada → 422; `atendida` antes de la hora de fin de hoy → 422 (o el criterio decidido); fecha anterior al nacimiento → 422 | `PrenatalControlControllerTest.php`, `AppointmentControllerTest.php`, `ConsultationControllerTest.php` | B-16 |
| T-08 | Hecho 2026-11-23: reportes de pacientes y de citas: período vacío, roles, PDF, funciones directas | `ReportControllerTest.php`, `DatabaseObjectsTest.php` | BD-01, B-03, B-04 |
| T-09 | 429 tras el límite global autenticado | `tests/Feature/Http/Middleware/ThrottleApiTest.php` | B-07 |
| T-10 | `GET /schedule/blocks` con 20 bloqueos ejecuta un número fijo de consultas | `ScheduleBlockControllerTest.php` | B-18 |
| T-11 | Frontend: `api.ts`, `storage.ts`, `cedula.ts`, `canAccess` | `../frontend/src/lib/*.test.ts`, `auth/*.test.ts` | F-08 |

---

## Evidencias para el capítulo 4

Qué puede hacer un modelo solo (`[modelo]`), qué requiere al usuario (`[usuario]`) y qué es mixto (`[mixto]`). Carpeta propuesta: `docs/tesis/` en el backend (**DECISIÓN DEL USUARIO**: o dentro del documento directamente).

- [x] **E-01 Diagrama ER en Mermaid** `[modelo]` — `erDiagram` a partir de las migraciones y de `information_schema` (todas las tablas, PK/FK, cardinalidades). Archivo `docs/tesis/er.md`. `sonnet`. Hecho 2026-11-17 en PlantUML (no Mermaid): ER en PlantUML: `docs/tesis/diagramas/02-entidad-relacion.puml`; falta exportar a imagen.
- [x] **E-02 Diagrama de casos de uso** `[modelo]` — Mermaid (`flowchart` con actores) por rol, a partir de la tabla «Permisos por rol» de `API.md`. `sonnet`. Hecho 2026-11-17 en PlantUML (no Mermaid): `docs/tesis/diagramas/01-casos-de-uso.puml`; falta exportar a imagen.
- [x] **E-03 Diagrama de arquitectura y de despliegue** `[modelo]` — Mermaid con las capas de `ARQUITECTURA.md` §5.3; el de despliegue se presenta como **propuesto** para una implementación futura (no hay despliegue real). `sonnet`. Hecho 2026-11-17 en PlantUML (no Mermaid): `16-componentes.puml` y `17-despliegue-propuesto.puml`; falta exportar a imagen.
- [x] **E-04 Diagramas de secuencia** `[modelo]` — los cinco de `ARQUITECTURA.md` §5.3 (login, crear cita, consulta + control + auditoría, pago → recibo → cierre de caja, bloqueo → trigger → notificación). `sonnet`. Hecho 2026-11-17 en PlantUML (no Mermaid): `04` a `08` `-secuencia-*.puml` (más actividades `09`–`11` y estados `12`–`15`); falta exportar a imagen.
- [~] **E-05 Diccionario de datos** `[modelo]` — tabla por cada tabla de PostgreSQL (columna, tipo, nulo, por defecto, descripción, restricción) generada con consultas de solo lectura a `information_schema` y `pg_constraint`, más la tabla de objetos (funciones, procedimiento, triggers) de `ARQUITECTURA.md` §3. `sonnet`. **Estado 2026-12-09 (parcial):** `docs/tesis/diccionario-datos.md` generado desde la base de desarrollo (17 tablas, 235 columnas, funciones, procedimiento y triggers). Falta la columna «Descripción» de cada campo (la escribe el autor).
- [~] **E-06 Tabla de casos de prueba por RF** `[modelo]` — recorrer `tests/Feature/**` y producir: RF, id del caso, descripción, datos de entrada, resultado esperado, test que lo cubre, estado. Fuente: nombres de `it()`; incluir RF26–RF27 y los objetos de BD. `sonnet`. **Estado 2026-12-09 (parcial):** `docs/tesis/casos-prueba-por-rf.md`: 545 casos agrupados por RF o módulo, con estado de la corrida completa. Faltan las columnas de datos de entrada (se redactan a mano).
- [x] **E-07 Evidencia de pruebas automatizadas** `[mixto]` — el modelo ejecuta (con permiso) `php artisan test --compact` y `bru run bruno --env local` y guarda la salida en `docs/tesis/pruebas/`; el usuario toma la captura de la terminal. Incluir una prueba explícita por cada función y trigger de PostgreSQL (hoy faltan `fn_citas_por_estado`, `fn_resumen_dashboard` y `fn_horas_de_bloqueo` como casos propios). `sonnet`. **Estado 2026-12-09 (completado):** `php artisan test` 713/713 (`docs/tesis/pruebas/php-artisan-test.txt`). `scripts/bruno-run.sh` sobre `tesis_bruno` limpia: **103/103 peticiones y 101/101 pruebas** (`docs/tesis/pruebas/bru-run.txt`). Los 8 fallos de la corrida anterior eran de cableado de la colección, no de la API, y se corrigieron sin cambiar aserciones: foto de prueba en `bruno/fixtures/`; «Horarios libres» pasa a la carpeta Citas (antes corría después); el bloqueo parcial del médico se guarda en `ausenciaBlockId`; el control prenatal se movió a Embarazos (corre con el embarazo abierto); las notificaciones se leen con la secretaria, destinataria de los bloqueos; las fechas de la historia clínica son relativas. Después: «Restaurar perfil de prueba» devuelve al admin su nombre y teléfono del seeder, y «Terminar ahora» se prueba sobre un bloqueo en curso creado antes (aserción 200). La siembra es determinista: dos corridas dan las mismas 14 tablas (semilla fija de Faker; sin `random()` ni `inRandomOrder()`; hora de referencia 12:00 solo fuera de pruebas). Commits: `84761cb` (siembra) y `e5d23fa` (Bruno, bitácora y boost.json).
- [ ] **E-08 Lista de capturas** `[usuario]` — tomar con datos del seeder (nunca reales), PC y móvil, modo claro:
  1. Login y error de credenciales. 2. Inicio de cada rol (admin, médico, secretaria). 3. Pacientes: listado con búsqueda sin tildes, ficha, alta con verificación de cédula. 4. Historia clínica (médico) y el 403 de la secretaria. 5. Agenda mensual y semanal, formulario de cita con horarios libres, rechazo por bloqueo. 6. Consulta con control prenatal; embarazo con controles y cierre. 7. Horario de atención y bloqueo con citas afectadas; notificación; por reprogramar. 8. Pagos: registrar, recibo PDF, anular, cierre de caja y su PDF. 9. Reportes: resumen, ingresos (gráfico y PDF), disponibilidad (calendario), pacientes y citas (cuando existan). 10. Usuarios y perfil con foto. 11. pgAdmin: lista de funciones/procedimiento/triggers y una ejecución de `fn_disponibilidad_por_dia`. 12. Terminal: suite de tests y Bruno.
- [ ] **E-09 Correcciones al documento de la tesis** `[mixto]` — el modelo redacta un borrador por punto (no edita `tesis.md`): RF26–RF27 y módulos que exceden (tipos de consulta, notificaciones, embarazos, cierre de caja, disponibilidad); §4.4.1.4 MVC → API en capas; §2.3.2.3 transferencias; sección «Objetos de la base de datos»; herramientas faltantes (Sanctum, Pest, dompdf, bun, TanStack Query, zod); sprints Scrum con las fechas de las bitácoras. El usuario los integra. **DECISIÓN DEL USUARIO** sobre el estilo del tutor. `opus`.
- [ ] **E-10 Pruebas de aceptación y SUS** `[usuario]` — el modelo prepara las actas por RF (plantilla: RF, pasos, resultado esperado, resultado obtenido, firma) y el cuestionario SUS en español; el usuario las aplica al doctor y a la secretaria y registra los resultados. `sonnet` para las plantillas. 2026-11-26: acta y cuestionario listos en `docs/tesis/pruebas/`; falta aplicarlos.
- [x] **E-11 Métricas para OE2** `[mixto]` — tiempos de respuesta de 5 endpoints con `ab` o `k6` contra el seeder (p95), tamaño del build del frontend, líneas de código por capa (`cloc`). Sirve para «rendimiento y escalabilidad». `sonnet`. — Hecho en `f187016` con `scripts/medir-endpoints.mjs` (Node, en lugar de `ab`/`k6`) y `docs/tesis/metricas-oe2.md`. Valores provisionales: se repiten en un equipo fijo antes de la sustentación. El `cloc` no está instalado: se usó `wc -l`.
- [ ] **E-12 [2ª pasada] Línea base manual vs. sistema** `[usuario]` — cronometrar en el consultorio tres tareas en papel (buscar una historia, agendar una cita, cerrar la caja del día) y repetirlas en el sistema con datos ficticios; tabla antes/después como en Zevallos (Tabla 1 de la tesis). El modelo prepara la plantilla. `sonnet` para la plantilla.
- [ ] **E-13 [2ª pasada] Sprints Scrum para §4.4.2** `[modelo]` — redactar la Fase II a partir de las 12 bitácoras y `git log`: sprint 1 (28/10–02/11: base, auth, pacientes, citas, horario), sprint 2 (03/11–08/11: consultas, bloqueos, notificaciones, tipos, embarazos, usuarios), sprint 3 (09/11–12/11: cierre de embarazos, pagos, reportes, dashboard, disponibilidad); por sprint: objetivo, historias, commits, pruebas, revisión. `sonnet`.
- [ ] **E-14 [2ª pasada] Accesibilidad y rendimiento del frontend** `[mixto]` — Lighthouse (o axe) en login, agenda y pacientes, en PC y móvil; guardar los informes y corregir lo barato (contraste, nombres accesibles). Evidencia para §2.3.3.5 (WCAG) y RNF07–RNF08. `sonnet`.
- [ ] **E-15 [2ª pasada] Correcciones al documento detectadas en la segunda pasada** `[mixto]` — además de E-09: JWT → tokens opacos de Sanctum; GitLab → GitHub (decidido 2026-11-17); cifrado AES-256/MFA/anonimización → trabajo futuro explícito; «notificación al profesional» → acotar o B-20; limitación del reporte de disponibilidad (horario actual); regla «sin controles en embarazos cerrados». `opus` para el borrador.

---

## Pendientes del documento de tesis (anotado 2026-11-23, revisar después)

- [ ] **Aplicar la revisión de `tesis-v2` (2026-11-25):** textos y correcciones en `docs/tesis/revision-tesis-v2-2026-11-25.md`. «HTTPS» de `16d-componentes-detalle.puml` ya corregido (2026-11-25); falta subir la nueva versión a Drive.

Texto de corrección ya redactado en la sesión del 23/11 para los puntos de `tesis.md` que dependen solo del código; el usuario lo pega en Word. Lo que sigue abierto:

- [ ] **Capítulo 3:** faltan los datos reales de la entrevista y la observación (fecha, a quién, qué respondió, qué se observó) para redactar 3.6 y reemplazar la Tabla 4 genérica. No inventar.
- [ ] **Capítulo 5:** requiere pruebas de aceptación por RF y el cuestionario SUS aplicado al médico y a la secretaria. El modelo prepara las plantillas (E-10); los resultados los obtiene el usuario.
- [ ] **Capítulo 6:** una conclusión por objetivo específico; se escribe cuando exista el capítulo 5. El objetivo específico 3 dice «evaluar» y hoy no hay evidencia de evaluación.
- [ ] **Resumen y abstract:** al final, máximo 350 palabras.
- [ ] **Citas por verificar:** Pioquinto et al. (2025) y Hernández et al. (2025) comparten DOI y título (un solo artículo; confirmar autores). La Tabla 1 dice «Cedeño et al. (2023)» y la bibliografía «Mastarreno». Wikipedia y Definicion.de son fuentes débiles. Agregar GitHub y Laravel Sanctum a la bibliografía y quitar Fastly (JWT).
- [ ] **Formato:** usar el del Plan de Titulación de Uleam (A4, justificado, interlineado 1,5, sangría de 5 espacios, Times New Roman 12; capítulo 2 de 10 a 15 páginas) y APA 7 solo para citas. El manual APA adjunto es de la Javeriana.
- [ ] **1.8.2:** «llegar a un mayor número de personas» no tiene respaldo (no hay portal de pacientes); acotar.

## Decisiones respondidas (2026-12-09)
- `laravel/framework`: actualizado a 13.46.0 (`0efded4`); suite en verde y `composer audit` sin avisos. Se pidió 13.44.1; `composer` resolvió una versión mayor de parche dentro del rango.
- Symfony 8.2.0 (salto menor en el lock): aceptado si la suite pasa (pasó en `5fbede6`).
- Permisos de `.env` en Windows: omitidos. En el servidor Linux: `chmod 600 .env` (en `README.md`).
- `migrate` y `migrate:fresh --seed`: autorizados solo en la base de desarrollo. Usados para validar BD-08.
- `.claude/skills/` sin seguimiento en `../frontend` (son del usuario): no se commitean ni se borran.
- B-14: autorizado después de validar BD-08 (hecho en `e8c0d7f`).

## Preguntas para el usuario
- Ninguna nueva de estas tareas. Las preguntas de abajo siguen abiertas, salvo las marcadas como respondidas.

1. ~~**Hosting (D-01):** ¿VPS propio, Laravel Cloud u hosting de la universidad? ¿Hay presupuesto y dominio?~~ **Respondida (2026-11-17):** tesis de un solo autor, solo desarrollo; no hay despliegue.
2. **Reportes e ingresos (B-08 / M4):** ¿la secretaria debe ver el reporte de ingresos anual y el dashboard con montos? ¿Y el médico?
3. **Reportes RF22–RF23 (B-03/B-04):** ¿qué roles los ven? ¿Qué desglose quiere el doctor (por edad, estado civil, tipo de consulta, inasistencia)?
4. **Auditoría (B-05/B-06):** ¿«acceso» incluye las lecturas de historia y consultas o basta con login/logout? ¿El admin puede ver los valores anteriores y nuevos de un cambio clínico (son datos de salud) o solo qué campos cambiaron?
5. **Datos del recibo (B-09):** dirección, teléfono y RUC del consultorio.
6. **Campos clínicos y umbrales:** confirmar con el doctor los campos de `medical_histories`, los umbrales de 44 y 4 semanas, el horario provisional y la duración de 30 min (pendiente desde `TITULACION.md`).
7. **Procedimientos (BD-06):** ¿el profesor de BD espera más de un procedimiento almacenado, o le basta con `sp_cerrar_caja` más las funciones y triggers? Esto decide si BD-06 se hace o se descarta.
8. **Formato de evidencias (fase E):** ¿los diagramas Mermaid se entregan como imagen (exportar) o el tutor acepta el código? ¿Carpeta `docs/tesis/` o directamente en el documento?
9. **Limpieza (B-12):** autorización para borrar los dos `ExampleTest`.
10. **Push:** las ramas `main` de ambos repos llevan varios commits sin `git push` (11 backend, 12 frontend al 2026-11-13).
11. [2ª pasada] **Admin y pagos (A7 / B-15):** ¿el administrador debe ver la lista de pagos con nombre y cédula de la paciente y sus recibos, o solo totales y el cierre de caja?
12. [2ª pasada] **Pacientes sin cédula ecuatoriana** (bitácora 10-28): ¿hay pacientes extranjeras? Si sí, ¿pasaporte con validación propia y `tipo_documento`?
13. [2ª pasada] **¿El médico debe poder registrar o editar pacientes?** Hoy solo la secretaria (bitácora 10-28, sin respuesta).
14. [2ª pasada] **Cobros con fecha anterior (M15):** ¿se permite registrar un pago olvidado de ayer, o siempre con la fecha de hoy y se corrige anulando?
15. [2ª pasada] **G-P-A-C (M12 / BD-09):** ¿la historia guarda solo los antecedentes previos al sistema y el sistema suma los embarazos registrados, o el médico actualiza los contadores a mano?
16. [2ª pasada] **Campos del control prenatal:** ¿hacen falta presentación fetal (Leopold), hemoglobina u otros laboratorios? Entrevista pendiente desde el 28/10.
17. [2ª pasada] **Marcar atendida antes de la hora (B7):** ¿se permite al empezar la cita, o solo después de la hora de fin?
18. [2ª pasada] **Repositorio en la tesis:** dice GitLab; el remoto real es GitHub. ¿Cuál queda?
    - **Decidido (2026-11-17): GitHub.** Se corrige la tesis a GitHub y se agrega CI con GitHub Actions (D-05).
    - Por qué: el remoto real de ambos repos es GitHub. Pero §2.3.3.3 también promete «automatización de pruebas» y hoy no hay CI en ningún lado; cambiar solo el nombre deja esa frase sin respaldo.
    - Costo: un workflow por repo (backend: Pint y Pest con servicio PostgreSQL; frontend: `bun run lint`, `bun run build`, `bun test`). D-05, `TITULACION.md` y `ARQUITECTURA.md` ya dicen GitHub.
19. [2ª pasada] **Cifrado y MFA:** la tesis los cita en el marco teórico; ¿se dejan como trabajo futuro o el tutor espera algo (p. ej. cifrar `cedula`/`telefono`)?
    - **Recomendación (2026-11-17, sin decidir):** corregir la tesis y no el proyecto: cifrado en reposo (AES-256), MFA y anonimización como trabajo futuro explícito.
    - Por qué: cifrar ahora, cerca de la defensa, es un riesgo que no compensa. Según `ARQUITECTURA.md`, aparecen en §2.3.3.4 y la Tabla 1 como cita de Ramírez & Moreno, no como requisito propio (falta confirmar en `tesis.md` que no estén también en un RNF).
    - Redacción sugerida: contraseñas con bcrypt, HTTPS en tránsito, acceso por rol y auditoría; lo demás, trabajo futuro. Si no se dice, el tribunal lo preguntará.
    - Si el tutor insiste en cifrar: el cast `encrypted` de Laravel usa AES-256 con la `APP_KEY`, pero solo para columnas de texto clínico libre. En `cedula` no: rompe la búsqueda, el filtro y la validación de unicidad.
20. [2ª pasada] **JWT en la tesis:** §2.3.3.4 cita JWT; el proyecto usa tokens opacos de Sanctum. ¿Se corrige la tesis o el proyecto?
    - **Recomendación (2026-11-17, sin decidir):** solo corregir la tesis («tokens de acceso personal de Laravel Sanctum, con vencimiento de 8 horas»).
    - Por qué: los tokens opacos se revocan al instante (logout, desactivar usuario) y eso ya se usa. Migrar a JWT sería rehacer la autenticación y sus tests para perder esa revocación.
