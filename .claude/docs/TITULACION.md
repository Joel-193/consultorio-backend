# TITULACIÓN — Sistema web Consultorio Gineco-Obstetra "Dr. Freddy Pin P."

Contexto para Claude Code. Tesis de Ingeniería en TI (ULEAM, Manta). Autor: Joel Cedeño Pin.
Entrega: finales de diciembre 2026. Desarrollador único. Metodología: Scrum (sprints de 1 semana).

## Objetivos
**General:** Desarrollar un sistema web para gestionar los procesos administrativos y operativos
del consultorio (pacientes, citas, historial clínico, pagos y reportes).

**Específicos:**
1. Analizar y modelar los procesos del consultorio → definir requisitos.
2. Determinar infraestructura y herramientas (rendimiento, escalabilidad, seguridad) → justificar stack y despliegue.
3. Diseñar, desarrollar y evaluar el sistema → pruebas de aceptación por RF + cuestionario SUS a médico y secretaria.

## Alcance
**SÍ hace:**
- Login con roles: `admin`, `medico`, `secretaria`.
- CRUD de pacientes con búsqueda (nombre, cédula, n.º de historia).
- Agenda de citas: crear, reprogramar, cancelar, marcar asistió / no asistió.
- Horario de atención configurable (hasta ocho turnos por día) y días no laborables
  (feriados, vacaciones, congresos; de día completo o por horas). La agenda solo acepta
  citas dentro del horario, fuera de los bloqueos y en fechas futuras, y ofrece los horarios libres de cada día.
- Historia clínica gineco-obstétrica: antecedentes, consultas, embarazos y controles prenatales.
- Registro de pagos en efectivo o por transferencia bancaria (confirmada por la secretaria) y recibo simple en PDF
  (no es factura); cierre de caja diario.
- Reportes por período (pacientes, citas, pagos) y un dashboard resumen.
- Bitácora de auditoría de accesos y cambios a datos clínicos (LOPDP).

**NO hace (fuera de alcance):**
- Facturación electrónica SRI, pagos en línea o con tarjeta.
- Portal de pacientes o agendamiento en línea por pacientes.
- Recordatorios automáticos (WhatsApp/SMS/email) → solo como trabajo futuro.
- Telemedicina, interoperabilidad HL7/FHIR, integración con equipos médicos.
- Gestión de inventario, nómina o contabilidad.
- Varios consultorios o varios médicos (el sistema es para un solo consultorio).

## Requisitos funcionales (resumen)
- **RF01–04 Auth/usuarios:** login, gestión de usuarios, roles y permisos, restricción por rol.
- **RF05–08 Pacientes:** registrar, editar, buscar, ver ficha.
- **RF09–13 Historial:** antecedentes, motivo de consulta, diagnóstico/tratamiento, consultar historial, nuevas atenciones.
- **RF14–18 Citas:** registrar, modificar, cancelar, filtrar (fecha, paciente, estado), ver agenda.
- **RF19–21 Pagos:** registrar pago, historial por paciente, valor y estado de pago.
- **RF22–25 Reportes:** pacientes, citas por período, pagos, resumen de actividad.
- **RF26 Horario de atención:** registrar, modificar y eliminar los turnos de atención por día de la semana
  (máximo ocho por día, sin cruces); las citas fuera del horario se rechazan y se consultan los horarios libres de un día.
  Al modificar o eliminar un turno se informan las citas programadas que quedan fuera del horario para reprogramarlas.
- **RF27 Días no laborables:** registrar bloqueos de agenda por rango de fechas, de día completo o por horas,
  con motivo; las citas en días bloqueados se rechazan con el motivo, y al crear un bloqueo se informan las
  citas programadas afectadas para reprogramarlas, y se pueden consultar después de guardarlo. La agenda muestra los bloqueos.

## Requisitos no funcionales (resumen)
- Contraseñas con hash (bcrypt, por defecto en Laravel); autenticación y autorización obligatorias.
- Confidencialidad de los datos clínicos: HTTPS, policies por rol y auditoría.
- Interfaz responsiva (PC + móvil), clara, en español.
- PostgreSQL obligatorio. Código modular y mantenible.
- Respaldo de la base de datos (al menos diario en producción).

