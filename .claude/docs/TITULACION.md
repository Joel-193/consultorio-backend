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
- Historia clínica gineco-obstétrica: antecedentes, consultas, embarazos y controles prenatales.
- Registro de pagos en efectivo y recibo simple en PDF; cierre de caja diario.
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
patients 1──< consultations               (cada atención)
appointments 1──0..1 consultations
consultations >──1 users (medico)
patients 1──< pregnancies 1──< prenatal_controls
prenatal_controls 0..1──1 consultations
patients 1──< payments >──0..1 consultations
payments >──1 services                    (catálogo: consulta, ecografía, procedimiento + precio)
```
**Campos gineco-obstétricos mínimos** (⚠ validar con el doctor antes de cerrar migraciones):
- `medical_histories`: menarquia, ciclos, G-P-A-C (gestas, partos, abortos, cesáreas), FUM, método anticonceptivo, último PAP, alergias, antecedentes patológicos y familiares.
- `pregnancies`: FUM, FPP (calculada), estado (en curso / finalizado), riesgo, observaciones.
- `prenatal_controls`: fecha, semanas de gestación (calculadas), peso, presión arterial, altura uterina, FCF, movimientos fetales, edema, observaciones.
- `consultations`: motivo, examen físico, diagnóstico (texto; CIE-10 opcional), tratamiento, indicaciones.

**Reglas:** los registros clínicos no se borran (soft delete y solo el médico puede editarlos);
`appointments.estado` ∈ {programada, atendida, cancelada, no_asistio}; `payments.estado` ∈ {pagado, pendiente, anulado}.

## Endpoints (API REST, prefijo `/api`)
- `POST /login`, `POST /logout`, `GET /me`
- `apiResource users` (solo admin)
- `apiResource patients` + `GET /patients?search=`
- `GET|PUT /patients/{id}/history`
- `apiResource appointments` + `GET /appointments?date=&status=&patient_id=` + `PATCH /appointments/{id}/status`
- `apiResource consultations` + `GET /patients/{id}/consultations`
- `apiResource pregnancies` + `apiResource pregnancies.controls`
- `apiResource services` (catálogo y precios)
- `apiResource payments` + `GET /payments/{id}/receipt` (PDF) + `GET /cash-closing?date=`
- `GET /reports/{patients|appointments|payments}?from=&to=` (JSON + exportación PDF)
- `GET /dashboard`

**Permisos:**
- `secretaria`: pacientes (datos básicos), citas, pagos, reportes administrativos. **No** ve el contenido clínico.
- `medico`: todo lo clínico, más lectura del resto.
- `admin`: usuarios y configuración.

## Estado actual
Revisado el 2026-10-28.
- [x] Base de datos PostgreSQL creada (BD `tesis` para desarrollo y `tesis_test` para pruebas)
- [x] Backend Laravel básico: Laravel 13 + Pest + Boost, repositorio git, zona `America/Guayaquil`, locale `es`, solo API (`routes/api.php`) en capas: rutas → FormRequest → Controller → Model, respuestas con API Resources
- [x] Tests sobre PostgreSQL (`tesis_test`) con `RefreshDatabase`
- [x] Migraciones alineadas con las entidades de arriba: reescritas y aplicadas con `migrate:fresh`. FKs `restrictOnDelete`, soft deletes en datos clínicos, estados con CHECK + Enums PHP, FPP y semanas de gestación calculadas en el modelo. ⚠ Los campos gineco-obstétricos siguen pendientes de validar con el doctor
- [x] Modelos con relaciones tipadas, casts y factories (con states por rol y estado)
- [x] Autenticación (Sanctum) + roles/policies (RF01–04): `POST /login` (límite de 5 intentos/min), `POST /logout`, `GET /me`, tokens Bearer de 8 h, CORS para `localhost:5173`, purga diaria de tokens vencidos. `apiResource users` solo para admin (`UserPolicy`); `DELETE` desactiva al usuario y revoca sus tokens. Middleware `role:...` listo para los módulos siguientes
- [x] Mensajes en español: `lang/es/validation.php` (con nombres legibles de los campos), `lang/es/auth.php`, `lang/es.json` y respuestas 401/403 de la API
- [ ] dompdf: **bloqueado**, falta la extensión `ext-iconv` de PHP (descomentar `extension=iconv` en `/etc/php/php.ini`)
- [x] CRUD pacientes + historia (RF05–RF08, RF09): `apiResource patients` con `?search=` (ilike por palabra en nombres, apellidos, cédula y n.º de historia) y `?per_page=`; cédula ecuatoriana validada; n.º de historia automático `HC-000001` o manual; soft delete. `GET|PUT /patients/{id}/history` (crea o actualiza). Permisos: secretaria gestiona pacientes, médico solo los lee, admin sin acceso; la historia clínica es **solo del médico** (la secretaria recibe 403)
- [ ] Citas / agenda
- [ ] Consultas, embarazos y controles prenatales
- [ ] Pagos + recibo PDF + cierre de caja
- [ ] Reportes + dashboard
- [ ] Auditoría (audit_logs)
- [x] Seeders con datos ficticios de prueba (nunca datos reales de pacientes): usuarios `admin|medico|secretaria@consultorio.test` (clave `password`), servicios, 30 pacientes con historia, citas, consultas, pagos y embarazos
- [ ] Frontend React + TS (login, layout, módulos)
- [~] Pruebas (Feature tests por RF) + colección Bruno: 102 tests (auth, usuarios, pacientes, historia, policies, regla de cédula, modelo de datos). Colección en `bruno/` (environment `local`; el login guarda el token) con Auth, Users, Patients e Historia clínica. Falta: el resto de módulos
- [ ] Despliegue (hosting por definir) + backups
- [ ] Evaluación: pruebas de aceptación + SUS

## Próximos pasos (prioridad)
1. Entrevista corta con el doctor: confirmar campos clínicos y tomar mediciones de línea base.
2. Revisar el backend existente y ajustar las migraciones al modelo de arriba.
3. Auth con Sanctum + roles + policies (base de todo lo demás).
4. Pacientes + historia → citas → consultas y controles prenatales.
5. Pagos + recibo PDF → reportes y dashboard.
6. Frontend React por módulo, en paralelo a cada módulo del backend.
7. Feature tests por RF, despliegue y pruebas con el consultorio.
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
  (p. ej. `medico_id` en lugar de `doctor_id`, `registrado_por` en lugar de `created_by`).
  Se mantienen en inglés las columnas propias del framework (`id`, `email`, `password`,
  `created_at`, `updated_at`, `deleted_at`, `remember_token`).
- Migraciones: como no hay datos reales, se reescriben y se aplican con `migrate:fresh`
  (hasta el primer despliegue; después, solo migraciones nuevas).
- Tests: Pest sobre **PostgreSQL** (BD `tesis_test`) con `RefreshDatabase` activo.
- Validación con FormRequest y respuestas con API Resources; mensajes en español.
- PDF: barryvdh/laravel-dompdf (recibos y reportes).
- Fechas en zona `America/Guayaquil`; moneda USD.
- Flujo de trabajo: tras cada paso se ejecutan los tests, se actualiza el checklist y se hace commit.
- Repositorio en GitLab; pruebas de API con Bruno.
- Prioridad: funcional y estable antes que bonito. No agregar módulos fuera del alcance.
- Coherencia con la tesis: si cambia un RF o el alcance, actualizar también el documento.
