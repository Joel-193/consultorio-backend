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
**Estado:** Aplicado (2026-11-06, commit frontend `68fa15f`)

- Qué cambió: atiende la recomendación del frontend "`citas_afectadas` envía al admin datos de pacientes y citas" (opción A).
  Cada cita de `citas_afectadas` llega al admin solo con `id`, `fecha` y `hora`. El médico la sigue recibiendo con `patient`, sin `registrado_por` ni `consultation_id`.
- Endpoints o datos afectados: `POST` y `PUT /schedule/blocks` (y `PUT`/`DELETE /schedule/hours/{id}`, ver la entrada de turnos).
- Qué debe hacer el frontend: nada obligatorio, porque `toAffected` solo usa `patient` para el médico. Puede tipar la cita
  del admin sin `patient` en lugar de `Appointment`.
- Commit relacionado: backend `be5154a` (merge `c48138d`). La recomendación atendida sigue `Pendiente` en `recomendaciones-para-backend.md`: la marca la sesión del frontend.

## 2026-11-06 - ⚠ Cambio incompatible: `DELETE /schedule/hours/{id}` responde 200 con `citas_afectadas`
**Estado:** Aplicado (2026-11-06, commit frontend `71fb159`)

- Qué cambió: atiende la recomendación "Editar o eliminar un turno no informa qué citas quedan fuera del horario" (opción A).
  **`DELETE /schedule/hours/{id}` pasa de 204 sin cuerpo a 200 con cuerpo** (rompe el contrato anterior), y `PUT` agrega un campo.
- Endpoints o datos afectados:
  - `DELETE /schedule/hours/{id}` → 200 `{ "citas_afectadas": [ ... ] }`. `DELETE /schedule/blocks/{id}` sigue en 204.
  - `PUT /schedule/hours/{id}` → 200 `{ "data": { ...BusinessHour }, "citas_afectadas": [ ... ] }`.
  - Filtro por rol igual que en los bloqueos: médico → `Appointment` con `patient`, sin `registrado_por` ni `consultation_id`; admin → solo `id`, `fecha` y `hora`.
  - Incluye las citas programadas y aún no terminadas que cabían en el turno y quedan fuera del horario resultante.
    Si `PUT` cambia `dia_semana`, se revisa el día anterior. No repite las que ya estaban fuera de horario.
- Qué debe hacer el frontend:
  - Leer `citas_afectadas` en `useDeleteBusinessHour` y en el guardado de turnos, y mostrar el aviso que ya existe para los bloqueos
    (reutilizar `toAffected`), en lugar de pedir que se revise la Agenda.
  - Si algo espera exactamente un 204 en este `DELETE`, cambiarlo. `api.delete` ya acepta el 200, pero hoy ignoraría el aviso.
- Commit relacionado: backend `7eaf70f` (merge `c48138d`). La recomendación atendida sigue `Pendiente` en `recomendaciones-para-backend.md`: la marca la sesión del frontend.

## 2026-11-06 - Citas afectadas de un bloqueo guardado (`GET /schedule/blocks/{id}/affected-appointments`)
**Estado:** Aplicado (2026-11-06, commit frontend `c548223`)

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
- Commit relacionado: backend `0ee5dc0` (merge `c48138d`). La recomendación atendida sigue `Pendiente` en `recomendaciones-para-backend.md`: la marca la sesión del frontend.

## 2026-11-07 - Notificaciones de cambios de horario y citas por reprogramar
**Estado:** Aplicado (2026-11-07, commit frontend `6e23621`)

- Qué cambió: editar o eliminar un turno, o crear o editar un bloqueo, con citas afectadas crea una notificación para los
  usuarios activos de los otros roles (nunca para el autor). Nueva lista calculada de citas por reprogramar.
- Endpoints o datos afectados: `GET /notifications`, `GET /notifications/unread-count`, `PATCH /notifications/{id}/read`,
  `POST /notifications/read-all`, `GET /appointments/to-reschedule`. Migración `2026_11_07_000001_create_notifications_tables`.
  Las respuestas de `schedule/hours` y `schedule/blocks` no cambian.