## Entidades y relaciones
```
users ──< audit_logs
users (rol: admin|medico|secretaria)

patients 1──1 medical_histories          (antecedentes personales, familiares, gineco-obstétricos)
patients 1──< appointments >──1 users     (quién agendó)
appointments >──0..1 consultation_types   (tipo de consulta; hora_inicio y hora_fin)
patients 1──< consultations               (cada atención)
appointments 1──0..1 consultations
consultations >──1 users (medico)
patients 1──< pregnancies 1──< prenatal_controls
prenatal_controls 0..1──1 consultations
patients 1──< payments >──0..1 consultations
payments >──1 services                    (catálogo: consulta, ecografía, procedimiento + precio)
consultation_types                        (tipos de consulta: nombre único, duracion_minutos sugerida, activo; solo el admin los gestiona)
business_hours                            (horario de atención: dia_semana 1–7, hora_inicio, hora_fin; ≤ 8 turnos/día)
schedule_blocks >──1 users                (tipo: cierre_consultorio [admin, días completos] | ausencia_medico [médico, días u horas]; fecha_inicio, fecha_fin, hora_inicio/hora_fin opcionales, motivo, registrado_por = quién lo creó)
```
**Campos gineco-obstétricos mínimos** (⚠ validar con el doctor antes de cerrar migraciones):
- `medical_histories`: menarquia, ciclos, G-P-A-C (gestas, partos, abortos, cesáreas), FUM, método anticonceptivo, último PAP, alergias, antecedentes patológicos y familiares.
- `pregnancies`: FUM, FPP (calculada), estado (en curso / finalizado), riesgo, observaciones.
- `prenatal_controls`: fecha, semanas de gestación (calculadas), peso, presión arterial, altura uterina, FCF, movimientos fetales, edema, observaciones.
- `consultations`: motivo, examen físico, diagnóstico (texto; CIE-10 opcional), tratamiento, indicaciones.

**Reglas:** los registros clínicos no se borran (soft delete y solo el médico puede editarlos);
`appointments.estado` ∈ {programada, atendida, cancelada, no_asistio}; `payments.estado` ∈ {pagado, pendiente, anulado}; `payments.metodo_pago` ∈ {efectivo, transferencia}.
Cada cita tiene `hora_inicio` y `hora_fin` (pasos de 15 min, mínimo 15 min; 30 min por defecto si el tipo de consulta no sugiere duración); no puede haber dos citas programadas que se crucen.
Las citas no se borran: se cancelan (`PATCH /appointments/{id}/status`).

## Endpoints (API REST, prefijo `/api`)
- `POST /login`, `POST /logout`, `GET /me`
- `apiResource users` (solo admin)
- `apiResource patients` + `GET /patients?search=`
- `GET|PUT /patients/{id}/history`
- `apiResource appointments` (sin `destroy`) + `GET /appointments?date=&from=&to=&status=&patient_id=` + `PATCH /appointments/{id}/status`
- `GET /appointments/agenda?from=&to=` (citas no canceladas, bloqueos y horario del rango; máx. 62 días)
- `apiResource schedule/hours` (horario de atención; `PUT` y `DELETE` devuelven `citas_afectadas`) + `apiResource schedule/blocks` (días no laborables; `POST` y `PUT` devuelven `citas_afectadas`) + `GET /schedule/blocks/{id}/affected-appointments`
- `GET /schedule/available-slots?date=` (horarios libres del día y motivo si no se atiende)
- `apiResource consultations` + `GET /patients/{id}/consultations`
- `apiResource pregnancies` + `apiResource pregnancies.controls`
- `apiResource services` (catálogo y precios)
- `apiResource payments` + `GET /payments/{id}/receipt` (PDF) + `GET /cash-closing?date=`
- `GET /reports/{patients|appointments|payments}?from=&to=` (JSON + exportación PDF)
- `GET /dashboard`

**Permisos:**
- `secretaria`: pacientes (datos básicos), citas, pagos, reportes administrativos; ve el horario y los bloqueos. **No** ve el contenido clínico.
- `medico`: todo lo clínico, más lectura del resto; marca citas como atendidas / no asistió; gestiona horario y bloqueos.
- `admin`: usuarios y configuración (horario de atención y bloqueos).

