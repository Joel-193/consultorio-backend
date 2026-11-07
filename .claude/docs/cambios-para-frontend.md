# Cambios para el frontend

Cambios ya hechos en el backend que afectan al frontend.
Formato y estados: ver "Coordinación con el frontend" en `CLAUDE.md` del backend. Referencia oficial: `API.md`.

## 2026-11-03 - Fechas `dd/MM/yyyy` en los mensajes de la agenda
**Estado:** Aplicado (2026-11-03, commit frontend `8ba28f5`)

- Qué cambió: los mensajes de `AgendaService` (horario ocupado, fuera de turno, día bloqueado) muestran la fecha
  como `dd/MM/yyyy` mediante un único helper `AgendaService::formatDate()`.
  Ej.: "Ya existe una cita el 05/11/2026 a las 10:00.", "El consultorio no atiende el 25/12/2026: Navidad".
- Endpoints o datos afectados: 422 de `POST/PUT /appointments` y `mensaje` de `GET /schedule/available-slots`.
  Los campos de datos (`fecha`, `fecha_inicio`, etc.) siguen en `YYYY-MM-DD`.
- Qué debe hacer el frontend: nada obligatorio; mostrar los mensajes tal cual. Revisar si algún test o mock compara el texto.
- Commit relacionado: backend `57725f7`.

## 2026-11-03 - Orden `sort` en `GET /appointments`
**Estado:** Aplicado (2026-11-03, commit frontend `8ba28f5`)

- Qué cambió: `GET /appointments` acepta `sort` ∈ `fecha`, `-fecha`, `estado`, `-estado`; otro valor → 422 en `errors.sort`.
  Sin `sort` el orden sigue siendo fecha, hora e id ascendentes. Desempate por hora e id (paginación estable).
  `estado` ordena por el texto del enum (`atendida` < `cancelada` < `no_asistio` < `programada`) y luego por fecha ascendente.
  `search` no se agregó.
- Endpoints o datos afectados: `GET /appointments?...&sort=`.
- Qué debe hacer el frontend: el listado `/appointments/list` debe enviar `sort=-fecha` por defecto y activar
  `enableSorting` solo en las columnas Fecha y Estado. El calendario no cambia.
- Commit relacionado: backend `bd70815`.

## 2026-11-03 - Restaurar pacientes eliminados
**Estado:** Aplicado (2026-11-03, commit frontend `8ba28f5`)

- Qué cambió:
  - Nuevo `POST /patients/{id}/restore` (solo secretaria): 200 con el paciente; 409 si no está eliminado; 403 médico/admin.
  - `POST /patients` con la cédula de un paciente eliminado → 422 con `codigo: "paciente_eliminado"`, `patient_id`
    (solo si el usuario puede restaurar) y `errors.cedula: ["Esta cédula pertenece a un paciente eliminado."]`.
    La cédula de un paciente activo sigue dando "Ya existe un paciente registrado con esta cédula." sin `codigo`.
  - Al restaurar se conservan n.º de historia e historia clínica; las citas no se tocan ni al eliminar ni al restaurar.
- Endpoints o datos afectados: `POST /patients`, `POST /patients/{id}/restore`.
- Qué debe hacer el frontend: en el alta, si el 422 trae `codigo === "paciente_eliminado"` y `patient_id`, ofrecer
  "Restaurar paciente" (con confirmación) y luego ir a su ficha. Sin `patient_id`, mostrar solo el mensaje.
- Commit relacionado: backend `b3056b8`.

## 2026-11-03 - Eliminar pacientes con citas pendientes → 409 y `deleted_at` en Patient
**Estado:** Aplicado (2026-11-03, commit frontend `8ba28f5`)

- Qué cambió:
  - `DELETE /patients/{id}` responde 409 y no elimina si el paciente tiene citas `programada` pendientes
    (días futuros y las de hoy cuya hora de fin no pasó, incluida la que está en curso).
    Body: `{ "message": "...", "citas_pendientes": [ ...Appointment ] }`.
  - `Patient` incluye `deleted_at` (`null` si está activo).
  - `Appointment.patient` ya no llega `null` cuando el paciente fue eliminado: viene con `deleted_at` ≠ `null`.
- Endpoints o datos afectados: `DELETE /patients/{id}`; todo lo que devuelve `Patient` o `Appointment`.
- Qué debe hacer el frontend:
  - Al eliminar, manejar el 409: mostrar el mensaje y la lista `citas_pendientes` (fecha, hora) con un enlace a la agenda.
  - En agenda, listado y detalle de citas, marcar al paciente como "Eliminado" cuando `patient.deleted_at` no es `null`
    (y no ofrecer enlace a su ficha, que da 404).
  - Ajustar el tipo `Patient` (`deleted_at: string | null`).