- Qué debe hacer el frontend: campana con insignia y panel, pestaña «Por reprogramar» y distintivo en la agenda. Hecho en esta sesión.
- Commit relacionado: backend `602bb07`, frontend `6e23621`.

## 2026-11-08 - Turnos, tipos de consulta, citas con inicio y fin, y bloqueos por tipo
**Estado:** Aplicado (frontend `26ac8ec`, `ffd7661`, `170fa5f`, `605c1d7`, `3f9b3a1`; rama `feature/turnos-tipos-bloqueos`)

- Qué cambió:
  - Hasta 8 turnos por día (`BusinessHour::MAX_TURNOS_POR_DIA`).
  - `AgendaService` decide si un rango está libre (turnos, bloqueos, citas activas) para los selectores, las citas y los bloqueos.
  - Catálogo `consultation_types` (solo el admin lo gestiona; no se borra, se desactiva).
  - Citas: `hora` → `hora_inicio` + `hora_fin` (pasos de 15 min, mínimo 15), `duracion_minutos` y `consultation_type`.
    Las citas existentes quedaron de 30 min y sin tipo.
  - Bloqueos: `tipo` (`cierre_consultorio` del admin, siempre días completos; `ausencia_medico` del médico), `estado`,
    reglas de editar/eliminar según el estado, `POST /schedule/blocks/{id}/end-now`, filtros `tipo`, `estado`, `search`,
    `citas_por_reprogramar` y `GET /schedule/blocks/preview`. Los bloqueos existentes quedaron como cierres.
  - Notificaciones `ausencia_creada` y `ausencia_terminada`, solo a la secretaria.
- Endpoints o datos afectados: `/schedule/hours`, `/schedule/available-slots` (`intervalos`, `ignore_appointment_id`),
  `/appointments*`, `/consultation-types`, `/schedule/blocks*`, `/notifications`.
- Qué debe hacer el frontend: nada pendiente; ya integrado en la misma rama.
- Commit relacionado: backend `e0ba491`, `a235263`, `eb32794`, `3ce92d1`, `d95f306`, `cecf3b6`.

## 2026-11-08 - Bloqueos paginados, períodos y tope de duración del médico
**Estado:** Aplicado (frontend `a1937d9`)

- Qué cambió: `GET /schedule/blocks` ahora es **paginado** (`data`, `meta`, `links`; `per_page` 1–100, 20 por defecto) y
  acepta `periodo` (`hoy`, `semana` = hoy + 6 días, `mes`, `1m`/`3m`/`6m`/`1a`) con `hacia` (`adelante`/`atras`), `mias=1` y
  `estado=vigente`. Sin fechas, los cierres devuelven el mes actual. Ausencias del médico: máximo
  `ScheduleBlock::MAX_DURACION_BLOQUEO_MEDICO_MESES` (1). Nuevo `GET /schedule/settings` con los límites.
- Endpoints o datos afectados: `GET /schedule/blocks`, `POST`/`PUT /schedule/blocks`, `GET /schedule/settings`.
- Qué debe hacer el frontend: nada pendiente; ya integrado.
- Commit relacionado: backend `8f71a58`.

## 2026-11-08 - Período automático en la lista de bloqueos
**Estado:** Aplicado (frontend, mismo día)

- Qué cambió: `GET /schedule/blocks?periodo=auto&periodos=1m,3m,6m,1a` usa el primer período con bloqueos (o el primero)
  y lo devuelve en `periodo` junto a `data` y `meta`.
- Endpoints o datos afectados: `GET /schedule/blocks`.
- Qué debe hacer el frontend: nada pendiente; ya integrado.
- Commit relacionado: backend `82a1620`.

