# Cambios para el frontend

Cambios ya hechos en el backend que afectan al frontend.
Formato y estados: ver "Coordinación con el frontend" en `CLAUDE.md` del backend. Referencia oficial: `API.md`.

## 2026-11-03 - Fechas `dd/MM/yyyy` en los mensajes de la agenda
**Estado:** Pendiente

- Qué cambió: los mensajes de `AgendaService` (horario ocupado, fuera de turno, día bloqueado) muestran la fecha
  como `dd/MM/yyyy` mediante un único helper `AgendaService::formatDate()`.
  Ej.: "Ya existe una cita el 05/11/2026 a las 10:00.", "El consultorio no atiende el 25/12/2026: Navidad".
- Endpoints o datos afectados: 422 de `POST/PUT /appointments` y `mensaje` de `GET /schedule/available-slots`.
  Los campos de datos (`fecha`, `fecha_inicio`, etc.) siguen en `YYYY-MM-DD`.
- Qué debe hacer el frontend: nada obligatorio; mostrar los mensajes tal cual. Revisar si algún test o mock compara el texto.
- Commit relacionado: backend `57725f7`.

## 2026-11-03 - Orden `sort` en `GET /appointments`
**Estado:** Pendiente

- Qué cambió: `GET /appointments` acepta `sort` ∈ `fecha`, `-fecha`, `estado`, `-estado`; otro valor → 422 en `errors.sort`.
  Sin `sort` el orden sigue siendo fecha, hora e id ascendentes. Desempate por hora e id (paginación estable).
  `estado` ordena por el texto del enum (`atendida` < `cancelada` < `no_asistio` < `programada`) y luego por fecha ascendente.
  `search` no se agregó.
- Endpoints o datos afectados: `GET /appointments?...&sort=`.
- Qué debe hacer el frontend: el listado `/appointments/list` debe enviar `sort=-fecha` por defecto y activar
  `enableSorting` solo en las columnas Fecha y Estado. El calendario no cambia.
- Commit relacionado: backend `bd70815`.

## 2026-11-03 - Restaurar pacientes eliminados
**Estado:** Pendiente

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
**Estado:** Pendiente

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
**Estado:** Pendiente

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
- Commit relacionado: pendiente (sin commit todavía; esperando confirmación del usuario).