- Commit relacionado: backend `c07afe1`.

## 2026-11-03 - Módulo Consultas (RF10–RF13)
**Estado:** Aplicado (2026-11-03, commit frontend `dc945d1`)

- Qué cambió: nuevo módulo de consultas, solo para el médico. Contrato completo en `API.md` → "Consultas".
- Endpoints o datos afectados:
  - `GET /patients/{id}/consultations` (historial, paginado, más recientes primero).
  - `GET /consultations?patient_id=&from=&to=&per_page=`, `GET /consultations/{id}`.
  - `POST /consultations`: `patient_id*`, `motivo*`, `diagnostico*`, `examen_fisico`, `cie10`, `tratamiento`,
    `indicaciones`, `appointment_id`, `fecha`.
  - `PUT /consultations/{id}`: solo el médico autor; solo campos clínicos. Sin DELETE.
  - Vincular una cita `programada` la marca `atendida`; citas futuras, canceladas, no asistió, de otro paciente,
    con consulta o con otra fecha → 422.
  - Pacientes eliminados: el médico sigue viendo su historial (`GET /patients/{id}/consultations` responde 200)
    y el autor puede corregir sus consultas; crear consultas nuevas para ellos → 422.
  - Historia clínica de pacientes eliminados: `GET /patients/{id}/history` responde 200 al médico (la secretaria sigue
    con 403); `PUT /patients/{id}/history` sigue respondiendo 404.
  - `PUT /patients/{id}/history` y `PUT /consultations/{id}` registran cada cambio en la auditoría (sin cambios en la respuesta).
- Qué debe hacer el frontend:
  - En la ficha del paciente (médico): pestaña o sección "Consultas" con el historial y "Nueva consulta".
  - Desde el detalle de una cita de hoy o pasada: "Registrar consulta" enviando `appointment_id`; luego refrescar
    la agenda (la cita pasa a `atendida`).
  - Mostrar "Editar" solo si `consultation.medico.id === user.id`.
  - Ocultar todo el módulo a secretaria y admin (403).
  - Para un paciente eliminado (por ejemplo, abierto desde una cita), mostrar su historia clínica y su historial de
    consultas en solo lectura: sin "Editar historia" ni "Nueva consulta".
- Commit relacionado: backend `08a8cf6`.


## 2026-11-03 - Verificar la cédula antes del alta (`GET /patients/check-cedula`)
**Estado:** Aplicado (2026-11-03, commit frontend `dc945d1`)

- Qué cambió: nuevo endpoint solo para secretaria que indica si una cédula está libre, sin datos personales.
- Endpoints o datos afectados:
  - `GET /patients/check-cedula?cedula=` → `{ "data": { "estado": "disponible" | "activo" | "eliminado", "patient_id"?: number } }`;
    `patient_id` solo si `estado` = `eliminado`.
  - Cédula ausente o inválida → 422 en `errors.cedula`; médico/admin → 403; más de 30 por minuto → 429.
  - `POST /patients` no cambia (el 422 `paciente_eliminado` sigue como respaldo).
- Qué debe hacer el frontend: al salir del campo cédula (con formato válido), consultar el endpoint y mostrar
  "Ya registrada" (`activo`) o "Paciente eliminado — Restaurar" (`eliminado`, con `POST /patients/{patient_id}/restore`).
  Ignorar 429 en silencio (el alta sigue validando).
- Commit relacionado: backend `e0d4c6d`.

## 2026-11-03 - Ficha de pacientes eliminados para el médico
**Estado:** Aplicado (2026-11-03, commit frontend `dc945d1`)

- Qué cambió: `GET /patients/{id}` devuelve al paciente eliminado (200, `deleted_at` ≠ `null`) solo al médico.
- Endpoints o datos afectados: `GET /patients/{id}`. Secretaria → 404 y admin → 404 para eliminados (como antes).
  `GET /patients` sigue sin listar eliminados; `PUT`/`DELETE /patients/{id}` y `PUT /patients/{id}/history` siguen con 404.
- Qué debe hacer el frontend: mostrar "Ver ficha del paciente" en las citas de pacientes eliminados solo al médico;
  en la ficha, si `deleted_at` ≠ `null`, mostrar "Paciente eliminado" y dejar todo en solo lectura.
- Commit relacionado: backend `e0d4c6d`.

## 2026-11-03 - `consultation_id` en Appointment (solo médico)
**Estado:** Aplicado (2026-11-03, commit frontend `dc945d1`)