## 2026-11-08 - 404 en español y purga de notificaciones
**Estado:** Aplicado (2026-11-08, commit frontend `5ec9816`: solo comentarios; el toast global ya muestra el `message`)

- Qué cambió: todo 404 de la API (modelo o ruta inexistente) responde `{ "message": "El recurso solicitado no existe." }`;
  los 404 con mensaje propio (p. ej. «La notificación no existe.») se mantienen. Las notificaciones con más de 90 días se
  borran cada noche.
- Endpoints o datos afectados: cualquier 404; `GET /notifications` deja de mostrar las de más de 90 días.
- Qué debe hacer el frontend: puede mostrar el `message` del 404 directamente en el toast global; el reemplazo propio de
  los paneles de turnos, bloqueos y citas puede quedarse. Nada obligatorio.
- Commit relacionado: backend `0305523`, `192f1ec`

## 2026-11-08 - Embarazos y controles prenatales
**Estado:** Aplicado (2026-11-08, commits frontend `5ec9816`, `ae491ae`, `f9b73bb`, `31ea91d`, `4c502a5`; rama `feature/embarazos`)

- Qué cambió: nuevo módulo, solo para el médico (secretaria y admin → 403).
- Endpoints o datos afectados: `GET|POST /pregnancies`, `GET|PUT /pregnancies/{id}`, `GET|POST /pregnancies/{id}/controls`,
  `GET|PUT /pregnancies/{id}/controls/{controlId}`. Recursos `Pregnancy` y `PrenatalControl` en `API.md`. Sin DELETE.
- Qué debe hacer el frontend: pantalla de embarazos en la ficha clínica de la paciente (lista con `?patient_id=`, alta,
  corrección, finalizar) y controles prenatales (tabla cronológica con semanas, peso, PA, AU, FCF). `fpp`,
  `semanas_actuales` y `semanas_gestacion` vienen calculadas. Mostrar los 422: un solo embarazo en curso por paciente,
  FUM de más de 45 semanas, fecha del control fuera del embarazo, diastólica ≥ sistólica. Opcional: al registrar una
  consulta de una embarazada, ofrecer crear el control con `consultation_id`.
- Commit relacionado: backend `d9963ca`

## 2026-11-09 - Controles vacíos, límite de contraseña y alturas uterinas del seeder
**Estado:** Aplicado (2026-11-09, commit frontend `45a5ffd`)

- Qué cambió:
  - `POST /pregnancies/{id}/controls` sin ninguna medición ni observación → 422 en `errors.control`: «Ingrese al menos un
    dato del control prenatal.» (misma regla que `control_prenatal` en `POST /consultations`).
  - `PUT /me/password`: 6 solicitudes por minuto por usuario → 429.
  - Con un token no personal, `PUT /me/password` revoca todos los tokens (antes daba 500). Con Bearer, sin cambios.
  - Seeder: sin altura uterina antes de la semana 12; después, semanas ± 2 cm.
- Endpoints o datos afectados: `POST /pregnancies/{id}/controls`, `PUT /me/password`.
- Qué debe hacer el frontend: mostrar `errors.control` como error general del formulario (el SPA ya lo bloquea antes) y
  el 429 de «Cambiar contraseña» como toast. Nada más.
- Commit relacionado: backend `b09b00b`.

## 2026-11-09 - Búsqueda sin distinguir tildes
**Estado:** Aplicado (2026-11-09, commit frontend `45a5ffd`)

- Qué cambió: `search` de `GET /patients` y `GET /users` ignora mayúsculas **y tildes** («perez» encuentra «Pérez» y
  viceversa). Extensión `unaccent` de PostgreSQL (migración nueva).
- Endpoints o datos afectados: `GET /patients?search=`, `GET /users?search=`.
- Qué debe hacer el frontend: quitar del estado vacío de Pacientes el consejo «Revise la ortografía, incluidas las tildes».
- Commit relacionado: backend `2122dff`.

## 2026-11-09 - ⚠ Cierre de embarazos con motivo y fecha, y embarazos sin cruces
**Estado:** Aplicado (2026-11-09, commit frontend `dc9d149`)

