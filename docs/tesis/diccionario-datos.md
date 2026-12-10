# Diccionario de datos

> Base: PostgreSQL del entorno de desarrollo, esquema `public`. Generado el 2026-12-09 con consultas de solo lectura a `information_schema`, `pg_constraint` y `pg_indexes`. Se omiten las tablas técnicas de Laravel (`cache`, `cache_locks`, `failed_jobs`, `job_batches`, `jobs`, `migrations`, `password_reset_tokens`, `sessions`). Los datos de ejemplo son ficticios (seeder).

**Pendiente:** la columna «Descripción» de cada campo la completa el autor; aquí figura la descripción de cada tabla.

## Tablas

| Tabla | Descripción | Columnas |
|---|---|---|
| `users` | Usuarios del sistema. Un rol por usuario (admin, médico, secretaria). | 11 |
| `patients` | Pacientes: datos básicos e identificación (cédula, n.º de historia). Borrado lógico. | 14 |
| `medical_histories` | Antecedentes personales, familiares y gineco-obstétricos. Relación 1 a 1 con el paciente. | 17 |
| `appointments` | Citas agendadas. Se cancelan, no se borran. | 12 |
| `consultations` | Consultas (atenciones) registradas por el médico. Sin borrado. | 14 |
| `pregnancies` | Embarazos del paciente. Un solo embarazo en curso por paciente. | 13 |
| `prenatal_controls` | Controles prenatales de un embarazo, opcionalmente vinculados a una consulta. | 16 |
| `payments` | Pagos y recibos. Inmutables salvo confirmación de transferencia y anulación. | 20 |
| `services` | Catálogo de servicios y precios. | 7 |
| `consultation_types` | Tipos de consulta con duración sugerida. Se desactivan, no se borran. | 6 |
| `business_hours` | Turnos del horario de atención por día de la semana. | 6 |
| `schedule_blocks` | Días no laborables y ausencias del médico (de día completo o por horas). | 11 |
| `notifications` | Avisos de cambios de horario, ausencias, embarazos sin cierre y citas nuevas. | 8 |
| `notification_recipients` | Destinatarios de cada aviso y su estado de lectura. | 4 |
| `audit_logs` | Bitácora de accesos y cambios. Inmutable (no admite UPDATE ni DELETE). | 10 |
| `cash_closings` | Cierre de caja diario (foto de los totales). | 14 |
| `personal_access_tokens` | Tokens de acceso de Sanctum (vencen a las 8 horas). | 10 |

## `users`

Usuarios del sistema. Un rol por usuario (admin, médico, secretaria).

| Columna | Tipo | Nulo | Por defecto | Restricciones |
|---|---|---|---|---|
| `id` | bigint | no | nextval('users_id_seq') | PK |
| `nombre` | character varying(255) | no |  |  |
| `email` | character varying(255) | no |  | UNIQUE |
| `password` | character varying(255) | no |  |  |
| `rol` | character varying(255) | no |  | CHECK |
| `activo` | boolean | no | true |  |
| `remember_token` | character varying(100) | sí |  |  |
| `created_at` | timestamp | sí |  |  |
| `updated_at` | timestamp | sí |  |  |
| `foto` | text | sí |  |  |
| `telefono` | character varying(10) | sí |  |  |

## `patients`

Pacientes: datos básicos e identificación (cédula, n.º de historia). Borrado lógico.

| Columna | Tipo | Nulo | Por defecto | Restricciones |
|---|---|---|---|---|
| `id` | bigint | no | nextval('patients_id_seq') | PK |
| `numero_historia` | character varying(20) | no |  | UNIQUE |
| `cedula` | character varying(10) | no |  | UNIQUE |
| `nombres` | character varying(255) | no |  |  |
| `apellidos` | character varying(255) | no |  |  |
| `fecha_nacimiento` | date | no |  |  |
| `telefono` | character varying(20) | sí |  |  |
| `email` | character varying(255) | sí |  |  |
| `direccion` | character varying(255) | sí |  |  |
| `ocupacion` | character varying(255) | sí |  |  |
| `estado_civil` | character varying(20) | sí |  | CHECK |
| `created_at` | timestamp | sí |  |  |
| `updated_at` | timestamp | sí |  |  |
| `deleted_at` | timestamp | sí |  |  |