- Qué cambió: `Appointment` incluye `consultation_id` (`number | null`) cuando quien consulta es médico.
- Endpoints o datos afectados: `GET /appointments`, `GET /appointments/{id}`, `GET /appointments/agenda`,
  `PATCH /appointments/{id}/status`. Para secretaria el campo no viene.
- Qué debe hacer el frontend: en el detalle de la cita (médico), mostrar "Ver consulta" si `consultation_id` ≠ `null`
  (`GET /consultations/{consultation_id}`) y "Registrar consulta" si es `null`. Tipar el campo como opcional.
- Commit relacionado: backend `e0d4c6d`.

## 2026-11-06 - `citas_afectadas` reducido para el admin
**Estado:** Pendiente

- Qué cambió: atiende la recomendación del frontend "`citas_afectadas` envía al admin datos de pacientes y citas" (opción A).
  Cada cita de `citas_afectadas` llega al admin solo con `id`, `fecha` y `hora`. El médico la sigue recibiendo completa.
- Endpoints o datos afectados: `POST` y `PUT /schedule/blocks` (y `PUT`/`DELETE /schedule/hours/{id}`, ver la entrada de turnos).
- Qué debe hacer el frontend: nada obligatorio, porque `toAffected` solo usa `patient` para el médico. Puede tipar la cita
  del admin sin `patient` en lugar de `Appointment`.
- Commit relacionado: backend `be5154a` (rama `fix/horario-citas-afectadas`, sin merge).

## 2026-11-06 - ⚠ Cambio incompatible: `DELETE /schedule/hours/{id}` responde 200 con `citas_afectadas`
**Estado:** Pendiente

- Qué cambió: atiende la recomendación "Editar o eliminar un turno no informa qué citas quedan fuera del horario" (opción A).
  **`DELETE /schedule/hours/{id}` pasa de 204 sin cuerpo a 200 con cuerpo** (rompe el contrato anterior), y `PUT` agrega un campo.
- Endpoints o datos afectados:
  - `DELETE /schedule/hours/{id}` → 200 `{ "citas_afectadas": [ ... ] }`. `DELETE /schedule/blocks/{id}` sigue en 204.
  - `PUT /schedule/hours/{id}` → 200 `{ "data": { ...BusinessHour }, "citas_afectadas": [ ... ] }`.
  - Filtro por rol igual que en los bloqueos: médico → `Appointment` completo; admin → solo `id`, `fecha` y `hora`.
  - Incluye las citas programadas y aún no terminadas que cabían en el turno y quedan fuera del horario resultante.
    Si `PUT` cambia `dia_semana`, se revisa el día anterior. No repite las que ya estaban fuera de horario.
- Qué debe hacer el frontend:
  - Leer `citas_afectadas` en `useDeleteBusinessHour` y en el guardado de turnos, y mostrar el aviso que ya existe para los bloqueos
    (reutilizar `toAffected`), en lugar de pedir que se revise la Agenda.
  - Si algo espera exactamente un 204 en este `DELETE`, cambiarlo. `api.delete` ya acepta el 200, pero hoy ignoraría el aviso.
- Commit relacionado: backend `7eaf70f` (rama `fix/horario-citas-afectadas`, sin merge).

## 2026-11-06 - Citas afectadas de un bloqueo guardado (`GET /schedule/blocks/{id}/affected-appointments`)
**Estado:** Pendiente

- Qué cambió: atiende la recomendación "Consultar las citas afectadas de un bloqueo ya guardado" (opción A). Endpoint nuevo, sin límite de
  62 días. Además, `citas_afectadas` ya no incluye citas que terminaron.
- Endpoints o datos afectados:
  - `GET /schedule/blocks/{id}/affected-appointments` → 200 `{ "data": [ ...Appointment ] }`, sin paginar, por fecha y hora; incluye `patient`
    (con `deleted_at`), pero no `registrado_por` ni `consultation_id`. Médico y secretaria; admin → 403.
  - `citas_afectadas` de `POST`/`PUT /schedule/blocks` y este endpoint comparten la regla: `programada` y aún no terminada, según fecha y hora
    en `America/Guayaquil`. Una cita en curso todavía cuenta.
- Qué debe hacer el frontend:
  - Reemplazar `pendingForBlock` y `useUpcomingAgenda` por este endpoint (`PendingAppointments`, `BlocksPage`).
  - Quitar `agendaWindow`, `blockCoverage` y los textos "hasta el…" / "revisado…" si dejan de usarse: ya no hay cobertura parcial.
  - No pedirlo como admin (403). Hay una llamada por bloqueo; pedirla al desplegar evita varias llamadas si hay muchos bloqueos.
- Commit relacionado: backend `0ee5dc0` (rama `fix/horario-citas-afectadas`, sin merge).