- Qué cambió:
  - `Pregnancy` agrega `motivo_cierre` (`parto`, `cesarea`, `aborto_espontaneo`, `aborto_inducido`, `ectopico`, `mola`,
    `abandono`, `traslado`, `otro`), `fecha_cierre`, `observaciones_cierre`, `semanas_al_cierre` y
    `sin_cierre_hace_mucho` (en curso con más de 44 semanas desde la FUM).
  - Nuevo `POST /pregnancies/{id}/close` (`motivo_cierre*`, `fecha_cierre*`, `observaciones_cierre`, obligatoria con `otro`).
  - **Incompatible:** `PUT /pregnancies/{id}` con `estado: finalizado` sobre un embarazo en curso ahora exige
    `motivo_cierre` y `fecha_cierre` (422 si faltan). El botón «Finalizar» de `PregnanciesTab` (envía solo `estado`) deja
    de funcionar. `PUT estado=en_curso` reabre y borra el cierre.
  - Un embarazo nuevo (o corregido) no puede cruzarse con otro de la paciente → 422 en `errors.fum` o `errors.fecha_cierre`.
  - El 422 «La paciente ya tiene un embarazo en curso» ahora explica cómo cerrarlo (motivos) y da FUM y semanas del
    embarazo en curso; si pasó de 44 semanas, avisa que probablemente se abandonó.
  - Un embarazo cerrado no admite controles nuevos → 422 en `errors.control`.
- Endpoints o datos afectados: `POST /pregnancies/{id}/close` (nuevo), `POST|PUT /pregnancies`, `POST /pregnancies/{id}/controls`,
  recurso `Pregnancy`. Detalle en `API.md` (Embarazos y controles prenatales).
- Qué debe hacer el frontend:
  - Reemplazar «Finalizar» por un diálogo «Cerrar embarazo» (motivo agrupado: aborto o pérdida, parto o cesárea, abandono,
    traslado, otro; fecha, por defecto el último control para abandono o traslado; observaciones) que llame a `/close`.
  - Mostrar el motivo, la fecha y las semanas al cierre en la lista y el detalle; opción «Reabrir» (PUT `en_curso`).
  - Marcar los embarazos con `sin_cierre_hace_mucho` (p. ej. un aviso con el botón «Cerrar»).
  - En el formulario de embarazo anterior (`finalizado`), ofrecer `motivo_cierre` y `fecha_cierre` opcionales.
  - Ocultar «Registrar control» en embarazos cerrados.
- Commit relacionado: backend `2b3b483`.

## 2026-11-09 - Notificación `embarazo_sin_cierre` (aviso del sistema al médico)
**Estado:** Aplicado (2026-11-09, commit frontend `dfa1c31`)

- Qué cambió: cada día a las 07:00 el comando `pregnancies:notify-without-closure` avisa a los médicos activos de cada
  embarazo en curso con más de 44 semanas desde la FUM, una sola vez por embarazo. Es la primera notificación sin autor.
- Endpoints o datos afectados: `GET /notifications`: `tipo` `embarazo_sin_cierre`, título «Embarazo sin cierre»,
  **`creado_por: null`**, `citas: []`, y campos nuevos `embarazo_id` y `patient_id` (solo en este tipo).
- Qué debe hacer el frontend: aceptar `creado_por` nulo (mostrar «Sistema»), un icono para el tipo nuevo y, al hacer clic,
  abrir la ficha de `patient_id` en la pestaña de embarazos (con la acción «Cerrar embarazo»). Para verlo en desarrollo:
  `php artisan migrate:fresh --seed` y entrar como `medico@consultorio.test` (una leída y una sin leer).
- Commit relacionado: backend `dc3800f` (escenarios de prueba en `a987c83`).

## 2026-11-10 - Módulo de pagos: efectivo y transferencia, recibo PDF y cierre de caja
**Estado:** Aplicado (2026-11-10, commit frontend `8377e62`)