## Estado actual
Revisado el 2026-11-12 (actualizado con pagos, reportes, dashboard, disponibilidad de la agenda y objetos de PostgreSQL).
- [x] Base de datos PostgreSQL creada (BD `tesis` para desarrollo y `tesis_test` para pruebas)
- [x] Backend Laravel básico: Laravel 13 + Pest + Boost, repositorio git, zona `America/Guayaquil`, locale `es`, solo API (`routes/api.php`) en capas: rutas → FormRequest → Controller → Model, respuestas con API Resources
- [x] Tests sobre PostgreSQL (`tesis_test`) con `RefreshDatabase`
- [x] Migraciones alineadas con las entidades de arriba: reescritas y aplicadas con `migrate:fresh`. FKs `restrictOnDelete`, soft deletes en datos clínicos, estados con CHECK + Enums PHP, FPP y semanas de gestación calculadas en el modelo. ⚠ Los campos gineco-obstétricos siguen pendientes de validar con el doctor
- [x] Modelos con relaciones tipadas, casts y factories (con states por rol y estado)
- [x] Autenticación (Sanctum) + roles/policies (RF01–04): `POST /login` (límite de 5 intentos/min), `POST /logout`, `GET /me`, tokens Bearer de 8 h, CORS para `localhost:5173`, purga diaria de tokens vencidos. `apiResource users` solo para admin (`UserPolicy`); `DELETE` desactiva al usuario y revoca sus tokens. Middleware `role:...` listo para los módulos siguientes
- [x] Mensajes en español: `lang/es/validation.php` (con nombres legibles de los campos), `lang/es/auth.php`, `lang/es.json` y respuestas 401/403 de la API
- [x] dompdf: `barryvdh/laravel-dompdf` instalado (`ext-iconv` ya activa)
- [x] CRUD pacientes + historia (RF05–RF08, RF09): `apiResource patients` con `?search=` (por palabra, sin distinguir mayúsculas ni tildes con `unaccent`, en nombres, apellidos, cédula y n.º de historia) y `?per_page=`; cédula ecuatoriana validada; n.º de historia automático `HC-000001` o manual; soft delete. `GET|PUT /patients/{id}/history` (crea o actualiza). Permisos: secretaria gestiona pacientes, médico solo los lee, admin sin acceso; la historia clínica es **solo del médico** (la secretaria recibe 403)
- [x] Citas / agenda (RF14–RF18): crear, reprogramar, filtrar y cambiar estado (programada → atendida | no_asistio | cancelada); `GET /appointments/agenda`. Rechazo con mensaje en español de fechas pasadas, días sin atención, días u horas bloqueados, horas fuera de turno y horarios ocupados; índice único parcial evita dobles reservas simultáneas. Secretaria agenda; médico lee y marca estado; admin sin acceso
- [x] Horario de atención y días no laborables (RF26–RF27): `schedule/hours`, `schedule/blocks` (el bloqueo se crea aunque haya citas y devuelve `citas_afectadas`) y `schedule/available-slots` (con intervalos libres). Hasta 8 turnos por día. Bloqueos de dos tipos: `cierre_consultorio` (admin) y `ausencia_medico` (médico, máx. 1 mes), con estado calculado, «terminar ahora» y vista previa de citas afectadas. Catálogo `consultation-types` (admin) y citas con `hora_inicio`/`hora_fin`. Admin y médico gestionan; secretaria solo ve. ⚠ Horario del seeder provisional (L–V 09:00–13:00 y 15:00–19:00, S 09:00–13:00) y duración de cita (30 min): confirmar con el doctor
- [x] Notificaciones de cambios de horario (complemento de RF26–RF27): tablas `notifications` + `notification_recipients` (leído por usuario). Editar o eliminar un turno, o crear o editar un bloqueo, con citas afectadas notifica a los usuarios activos de los otros roles (nunca al autor; la secretaria no genera). `GET /notifications`, `unread-count`, `PATCH {id}/read`, `POST read-all`. «Por reprogramar» es calculado, no un estado: `GET /appointments/to-reschedule`
- [x] Consultas (RF10–RF13): `apiResource consultations` sin `destroy` + `GET /patients/{id}/consultations`. Solo médico; edita solo el autor y cada corrección queda en `audit_logs` (misma transacción). Vincular una cita programada la marca atendida; CIE-10 opcional con o sin decimal
- [x] Embarazos y controles prenatales: `apiResource pregnancies` + `pregnancies.controls` sin `destroy`. Solo médico; FPP y semanas calculadas (se recalculan al corregir la FUM); un solo embarazo `en_curso` por paciente (índice único parcial); control opcionalmente vinculado a una consulta de la misma paciente; rangos de signos vitales validados; correcciones en `audit_logs` Cierre con motivo (parto, cesárea, pérdidas, abandono, traslado, otro) y fecha (`POST /pregnancies/{id}/close`, reabrir con `PUT`), sin cruces entre embarazos, sin controles en embarazos cerrados y aviso diario al médico (`embarazo_sin_cierre`) de embarazos en curso con más de 44 semanas. ⚠ Umbrales 44 y 4 semanas: confirmar con el doctor
- [x] 404 de la API en español y purga diaria de notificaciones con más de 90 días (LOPDP)
- [x] Pagos + recibo PDF + cierre de caja (RF19–RF21): `payments` (index, store, show) sin editar ni borrar; efectivo nace `pagado`, transferencia `pendiente` hasta `POST {id}/confirm`; `POST {id}/void` con motivo; n.º de recibo correlativo que no se reutiliza; `GET {id}/receipt` (A5, «no constituye factura», sello ANULADO); `GET /cash-closing?date=` con totales por método; `GET /services`. Secretaria gestiona, admin lee, médico solo ve `estado_pago` en la consulta. ⚠ Datos del encabezado del recibo (dirección, teléfono, RUC) en `.env`: pedirlos al doctor
- [x] Reportes + dashboard (RF22–RF25): `GET /reports/payments?period=month|year` (ingresos por día o por mes, por forma de pago y por servicio, con PDF), `GET /dashboard` (contadores de hoy y del mes, citas del mes por estado e ingresos de seis meses) y cierre de caja con foto (`POST /cash-closing`) y PDF con firmas. Los ven los tres roles (solo totales, sin datos clínicos); cerrar caja solo la secretaria. Objetos de PostgreSQL (migración `create_report_functions_and_payments_trigger`): funciones `fn_ingresos_por_periodo`, `fn_citas_por_estado` y `fn_resumen_dashboard`, trigger `trg_pagos_inmutables` y procedimiento `sp_cerrar_caja` (tabla `cash_closings`). División: reglas de negocio en Laravel; agregaciones e integridad en la BD. Disponibilidad de la agenda (admin y médico): `GET /reports/availability` (+ PDF) con horas perdidas por ausencias y cierres, calculadas con rangos y multirangos de PostgreSQL (`fn_horas`, `fn_disponibilidad_por_dia`, `fn_horas_de_bloqueo`) y citas afectadas guardadas por el trigger `trg_bloqueo_citas_afectadas`. Reportes de pacientes (RF22: altas por día o mes, total acumulado, distribución por estado civil y por rango de edad) y de citas (RF23: por día o mes, por estado y por tipo de consulta, con tasa de inasistencia), ambos con PDF y para los tres roles (solo totales): funciones `fn_pacientes_por_periodo`, `fn_pacientes_distribucion`, `fn_citas_por_periodo` y `fn_citas_por_tipo`
- [ ] Auditoría (audit_logs)
- [x] Seeders con datos ficticios de prueba (nunca datos reales de pacientes): usuarios `admin|medico|secretaria@consultorio.test` (clave `password`), servicios, horario provisional, feriados de ejemplo (Navidad, Año Nuevo), 30 pacientes con historia, citas en horarios libres (incluidas dos de hoy ya iniciadas, por resolver), consultas, pagos, cierres de caja de los días anteriores (ayer y hoy quedan abiertos), embarazos y citas «por reprogramar» por ausencia del médico y por un turno eliminado
- [x] Frontend React + TS (`../frontend`): login, layout con menú por rol, tema claro/oscuro, Inicio por rol (el admin con mini resumen y gráfico), pacientes, historia clínica, consultas, embarazos y controles, agenda y citas, horario y bloqueos, notificaciones, usuarios y perfil, pagos (recibo, cierre de caja y su PDF) y reportes (resumen, ingresos y disponibilidad de la agenda con PDF). Responsivo (PC y móvil)
- [~] Pruebas (Feature tests por RF) + colección Bruno: 664 tests (auth, usuarios, pacientes, historia, citas, agenda, horario, bloqueos, tipos de consulta, notificaciones, consultas, embarazos y controles, pagos y cierre de caja, reportes, dashboard, disponibilidad de la agenda y objetos de la BD, auditoría de cambios clínicos, policies, regla de cédula, modelo de datos, seeders). Colección en `bruno/` (environment `local`; el login guarda el token) con Auth, Users, Patients, Historia clínica, Appointments, Schedule, Consultation types, Notifications, Consultations, Pregnancies, Payments y Reports. Los reportes de pacientes y de citas (RF22–RF23) ya tienen sus pruebas
- [-] Despliegue + backups: **fuera de alcance** (decidido 2026-11-17). La tesis es de un solo autor y solo abarca el desarrollo; la implementación queda como recomendación en el documento
- [ ] Evaluación: pruebas de aceptación + SUS

