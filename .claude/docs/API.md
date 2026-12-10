# API — Consultorio Dr. Freddy Pin P.

Contrato de la API REST del backend Laravel para el frontend React.
Fuente de verdad: `routes/api.php`, `app/Http/Requests`, `app/Http/Resources`, `app/Policies`.
**Actualizar este archivo cada vez que se agregue o cambie un endpoint.**

Revisado: 2026-12-09 (`citas_afectadas` según el rol y en `PUT`/`DELETE` de turnos, citas afectadas de un bloqueo guardado; verificar cédula, ficha de pacientes eliminados para el médico, `consultation_id` en citas; consultas; eliminar pacientes con citas pendientes → 409, `deleted_at` en Patient, restaurar pacientes, orden de citas, fechas `dd/MM/yyyy` en mensajes, filtros y orden de pacientes; auth, usuarios, pacientes, historia clínica, citas, agenda, horario, bloqueos).

## Convenciones generales

- Base URL (desarrollo): `http://localhost:8000/api` (`php artisan serve`).
- Headers en todas las peticiones: `Accept: application/json` y, si hay body, `Content-Type: application/json`.
- Auth: `Authorization: Bearer <token>` en todo excepto `POST /login`.
- Nombres de campos en **español** (`nombres`, `fecha`, `estado`...), salvo `id`, `email`, `password`, `created_at`, `updated_at`.
- Formatos: fechas `YYYY-MM-DD`, horas `HH:mm` (24 h), timestamps ISO 8601. Zona `America/Guayaquil`.
- Recurso único: `{ "data": { ... } }`. Crear devuelve **201**; borrar/logout devuelven **204** sin body.
- Los enums se envían y reciben como string (ver [Enums](#enums)).
- Límite general: 120 solicitudes por minuto por usuario en todo el grupo autenticado → 429 (`throttle:api`). Los límites específicos (login, cédula, cambio de contraseña) siguen aplicando.

### Paginación (listados paginados)

`?page=` y `?per_page=` (1–100, por defecto 15).

```json
{
  "data": [ ... ],
  "links": { "first": "...", "last": "...", "prev": null, "next": "..." },
  "meta": { "current_page": 1, "from": 1, "last_page": 3, "per_page": 15, "to": 15, "total": 42, "path": "...", "links": [ ... ] }
}
```

### Errores

| Código | Cuándo | Body |
|---|---|---|
| 401 | Sin token, token inválido o vencido (8 h) | `{ "message": "No autenticado." }` → cerrar sesión y volver al login |
| 403 | El rol no tiene permiso | `{ "message": "No tiene permiso para realizar esta acción." }` (o mensaje propio de la policy) |
| 404 | Recurso o ruta inexistente (o paciente eliminado) | `{ "message": "El recurso solicitado no existe." }`; algunas rutas devuelven un mensaje propio (p. ej. «La notificación no existe.») |
| 409 | La acción no aplica al estado actual (p. ej. restaurar un paciente no eliminado) | `{ "message": "..." }` |
| 422 | Validación | `{ "message": "...", "errors": { "campo": ["mensaje en español", ...] } }` |
| 429 | Más de 5 intentos de login por minuto | `{ "message": "..." }` |

Los mensajes de 422 ya vienen en español y listos para mostrar bajo cada campo del formulario.
Las reglas de la agenda (fecha pasada, día sin atención, bloqueo, fuera de turno, horario ocupado) llegan como 422 en `errors.fecha` o `errors.hora`.
Las fechas **dentro de los mensajes** van como `dd/MM/yyyy` (p. ej. "Ya existe una cita el 05/11/2026 a las 10:00."); los campos de datos siguen en `YYYY-MM-DD`.

## Enums

| Enum | Valores |
|---|---|
| `rol` (usuario) | `admin`, `medico`, `secretaria` |
| `estado` (cita) | `programada`, `atendida`, `cancelada`, `no_asistio` |
| `estado_civil` (paciente) | `soltera`, `casada`, `union_libre`, `divorciada`, `viuda` |
| `estado` (pago) | `pagado`, `pendiente` (transferencia sin confirmar), `anulado` |
| `metodo_pago` | `efectivo`, `transferencia` |
| `estado_pago` (consulta) | `pagado`, `pendiente`, `sin_pago` |
| `estado` (embarazo) | `en_curso`, `finalizado` |
| `riesgo` (embarazo) | `bajo`, `alto` |
| `dia_semana` | `1` lunes … `7` domingo (ISO) |
| `tipo` (notificación) | `turno_editado`, `turno_eliminado`, `bloqueo_creado`, `bloqueo_editado`, `ausencia_creada`, `ausencia_terminada`, `embarazo_sin_cierre`, `cita_creada` (al médico, cuando la secretaria agenda o reprograma una cita) |
| `tipo` (bloqueo) | `cierre_consultorio`, `ausencia_medico` |
| `estado` (bloqueo) | `proximo`, `en_curso`, `pasado` (calculado) |

## Permisos por rol

| Módulo | admin | medico | secretaria |
|---|---|---|---|
| Usuarios | CRUD | — | — |
| Pacientes (datos básicos) | — | ver | CRUD |
| Historia clínica | — | ver y editar | — (403) |
| Consultas | — | ver y crear; editar solo las propias | — (403) |
| Embarazos y controles prenatales | — | ver, crear y editar | — (403) |
| Citas: listar, ver, agenda | — | ver | ver |
| Citas: crear, reprogramar | — | — | sí |
| Citas: cambiar estado | — | sí | sí |
| Horario de atención | CRUD | CRUD | ver |
| Bloqueos: cierres del consultorio | CRUD | ver | ver |
| Bloqueos: ausencias del médico | ver | CRUD (solo las propias) | ver |
| Bloqueos: ver citas afectadas | — | sí | sí |
| Citas por reprogramar | — | sí | sí |
| Notificaciones (solo las propias) | sí | sí | sí |
| Horarios libres | sí | sí | sí |
| Tipos de consulta | CRUD (sin borrar: se desactivan) | ver | ver |
| Pagos: lista, detalle y recibo PDF | — (403) | — (solo `estado_pago` en la consulta) | ver, registrar, confirmar y anular |
| Cierre de caja (`GET /cash-closing`, PDF) | totales, sin lista de pagos (`pagos: []`; PDF sin detalle) | — (403) | completo |
| Cerrar caja (`POST /cash-closing`) | — | — | sí |
| Reportes de ingresos y dashboard (montos) | ver | ver | — (403) |
| Reportes de pacientes y citas (solo totales) | ver | ver | ver |
| Disponibilidad de la agenda (`/reports/availability`) | ver | ver | — |
| Servicios (catálogo) | ver | ver | ver |

"—" = 403. El frontend debe ocultar menús y botones según `user.rol`, pero el backend es quien valida.

---

## Auth

### `POST /login`
Body: `{ "email": "secretaria@consultorio.test", "password": "password" }`

200:
```json
{
  "token": "1|abc...",
  "token_type": "Bearer",
  "expires_at": "2026-11-02T18:30:00-05:00",
  "user": { "id": 3, "nombre": "...", "email": "...", "rol": "secretaria", "activo": true, "created_at": "...", "updated_at": "..." }
}
```
Credenciales malas o usuario inactivo → 422 con `errors.email`. Límite de 5 intentos/min → 429.
Nota: esta respuesta **no** va envuelta en `data`.

### `POST /logout` → 204 (revoca el token actual)
### `GET /me` → `{ "data": User }`
### `PUT /me` → `{ "data": User }`
Cualquier usuario edita **sus** datos personales. Body: `nombre*`, `telefono*` (ver regla de teléfono en Usuarios).
Otros campos (`email`, `rol`, `activo`) se ignoran: los cambia el admin. Vacío o inválido → 422 y no se guarda nada.

### `PUT /me/password` → 204
Cualquier usuario cambia **su** contraseña. Body: `current_password*`, `password*`, `password_confirmation*`.
- `current_password` incorrecta → 422 «La contraseña actual no es correcta.»; `password` igual a la actual → 422.
- Cierra las **otras** sesiones (revoca los demás tokens); el token actual sigue válido.
- Límite: 6 solicitudes por minuto por usuario → 429.

**Regla de contraseña** (`password` en `/users` y `/me/password`): mínimo 8 caracteres. Con `PASSWORD_STRICT=true`
en el `.env` del backend exige además mayúscula, minúscula, número y símbolo (en desarrollo, `false`).

Usuarios de prueba (seeder): `admin@consultorio.test`, `medico@consultorio.test`, `secretaria@consultorio.test`, clave `password`.

---

## Usuarios (solo admin)

**User**: `id, nombre, email, telefono, rol, activo, foto, created_at, updated_at`
- `telefono`: celular ecuatoriano, 10 dígitos que empiezan con 09 (`0991234567`). Obligatorio al crear y al editar
  (422 «Ingrese un celular de 10 dígitos que empiece con 09.»). En la tabla es nullable: cuentas antiguas pueden venir con `null`.
- `foto`: `null` o data URI (`data:image/jpeg;base64,...`), lista para `<img src>`. Viene también en `/login` y `/me`.

| Método | Ruta | Notas |
|---|---|---|
| GET | `/users` | Paginado. Filtros: `search` (nombre o email, cada palabra, sin distinguir mayúsculas ni tildes), `rol`, `activo` (`1`/`0`), `per_page` (1–100, def. 15). `sort`: `nombre`, `email`, `rol`, `created_at` (`-` = desc). Por defecto, por nombre |
| POST | `/users` | `nombre*`, `email*` (único), `telefono*`, `password*`, `rol*`, `activo` (bool) |
| GET | `/users/{id}` | |
| PUT | `/users/{id}` | Todos opcionales. El admin no puede cambiar su propio `rol`, `activo` ni `password` (la suya, con `PUT /me/password`). Desactivar o cambiar la contraseña revoca los tokens del usuario |
| DELETE | `/users/{id}` | **Desactiva** (no borra) y revoca tokens → 204. No puede desactivarse a sí mismo (403) |
| POST | `/users/{id}/photo` | multipart, campo `foto*`: PNG o JPG, máx. 1 MB y 512×512 px (el SPA envía 256×256 JPEG) → 200 `{data: User}`. **Admin o el propio usuario** (otro rol sobre otro usuario: 403) |
| DELETE | `/users/{id}/photo` | Quita la foto → 200 `{data: User}` con `foto: null`. Mismos permisos |

---

## Pacientes

**Patient**:
```json
{
  "id": 1, "numero_historia": "HC-000001", "cedula": "1312345678",
  "nombres": "María", "apellidos": "Pérez López", "nombre_completo": "María Pérez López",
  "fecha_nacimiento": "1990-05-12", "edad": 36,
  "telefono": "0991234567", "email": null, "direccion": null, "ocupacion": null,
  "estado_civil": "casada", "created_at": "...", "updated_at": "...", "deleted_at": null
}
```
`deleted_at` distinto de `null` = paciente eliminado. Solo puede aparecer así dentro de una cita (`Appointment.patient`),
al restaurar o en la ficha (`GET /patients/{id}`) **cuando quien consulta es médico**. Los listados nunca devuelven eliminados.

| Método | Ruta | Notas |
|---|---|---|
| GET | `/patients?search=&numero_historia=&cedula=&estado_civil=&sort=&per_page=` | Paginado. Ver filtros y orden abajo |
| POST | `/patients` | Ver campos abajo |
| GET | `/patients/check-cedula?cedula=` | Solo secretaria. ¿La cédula está libre? Ver abajo |
| GET | `/patients/{id}` | Ficha. Paciente eliminado: médico → 200 con `deleted_at` ≠ `null`; secretaria y admin → 404 |
| PUT | `/patients/{id}` | Mismos campos, todos opcionales |
| DELETE | `/patients/{id}` | Soft delete → 204. **409** si tiene citas programadas pendientes (ver abajo) |
| POST | `/patients/{id}/restore` | Solo secretaria. Restaura un paciente eliminado → 200 `{ "data": Patient }`. Si no está eliminado → **409** |

Listado (`GET /patients`), todo se aplica en el servidor sobre todos los registros y se combina:
- `search`: busca por palabra en nombres, apellidos, cédula y n.º de historia, sin distinguir mayúsculas ni tildes («perez» encuentra «Pérez» y viceversa).
- `numero_historia`, `cedula`: coincidencia parcial, sin distinguir mayúsculas.
- `estado_civil`: valor exacto del enum.
- `sort`: `numero_historia`, `apellidos`, `cedula`, `fecha_nacimiento` o `created_at`; con `-` delante es
  descendente (`sort=-fecha_nacimiento` = más jóvenes primero). Sin `sort`: apellidos y nombres.
  Otro valor → 422 en `errors.sort`.

Cédula de un paciente eliminado: sigue ocupada (una persona = una historia clínica). `POST /patients` responde 422 con
un código distinguible y, si el usuario puede restaurarlo, el id para llamar a `POST /patients/{id}/restore`:
```json
{
  "message": "Esta cédula pertenece a un paciente eliminado.",
  "codigo": "paciente_eliminado",
  "patient_id": 12,
  "errors": { "cedula": ["Esta cédula pertenece a un paciente eliminado."] }
}
```
`patient_id` se omite si el usuario no tiene permiso de restaurar.

Verificar antes del alta — `GET /patients/check-cedula?cedula=1312345679` (solo secretaria; médico/admin → 403):
```json
{ "data": { "estado": "disponible" } }
{ "data": { "estado": "activo" } }
{ "data": { "estado": "eliminado", "patient_id": 12 } }
```
- No devuelve datos personales; `patient_id` solo cuando `estado` = `eliminado` (para `POST /patients/{id}/restore`).
- Cédula ausente o inválida → 422 en `errors.cedula` (mismas reglas que el alta).
- Límite: 30 solicitudes por minuto por usuario → 429.
- `POST /patients` mantiene todas sus validaciones (incluido el 422 `paciente_eliminado`) como respaldo. Restaurar conserva el n.º de historia y la historia
clínica; las citas del paciente **no se modifican** al eliminar ni al restaurar.

Eliminar con citas pendientes: si el paciente tiene citas `programada` que aún no terminan (días futuros y las de hoy
cuya hora de fin no ha pasado, incluida la que está en curso), `DELETE` responde 409 y no elimina:
```json
{ "message": "El paciente tiene citas programadas pendientes. Cancélelas antes de eliminarlo.", "citas_pendientes": [ ...Appointment ] }
```
Las citas pasadas, atendidas, canceladas o de no asistencia no impiden eliminar.

Campos: `cedula*` (cédula ecuatoriana válida, única), `nombres*`, `apellidos*`, `fecha_nacimiento*` (≤ hoy),
`numero_historia` (opcional, único; si se omite se genera `HC-000001`), `telefono`, `email`, `direccion`, `ocupacion`, `estado_civil`.

### Historia clínica (solo médico)

| Método | Ruta | Notas |
|---|---|---|
| GET | `/patients/{id}/history` | Si aún no existe, devuelve una vacía (`id: null`). También para pacientes eliminados |
| PUT | `/patients/{id}/history` | Crea o actualiza; todos los campos opcionales. Cada cambio queda en la auditoría. 404 si el paciente está eliminado |

**MedicalHistory**: `id, patient_id, menarquia (int 8–20), ciclos (texto), gestas, partos, abortos, cesareas (int 0–30), fum (fecha ≤ hoy), metodo_anticonceptivo, ultimo_pap (fecha ≤ hoy), alergias, antecedentes_patologicos, antecedentes_familiares, created_at, updated_at`

⚠ Campos pendientes de validar con el doctor; pueden cambiar.

---

## Citas

**Appointment**:
```json
{
  "id": 10, "fecha": "2026-11-05", "hora_inicio": "09:30", "hora_fin": "10:15", "duracion_minutos": 45,
  "consultation_type": { "id": 3, "nombre": "Primera consulta" },
  "motivo": "Control", "estado": "programada", "observaciones": null,
  "patient": { ...Patient },
  "registrado_por": { "id": 3, "nombre": "..." },
  "consultation_id": 7,
  "created_at": "...", "updated_at": "..."
}
```
`consultation_id` (`number | null`): id de la consulta registrada para la cita (`null` si no tiene). **Solo para el
médico**, en `GET /appointments`, `GET /appointments/{id}`, `GET /appointments/agenda` y `PATCH /appointments/{id}/status`;
para secretaria se omite el campo (igual que en las demás respuestas que incluyen citas).
`registrado_por` solo aparece en `GET /appointments/{id}`. `patient` siempre viene, aunque el paciente esté eliminado (`patient.deleted_at` ≠ `null`).
`consultation_type` es `null` en las citas sin tipo (todas las anteriores al 08/11/2026, que quedaron de 30 min). Cada cita
dura de `hora_inicio` a `hora_fin`; no hay una duración fija.

| Método | Ruta | Notas |
|---|---|---|
| GET | `/appointments?date=&from=&to=&status=&patient_id=&sort=&per_page=` | Paginado. Todos los filtros opcionales. Ver orden abajo |
| POST | `/appointments` | `patient_id*`, `consultation_type_id` (activo), `fecha*`, `hora_inicio*`, `hora_fin*` (`HH:mm`, pasos de 15 min, fin > inicio), `motivo`, `observaciones` |
| GET | `/appointments/{id}` | |
| PUT | `/appointments/{id}` | Reprogramar o editar: `consultation_type_id`, `fecha`, `hora_inicio` + `hora_fin` (van juntos), `motivo`, `observaciones` (opcionales). Solo citas `programada`. Acepta el tipo actual aunque se haya desactivado |
| PATCH | `/appointments/{id}/status` | `estado*` ∈ `atendida` \| `no_asistio` \| `cancelada`, `observaciones` |

No hay DELETE: las citas se **cancelan**.

Orden del listado (`sort`):
- Sin `sort`: fecha, hora e id ascendentes (lo usa el calendario; no cambia).
- `fecha` / `-fecha`: fecha, hora e id en esa dirección (`-fecha` = más recientes primero).
- `estado` / `-estado`: por el texto del estado (`atendida` < `cancelada` < `no_asistio` < `programada`)
  y luego fecha, hora e id ascendentes.
- Otro valor → 422 en `errors.sort`. El id como último criterio deja la paginación estable.

Reglas (422 con mensaje en español):
- Crear o reprogramar: horas en pasos de 15 min, duración mínima 15 min, inicio futuro, todo el rango dentro de **un** turno,
  fuera de bloqueos y sin cruce con otra cita programada o atendida. Al editar, el rango de la propia cita no cuenta como ocupado.
  Errores en `fecha` (día cerrado, bloqueo, pasado), `hora_inicio` (fuera de turno, cruce con otra cita) u `hora_fin`.
- Al guardar, el servidor bloquea el día y vuelve a validar el rango, así dos personas no pueden agendar el mismo hueco a la vez.
- Cambiar estado: solo desde `programada`; `atendida` y `no_asistio` no se permiten en fechas futuras ni antes de la hora de inicio de la cita (el mismo día, B-16).

Para el formulario de cita, **usar `GET /schedule/available-slots?date=`** (con `ignore_appointment_id` al editar) para llenar
los selectores de hora de inicio y de fin.

### `GET /appointments/to-reschedule` — citas por reprogramar
Médico y secretaria (admin → 403). Sin paginar. Citas pendientes (`programada` y aún no terminadas) que el horario actual ya
no permite: dentro de un bloqueo o fuera de todos los turnos de su día. Orden por fecha y hora. No es un estado guardado: la
cita sigue `programada` y sale de la lista sola al reprogramarla, cancelarla o si el horario vuelve a cubrirla.
```json
{ "data": [ { ...Appointment, "motivo_reprogramar": "Día no laborable: Feriado" } ] }
```
`motivo_reprogramar`: `"Día no laborable: <motivo>"` o `"Fuera del horario de atención"`. Sin `registrado_por` ni `consultation_id`.

### `GET /appointments/agenda?from=&to=`
`from*` y `to*` (máx. 62 días). Para la vista de calendario. Devuelve citas **no canceladas**, bloqueos y horario:
```json
{
  "data": {
    "desde": "2026-11-01", "hasta": "2026-11-30", "duracion_cita": 30,   // por defecto; cada cita trae su hora_fin
    "horarios": [ ...BusinessHour ],
    "citas": [ ...Appointment ],
    "bloqueos": [ ...ScheduleBlock ]
  }
}
```

---

## Tipos de consulta — `/consultation-types`
**ConsultationType**: `{ "id": 1, "nombre": "Primera consulta", "duracion_minutos": 45, "activo": true }`

| Método | Ruta | Notas |
|---|---|---|
| GET | `/consultation-types[?activo=1]` | Todos los roles. Lista completa (sin paginar), orden por nombre. `activo=1`: solo los que se pueden elegir |
| POST | `/consultation-types` | Solo admin. `nombre*` (único, máx. 100), `duracion_minutos` (múltiplo de 15, 15–720, o `null`), `activo` (bool) |
| GET | `/consultation-types/{id}` | |
| PUT | `/consultation-types/{id}` | Solo admin. Todos opcionales. Desactivar: `{ "activo": false }` |

No hay `DELETE`: un tipo usado en citas se desactiva. La migración carga: Revisión / control (30), Consejería (30),
Primera consulta (45), Procedimiento menor (60), Cesárea y Parto natural (sin duración sugerida).

## Horario de atención y días no laborables

### Horarios libres — `GET /schedule/available-slots?date=YYYY-MM-DD[&ignore_appointment_id=ID]`
```json
{ "data": {
  "fecha": "2026-11-05", "duracion_cita": 30, "paso_minutos": 15, "duracion_minima": 15,
  "horarios": ["09:00", "09:15", "09:30", "10:30"],
  "intervalos": [{ "inicio": "09:00", "fin": "09:45" }, { "inicio": "10:30", "fin": "13:00" }],
  "mensaje": null
} }
```
- Un único servicio (`AgendaService::rangeUnavailabilityReason` / `freeIntervals`) decide si un rango está libre: turnos, bloqueos
  y citas activas (programadas y atendidas; las canceladas no ocupan). Se usa para este endpoint, para validar citas y para
  calcular las citas afectadas de un bloqueo.
- `intervalos`: rangos libres del día (inicio redondeado al siguiente múltiplo de `paso_minutos`; se omiten los menores a
  `duracion_minima`). Un inicio válido es cualquier múltiplo de 15 min con al menos 15 min libres antes del fin de su intervalo;
  el fin máximo es el `fin` de ese intervalo (fin de turno, siguiente cita o siguiente bloqueo).
- `horarios`: los inicios válidos ya calculados, cada 15 min.
- `duracion_cita`: duración por defecto (min) cuando el tipo de consulta no sugiere una.
- `ignore_appointment_id`: al editar una cita, su propio rango cuenta como libre.

Si ese día no se atiende, `horarios` e `intervalos` llegan vacíos y `mensaje` explica por qué (p. ej. "El consultorio no atiende los domingos." o el motivo del bloqueo).

### Turnos — `/schedule/hours`
**BusinessHour**: `{ "id": 1, "dia_semana": 1, "dia": "lunes", "hora_inicio": "09:00", "hora_fin": "13:00" }`

| Método | Ruta | Notas |
|---|---|---|
| GET | `/schedule/hours` | Lista completa (sin paginar), orden por día y hora |
| POST | `/schedule/hours` | `dia_semana*` (1–7), `hora_inicio*`, `hora_fin*` (> inicio). Máx. 8 turnos por día (`BusinessHour::MAX_TURNOS_POR_DIA`), sin cruces |
| GET | `/schedule/hours/{id}` | |
| PUT | `/schedule/hours/{id}` | Mismos campos (todos requeridos). Devuelve `{ "data": { ...BusinessHour }, "citas_afectadas": [ ...CitaAfectada ] }` |
| DELETE | `/schedule/hours/{id}` | **200** (no 204) con `{ "citas_afectadas": [ ...CitaAfectada ] }` |

`citas_afectadas` lista las citas programadas y aún no terminadas que cabían en el turno y quedan fuera del horario resultante, también si `PUT` mueve el turno a otro día (se revisa el día anterior). No repite las que ya estaban fuera de horario. Ver **CitaAfectada** en Bloqueos.

### Configuración — `GET /schedule/settings`
Todos los roles. Límites definidos una sola vez en el backend, para que los formularios usen los mismos valores:
`{ "data": { "max_turnos_por_dia": 8, "max_duracion_bloqueo_medico_meses": 1, "paso_minutos": 15, "duracion_minima": 15, "duracion_cita": 30 } }`

### Bloqueos — `/schedule/blocks`
**ScheduleBlock**:
```json
{
  "id": 1, "tipo": "cierre_consultorio", "estado": "proximo",
  "fecha_inicio": "2026-12-25", "fecha_fin": "2026-12-25",
  "dia_completo": true, "hora_inicio": null, "hora_fin": null,
  "motivo": "Navidad", "citas_por_reprogramar": 0, "registrado_por": { "id": 1, "nombre": "..." },
  "created_at": "...", "updated_at": "..."
}
```
- `tipo`: `cierre_consultorio` (lo registra el **admin**, siempre por días completos: feriados, vacaciones, cierres) o
  `ausencia_medico` (lo registra el **médico**, por días completos o por horas: salidas, reuniones, congresos). El tipo lo fija
  el servidor según el rol; si se envía `tipo` y no corresponde al rol → 422. `registrado_por` es quien lo creó. Los bloqueos
  anteriores al 08/11/2026 quedaron como `cierre_consultorio`.
- `estado` (calculado con la hora de `America/Guayaquil`): `proximo` (aún no empieza), `en_curso`, `pasado`.
- `citas_por_reprogramar`: solo en `GET /schedule/blocks` y solo para médico y secretaria. Citas pendientes dentro del bloqueo.

Permisos: admin crea, edita, elimina y termina **cierres**; el médico, solo **sus ausencias**; la secretaria solo ve (403).
El admin ve las ausencias, pero no puede cambiarlas (403).

| Método | Ruta | Notas |
|---|---|---|
| GET | `/schedule/blocks?tipo=&estado=&search=&mias=&periodo=&hacia=&from=&to=&per_page=&page=` | **Paginado** (`per_page` 1–100, por defecto 20). Rango: `periodo` (`hoy`, `semana` = hoy + 6 días, `mes` = mes actual, `1m`/`3m`/`6m`/`1a` desde hoy hacia `adelante` o `atras` según `hacia`), si no `from`/`to`; sin fechas: con `search` o `estado` no hay límite, con `tipo=cierre_consultorio` el mes actual, y en otro caso de hoy en adelante. `estado`: `proximo`, `en_curso`, `pasado`, `vigente` (próximo o en curso) o `todos` (cualquier estado; sin fechas, sin límite: primero los actuales y próximos, luego el historial del más reciente al más antiguo). `mias=1`: solo los registrados por el usuario. `periodo=auto&periodos=1m,3m,6m,1a`: el servidor usa el primer período de la lista que tenga bloqueos (o el primero si ninguno tiene) y lo devuelve en `periodo`, junto a `data` y `meta`. Orden por inicio; con `estado=pasado`, del más reciente al más antiguo |
| POST | `/schedule/blocks` | `fecha_inicio*` (≥ hoy), `fecha_fin*` (≥ inicio; en ausencias del médico, máx. `ScheduleBlock::MAX_DURACION_BLOQUEO_MEDICO_MESES` meses después del inicio: «Un bloqueo no puede durar más de 1 mes.»), `motivo*`, `hora_inicio` + `hora_fin` (juntos; si se omiten, día completo; **prohibidas en cierres**) |
| GET | `/schedule/blocks/{id}` | |
| GET | `/schedule/blocks/{id}/affected-appointments` | Médico y secretaria (admin → 403). `{ "data": [ ...Appointment ] }` con `patient`, sin `registrado_por` ni `consultation_id`; sin paginar y sin límite de fechas |
| PUT | `/schedule/blocks/{id}` | Mismos campos; si no se envían horas pasa a día completo. `en_curso`: no puede cambiar `fecha_inicio` ni `hora_inicio` y el nuevo fin debe ser futuro (422). `pasado` → **409** |
| DELETE | `/schedule/blocks/{id}` | 204 si es `proximo`. `en_curso` → **409** «Este bloqueo ya empezó y no se puede eliminar. Use «Terminar ahora» para acortarlo.»; `pasado` → **409** «Este bloqueo ya terminó y se conserva como historial.» |
| GET | `/schedule/blocks/preview?fecha_inicio=&fecha_fin=&hora_inicio=&hora_fin=` | Admin y médico (secretaria → 403). Antes de guardar: `{ "citas_afectadas": 2 }`, cuántas citas pendientes quedarían dentro (solo el número, también para el admin). Mismas validaciones de fechas y horas |
| POST | `/schedule/blocks/{id}/end-now` | «Terminar ahora»: solo `en_curso` (otro → 409). Devuelve `{ "data": ScheduleBlock }`. Ver reglas abajo |

**Terminar ahora** deja libre el resto de la agenda sin tocar los días ya pasados:
- La parte de hoy está en curso y el bloqueo empezó hoy: termina hoy a la hora actual redondeada hacia arriba a 15 min
  (un día completo pasa a `00:00`–esa hora).
- La parte de hoy está en curso o aún no empieza, y el bloqueo empezó otro día: termina ayer.
- Las horas de hoy ya pasaron: termina hoy.

POST y PUT devuelven además las citas pendientes que quedaron dentro del bloqueo, para avisar y reprogramar. Una cita es pendiente si está `programada` y aún no termina, según fecha y hora en `America/Guayaquil` (la que está en curso todavía cuenta):
```json
{ "data": { ...ScheduleBlock }, "citas_afectadas": [ ...CitaAfectada ] }
```
**CitaAfectada** depende del rol: médico → `Appointment` con `patient`, pero sin `registrado_por` ni `consultation_id`; admin → solo `{ "id": 10, "fecha": "2026-11-20", "hora_inicio": "10:00", "hora_fin": "10:30" }`, porque no tiene acceso a Citas ni a Pacientes.

---

## Notificaciones

Avisos persistentes de cambios de horario que dejan citas por reprogramar, y de embarazos sin cierre. Los de horario se
crean solo si hay citas afectadas:
- `turno_editado` (`PUT /schedule/hours/{id}`) y `turno_eliminado` (`DELETE /schedule/hours/{id}`).
- `bloqueo_creado` (`POST /schedule/blocks`) y `bloqueo_editado` (`PUT /schedule/blocks/{id}`), solo para **cierres**.
- Crear un turno o eliminar un bloqueo solo libera horas: no notifican.

Ausencias del médico: **solo a la secretaria**, y solo dos eventos:
- `ausencia_creada` (`POST /schedule/blocks` del médico), **siempre**, aunque no haya citas: fecha, horas, motivo y cuántas
  citas quedaron por reprogramar (en `citas`). Editar una ausencia no notifica.
- `ausencia_terminada` (`POST /schedule/blocks/{id}/end-now` de una ausencia), con `citas` vacío.
- Ambas traen `datos.bloqueo_id` (no se expone en la respuesta; el frontend enlaza a Días no laborables).

Embarazos sin cierre (aviso del sistema, **solo al médico**):
- `embarazo_sin_cierre`: un embarazo `en_curso` con más de 44 semanas desde la FUM y sin desenlace. Lo genera cada día
  a las 07:00 el comando `pregnancies:notify-without-closure` (en producción requiere el cron de `schedule:run`).
- Una sola vez por embarazo mientras siga abierto; al cerrarlo deja de aplicar. Nada se cierra automáticamente.
- `creado_por` es `null` (lo crea el sistema), `citas` viene vacío y trae `embarazo_id` y `patient_id` para enlazar a la
  ficha de la paciente y cerrar el embarazo (`POST /pregnancies/{id}/close`). `fecha` es el día del aviso.
- Mensaje: «Ana Pérez (HC-000123) lleva 48 semanas desde la FUM (01/12/2025) sin desenlace registrado. Revise si
  corresponde cerrar el embarazo: aborto o pérdida (espontáneo, inducido, ectópico o mola), parto o cesárea, abandono,
  traslado u otro.».

Destinatarios de los cambios de horario: los usuarios activos de los otros roles. El admin notifica al médico y a la secretaria, y el médico al admin y
a la secretaria. Nunca se notifica a quien hizo el cambio ni a otros usuarios de su mismo rol. Cada destinatario tiene su
propio estado leído. Quien hace el cambio sigue recibiendo `citas_afectadas` en la respuesta.

**Notification**:
```json
{
  "id": 4, "tipo": "turno_editado", "titulo": "Turno actualizado",
  "mensaje": "Cambió el turno del lunes de 09:00 a 13:00 al lunes de 11:00 a 13:00. 1 cita quedó por reprogramar.",
  "creado_por": { "id": 1, "nombre": "...", "rol": "admin" },
  "fecha": "2026-11-09",
  "citas": [ { "id": 10, "fecha": "2026-11-09", "hora": "10:00", "hora_fin": "10:30", "paciente": "Ana Pérez" } ],
  "leida": false, "leida_en": null, "created_at": "..."
}
```
`creado_por` puede ser `null` (aviso del sistema). `embarazo_id` y `patient_id` solo vienen en `embarazo_sin_cierre`.
`fecha`: primera fecha afectada (para abrir la agenda). `citas` es la foto del momento del cambio: la cita pudo reprogramarse
después (ver `GET /appointments/to-reschedule`). El admin recibe `citas` sin `paciente`.
Las notificaciones con más de 90 días se borran cada noche, leídas o no (LOPDP).

| Método | Ruta | Notas |
|---|---|---|
| GET | `/notifications?no_leidas=&per_page=` | Paginado (`per_page` 1–50, por defecto 20). Más nuevas primero. `no_leidas=1`: solo no leídas |
| GET | `/notifications/unread-count` | `{ "data": { "no_leidas": 3 } }` |
| PATCH | `/notifications/{id}/read` | 204. Volver a marcarla conserva la primera `leida_en`. De otro usuario o inexistente → 404 |
| POST | `/notifications/read-all` | `{ "data": { "actualizadas": 3 } }` |

---

## Consultas (solo médico)

**Consultation**:
```json
{
  "id": 5, "fecha": "2026-11-03",
  "motivo": "Flujo vaginal", "examen_fisico": null, "diagnostico": "Vaginitis", "cie10": "N76.0",
  "tratamiento": "Óvulos por 7 días", "indicaciones": null,
  "appointment_id": 10,
  "patient": { "id": 1, "nombre_completo": "María Pérez López", "numero_historia": "HC-000001", "deleted_at": null },
  "medico": { "id": 2, "nombre": "..." },
  "control_prenatal": null,
  "estado_pago": "pagado",
  "created_at": "...", "updated_at": "..."
}
```
`estado_pago`: `pagado` si algún pago de la consulta está pagado, `pendiente` si hay una transferencia sin confirmar,
`sin_pago` si no tiene pagos (los anulados no cuentan). Es lo único de pagos que ve el médico.
`patient` siempre viene, aunque el paciente esté eliminado (`deleted_at` ≠ `null`).
`control_prenatal` (`PrenatalControl` o `null`) viene en `POST`, `GET /consultations/{id}` y `PUT`; no en los listados.

| Método | Ruta | Notas |
|---|---|---|
| GET | `/patients/{id}/consultations?per_page=` | Historial del paciente (RF12). Paginado. También para pacientes eliminados |
| GET | `/consultations?patient_id=&from=&to=&per_page=` | Paginado. Filtros opcionales |
| POST | `/consultations` | Nueva atención → 201. Ver campos y reglas abajo |
| GET | `/consultations/{id}` | Detalle |
| PUT | `/consultations/{id}` | Corrección, **solo el médico autor** (otro usuario → 403) |

Orden de los listados: fecha descendente e id descendente (más recientes primero, paginación estable).
No hay DELETE: las consultas no se borran, se corrigen con PUT.

Pacientes eliminados: el médico sigue leyendo su historial y el autor puede corregir sus consultas, pero no se
registran consultas nuevas (422 en `errors.patient_id`).

Campos de `POST`: `patient_id*` (paciente activo), `motivo*`, `diagnostico*`, `examen_fisico`, `cie10`,
`tratamiento`, `indicaciones`, `appointment_id`, `fecha` (`YYYY-MM-DD`, entre 1900-01-01 y hoy; por defecto hoy).
El médico es el usuario autenticado. `cie10`: con o sin decimal (`N76`, `N76.0`); se guarda en mayúsculas.

Con `appointment_id` (422 en `errors.appointment_id` o `errors.fecha` si no se cumple):
- La cita debe ser del mismo paciente, estar `programada` o `atendida`, no ser de una fecha futura y no tener ya una consulta.
- `fecha` se toma de la cita; si se envía y no coincide → 422.
- Si la cita estaba `programada`, pasa a `atendida` en la misma operación.
- Si dos peticiones vinculan la misma cita a la vez, una recibe 422 "Esta cita ya tiene una consulta registrada.".

Con `control_prenatal` (objeto opcional, solo en `POST`): se crea el control prenatal en el embarazo `en_curso` de la
paciente, vinculado a la consulta y con su fecha, **en la misma transacción** (si algo falla no se guarda nada).
- Campos: las mediciones del control (`peso`, `presion_sistolica`, `presion_diastolica`, `altura_uterina`, `fcf`,
  `movimientos_fetales`, `edema`, `observaciones`), con los mismos rangos; errores en `errors["control_prenatal.<campo>"]`.
- Sin embarazo en curso → 422 en `errors.control_prenatal`: "La paciente no tiene un embarazo en curso.".
- Fecha de la consulta antes de la FUM o después de la semana 45 → 422 en `errors.control_prenatal`.

`PUT`: solo `motivo`, `examen_fisico`, `diagnostico`, `cie10`, `tratamiento`, `indicaciones` (opcionales; `motivo` y
`diagnostico` no pueden quedar vacíos). Paciente, cita y fecha no cambian. Cada corrección queda en la auditoría
(quién, cuándo, valores anteriores y nuevos); por ahora no hay endpoint para consultarla.

---

## Embarazos y controles prenatales (solo médico)

**Pregnancy**:
```json
{
  "id": 3, "fum": "2026-05-01", "fpp": "2027-02-05", "semanas_actuales": 27,
  "estado": "en_curso", "motivo_cierre": null, "fecha_cierre": null, "observaciones_cierre": null,
  "semanas_al_cierre": null, "sin_cierre_hace_mucho": false,
  "riesgo": "bajo", "observaciones": null,
  "patient": { "id": 1, "nombre_completo": "María Pérez López", "numero_historia": "HC-000001", "deleted_at": null },
  "controles_count": 2,
  "controles": [ ...PrenatalControl ],
  "created_at": "...", "updated_at": "..."
}
```
- `fpp` = FUM + 280 días (Naegele), calculada en el servidor.
- `semanas_actuales`: semanas cumplidas a hoy; `null` si está `finalizado`.
- `controles` solo viene en `GET /pregnancies/{id}` y en la respuesta del `PUT` y del cierre (orden cronológico).
- `motivo_cierre`: `parto`, `cesarea`, `aborto_espontaneo`, `aborto_inducido`, `ectopico`, `mola`, `abandono`
  (dejó de asistir sin desenlace conocido), `traslado` u `otro`; `null` si está en curso. Un embarazo `finalizado`
  registrado como antecedente puede no tener motivo ni fecha.
- `semanas_al_cierre`: semanas cumplidas en `fecha_cierre` (o `null`).
- `sin_cierre_hace_mucho`: `true` si está `en_curso` y pasaron más de 44 semanas desde la FUM (probable abandono;
  el médico recibe una notificación `embarazo_sin_cierre`). No se cierra solo.

**PrenatalControl**:
```json
{
  "id": 9, "pregnancy_id": 3, "consultation_id": null, "fecha": "2026-11-06", "semanas_gestacion": 27,
  "peso": 68.25, "presion_sistolica": 110, "presion_diastolica": 70, "altura_uterina": 26.5, "fcf": 140,
  "movimientos_fetales": true, "edema": false, "observaciones": null,
  "created_at": "...", "updated_at": "..."
}
```
`semanas_gestacion` se calcula con la FUM y la fecha del control. `peso` y `altura_uterina` son números (no strings).

| Método | Ruta | Notas |
|---|---|---|
| GET | `/pregnancies?patient_id=&estado=&riesgo=&per_page=` | Paginado. Primero los `en_curso`, luego FUM más reciente. Sin `controles`, con `controles_count` |
| POST | `/pregnancies` | → 201. Campos abajo |
| GET | `/pregnancies/{id}` | Detalle con `controles`. También para pacientes eliminados |
| PUT | `/pregnancies/{id}` | Corrección; queda en la auditoría |
| POST | `/pregnancies/{id}/close` | Cierra un embarazo `en_curso` → 200 `{ "data": Pregnancy }`. Queda en la auditoría |
| GET | `/pregnancies/{id}/controls` | Controles en orden cronológico (sin paginar) |
| POST | `/pregnancies/{id}/controls` | → 201. Campos abajo |
| GET | `/pregnancies/{id}/controls/{controlId}` | Detalle. Control de otro embarazo → 404 |
| PUT | `/pregnancies/{id}/controls/{controlId}` | Corrección; queda en la auditoría |

No hay DELETE: se corrigen con PUT (cada cambio queda en `audit_logs` con los valores anteriores y nuevos).

**Accesos registrados en `audit_logs`** (sin cambiar la respuesta de la API): `login` (usuario e IP), `login_fallido`
(sin usuario; guarda el email escrito, nunca la clave; la respuesta es la misma aunque el email no exista), `logout`, y
`ver` cuando se abre una historia clínica, una consulta o un embarazo (`auditable` = el registro leído). Los listados no se
registran (volumen). Consultar la bitácora: `GET /audit-logs` (B-06, solo admin).

### Bitácora — `GET /audit-logs` (solo admin; médico y secretaria → 403)

Parámetros: `user_id`, `accion` (`login`, `login_fallido`, `logout`, `ver`, `crear`, `actualizar`, `eliminar`, `restaurar`), `auditable_type`
(clase del registro, p. ej. `App\Models\MedicalHistory`), `from`, `to` (`Y-m-d`, sobre la fecha del evento), `per_page` (1–100, 20 por defecto).
Los cambios administrativos (B-17) quedan como `actualizar` (pacientes y usuarios, incluida la desactivación), `eliminar` y `restaurar` de pacientes. Las contraseñas y la foto aparecen en `campos_cambiados` con valor `null`.
Respuesta paginada, la más reciente primero. Cada elemento: `id`, `accion`, `usuario` (`{id, nombre}` o `null`),
`registro` (`{tipo, id}` o `null`), `campos_cambiados` (nombres de los campos, **nunca sus valores**), `ip`, `user_agent`, `created_at`.


Embarazo (`POST`; en `PUT` todo es opcional y no se cambia `patient_id`):
- `patient_id*` (paciente activo), `fum*` (`YYYY-MM-DD`, entre 1900-01-01 y hoy), `estado` (por defecto `en_curso`),
  `riesgo` (por defecto `bajo`), `observaciones`.
- Una paciente solo puede tener **un embarazo `en_curso`** → 422 en `errors.patient_id` (`POST`) o `errors.estado` (`PUT`, al reabrir):
  «La paciente ya tiene un embarazo en curso. Ciérrelo primero indicando el motivo: aborto o pérdida (espontáneo, inducido,
  ectópico o mola), parto o cesárea, abandono, traslado u otro. Embarazo en curso: FUM 01/12/2025, 48 semanas.» y, si pasaron
  más de 44 semanas, «Lleva más de 44 semanas sin desenlace: probablemente se abandonó.». Se pueden registrar embarazos
  anteriores como `finalizado` (con `motivo_cierre`, `fecha_cierre` y `observaciones_cierre` opcionales).
- **Sin cruces de fechas** entre los embarazos de la paciente → 422 en `errors.fum` (o `errors.fecha_cierre` si el otro
  embarazo es posterior). Cada embarazo ocupa de su FUM a su `fecha_cierre`; si está en curso, hasta hoy y sin fin; si está
  finalizado sin fecha de cierre, FUM + 4 semanas. Ej.: «Las fechas se cruzan con otro embarazo de la paciente (FUM
  01/03/2026, cerrado el 10/05/2026). La FUM debe ser posterior al 10/05/2026.».
- Un embarazo `en_curso` no puede tener más de 45 semanas → 422 en `errors.fum`.
- `PUT` con otra `fum`: se recalculan `fpp` y las `semanas_gestacion` de todos sus controles. 422 si la nueva FUM es
  posterior a algún control.
- `PUT` de `en_curso` a `finalizado`: exige `motivo_cierre` y `fecha_cierre` (igual que el cierre). En uno ya finalizado,
  corrige `motivo_cierre`, `fecha_cierre` u `observaciones_cierre`. `PUT estado=en_curso` **reabre** un embarazo cerrado
  por error y borra sus datos de cierre (422 si la paciente tiene otro en curso o si las fechas se cruzan). Enviar datos de
  cierre a un embarazo en curso → 422 en `errors.motivo_cierre`.

Cierre (`POST /pregnancies/{id}/close`):
- `motivo_cierre*` (ver valores arriba), `fecha_cierre*` (`YYYY-MM-DD`, no futura, no antes de la FUM ni del último
  control), `observaciones_cierre` (obligatorias con `motivo_cierre=otro` → «Describa el motivo de cierre.»).
- `fecha_cierre` es la del desenlace; para `abandono` o `traslado`, la última fecha con noticias (último control o cita).
  Para parto, cesárea y pérdidas no puede pasar de la semana 45 (abandono, traslado y otro sí).
- Embarazo ya cerrado → 422 en `errors.estado`: «El embarazo ya está cerrado. Corrija el cierre con la edición del embarazo.».

Control (`POST`; en `PUT` todo es opcional):
- `fecha` (`YYYY-MM-DD`, entre 1900-01-01 y hoy; por defecto la de la consulta o hoy), entre la FUM y la semana 45 → 422 en `errors.fecha`.
- `consultation_id` (opcional, solo en `POST`): consulta de la misma paciente, sin otro control; `fecha` se toma de ella
  y si se envía distinta → 422. La fecha de un control vinculado no se cambia en `PUT`.
- Mediciones, todas opcionales: `peso` (kg, 20–300), `presion_sistolica` (50–250) y `presion_diastolica` (30–150, menor que la
  sistólica; se envían juntas), `altura_uterina` (cm, 0–50), `fcf` (lpm, 60–220), `movimientos_fetales` y `edema` (booleanos),
  `observaciones`.
- Al menos una medición u `observaciones` → si no, 422 en `errors.control`: «Ingrese al menos un dato del control prenatal.».
- Embarazo cerrado (`finalizado`) → 422 en `errors.control`: «El embarazo está cerrado: no admite nuevos controles. Si se
  cerró por error, reábralo primero.». Los controles ya registrados se pueden seguir corrigiendo con `PUT`.

---

## Pagos — `/payments` (secretaria; admin solo lectura)

**Payment**:
```json
{
  "id": 12, "numero_recibo": "000123", "monto": 40.0,
  "metodo_pago": "transferencia", "referencia": "00451236", "banco": "Banco Pichincha",
  "estado": "pendiente", "fecha_pago": "2026-11-10T15:00:00.000000Z", "observaciones": null,
  "consultation_id": 5,
  "patient": { "id": 1, "nombre_completo": "María Pérez López", "cedula": "1312345678", "numero_historia": "HC-000001", "deleted_at": null },
  "service": { "id": 1, "nombre": "Consulta ginecológica" },
  "registrado_por": { "id": 3, "nombre": "..." },
  "confirmado_por": null, "confirmado_en": null,
  "anulado_por": null, "anulado_en": null, "motivo_anulacion": null,
  "created_at": "..."
}
```

| Método | Ruta | Notas |
|---|---|---|
| GET | `/payments?search=&patient_id=&consultation_id=&estado=&metodo_pago=&from=&to=&sort=&per_page=` | Paginado. `search`: nombre, cédula o historia del paciente, o n.º de recibo (`123` o `000123`). `from`/`to` sobre la fecha del pago. `sort`: `numero_recibo`, `fecha_pago`, `monto` (con `-` = descendente); por defecto, más recientes primero. Historial por paciente (RF20) = `?patient_id=` |
| POST | `/payments` | Registrar (solo secretaria) → 201. Ver reglas abajo |
| GET | `/payments/{id}` | Detalle |
| POST | `/payments/{id}/confirm` | Confirmar que llegó una transferencia `pendiente` → `pagado` (guarda quién y cuándo). Otro estado → 409 |
| POST | `/payments/{id}/void` | Anular. Body: `motivo_anulacion*` (5–500 caracteres). Ya anulado → 409 |
| GET | `/payments/{id}/receipt` | **Recibo en PDF** (A5, `application/pdf`, `inline; filename="recibo-000123.pdf"`) |

No hay `PUT` ni `DELETE` (405): un pago con error se anula y se registra de nuevo, así el recibo emitido no cambia.

Campos de `POST`: `patient_id*` (paciente activo), `service_id*` (servicio activo), `monto*` (> 0, hasta 2 decimales;
el frontend lo rellena con `precio` del servicio y se puede editar para descuentos; **no puede superar el `precio` del servicio** → 422 en `errors.monto`), `metodo_pago*`,
`referencia` (n.º de comprobante, **obligatorio si es transferencia**, máx. 50), `banco` (opcional, máx. 60),
`appointment_id` (opcional: cita **atendida** del mismo paciente; el backend vincula el pago a la consulta de esa cita,
si ya la tiene, sin exponerla a la secretaria → así el médico ve `estado_pago`; si no, 422 en `errors.appointment_id`),
`consultation_id` (opcional, alternativa a `appointment_id`, no ambos; del mismo paciente), `observaciones`.
- `efectivo` → nace `pagado`; se ignoran `referencia` y `banco`.
- `transferencia` → nace `pendiente` hasta que la secretaria la confirme.
- `numero_recibo`: correlativo, único, de 6 dígitos; **no se reutiliza** aunque el pago se anule.
- `fecha_pago` = momento del registro (la pone el servidor).

**Recibo PDF**: «Recibo de pago», nunca factura (la factura requiere autorización del SRI, fuera del alcance); lleva la
leyenda «Este documento no constituye factura.». Encabezado desde `.env` (`CONSULTORIO_NOMBRE`, `CONSULTORIO_DIRECCION`,
`CONSULTORIO_TELEFONO`, `CONSULTORIO_RUC`; los vacíos no se imprimen). Un pago anulado conserva su recibo con el sello
«ANULADO» y el motivo; una transferencia pendiente lleva el aviso «pendiente de confirmación».
El frontend debe pedirlo con el token (`fetch` → `blob`) y abrirlo en una pestaña nueva (`URL.createObjectURL`).

### Cierre de caja — `GET /cash-closing?date=YYYY-MM-DD` (secretaria y admin)

Pagos registrados ese día (por defecto hoy; un día futuro → 422 en `errors.date`):
```json
{ "data": {
  "fecha": "2026-11-10",
  "efectivo": { "cantidad": 2, "total": 65.1 },
  "transferencias_confirmadas": { "cantidad": 1, "total": 50 },
  "transferencias_pendientes": { "cantidad": 1, "total": 80 },
  "anulados": { "cantidad": 1, "total": 40 },
  "total_cobrado": 115.1,
  "pagos": [ Payment, ... ]
} }
```
- `efectivo` = lo que debe haber en caja. `total_cobrado` = efectivo + transferencias confirmadas.
- Los anulados van aparte y no suman en ningún total. `pagos` (sin paginar) en orden cronológico.
- Cada pago cuenta en el día en que se registró: una transferencia confirmada al día siguiente pasa a
  `transferencias_confirmadas` en el cierre del día de su registro.
- `cierre`: la foto guardada al cerrar la caja, o `null` si ese día no se ha cerrado:
  `{ "cerrado_por": { "id", "nombre" }, "cerrado_en": "2026-11-10T23:00:00.000000Z", "total_cobrado": 115.1,
  "efectivo_total": 65.1, "desactualizado": false }`. `desactualizado: true` = el día cambió después del cierre
  (se registró, confirmó o anuló un pago): hay que volver a cerrar.

### Cerrar caja — `POST /cash-closing` (solo secretaria)

Body opcional `{ "date": "YYYY-MM-DD" }` (hoy por defecto; un día futuro → 422 en `errors.date`). Guarda la foto
del cierre con el procedimiento `sp_cerrar_caja` (quién, cuándo y los totales) y responde **200** con el mismo cuerpo
que `GET /cash-closing`. Cerrar de nuevo el mismo día reemplaza la foto. No bloquea nuevos pagos del día.

### Cierre de caja en PDF — `GET /cash-closing/pdf?date=YYYY-MM-DD` (secretaria y admin)

PDF A4 (`application/pdf`): totales, pagos del día (los anulados con su motivo), quién cerró la caja y firmas
«Entrega» / «Recibe». Se pide con el token (`fetch` → `blob`), igual que el recibo.

### Servicios — `GET /services[?activo=1]` (cualquier rol)

Catálogo sin paginar, ordenado por nombre: `{ "data": [ { "id", "nombre", "descripcion", "precio": 40.0, "activo" } ] }`.
`?activo=1`: solo los que se pueden cobrar. Por ahora es solo lectura (se carga con el seeder).

---

## Reportes y dashboard (cualquier rol; solo totales)

Usan funciones de PostgreSQL (`fn_ingresos_por_periodo`, `fn_citas_por_estado`, `fn_resumen_dashboard`,
`fn_pacientes_por_periodo`, `fn_pacientes_distribucion`, `fn_citas_por_periodo`, `fn_citas_por_tipo`).
Ningún dato clínico ni de pacientes.

### Reporte de ingresos — `GET /reports/payments?period=month&year=2026&month=11` · `?period=year&year=2026`

- `period`: `month` (una fila por día) o `year` (una fila por mes). `month` es obligatorio si `period=month`.
- Va hasta hoy: los días o meses que aún no llegan no aparecen. Un mes o año que no empieza → 422
  (`errors.month` o `errors.year`).
```json
{ "data": {
  "periodo": "month", "anio": 2026, "mes": 11, "desde": "2026-11-01", "hasta": "2026-11-10", "agrupacion": "dia",
  "filas": [ { "periodo": "2026-11-03",
      "efectivo_cantidad": 1, "efectivo_total": 40, "transferencias_cantidad": 1, "transferencias_total": 40,
      "pendientes_cantidad": 0, "pendientes_total": 0, "anulados_cantidad": 0, "total_cobrado": 80 }, ... ],
  "totales": { mismos campos que una fila, sin "periodo" },
  "por_servicio": [ { "service_id": 1, "servicio": "Consulta", "cantidad": 2, "total": 80 } ]
} }
```
- Cada fila tiene un período aunque no haya pagos (todo en 0). `periodo` es el primer día del día o mes.
- `total_cobrado` = efectivo + transferencias confirmadas. Pendientes y anulados van aparte y no suman.
- `por_servicio`: solo pagos cobrados, de mayor a menor total. `mes` es `null` si `period=year`.

### Reporte de ingresos en PDF — `GET /reports/payments/pdf` (mismos parámetros)

PDF A4: resumen, tabla por día o mes con total y tabla por servicio. Se pide con el token (`fetch` → `blob`).
`sin_vacios=1` omite los días (o meses) sin ningún pago (ni cobrado, ni pendiente, ni anulado) y lo indica al pie;
los totales no cambian. El JSON siempre trae todos los períodos (el gráfico los necesita).

### Reporte de pacientes (RF22) — `GET /reports/patients?period=month&year=2026&month=11` · `?period=year&year=2026`

Cualquier rol. Mismos parámetros y límites que el reporte de ingresos: llega hasta hoy (nadie se registra en el futuro)
y un mes o año que no empieza → 422. No lista pacientes ni trae datos personales: solo conteos.
```json
{ "data": {
  "periodo": "month", "anio": 2026, "mes": 11, "desde": "2026-11-01", "hasta": "2026-11-10", "agrupacion": "dia",
  "filas": [ { "periodo": "2026-11-03", "nuevos": 2, "acumulados": 3 }, ... ],
  "totales": { "nuevos": 3, "total_activos": 4 },
  "por_estado_civil": [ { "categoria": "soltera", "cantidad": 1 }, { "categoria": "casada", ... },
    { "categoria": "union_libre", ... }, { "categoria": "divorciada", ... }, { "categoria": "viuda", ... },
    { "categoria": "sin_dato", ... } ],
  "por_edad": [ { "categoria": "0-17", "cantidad": 0 }, { "categoria": "18-24", ... }, { "categoria": "25-34", ... },
    { "categoria": "35-44", ... }, { "categoria": "45-54", ... }, { "categoria": "55+", ... } ]
} }
```
- `filas`: una por día (`month`) o por mes (`year`), aunque nadie se haya registrado (`nuevos` 0). `nuevos` son las altas
  del período y `acumulados` el total de pacientes activos hasta el final de ese período.
- `totales.nuevos` suma las altas; `totales.total_activos` son los pacientes activos al final del período (`hasta`).
- `por_estado_civil` y `por_edad`: pacientes activos al final del período, con todas las categorías siempre y en ese
  orden. La edad se calcula a la fecha `hasta`. `sin_dato` agrupa a quienes no tienen estado civil.
- Los pacientes eliminados (borrado lógico) no cuentan en ninguna cifra. Si un paciente se elimina después, deja de
  aparecer también en los meses anteriores: el reporte describe la cartera actual.

### Reporte de pacientes en PDF — `GET /reports/patients/pdf` (mismos parámetros)

PDF A4: resumen, altas por día o mes con total acumulado, y las tablas por estado civil y por rango de edad con su
porcentaje. `sin_vacios=1` omite los días (o meses) sin altas; los totales no cambian.

### Reporte de citas (RF23) — `GET /reports/appointments?period=month&year=2026&month=11` · `?period=year&year=2026`

Cualquier rol. No lista citas ni pacientes: solo conteos. A diferencia del de ingresos, llega hasta el **final del
período** (las citas se agendan por adelantado) y admite meses del año siguiente; un año posterior al próximo → 422.
```json
{ "data": {
  "periodo": "month", "anio": 2026, "mes": 11, "desde": "2026-11-01", "hasta": "2026-11-30", "agrupacion": "dia",
  "filas": [ { "periodo": "2026-11-02", "programadas": 0, "atendidas": 1, "no_asistio": 1, "canceladas": 1, "total": 3 }, ... ],
  "totales": { "programadas": 1, "atendidas": 1, "no_asistio": 1, "canceladas": 1, "total": 4, "tasa_inasistencia": 50 },
  "por_tipo": [ { "tipo_id": 3, "tipo": "Control prenatal", "programadas": 0, "atendidas": 1, "no_asistio": 1,
      "canceladas": 0, "total": 2, "tasa_inasistencia": 50 }, ... ]
} }
```
- `filas`: una por día (`month`) o por mes (`year`), con los cuatro estados y el total (todo en 0 si no hay citas).
- `tasa_inasistencia` (porcentaje con un decimal) = `no_asistio` / (`atendidas` + `no_asistio`). Solo cuenta las citas ya
  resueltas: las programadas siguen pendientes y las canceladas no llegaron a ocurrir. Es `null` si ninguna se resolvió.
- `por_tipo`: de mayor a menor total; las citas sin tipo de consulta van en `"Sin tipo de consulta"` con `tipo_id: null`.

### Reporte de citas en PDF — `GET /reports/appointments/pdf` (mismos parámetros)

PDF A4: resumen con la tasa de inasistencia, tabla por día o mes y tabla por tipo de consulta. `sin_vacios=1` omite los
días (o meses) sin citas; los totales no cambian.

### Disponibilidad de la agenda — `GET /reports/availability?period=month&year=2026&month=11` (admin y médico)

Horas de atención perdidas por ausencias del médico y cierres del consultorio. Mismos parámetros que el reporte de
ingresos, pero llega hasta el final del período (cuenta lo planificado) y admite meses futuros del año.
```json
{ "data": {
  "periodo": "month", "anio": 2026, "mes": 11, "desde": "2026-11-01", "hasta": "2026-11-30", "agrupacion": "dia",
  "resumen": { "horas_turno": 168, "horas_cierre": 8, "horas_ausencia": 1, "horas_disponibles": 159,
    "porcentaje_disponible": 94.6, "ausencias": 2, "cierres": 1, "citas_afectadas": 1 },
  "filas": [ { "periodo": "2026-11-12", "horas_turno": 8, "horas_cierre": 0, "horas_ausencia": 1, "citas_afectadas": 0 } ],
  "dias": [ { "periodo": "2026-11-01", "horas_turno": 0, "horas_cierre": 0, "horas_ausencia": 0 }, ... ],
  "bloqueos": [ { "id": 6, "tipo": "ausencia_medico", "fecha_inicio": "2026-11-12", "fecha_fin": "2026-11-12",
    "hora_inicio": "08:00", "hora_fin": "10:00", "motivo": "...", "horas_perdidas": 1, "citas_afectadas": 0,
    "registrado_por": "Dr. ..." } ],
  "proxima_ausencia": { "fecha_inicio", "fecha_fin", "hora_inicio", "hora_fin", "motivo" } | null
} }
```
- `filas`: una por día (`month`) o por mes (`year`). `dias`: siempre una por día del período (para el calendario).
- Las horas salen de `fn_disponibilidad_por_dia` (rangos de PostgreSQL): solo cuentan las horas dentro del horario de
  atención actual; si un cierre y una ausencia coinciden, cuenta como cierre; los solapes no se cuentan dos veces.
- `porcentaje_disponible` es `null` si el período no tiene horas de atención.
- `citas_afectadas`: citas programadas que cubría el bloqueo al registrarlo (o al cambiar sus fechas u horas), guardadas
  por el trigger `trg_bloqueo_citas_afectadas`; se cuentan en el período donde empieza el bloqueo.
- `bloqueos`: ausencias y cierres que tocan el período; `horas_perdidas` se limita al período.
- `proxima_ausencia`: la próxima ausencia del médico que aún no termina (no depende del período).

### Disponibilidad en PDF — `GET /reports/availability/pdf` (mismos parámetros)

PDF A4: resumen, días (o meses) con horas perdidas y la lista de ausencias y cierres con su motivo.

### Dashboard — `GET /dashboard`

```json
{ "data": {
  "fecha": "2026-11-10",
  "resumen": { "citas_hoy": 2, "citas_atendidas_hoy": 1, "citas_programadas_hoy": 1,
    "pacientes_activos": 30, "pacientes_nuevos_mes": 4, "ingresos_hoy": 40, "ingresos_mes": 940,
    "transferencias_pendientes": 2, "monto_pendiente": 75 },
  "citas_por_estado_mes": [ { "estado": "programada", "cantidad": 28 }, { "estado": "atendida", ... },
    { "estado": "no_asistio", ... }, { "estado": "cancelada", ... } ],
  "ingresos_ultimos_meses": [ { "periodo": "2026-06-01", "total_cobrado": 80 }, ... ]
} }
```
- `citas_hoy` no cuenta las canceladas. `citas_por_estado_mes`: siempre los cuatro estados, en ese orden.
- `transferencias_pendientes` y `monto_pendiente`: todas las pendientes, de cualquier día.
- `ingresos_ultimos_meses`: seis meses, el último es el actual (hasta hoy).

### Integridad de los pagos (trigger `trg_pagos_inmutables`)

La base de datos rechaza borrar un pago, cambiarle el número de recibo, el monto, el paciente, el servicio, la fecha,
quién lo registró, el método de pago, la referencia o el banco, y reactivar un pago anulado. La API nunca lo intenta;
es una segunda barrera.

### Otras barreras de la base de datos

- `trg_auditoria_inmutable`: `audit_logs` no admite `UPDATE`, `DELETE` ni `TRUNCATE`.
- `trg_clinico_sin_borrado`: historias, consultas, embarazos y controles no se borran físicamente (la API no tiene
  `DELETE` para ellos; los pacientes se eliminan con soft delete).
- `appointments_sin_solape`: dos citas `programada` o `atendida` del mismo día no se cruzan, ni parcialmente. Si dos
  usuarios reservan a la vez, `POST`/`PUT /appointments` responde el mismo 422 de siempre en `hora_inicio`
  («Ese horario acaba de ser ocupado por otra cita.»). El contrato no cambia.

---

## Pendientes (aún no existen en el backend)

Gestión del catálogo de servicios (admin) y auditoría.
Ver la lista de endpoints planificados en `TITULACION.md`. No implementar pantallas contra endpoints que no figuran aquí.