- Qué cambió: endpoints nuevos de pagos (RF19–RF21). Efectivo nace `pagado`; transferencia nace `pendiente` (con
  `referencia` obligatoria y `banco` opcional) hasta que la secretaria la confirma. Los pagos no se editan ni se borran:
  se anulan con motivo. N.º de recibo correlativo (`"000123"`) que no se reutiliza. Recibo PDF A5 («no constituye
  factura», sello «ANULADO»). Cierre de caja diario con totales por método. `estado_pago` en cada consulta.
- Endpoints o datos afectados: `GET|POST /payments`, `GET /payments/{id}`, `POST /payments/{id}/confirm`,
  `POST /payments/{id}/void`, `GET /payments/{id}/receipt` (PDF), `GET /cash-closing?date=`, `GET /services`;
  campo nuevo `estado_pago` (`pagado` | `pendiente` | `sin_pago`) en `Consultation`. Ver «Pagos» en `API.md`.
  `POST /payments` acepta `appointment_id` (cita atendida) para vincular el pago a su consulta sin exponerla.
- Qué debe hacer el frontend: módulo Pagos para la secretaria (registrar, listar con confirmar/anular, cierre de caja,
  recibo con token en pestaña nueva); admin solo lectura; mostrar `estado_pago` al médico en sus consultas.
- Commit relacionado: backend `2c42599` y `180083c` (`appointment_id`).

## 2026-11-11 - Reportes de ingresos, dashboard y cierre de caja con foto y PDF
**Estado:** Aplicado (2026-11-11, commits frontend `01baae7` y `8b93305`)

- Qué cambió: reporte de ingresos del mes (por día) o del año (por mes) con totales por forma de pago y por servicio,
  dashboard con contadores de hoy y del mes, cierre de caja con foto (`sp_cerrar_caja`) y PDF con firmas. Usan las
  funciones de PostgreSQL `fn_ingresos_por_periodo`, `fn_citas_por_estado` y `fn_resumen_dashboard`; el trigger
  `trg_pagos_inmutables` protege los pagos.
- Endpoints o datos afectados: `GET /cash-closing` agrega `cierre` (o `null`); nuevos `POST /cash-closing` (solo
  secretaria), `GET /cash-closing/pdf`, `GET /reports/payments?period=month|year&year=&month=`,
  `GET /reports/payments/pdf` (con `sin_vacios=1` omite los días o meses sin movimientos) y `GET /dashboard` (los tres
  roles). Ver «Reportes y dashboard» en `API.md`.
- Qué debe hacer el frontend: ya hecho (menú Reportes con Resumen e Ingresos; botones «Imprimir cierre» y «Cerrar caja»;
  interruptor «Ocultar días sin movimientos», que también se envía al PDF).
- Commit relacionado: backend «Agrega reportes de ingresos, dashboard y objetos de PostgreSQL» (sigue a `bb918cc`).

## 2026-11-12 - Disponibilidad de la agenda: horas perdidas por ausencias y cierres
**Estado:** Aplicado (2026-11-12, commit frontend «Agrega la disponibilidad de la agenda y el resumen del admin»)

- Qué cambió: `GET /reports/availability?period=month|year&year=&month=` y su `/pdf` (admin y médico; secretaria 403).
  Horas del horario de atención y horas perdidas por ausencias del médico y cierres del consultorio, por día o mes,
  un elemento por día en `dias` (calendario), lista de bloqueos con `horas_perdidas` y `citas_afectadas`, y la próxima
  ausencia. Columna nueva `schedule_blocks.citas_afectadas`, que llena el trigger `trg_bloqueo_citas_afectadas`.
- Endpoints o datos afectados: ver «Disponibilidad de la agenda» en `API.md`. No cambia ningún endpoint existente.
- Qué debe hacer el frontend: ya hecho (pestaña Disponibilidad en Reportes e Inicio del admin con la disponibilidad del mes).
- Commit relacionado: backend «Agrega la disponibilidad de la agenda con rangos de PostgreSQL».