## Pendiente en el documento de la tesis
- RF27: agregar que la secretaria y el médico pueden consultar las citas afectadas de un bloqueo ya guardado, y que el admin solo ve fecha y hora de esas citas (LOPDP).
- RF26: agregar a la especificación que modificar o eliminar un turno informa las citas programadas que quedan fuera del horario (mismo criterio que RF27). Reflejarlo en su prueba de aceptación.

- RF26: el límite es de ocho turnos por día, no dos (corregido aquí el 2026-11-08; falta en el documento).
- RF26–RF27: mencionar las notificaciones a los otros roles y la lista «Por reprogramar» de la secretaria (sin nuevo estado de cita).
- Alcance: dejar explícito que la tesis (un solo autor) abarca el desarrollo, no la implementación. El despliegue, HTTPS en producción y el respaldo diario (RNF) se presentan como recomendaciones para la implementación.
- Base de datos: agregar una sección con los objetos de PostgreSQL y su uso (funciones de ingresos, pacientes, citas, dashboard y disponibilidad con multirangos; triggers `trg_pagos_inmutables` (incluye método de pago, referencia y banco), `trg_bloqueo_citas_afectadas`, `trg_auditoria_inmutable` (bitácora sin UPDATE, DELETE ni TRUNCATE) y `trg_clinico_sin_borrado` (historias, consultas, embarazos y controles); restricción `appointments_sin_solape` (EXCLUDE con `btree_gist`: citas sin cruces); procedimiento `sp_cerrar_caja`).

