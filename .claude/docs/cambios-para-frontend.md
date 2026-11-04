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
- Commit relacionado: pendiente (sin commit todavía).

## 2026-11-03 - Orden `sort` en `GET /appointments`
**Estado:** Pendiente

- Qué cambió: `GET /appointments` acepta `sort` ∈ `fecha`, `-fecha`, `estado`, `-estado`; otro valor → 422 en `errors.sort`.
  Sin `sort` el orden sigue siendo fecha, hora e id ascendentes. Desempate por hora e id (paginación estable).
  `estado` ordena por el texto del enum (`atendida` < `cancelada` < `no_asistio` < `programada`) y luego por fecha ascendente.
  `search` no se agregó.
- Endpoints o datos afectados: `GET /appointments?...&sort=`.
- Qué debe hacer el frontend: el listado `/appointments/list` debe enviar `sort=-fecha` por defecto y activar
  `enableSorting` solo en las columnas Fecha y Estado. El calendario no cambia.
- Commit relacionado: pendiente (sin commit todavía).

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
- Commit relacionado: pendiente (sin commit todavía).