## 2026-11-23 - Reportes de pacientes (RF22) y de citas (RF23)
**Estado:** Aplicado (2026-11-23, frontend sin commit: quedó modificado en `../frontend`)

- Qué cambió: dos reportes nuevos por período, para los tres roles y solo con totales (sin datos de pacientes ni clínicos).
  Pacientes: altas por día o mes con total acumulado y la distribución de los pacientes activos por estado civil y por
  rango de edad. Citas: por día o mes y por estado, desglose por tipo de consulta y tasa de inasistencia
  (no asistió / (atendidas + no asistió); `null` si nada se resolvió). El de citas llega al final del período (lo agendado).
- Endpoints o datos afectados: `GET /reports/patients`, `GET /reports/patients/pdf`, `GET /reports/appointments`,
  `GET /reports/appointments/pdf` (parámetros `period`, `year`, `month`, `sin_vacios` en el PDF). Ver `API.md` › Reportes.
- Qué debe hacer el frontend: pestañas «Pacientes» y «Citas» en Reportes, con tarjetas, gráfico, tabla, distribuciones,
  botón de PDF y los tipos de `types/report.ts`. Hecho en `features/reports/` (`PatientsReportPage`, `AppointmentsReportPage`).
- Commit relacionado: backend `669c7c0`.

## 2026-11-27 - Fondo de las tablas de reportes
**Estado:** Aplicado

- Qué cambió: editado directamente en `../frontend` desde la sesión del backend: las tablas de Ingresos, Pacientes, Citas y Disponibilidad y el aviso «Próxima ausencia» usan `bg-card`.
- Endpoints o datos afectados: ninguno.
- Qué debe hacer el frontend: revisar y hacer commit (junto con las pantallas de reportes del 23/11, aún sin commit). Lint, build y 30 tests en verde (el aviso se verificó con lint y build).
- Commit relacionado: sin commit.

## 2026-12-09 - Monto de pago no mayor al precio del servicio (B-21)
**Estado:** Aplicado (2026-12-09, frontend: `applyApiErrors` pasa el 422 de `monto` al campo; comprobado leyendo `PaymentSheet.tsx`). Backend `a474e66`.

- Qué cambió: `POST /payments` rechaza con 422 en `errors.monto` un monto mayor al precio del servicio elegido
  (mensaje: «El monto no puede superar el precio del servicio (40,00).»). Un monto igual o menor (descuento) sigue aceptado.
- Endpoints o datos afectados: `POST /payments`.
- Qué debe hacer el frontend: nada obligatorio. La interfaz ya lo valida al guardar (frontend `38923cd`); el 422 del servidor
  debe mostrarse en el campo Monto con `applyApiErrors`. Confirmar que lo hace y marcar la entrada como Aplicado.
- Commit relacionado: backend `a474e66`.

## 2026-12-09 - Bitácora de auditoría para el admin (B-06)
**Estado:** Aplicado (2026-12-09, frontend `f560582`: página `/audit` solo admin)

- Qué cambió: `GET /audit-logs` nuevo, solo admin (médico y secretaria → 403). Lista paginada, más reciente primero,
  con filtros `user_id`, `accion`, `auditable_type`, `from`, `to` y `per_page`. Muestra qué campos cambiaron, nunca sus valores.
- Endpoints o datos afectados: `GET /audit-logs`. Ver «Bitácora» en `API.md`.
- Qué debe hacer el frontend: página `/audit` solo en el menú del admin (F-03): tabla con filtros y paginación; sin
  mostrar valores clínicos (no existen en la respuesta).
- Commit relacionado: backend (pendiente de commit en esta sesión).

## 2026-12-09 - Acciones nuevas en la bitácora: eliminar y restaurar pacientes (B-17)
**Estado:** Pendiente