## Próximos pasos (prioridad)
1. Entrevista corta con el doctor: confirmar campos clínicos y tomar mediciones de línea base.
2. ~~Revisar el backend existente y ajustar las migraciones al modelo de arriba.~~
3. ~~Auth con Sanctum + roles + policies (base de todo lo demás).~~
4. ~~Pacientes + historia → citas → consultas y controles prenatales.~~
5. ~~Pagos + recibo PDF → reportes y dashboard.~~ Los reportes de pacientes y de citas por período (RF22–RF23) se hicieron el 2026-11-23.
6. ~~Frontend React por módulo, en paralelo a cada módulo del backend.~~
7. Feature tests por RF y pruebas con el consultorio (sin despliegue: fuera de alcance).
8. Evaluación (SUS + aceptación) → redactar cap. 3 y cap. 4 con evidencia.

## Decisiones técnicas y restricciones
- Arquitectura: **SPA React + TypeScript** que consume **API REST Laravel**.
  Laravel no tiene vistas: se describe en la tesis como API en capas
  (rutas → FormRequest → Controller → Model/Service), no como MVC clásico con vistas.
- Auth: **Laravel Sanctum con API tokens Bearer** (no cookie SPA), expiración de **8 horas**.
  React es un proyecto separado → CORS habilitado para `http://localhost:5173`.
- Roles: columna `rol` en `users` (en español por la regla de nombres) casteada a un Enum PHP `UserRole` (`admin`, `medico`, `secretaria`).
  **Un usuario = un rol**. Sin tablas `roles`/`role_user`. Autorización con Policies.
- Nombres: **tablas en inglés, columnas en español**, de forma consistente
  (p. ej. `medico_id` en lugar de `doctor_id`, `registrado_por` en lugar de `created_by`;
  `business_hours` y `schedule_blocks` para el horario de atención y los bloqueos de agenda).
  Se mantienen en inglés las columnas propias del framework (`id`, `email`, `password`,
  `created_at`, `updated_at`, `deleted_at`, `remember_token`).
- Migraciones: como no hay datos reales, se reescriben y se aplican con `migrate:fresh`
  (hasta el primer despliegue; después, solo migraciones nuevas).
- Tests: Pest sobre **PostgreSQL** (BD `tesis_test`) con `RefreshDatabase` activo.
- Validación con FormRequest y respuestas con API Resources; mensajes en español.
- Reglas de disponibilidad de la agenda centralizadas en `App\Services\AgendaService` (usado por los FormRequests, la agenda y los horarios libres).
- PDF: barryvdh/laravel-dompdf (recibos y reportes).
- Base de datos: funciones, trigger y procedimiento de PostgreSQL creados en migraciones y probados con Pest; Laravel los llama con `DB::select` / `CALL` (`App\Services\ReportFunctions`).
- Fechas en zona `America/Guayaquil`; moneda USD.
- Flujo de trabajo: tras cada paso se ejecutan los tests, se actualiza el checklist y `API.md` (contrato para el frontend) y se hace commit.
- Repositorio en GitHub (decidido el 2026-11-17; la tesis decía GitLab y se corrige en el documento); CI con GitHub Actions en ambos repos (`.github/workflows/ci.yml`: Pint + Pest con PostgreSQL; lint + build + tests del frontend); pruebas de API con Bruno.
- Prioridad: funcional y estable antes que bonito. No agregar módulos fuera del alcance.
- Coherencia con la tesis: si cambia un RF o el alcance, actualizar también el documento.