## `medical_histories`

Antecedentes personales, familiares y gineco-obstétricos. Relación 1 a 1 con el paciente.

| Columna | Tipo | Nulo | Por defecto | Restricciones |
|---|---|---|---|---|
| `id` | bigint | no | nextval('medical_histories_id_ | PK |
| `patient_id` | bigint | no |  | FK → patients, UNIQUE |
| `menarquia` | smallint | sí |  |  |
| `ciclos` | character varying(255) | sí |  |  |
| `gestas` | smallint | no | 0 |  |
| `partos` | smallint | no | 0 |  |
| `abortos` | smallint | no | 0 |  |
| `cesareas` | smallint | no | 0 |  |
| `fum` | date | sí |  |  |
| `metodo_anticonceptivo` | character varying(255) | sí |  |  |
| `ultimo_pap` | date | sí |  |  |
| `alergias` | text | sí |  |  |
| `antecedentes_patologicos` | text | sí |  |  |
| `antecedentes_familiares` | text | sí |  |  |
| `created_at` | timestamp | sí |  |  |
| `updated_at` | timestamp | sí |  |  |
| `deleted_at` | timestamp | sí |  |  |

## `appointments`

Citas agendadas. Se cancelan, no se borran.

| Columna | Tipo | Nulo | Por defecto | Restricciones |
|---|---|---|---|---|
| `id` | bigint | no | nextval('appointments_id_seq') | PK |
| `patient_id` | bigint | no |  | FK → patients |
| `registrado_por` | bigint | no |  | FK → users |
| `fecha` | date | no |  |  |
| `hora_inicio` | time | no |  | CHECK |
| `motivo` | text | sí |  |  |
| `estado` | character varying(255) | no | programada | CHECK |
| `observaciones` | text | sí |  |  |
| `created_at` | timestamp | sí |  |  |
| `updated_at` | timestamp | sí |  |  |
| `hora_fin` | time | no |  | CHECK |
| `consultation_type_id` | bigint | sí |  | FK → consultation_types |

Restricción de tabla `appointments_sin_solape`: `EXCLUDE USING gist (fecha WITH =, tsrange((fecha + hora_inicio), (fecha + hora_fin), '[)'::text) WITH &&) WHERE (((estado)::text = ANY ((ARRAY['programada'::character varying, 'atendida'::character varying])::text[])))`.

Índice único parcial `appointments_programada_slot_unique` (WHERE ((estado)::text = 'programada'::text)).

## `consultations`

Consultas (atenciones) registradas por el médico. Sin borrado.

| Columna | Tipo | Nulo | Por defecto | Restricciones |
|---|---|---|---|---|
| `id` | bigint | no | nextval('consultations_id_seq' | PK |
| `patient_id` | bigint | no |  | FK → patients |
| `appointment_id` | bigint | sí |  | FK → appointments, UNIQUE |
| `medico_id` | bigint | no |  | FK → users |
| `fecha` | date | no |  |  |
| `motivo` | text | no |  |  |
| `examen_fisico` | text | sí |  |  |
| `diagnostico` | text | no |  |  |
| `cie10` | character varying(10) | sí |  |  |
| `tratamiento` | text | sí |  |  |
| `indicaciones` | text | sí |  |  |
| `created_at` | timestamp | sí |  |  |
| `updated_at` | timestamp | sí |  |  |
| `deleted_at` | timestamp | sí |  |  |

## `pregnancies`

Embarazos del paciente. Un solo embarazo en curso por paciente.

| Columna | Tipo | Nulo | Por defecto | Restricciones |
|---|---|---|---|---|
| `id` | bigint | no | nextval('pregnancies_id_seq') | PK |
| `patient_id` | bigint | no |  | FK → patients |
| `fum` | date | no |  | CHECK |
| `fpp` | date | no |  |  |
| `estado` | character varying(255) | no | en_curso | CHECK |
| `riesgo` | character varying(255) | no | bajo | CHECK |
| `observaciones` | text | sí |  |  |
| `created_at` | timestamp | sí |  |  |
| `updated_at` | timestamp | sí |  |  |
| `deleted_at` | timestamp | sí |  |  |
| `motivo_cierre` | character varying(30) | sí |  | CHECK |
| `fecha_cierre` | date | sí |  | CHECK |
| `observaciones_cierre` | text | sí |  | CHECK |

Índice único parcial `pregnancies_patient_en_curso_unique` (WHERE (((estado)::text = 'en_curso'::text) AND (deleted_at IS NULL))).

## `prenatal_controls`

Controles prenatales de un embarazo, opcionalmente vinculados a una consulta.

| Columna | Tipo | Nulo | Por defecto | Restricciones |
|---|---|---|---|---|
| `id` | bigint | no | nextval('prenatal_controls_id_ | PK |
| `pregnancy_id` | bigint | no |  | FK → pregnancies |
| `consultation_id` | bigint | sí |  | FK → consultations, UNIQUE |
| `fecha` | date | no |  |  |
| `semanas_gestacion` | smallint | no |  |  |
| `peso` | numeric(5,2) | sí |  |  |
| `presion_sistolica` | smallint | sí |  |  |
| `presion_diastolica` | smallint | sí |  |  |
| `altura_uterina` | numeric(4,1) | sí |  |  |
| `fcf` | smallint | sí |  |  |
| `movimientos_fetales` | boolean | sí |  |  |
| `edema` | boolean | sí |  |  |
| `observaciones` | text | sí |  |  |
| `created_at` | timestamp | sí |  |  |
| `updated_at` | timestamp | sí |  |  |
| `deleted_at` | timestamp | sí |  |  |

## `payments`

Pagos y recibos. Inmutables salvo confirmación de transferencia y anulación.

| Columna | Tipo | Nulo | Por defecto | Restricciones |
|---|---|---|---|---|
| `id` | bigint | no | nextval('payments_id_seq') | PK |
| `patient_id` | bigint | no |  | FK → patients |
| `service_id` | bigint | no |  | FK → services |
| `consultation_id` | bigint | sí |  | FK → consultations |
| `registrado_por` | bigint | no |  | FK → users |
| `monto` | numeric(10,2) | no |  | CHECK |
| `estado` | character varying(255) | no | pagado | CHECK |
| `fecha_pago` | timestamp | no |  |  |
| `observaciones` | text | sí |  |  |
| `created_at` | timestamp | sí |  |  |
| `updated_at` | timestamp | sí |  |  |
| `numero_recibo` | integer | no |  | UNIQUE |
| `metodo_pago` | character varying(15) | no | efectivo | CHECK |
| `referencia` | character varying(50) | sí |  | CHECK |
| `banco` | character varying(60) | sí |  |  |
| `confirmado_por` | bigint | sí |  | FK → users |
| `confirmado_en` | timestamp | sí |  |  |
| `anulado_por` | bigint | sí |  | CHECK, FK → users |
| `anulado_en` | timestamp | sí |  | CHECK |
| `motivo_anulacion` | text | sí |  | CHECK |

## `services`

Catálogo de servicios y precios.

| Columna | Tipo | Nulo | Por defecto | Restricciones |
|---|---|---|---|---|
| `id` | bigint | no | nextval('services_id_seq') | PK |
| `nombre` | character varying(255) | no |  | UNIQUE |
| `descripcion` | text | sí |  |  |
| `precio` | numeric(10,2) | no |  | CHECK |
| `activo` | boolean | no | true |  |
| `created_at` | timestamp | sí |  |  |
| `updated_at` | timestamp | sí |  |  |

## `consultation_types`

Tipos de consulta con duración sugerida. Se desactivan, no se borran.

| Columna | Tipo | Nulo | Por defecto | Restricciones |
|---|---|---|---|---|
| `id` | bigint | no | nextval('consultation_types_id | PK |
| `nombre` | character varying(100) | no |  | UNIQUE |
| `duracion_minutos` | smallint | sí |  | CHECK |
| `activo` | boolean | no | true |  |
| `created_at` | timestamp | sí |  |  |
| `updated_at` | timestamp | sí |  |  |

## `business_hours`

Turnos del horario de atención por día de la semana.

| Columna | Tipo | Nulo | Por defecto | Restricciones |
|---|---|---|---|---|
| `id` | bigint | no | nextval('business_hours_id_seq | PK |
| `dia_semana` | smallint | no |  | CHECK |
| `hora_inicio` | time | no |  | CHECK |
| `hora_fin` | time | no |  | CHECK |
| `created_at` | timestamp | sí |  |  |
| `updated_at` | timestamp | sí |  |  |

## `schedule_blocks`

Días no laborables y ausencias del médico (de día completo o por horas).

| Columna | Tipo | Nulo | Por defecto | Restricciones |
|---|---|---|---|---|
| `id` | bigint | no | nextval('schedule_blocks_id_se | PK |
| `fecha_inicio` | date | no |  | CHECK |
| `fecha_fin` | date | no |  | CHECK |
| `hora_inicio` | time | sí |  | CHECK |
| `hora_fin` | time | sí |  | CHECK |
| `motivo` | character varying(255) | no |  |  |
| `registrado_por` | bigint | no |  | FK → users |
| `created_at` | timestamp | sí |  |  |
| `updated_at` | timestamp | sí |  |  |
| `tipo` | character varying(20) | no |  | CHECK |
| `citas_afectadas` | integer | no | 0 |  |

## `notifications`

Avisos de cambios de horario, ausencias, embarazos sin cierre y citas nuevas.

| Columna | Tipo | Nulo | Por defecto | Restricciones |
|---|---|---|---|---|
| `id` | bigint | no | nextval('notifications_id_seq' | PK |
| `tipo` | character varying(30) | no |  | CHECK |
| `titulo` | character varying(255) | no |  |  |
| `mensaje` | text | no |  |  |
| `creado_por` | bigint | sí |  | FK → users |
| `datos` | jsonb | no |  |  |
| `created_at` | timestamp | sí |  |  |
| `updated_at` | timestamp | sí |  |  |

## `notification_recipients`

Destinatarios de cada aviso y su estado de lectura.

| Columna | Tipo | Nulo | Por defecto | Restricciones |
|---|---|---|---|---|
| `id` | bigint | no | nextval('notification_recipien | PK |
| `notification_id` | bigint | no |  | FK → notifications, UNIQUE |
| `user_id` | bigint | no |  | UNIQUE, FK → users |
| `leida_en` | timestamp | sí |  |  |

## `audit_logs`

Bitácora de accesos y cambios. Inmutable (no admite UPDATE ni DELETE).

| Columna | Tipo | Nulo | Por defecto | Restricciones |
|---|---|---|---|---|
| `id` | bigint | no | nextval('audit_logs_id_seq') | PK |
| `user_id` | bigint | sí |  | FK → users |
| `accion` | character varying(30) | no |  |  |
| `auditable_type` | character varying(255) | sí |  |  |
| `auditable_id` | bigint | sí |  |  |
| `valores_anteriores` | json | sí |  |  |
| `valores_nuevos` | json | sí |  |  |
| `ip` | character varying(45) | sí |  |  |
| `user_agent` | text | sí |  |  |
| `created_at` | timestamp | no | CURRENT_TIMESTAMP |  |

## `cash_closings`

Cierre de caja diario (foto de los totales).

| Columna | Tipo | Nulo | Por defecto | Restricciones |
|---|---|---|---|---|
| `id` | bigint | no | nextval('cash_closings_id_seq' | PK |
| `fecha` | date | no |  | UNIQUE |
| `cerrado_por` | bigint | no |  | FK → users |
| `cerrado_en` | timestamp | no |  |  |
| `efectivo_cantidad` | integer | no |  |  |
| `efectivo_total` | numeric(12,2) | no |  |  |
| `transferencias_cantidad` | integer | no |  |  |
| `transferencias_total` | numeric(12,2) | no |  |  |
| `pendientes_cantidad` | integer | no |  |  |
| `pendientes_total` | numeric(12,2) | no |  |  |
| `anulados_cantidad` | integer | no |  |  |
| `total_cobrado` | numeric(12,2) | no |  |  |
| `created_at` | timestamp | sí |  |  |
| `updated_at` | timestamp | sí |  |  |

## `personal_access_tokens`

Tokens de acceso de Sanctum (vencen a las 8 horas).

| Columna | Tipo | Nulo | Por defecto | Restricciones |
|---|---|---|---|---|
| `id` | bigint | no | nextval('personal_access_token | PK |
| `tokenable_type` | character varying(255) | no |  |  |
| `tokenable_id` | bigint | no |  |  |
| `name` | text | no |  |  |
| `token` | character varying(64) | no |  | UNIQUE |
| `abilities` | text | sí |  |  |
| `last_used_at` | timestamp | sí |  |  |
| `expires_at` | timestamp | sí |  |  |
| `created_at` | timestamp | sí |  |  |
| `updated_at` | timestamp | sí |  |  |

## Funciones, procedimiento y triggers

| Objeto | Tipo | Argumentos | Uso |
|---|---|---|---|
| `fn_citas_por_estado` | función | p_desde date, p_hasta date | Conteo de citas por estado en un período. |
| `fn_citas_por_periodo` | función | p_desde date, p_hasta date, p_agrupacion text DEFAULT 'dia'::text | Citas por día o mes, por estado. |
| `fn_citas_por_tipo` | función | p_desde date, p_hasta date | Citas por tipo de consulta con tasa de inasistencia. |
| `fn_disponibilidad_por_dia` | función | p_desde date, p_hasta date | Horas de turno y de cierre por día (multirangos). |
| `fn_horas` | función | p_rangos tsmultirange | Suma de horas de un multirango. |
| `fn_horas_de_bloqueo` | función | p_bloqueo bigint, p_desde date, p_hasta date | Horas perdidas por un bloqueo en un período. |
| `fn_ingresos_por_periodo` | función | p_desde date, p_hasta date, p_agrupacion text DEFAULT 'dia'::text | Ingresos por día o por mes, con desglose por forma de pago. |
| `fn_ingresos_por_servicio` | función | p_desde date, p_hasta date | Ingresos por servicio y cantidad. |
| `fn_pacientes_distribucion` | función | p_fecha date | Distribución de pacientes por estado civil o rango de edad. |
| `fn_pacientes_por_periodo` | función | p_desde date, p_hasta date, p_agrupacion text DEFAULT 'dia'::text | Altas de pacientes por día o mes, nuevas y acumuladas. |
| `fn_resumen_dashboard` | función | p_fecha date | Contadores del resumen de hoy y del mes. |
| `sp_cerrar_caja` | procedimiento | IN p_fecha date, IN p_usuario bigint, IN p_cerrado_en timestamp without time zone DEFAULT LOCALTIMESTAMP(0) | Guarda o reemplaza el cierre de caja de un día (tabla `cash_closings`). |
| `trg_auditoria_inmutable` | trigger | — | Impide UPDATE y DELETE en `audit_logs`. (BEFORE DELETE, UPDATE en `audit_logs`) |
| `trg_auditoria_sin_vaciar` | trigger | — | Impide vaciar (TRUNCATE) `audit_logs`. (BEFORE TRUNCATE en `audit_logs`) |
| `trg_bloqueo_citas_afectadas` | trigger | — | Registra las citas afectadas al crear o editar un bloqueo. (BEFORE INSERT, UPDATE en `schedule_blocks`) |
| `trg_clinico_sin_borrado` | trigger | — | Impide borrar registros clínicos. (BEFORE DELETE en `consultations`; BEFORE DELETE en `medical_histories`; BEFORE DELETE en `pregnancies`; BEFORE DELETE en `prenatal_controls`) |
| `trg_pagos_inmutables` | trigger | — | Impide cambiar un pago salvo confirmación o anulación. (BEFORE DELETE, UPDATE en `payments`) |