- Qué cambió: `GET /audit-logs` acepta `accion=eliminar` y `accion=restaurar` (pacientes). Los cambios de pacientes
  y usuarios (incluida la desactivación) se registran como `actualizar`.
- Endpoints o datos afectados: `GET /audit-logs` (filtro `accion`).
- Qué debe hacer el frontend: añadir `eliminar` y `restaurar` a `AUDIT_ACCIONES` (`src/types/audit.ts`) con su etiqueta en español.
- Commit relacionado: backend (pendiente de commit en esta sesión).

## 2026-12-09 - Reglas de fecha y de estado de cita más estrictas (B-16)
**Estado:** Pendiente

- Qué cambió: (1) `PATCH /appointments/{id}/status` rechaza `atendida` o `no_asistio` antes de la hora de inicio de una cita
  de hoy (422 en `errors.estado`). (2) Las fechas de FUM, consultas y controles deben ser desde 1900-01-01 (422 en `errors.fum` o `errors.fecha`).
  (3) Un control prenatal para una paciente eliminada se rechaza (422 en `errors.control`). (4) Los nombres de campo en los mensajes de error son legibles (`paciente`, `consulta`, `cita`, `embarazo`).
- Endpoints o datos afectados: `PATCH /appointments/{id}/status`, `POST /consultations`, `POST /pregnancies`, `PUT /pregnancies/{id}`, `POST|PUT /pregnancies/{id}/controls`.
- Qué debe hacer el frontend: mostrar el mensaje 422 en el lugar del campo (F-09 si aplica) y no permitir marcar asistencia antes de la hora.
- Commit relacionado: backend (pendiente de commit en esta sesión).

## 2026-12-09 - Quién ve pagos, cierre de caja e ingresos (B-15 y B-08, provisional: confirmar con el doctor)
**Estado:** Pendiente

- Qué cambió: (1) Administrador: `GET /payments` y `GET /payments/{id}` y el recibo PDF responden 403; `GET /cash-closing` y su PDF
  dan totales sin detalle (`data.pagos` es `[]` en JSON; en el PDF no aparece la lista). (2) Médico y administrador ven
  `GET /reports/payments` (+ PDF) y `GET /dashboard`; la secretaria recibe 403 en ambos. (3) Los reportes de pacientes y citas
  siguen para los tres roles.
- Endpoints o datos afectados: `GET /payments`, `GET /payments/{id}/receipt`, `GET /cash-closing`, `GET /cash-closing/pdf`,
  `GET /reports/payments`, `GET /reports/payments/pdf`, `GET /dashboard`.
- Qué debe hacer el frontend (F-09): ocultar la lista de pagos y los recibos al administrador; ocultar el reporte de ingresos y el
  resumen de montos del Inicio a la secretaria (el Inicio de la secretaria no debe llamar a `/dashboard`); tratar `pagos: []`
  como «sin detalle» en el cierre de caja del administrador.
- Commit relacionado: `4a02c1d` (backend).

## 2026-12-09 - Aviso al médico de citas nuevas y reprogramadas (B-20)
**Estado:** Pendiente

- Qué cambió: al agendar (`POST /appointments`) o reprogramar (`PUT /appointments/{id}` con fecha u hora) una cita, se crea una notificación
  de tipo `cita_creada` para los médicos activos (nunca para la secretaria que la registra). Título «Cita nueva» y mensaje
  «Cita nueva: {paciente} el dd/mm/aaaa a las hh:mm.» (o «Cita reprogramada: …»). Editar solo las notas no avisa.
- Endpoints o datos afectados: `GET /notifications` (nuevo valor de `tipo`), `GET /notifications/unread-count`.
- Qué debe hacer el frontend: añadir `cita_creada` al tipo de `src/types/notification.ts` (hoy no lo incluye) y mostrarlo en la campana.
  El enlace puede llevar a la agenda del día de `datos.fecha`. No requiere acción del usuario.
- Commit relacionado: `8665136` (backend).
