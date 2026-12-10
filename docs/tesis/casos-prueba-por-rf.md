# Casos de prueba por requisito funcional

> Generado el 2026-12-09 recorriendo `tests/**/*.php`: cada fila es un `it()` o `test()` de Pest. Estado: resultado de la última corrida completa de `php artisan test` (`docs/tesis/pruebas/php-artisan-test.txt`).

**Alcance del documento:** el identificador, la descripción, el archivo y la línea salen del código. La columna de datos de entrada no se extrae automáticamente; cada caso la define en su propio cuerpo (`tests/...`). Como el nombre de cada caso describe el resultado esperado, esa descripción hace de resultado esperado.

## Resumen por requisito

| Requisito o módulo | Casos |
|---|---:|
| Bitácora de auditoría (LOPDP) | 18 |
| Disponibilidad de la agenda (módulo adicional) | 3 |
| Modelo de datos (RF14–RF27) | 14 |
| Notificaciones (complemento RF26–RF27) | 14 |
| Objetos de BD (RF14–RF18) | 1 |
| Objetos de BD (RF22–RF25) | 29 |
| RF01 Login y sesión | 19 |
| RF02 Gestión de usuarios | 34 |
| RF03–RF04 Roles y restricción por rol | 10 |
| RF05 Registrar pacientes | 3 |
| RF05–RF08 Pacientes | 54 |
| RF09 Historia clínica | 18 |
| RF09–RF13 Embarazos y controles | 53 |
| RF10–RF13 Consultas | 36 |
| RF10–RF13 Consultas y embarazos (fechas) | 4 |
| RF14 y RF26–RF27 Horarios libres | 26 |
| RF14–RF18 Citas | 42 |
| RF14–RF18 Citas (aviso al médico) | 5 |
| RF19–RF21 Pagos | 26 |
| RF19–RF21 Pagos y cierre de caja | 8 |
| RF22 Reporte de pacientes | 8 |
| RF23 Reporte de citas | 11 |
| RF24 Reporte de pagos | 7 |
| RF25 Resumen de actividad (dashboard) | 3 |
| RF26 Horario de atención | 19 |
| RF27 Días no laborables | 52 |
| Soporte: seeders | 14 |
| Soporte: seeders (B-01) | 2 |
| Tipos de consulta (módulo adicional) | 8 |
| Transversal (API) | 5 |
| **Total** | **546** |

Las 546 declaraciones producen 713 ejecuciones: los casos con `->with(...)` (datasets) se ejecutan una vez por cada dato.

## Detalle

| ID | Requisito o módulo | Descripción (resultado esperado) | Archivo:línea | Estado |
|---|---|---|---|---|
| CP-001 | Bitácora de auditoría (LOPDP) | records a successful login with the user and the IP, and never the password | `tests/Feature/AuditAccessTest.php:17` | Pasa (2026-12-09) |
| CP-002 | Bitácora de auditoría (LOPDP) | records a failed login with the email but no user, and keeps the same answer | `tests/Feature/AuditAccessTest.php:29` | Pasa (2026-12-09) |
| CP-003 | Bitácora de auditoría (LOPDP) | records a failed login of a wrong password for an existing user | `tests/Feature/AuditAccessTest.php:42` | Pasa (2026-12-09) |
| CP-004 | Bitácora de auditoría (LOPDP) | records the logout of the user who closed the session | `tests/Feature/AuditAccessTest.php:48` | Pasa (2026-12-09) |
| CP-005 | Bitácora de auditoría (LOPDP) | records each clinical read with the user and the record read | `tests/Feature/AuditAccessTest.php:56` | Pasa (2026-12-09) |
| CP-006 | Bitácora de auditoría (LOPDP) | does not record reads of listings, and does not record denied reads | `tests/Feature/AuditAccessTest.php:73` | Pasa (2026-12-09) |
| CP-007 | Bitácora de auditoría (LOPDP) | records a patient update with the changed field names and values | `tests/Feature/AuditAdminChangesTest.php:13` | Pasa (2026-12-09) |
| CP-008 | Bitácora de auditoría (LOPDP) | does not record a patient update without changes | `tests/Feature/AuditAdminChangesTest.php:26` | Pasa (2026-12-09) |
| CP-009 | Bitácora de auditoría (LOPDP) | records the deletion and the restoration of a patient | `tests/Feature/AuditAdminChangesTest.php:35` | Pasa (2026-12-09) |
| CP-010 | Bitácora de auditoría (LOPDP) | records a password change without the password value | `tests/Feature/AuditAdminChangesTest.php:46` | Pasa (2026-12-09) |
| CP-011 | Bitácora de auditoría (LOPDP) | records the deactivation of a user as an update of activo | `tests/Feature/AuditAdminChangesTest.php:58` | Pasa (2026-12-09) |
| CP-012 | Bitácora de auditoría (LOPDP) | lists the new actions for the administrator | `tests/Feature/AuditAdminChangesTest.php:69` | Pasa (2026-12-09) |
| CP-013 | Bitácora de auditoría (LOPDP) | returns 401 when no token is provided | `tests/Feature/Http/Controllers/AuditLogControllerTest.php:16` | Pasa (2026-12-09) |
| CP-014 | Bitácora de auditoría (LOPDP) | returns 403 to the physician and the secretary | `tests/Feature/Http/Controllers/AuditLogControllerTest.php:20` | Pasa (2026-12-09) |
| CP-015 | Bitácora de auditoría (LOPDP) | lists the entries to the administrator, most recent first and paginated | `tests/Feature/Http/Controllers/AuditLogControllerTest.php:28` | Pasa (2026-12-09) |
| CP-016 | Bitácora de auditoría (LOPDP) | filters by user, action, record type and period | `tests/Feature/Http/Controllers/AuditLogControllerTest.php:41` | Pasa (2026-12-09) |
| CP-017 | Bitácora de auditoría (LOPDP) | shows which fields changed but never their values | `tests/Feature/Http/Controllers/AuditLogControllerTest.php:55` | Pasa (2026-12-09) |
| CP-018 | Bitácora de auditoría (LOPDP) | rejects an unknown action or an inverted period | `tests/Feature/Http/Controllers/AuditLogControllerTest.php:78` | Pasa (2026-12-09) |
| CP-019 | Disponibilidad de la agenda (módulo adicional) | measures the shift hours lost per day without counting overlaps twice | `tests/Feature/Http/Controllers/AvailabilityReportTest.php:27` | Pasa (2026-12-09) |
| CP-020 | Disponibilidad de la agenda (módulo adicional) | keeps how many scheduled appointments a block covered when it was registered | `tests/Feature/Http/Controllers/AvailabilityReportTest.php:57` | Pasa (2026-12-09) |
| CP-021 | Disponibilidad de la agenda (módulo adicional) | lets only the administrator and the physician see it, and prints it | `tests/Feature/Http/Controllers/AvailabilityReportTest.php:78` | Pasa (2026-12-09) |
| CP-022 | Modelo de datos (RF14–RF27) | every factory persists a valid record | `tests/Feature/DomainModelTest.php:20` | Pasa (2026-12-09) |
| CP-023 | Modelo de datos (RF14–RF27) | a user has a single role cast to the enum | `tests/Feature/DomainModelTest.php:38` | Pasa (2026-12-09) |
| CP-024 | Modelo de datos (RF14–RF27) | a pregnancy calculates its due date 280 days after the last menstrual period | `tests/Feature/DomainModelTest.php:46` | Pasa (2026-12-09) |
| CP-025 | Modelo de datos (RF14–RF27) | a prenatal control calculates the gestational age in completed weeks | `tests/Feature/DomainModelTest.php:56` | Pasa (2026-12-09) |
| CP-026 | Modelo de datos (RF14–RF27) | the factory leaves the fundal height empty before week 12 and close to the weeks afterwards | `tests/Feature/DomainModelTest.php:64` | Pasa (2026-12-09) |
| CP-027 | Modelo de datos (RF14–RF27) | deleting a patient keeps the record and its clinical data | `tests/Feature/DomainModelTest.php:75` | Pasa (2026-12-09) |
| CP-028 | Modelo de datos (RF14–RF27) | the database refuses to hard delete a patient with clinical records | `tests/Feature/DomainModelTest.php:86` | Pasa (2026-12-09) |
| CP-029 | Modelo de datos (RF14–RF27) | the database rejects an appointment status outside the allowed values | `tests/Feature/DomainModelTest.php:93` | Pasa (2026-12-09) |
| CP-030 | Modelo de datos (RF14–RF27) | date attributes serialize without time or timezone | `tests/Feature/DomainModelTest.php:101` | Pasa (2026-12-09) |
| CP-031 | Modelo de datos (RF14–RF27) | the database refuses a marital status outside the allowed values | `tests/Feature/DomainModelTest.php:107` | Pasa (2026-12-09) |
| CP-032 | Modelo de datos (RF14–RF27) | the database accepts a patient without marital status | `tests/Feature/DomainModelTest.php:113` | Pasa (2026-12-09) |
| CP-033 | Modelo de datos (RF14–RF27) | the database refuses a payment of zero or less | `tests/Feature/DomainModelTest.php:119` | Pasa (2026-12-09) |
| CP-034 | Modelo de datos (RF14–RF27) | the database refuses a negative service price | `tests/Feature/DomainModelTest.php:125` | Pasa (2026-12-09) |
| CP-035 | Modelo de datos (RF14–RF27) | the foreign keys used in joins and filters have their own index | `tests/Feature/DomainModelTest.php:131` | Pasa (2026-12-09) |
| CP-036 | Notificaciones (complemento RF26–RF27) | returns 401 when no token is provided | `tests/Feature/Http/Controllers/NotificationControllerTest.php:33` | Pasa (2026-12-09) |
| CP-037 | Notificaciones (complemento RF26–RF27) | notifies the physician and the secretary, not the admin, when the admin leaves appointments out of hours | `tests/Feature/Http/Controllers/NotificationControllerTest.php:39` | Pasa (2026-12-09) |
| CP-038 | Notificaciones (complemento RF26–RF27) | notifies the physician and the secretary when the admin closes the clinic, and hides the patient from the admin | `tests/Feature/Http/Controllers/NotificationControllerTest.php:62` | Pasa (2026-12-09) |
| CP-039 | Notificaciones (complemento RF26–RF27) | notifies when a shift is deleted or a block is edited over appointments | `tests/Feature/Http/Controllers/NotificationControllerTest.php:85` | Pasa (2026-12-09) |
| CP-040 | Notificaciones (complemento RF26–RF27) | does not notify when no appointment is affected | `tests/Feature/Http/Controllers/NotificationControllerTest.php:100` | Pasa (2026-12-09) |
| CP-041 | Notificaciones (complemento RF26–RF27) | does not let the secretary change the schedule, so she never generates notifications | `tests/Feature/Http/Controllers/NotificationControllerTest.php:109` | Pasa (2026-12-09) |
| CP-042 | Notificaciones (complemento RF26–RF27) | skips inactive users and other users with the author role | `tests/Feature/Http/Controllers/NotificationControllerTest.php:117` | Pasa (2026-12-09) |
| CP-043 | Notificaciones (complemento RF26–RF27) | marks one notification as read only for the current user | `tests/Feature/Http/Controllers/NotificationControllerTest.php:139` | Pasa (2026-12-09) |
| CP-044 | Notificaciones (complemento RF26–RF27) | marks every notification as read | `tests/Feature/Http/Controllers/NotificationControllerTest.php:155` | Pasa (2026-12-09) |
| CP-045 | Notificaciones (complemento RF26–RF27) | keeps the first read date when reading again | `tests/Feature/Http/Controllers/NotificationControllerTest.php:163` | Pasa (2026-12-09) |
| CP-046 | Notificaciones (complemento RF26–RF27) | answers 404 for a notification of another user and does not list it | `tests/Feature/Http/Controllers/NotificationControllerTest.php:172` | Pasa (2026-12-09) |
| CP-047 | Notificaciones (complemento RF26–RF27) | validates the filters | `tests/Feature/Http/Controllers/NotificationControllerTest.php:182` | Pasa (2026-12-09) |
| CP-048 | Notificaciones (complemento RF26–RF27) | deletes only the notifications older than the retention period, with their recipients | `tests/Feature/NotificationPruningTest.php:24` | Pasa (2026-12-09) |
| CP-049 | Notificaciones (complemento RF26–RF27) | schedules the pruning daily | `tests/Feature/NotificationPruningTest.php:37` | Pasa (2026-12-09) |
| CP-050 | Objetos de BD (RF14–RF18) | turns old appointments into 30 minute ranges without a consultation type | `tests/Feature/AppointmentRangeMigrationTest.php:5` | Pasa (2026-12-09) |
| CP-051 | Objetos de BD (RF22–RF25) | never lets a payment be deleted | `tests/Feature/DatabaseObjectsTest.php:33` | Pasa (2026-12-09) |
| CP-052 | Objetos de BD (RF22–RF25) | keeps the receipt data of a registered payment | `tests/Feature/DatabaseObjectsTest.php:40` | Pasa (2026-12-09) |
| CP-053 | Objetos de BD (RF22–RF25) | lets a payment be confirmed and voided, but not reactivated | `tests/Feature/DatabaseObjectsTest.php:53` | Pasa (2026-12-09) |
| CP-054 | Objetos de BD (RF22–RF25) | rejects an unknown grouping and a reversed range | `tests/Feature/DatabaseObjectsTest.php:67` | Pasa (2026-12-09) |
| CP-055 | Objetos de BD (RF22–RF25) | counts a payment at the last second of the range and none after it | `tests/Feature/DatabaseObjectsTest.php:74` | Pasa (2026-12-09) |
| CP-056 | Objetos de BD (RF22–RF25) | never lets an audit entry be changed, deleted or truncated | `tests/Feature/DatabaseObjectsTest.php:87` | Pasa (2026-12-09) |
| CP-057 | Objetos de BD (RF22–RF25) | still accepts new entries | `tests/Feature/DatabaseObjectsTest.php:100` | Pasa (2026-12-09) |
| CP-058 | Objetos de BD (RF22–RF25) | never lets a clinical record be hard deleted | `tests/Feature/DatabaseObjectsTest.php:108` | Pasa (2026-12-09) |
| CP-059 | Objetos de BD (RF22–RF25) | still lets a clinical record be soft deleted | `tests/Feature/DatabaseObjectsTest.php:118` | Pasa (2026-12-09) |
| CP-060 | Objetos de BD (RF22–RF25) | lets an explicit maintenance transaction delete a record | `tests/Feature/DatabaseObjectsTest.php:126` | Pasa (2026-12-09) |
| CP-061 | Objetos de BD (RF22–RF25) | rejects a partial overlap the start index cannot see | `tests/Feature/DatabaseObjectsTest.php:143` | Pasa (2026-12-09) |
| CP-062 | Objetos de BD (RF22–RF25) | accepts back-to-back appointments and overlaps with cancelled or missed ones | `tests/Feature/DatabaseObjectsTest.php:151` | Pasa (2026-12-09) |
| CP-063 | Objetos de BD (RF22–RF25) | rejects reactivating a cancelled appointment over a busy range | `tests/Feature/DatabaseObjectsTest.php:160` | Pasa (2026-12-09) |
| CP-064 | Objetos de BD (RF22–RF25) | counts each state of the appointments in a range, in a fixed order, zeros included | `tests/Feature/DatabaseObjectsTest.php:173` | Pasa (2026-12-09) |
| CP-065 | Objetos de BD (RF22–RF25) | summarizes a day with no activity as zeros, not nulls | `tests/Feature/DatabaseObjectsTest.php:194` | Pasa (2026-12-09) |
| CP-066 | Objetos de BD (RF22–RF25) | counts the hours a block removes from the requested period only | `tests/Feature/DatabaseObjectsTest.php:206` | Pasa (2026-12-09) |
| CP-067 | Objetos de BD (RF22–RF25) | closes an empty day with zeros and replaces the closing when the day is closed again | `tests/Feature/DatabaseObjectsTest.php:225` | Pasa (2026-12-09) |
| CP-068 | Objetos de BD (RF22–RF25) | rejects a reversed range | `tests/Feature/DatabaseObjectsTest.php:241` | Pasa (2026-12-09) |
| CP-069 | Objetos de BD (RF22–RF25) | sums only the paid payments of the range per service, the largest total first, the last day included | `tests/Feature/DatabaseObjectsTest.php:246` | Pasa (2026-12-09) |
| CP-070 | Objetos de BD (RF22–RF25) | rejects an unknown grouping and a reversed range | `tests/Feature/ReportFunctionsTest.php:20` | Pasa (2026-12-09) |
| CP-071 | Objetos de BD (RF22–RF25) | returns one row per day even when nobody registered, with the running total | `tests/Feature/ReportFunctionsTest.php:27` | Pasa (2026-12-09) |
| CP-072 | Objetos de BD (RF22–RF25) | counts a patient at the last second of the range and none after it, and skips deleted ones | `tests/Feature/ReportFunctionsTest.php:39` | Pasa (2026-12-09) |
| CP-073 | Objetos de BD (RF22–RF25) | lists every category in a fixed order even without patients | `tests/Feature/ReportFunctionsTest.php:54` | Pasa (2026-12-09) |
| CP-074 | Objetos de BD (RF22–RF25) | counts the active patients of the date by marital status and age on that date | `tests/Feature/ReportFunctionsTest.php:64` | Pasa (2026-12-09) |
| CP-075 | Objetos de BD (RF22–RF25) | rejects an unknown grouping and a reversed range | `tests/Feature/ReportFunctionsTest.php:87` | Pasa (2026-12-09) |
| CP-076 | Objetos de BD (RF22–RF25) | counts per state and per day with a row for every day | `tests/Feature/ReportFunctionsTest.php:94` | Pasa (2026-12-09) |
| CP-077 | Objetos de BD (RF22–RF25) | groups by month and keeps the appointments inside the range only | `tests/Feature/ReportFunctionsTest.php:109` | Pasa (2026-12-09) |
| CP-078 | Objetos de BD (RF22–RF25) | groups by consultation type, the busiest first, and names the appointments without type | `tests/Feature/ReportFunctionsTest.php:120` | Pasa (2026-12-09) |
| CP-079 | Objetos de BD (RF22–RF25) | returns nothing for a period without appointments | `tests/Feature/ReportFunctionsTest.php:135` | Pasa (2026-12-09) |
| CP-080 | RF01 Login y sesión | returns a bearer token that expires in 8 hours for valid credentials | `tests/Feature/Http/Controllers/AuthControllerTest.php:9` | Pasa (2026-12-09) |
| CP-081 | RF01 Login y sesión | returns 422 with a spanish message for a wrong password | `tests/Feature/Http/Controllers/AuthControllerTest.php:28` | Pasa (2026-12-09) |
| CP-082 | RF01 Login y sesión | returns 422 for an inactive user with valid credentials | `tests/Feature/Http/Controllers/AuthControllerTest.php:36` | Pasa (2026-12-09) |
| CP-083 | RF01 Login y sesión | returns 422 when the credentials are missing | `tests/Feature/Http/Controllers/AuthControllerTest.php:44` | Pasa (2026-12-09) |
| CP-084 | RF01 Login y sesión | returns 429 after five failed attempts in one minute | `tests/Feature/Http/Controllers/AuthControllerTest.php:50` | Pasa (2026-12-09) |
| CP-085 | RF01 Login y sesión | returns the authenticated user | `tests/Feature/Http/Controllers/AuthControllerTest.php:63` | Pasa (2026-12-09) |
| CP-086 | RF01 Login y sesión | returns 401 with a spanish message when no token is provided | `tests/Feature/Http/Controllers/AuthControllerTest.php:73` | Pasa (2026-12-09) |
| CP-087 | RF01 Login y sesión | returns 401 when the token is older than 8 hours | `tests/Feature/Http/Controllers/AuthControllerTest.php:79` | Pasa (2026-12-09) |
| CP-088 | RF01 Login y sesión | revokes the current token | `tests/Feature/Http/Controllers/AuthControllerTest.php:90` | Pasa (2026-12-09) |
| CP-089 | RF01 Login y sesión | changes the password, keeps the current token and revokes the others | `tests/Feature/Http/Controllers/AuthControllerTest.php:104` | Pasa (2026-12-09) |
| CP-090 | RF01 Login y sesión | returns 422 when the current password is wrong | `tests/Feature/Http/Controllers/AuthControllerTest.php:122` | Pasa (2026-12-09) |
| CP-091 | RF01 Login y sesión | returns 422 when the confirmation does not match or the password is reused | `tests/Feature/Http/Controllers/AuthControllerTest.php:137` | Pasa (2026-12-09) |
| CP-092 | RF01 Login y sesión | returns 429 after six attempts in one minute | `tests/Feature/Http/Controllers/AuthControllerTest.php:150` | Pasa (2026-12-09) |
| CP-093 | RF01 Login y sesión | revokes every token when the current one is not a personal access token | `tests/Feature/Http/Controllers/AuthControllerTest.php:162` | Pasa (2026-12-09) |
| CP-094 | RF01 Login y sesión | returns 401 without a token | `tests/Feature/Http/Controllers/AuthControllerTest.php:176` | Pasa (2026-12-09) |
| CP-095 | RF01 Login y sesión | lets any user change their own name and phone | `tests/Feature/Http/Controllers/AuthControllerTest.php:182` | Pasa (2026-12-09) |
| CP-096 | RF01 Login y sesión | ignores fields other than name and phone | `tests/Feature/Http/Controllers/AuthControllerTest.php:194` | Pasa (2026-12-09) |
| CP-097 | RF01 Login y sesión | returns 422 and keeps the data when name or phone are empty or invalid | `tests/Feature/Http/Controllers/AuthControllerTest.php:212` | Pasa (2026-12-09) |
| CP-098 | RF01 Login y sesión | returns 401 without a token | `tests/Feature/Http/Controllers/AuthControllerTest.php:223` | Pasa (2026-12-09) |
| CP-099 | RF02 Gestión de usuarios | returns 401 when no token is provided | `tests/Feature/Http/Controllers/UserControllerTest.php:12` | Pasa (2026-12-09) |
| CP-100 | RF02 Gestión de usuarios | returns 403 when a non-admin user lists users | `tests/Feature/Http/Controllers/UserControllerTest.php:16` | Pasa (2026-12-09) |
| CP-101 | RF02 Gestión de usuarios | lists users paginated and ordered by name | `tests/Feature/Http/Controllers/UserControllerTest.php:23` | Pasa (2026-12-09) |
| CP-102 | RF02 Gestión de usuarios | filters users by search on name or email | `tests/Feature/Http/Controllers/UserControllerTest.php:36` | Pasa (2026-12-09) |
| CP-103 | RF02 Gestión de usuarios | ignores accents in the search, in both directions | `tests/Feature/Http/Controllers/UserControllerTest.php:51` | Pasa (2026-12-09) |
| CP-104 | RF02 Gestión de usuarios | filters users by rol and activo | `tests/Feature/Http/Controllers/UserControllerTest.php:64` | Pasa (2026-12-09) |
| CP-105 | RF02 Gestión de usuarios | sorts users by a column and respects per_page | `tests/Feature/Http/Controllers/UserControllerTest.php:77` | Pasa (2026-12-09) |
| CP-106 | RF02 Gestión de usuarios | returns 422 for an unknown sort column or role filter | `tests/Feature/Http/Controllers/UserControllerTest.php:90` | Pasa (2026-12-09) |
| CP-107 | RF02 Gestión de usuarios | creates a user with a hashed password | `tests/Feature/Http/Controllers/UserControllerTest.php:100` | Pasa (2026-12-09) |
| CP-108 | RF02 Gestión de usuarios | returns 422 for an unknown role or a duplicated email | `tests/Feature/Http/Controllers/UserControllerTest.php:120` | Pasa (2026-12-09) |
| CP-109 | RF02 Gestión de usuarios | returns 422 when the required fields are missing | `tests/Feature/Http/Controllers/UserControllerTest.php:134` | Pasa (2026-12-09) |
| CP-110 | RF02 Gestión de usuarios | requires a strong password only when PASSWORD_STRICT is enabled | `tests/Feature/Http/Controllers/UserControllerTest.php:142` | Pasa (2026-12-09) |
| CP-111 | RF02 Gestión de usuarios | returns 422 for a phone that is not a 10-digit mobile starting with 09 | `tests/Feature/Http/Controllers/UserControllerTest.php:162` | Pasa (2026-12-09) |
| CP-112 | RF02 Gestión de usuarios | returns 403 when a secretary creates a user | `tests/Feature/Http/Controllers/UserControllerTest.php:176` | Pasa (2026-12-09) |
| CP-113 | RF02 Gestión de usuarios | returns the user without sensitive fields | `tests/Feature/Http/Controllers/UserControllerTest.php:191` | Pasa (2026-12-09) |
| CP-114 | RF02 Gestión de usuarios | changes the role of another user | `tests/Feature/Http/Controllers/UserControllerTest.php:204` | Pasa (2026-12-09) |
| CP-115 | RF02 Gestión de usuarios | revokes the tokens of a user when deactivating them | `tests/Feature/Http/Controllers/UserControllerTest.php:215` | Pasa (2026-12-09) |
| CP-116 | RF02 Gestión de usuarios | revokes the tokens of a user when an admin resets their password | `tests/Feature/Http/Controllers/UserControllerTest.php:226` | Pasa (2026-12-09) |
| CP-117 | RF02 Gestión de usuarios | keeps the tokens when only the name changes | `tests/Feature/Http/Controllers/UserControllerTest.php:237` | Pasa (2026-12-09) |
| CP-118 | RF02 Gestión de usuarios | returns 422 when an admin changes their own password without the current one | `tests/Feature/Http/Controllers/UserControllerTest.php:247` | Pasa (2026-12-09) |
| CP-119 | RF02 Gestión de usuarios | returns 422 when the name or phone is sent empty | `tests/Feature/Http/Controllers/UserControllerTest.php:255` | Pasa (2026-12-09) |
| CP-120 | RF02 Gestión de usuarios | returns 422 when an admin changes their own role or deactivates themselves | `tests/Feature/Http/Controllers/UserControllerTest.php:266` | Pasa (2026-12-09) |
| CP-121 | RF02 Gestión de usuarios | deactivates the user instead of deleting it and revokes their tokens | `tests/Feature/Http/Controllers/UserControllerTest.php:281` | Pasa (2026-12-09) |
| CP-122 | RF02 Gestión de usuarios | returns 403 when an admin deactivates themselves | `tests/Feature/Http/Controllers/UserControllerTest.php:293` | Pasa (2026-12-09) |
| CP-123 | RF02 Gestión de usuarios | lets an admin upload the photo of another user as a data URI | `tests/Feature/Http/Controllers/UserPhotoControllerTest.php:33` | Pasa (2026-12-09) |
| CP-124 | RF02 Gestión de usuarios | lets any user upload their own photo | `tests/Feature/Http/Controllers/UserPhotoControllerTest.php:45` | Pasa (2026-12-09) |
| CP-125 | RF02 Gestión de usuarios | returns 403 when a non-admin changes the photo of another user | `tests/Feature/Http/Controllers/UserPhotoControllerTest.php:54` | Pasa (2026-12-09) |
| CP-126 | RF02 Gestión de usuarios | returns 422 for a file that is not a PNG or JPG, or larger than 1 MB | `tests/Feature/Http/Controllers/UserPhotoControllerTest.php:61` | Pasa (2026-12-09) |
| CP-127 | RF02 Gestión de usuarios | returns 422 for an image larger than 512×512 (the SPA always sends 256×256) | `tests/Feature/Http/Controllers/UserPhotoControllerTest.php:73` | Pasa (2026-12-09) |
| CP-128 | RF02 Gestión de usuarios | returns 422 when no file is sent | `tests/Feature/Http/Controllers/UserPhotoControllerTest.php:84` | Pasa (2026-12-09) |
| CP-129 | RF02 Gestión de usuarios | removes the photo | `tests/Feature/Http/Controllers/UserPhotoControllerTest.php:92` | Pasa (2026-12-09) |
| CP-130 | RF02 Gestión de usuarios | includes the photo in /me and in the user list | `tests/Feature/Http/Controllers/UserPhotoControllerTest.php:103` | Pasa (2026-12-09) |
| CP-131 | RF02 Gestión de usuarios | only administrators can manage users | `tests/Feature/Policies/UserPolicyTest.php:7` | Pasa (2026-12-09) |
| CP-132 | RF02 Gestión de usuarios | an administrator cannot deactivate themselves | `tests/Feature/Policies/UserPolicyTest.php:23` | Pasa (2026-12-09) |
| CP-133 | RF03–RF04 Roles y restricción por rol | allows a user whose role is listed | `tests/Feature/Http/Middleware/EnsureUserHasRoleTest.php:12` | Pasa (2026-12-09) |
| CP-134 | RF03–RF04 Roles y restricción por rol | returns 403 for a user whose role is not listed | `tests/Feature/Http/Middleware/EnsureUserHasRoleTest.php:18` | Pasa (2026-12-09) |
| CP-135 | RF03–RF04 Roles y restricción por rol | appointment permissions by role | `tests/Feature/Policies/AppointmentPolicyTest.php:8` | Pasa (2026-12-09) |
| CP-136 | RF03–RF04 Roles y restricción por rol | consultation permissions by role | `tests/Feature/Policies/ConsultationPolicyTest.php:8` | Pasa (2026-12-09) |
| CP-137 | RF03–RF04 Roles y restricción por rol | only the author can update a consultation | `tests/Feature/Policies/ConsultationPolicyTest.php:23` | Pasa (2026-12-09) |
| CP-138 | RF03–RF04 Roles y restricción por rol | only the physician can read or edit the medical history | `tests/Feature/Policies/MedicalHistoryPolicyTest.php:8` | Pasa (2026-12-09) |
| CP-139 | RF03–RF04 Roles y restricción por rol | patient permissions by role | `tests/Feature/Policies/PatientPolicyTest.php:8` | Pasa (2026-12-09) |
| CP-140 | RF03–RF04 Roles y restricción por rol | admin and physician manage business hours; everyone can see them | `tests/Feature/Policies/ScheduleRulesPolicyTest.php:10` | Pasa (2026-12-09) |
| CP-141 | RF03–RF04 Roles y restricción por rol | the admin manages closures and the physician only their own absences; everyone can see blocks | `tests/Feature/Policies/ScheduleRulesPolicyTest.php:26` | Pasa (2026-12-09) |
| CP-142 | RF03–RF04 Roles y restricción por rol | only the physician and the secretary can see the appointments affected by a block | `tests/Feature/Policies/ScheduleRulesPolicyTest.php:52` | Pasa (2026-12-09) |
| CP-143 | RF05 Registrar pacientes | accepts cédulas with a valid province, third digit and check digit | `tests/Unit/Rules/CedulaEcuatorianaTest.php:15` | Pasa (2026-12-09) |
| CP-144 | RF05 Registrar pacientes | rejects values that are not exactly 10 digits | `tests/Unit/Rules/CedulaEcuatorianaTest.php:19` | Pasa (2026-12-09) |
| CP-145 | RF05 Registrar pacientes | rejects cédulas with an invalid province, third digit or check digit | `tests/Unit/Rules/CedulaEcuatorianaTest.php:23` | Pasa (2026-12-09) |
| CP-146 | RF05–RF08 Pacientes | returns 401 when no token is provided | `tests/Feature/Http/Controllers/PatientControllerTest.php:27` | Pasa (2026-12-09) |
| CP-147 | RF05–RF08 Pacientes | returns 403 with a spanish message when an admin lists patients | `tests/Feature/Http/Controllers/PatientControllerTest.php:31` | Pasa (2026-12-09) |
| CP-148 | RF05–RF08 Pacientes | lists patients ordered by surname | `tests/Feature/Http/Controllers/PatientControllerTest.php:40` | Pasa (2026-12-09) |
| CP-149 | RF05–RF08 Pacientes | searches case-insensitively by any word of the name, cédula or clinical record number | `tests/Feature/Http/Controllers/PatientControllerTest.php:52` | Pasa (2026-12-09) |
| CP-150 | RF05–RF08 Pacientes | ignores accents in the search, in both directions | `tests/Feature/Http/Controllers/PatientControllerTest.php:73` | Pasa (2026-12-09) |
| CP-151 | RF05–RF08 Pacientes | treats like wildcards in the search term as literal characters | `tests/Feature/Http/Controllers/PatientControllerTest.php:88` | Pasa (2026-12-09) |
| CP-152 | RF05–RF08 Pacientes | does not list soft deleted patients | `tests/Feature/Http/Controllers/PatientControllerTest.php:97` | Pasa (2026-12-09) |
| CP-153 | RF05–RF08 Pacientes | allows the physician to read the list | `tests/Feature/Http/Controllers/PatientControllerTest.php:104` | Pasa (2026-12-09) |
| CP-154 | RF05–RF08 Pacientes | sorts by the requested column, descending with a leading minus | `tests/Feature/Http/Controllers/PatientControllerTest.php:111` | Pasa (2026-12-09) |
| CP-155 | RF05–RF08 Pacientes | rejects a sort column that is not allowed | `tests/Feature/Http/Controllers/PatientControllerTest.php:128` | Pasa (2026-12-09) |
| CP-156 | RF05–RF08 Pacientes | filters by partial cédula, partial clinical record number and exact marital status | `tests/Feature/Http/Controllers/PatientControllerTest.php:136` | Pasa (2026-12-09) |
| CP-157 | RF05–RF08 Pacientes | rejects an invalid marital status filter | `tests/Feature/Http/Controllers/PatientControllerTest.php:152` | Pasa (2026-12-09) |
| CP-158 | RF05–RF08 Pacientes | registers a patient and assigns the next clinical record number | `tests/Feature/Http/Controllers/PatientControllerTest.php:162` | Pasa (2026-12-09) |
| CP-159 | RF05–RF08 Pacientes | keeps a clinical record number typed in from the paper records | `tests/Feature/Http/Controllers/PatientControllerTest.php:177` | Pasa (2026-12-09) |
| CP-160 | RF05–RF08 Pacientes | returns 422 with spanish messages when the required fields are missing | `tests/Feature/Http/Controllers/PatientControllerTest.php:185` | Pasa (2026-12-09) |
| CP-161 | RF05–RF08 Pacientes | returns 422 for an invalid cédula | `tests/Feature/Http/Controllers/PatientControllerTest.php:199` | Pasa (2026-12-09) |
| CP-162 | RF05–RF08 Pacientes | returns 422 for a cédula already registered by an active patient | `tests/Feature/Http/Controllers/PatientControllerTest.php:207` | Pasa (2026-12-09) |
| CP-163 | RF05–RF08 Pacientes | returns 422 with a distinguishable code and the id to restore when the cédula belongs to a deleted patient | `tests/Feature/Http/Controllers/PatientControllerTest.php:218` | Pasa (2026-12-09) |
| CP-164 | RF05–RF08 Pacientes | omits the id of the deleted patient when the user may not restore it | `tests/Feature/Http/Controllers/PatientControllerTest.php:232` | Pasa (2026-12-09) |
| CP-165 | RF05–RF08 Pacientes | reports an invalid cédula before checking deleted patients | `tests/Feature/Http/Controllers/PatientControllerTest.php:244` | Pasa (2026-12-09) |
| CP-166 | RF05–RF08 Pacientes | returns 422 for a future birth date or an unknown marital status | `tests/Feature/Http/Controllers/PatientControllerTest.php:252` | Pasa (2026-12-09) |
| CP-167 | RF05–RF08 Pacientes | returns 403 when the physician registers a patient | `tests/Feature/Http/Controllers/PatientControllerTest.php:266` | Pasa (2026-12-09) |
| CP-168 | RF05–RF08 Pacientes | returns the basic data and age without clinical data | `tests/Feature/Http/Controllers/PatientControllerTest.php:276` | Pasa (2026-12-09) |
| CP-169 | RF05–RF08 Pacientes | returns 404 for a soft deleted patient | `tests/Feature/Http/Controllers/PatientControllerTest.php:289` | Pasa (2026-12-09) |
| CP-170 | RF05–RF08 Pacientes | returns a soft deleted patient to the physician with its deletion date | `tests/Feature/Http/Controllers/PatientControllerTest.php:297` | Pasa (2026-12-09) |
| CP-171 | RF05–RF08 Pacientes | returns an active patient to the physician with a null deletion date | `tests/Feature/Http/Controllers/PatientControllerTest.php:309` | Pasa (2026-12-09) |
| CP-172 | RF05–RF08 Pacientes | keeps returning 404 to the administrator for a soft deleted patient and 403 for an active one | `tests/Feature/Http/Controllers/PatientControllerTest.php:318` | Pasa (2026-12-09) |
| CP-173 | RF05–RF08 Pacientes | returns 404 to the physician when the patient does not exist | `tests/Feature/Http/Controllers/PatientControllerTest.php:328` | Pasa (2026-12-09) |
| CP-174 | RF05–RF08 Pacientes | does not list soft deleted patients to the physician | `tests/Feature/Http/Controllers/PatientControllerTest.php:334` | Pasa (2026-12-09) |
| CP-175 | RF05–RF08 Pacientes | still returns 404 when editing or deleting a soft deleted patient | `tests/Feature/Http/Controllers/PatientControllerTest.php:345` | Pasa (2026-12-09) |
| CP-176 | RF05–RF08 Pacientes | reports a cédula nobody holds as available | `tests/Feature/Http/Controllers/PatientControllerTest.php:356` | Pasa (2026-12-09) |
| CP-177 | RF05–RF08 Pacientes | reports a cédula of an active patient without any personal data | `tests/Feature/Http/Controllers/PatientControllerTest.php:364` | Pasa (2026-12-09) |
| CP-178 | RF05–RF08 Pacientes | reports a cédula of a deleted patient with only the id to restore it | `tests/Feature/Http/Controllers/PatientControllerTest.php:373` | Pasa (2026-12-09) |
| CP-179 | RF05–RF08 Pacientes | returns 422 with a spanish message for a missing or invalid cédula | `tests/Feature/Http/Controllers/PatientControllerTest.php:383` | Pasa (2026-12-09) |
| CP-180 | RF05–RF08 Pacientes | returns 403 to the physician and the administrator | `tests/Feature/Http/Controllers/PatientControllerTest.php:395` | Pasa (2026-12-09) |
| CP-181 | RF05–RF08 Pacientes | returns 401 when no token is provided | `tests/Feature/Http/Controllers/PatientControllerTest.php:401` | Pasa (2026-12-09) |
| CP-182 | RF05–RF08 Pacientes | returns 429 after thirty checks in one minute | `tests/Feature/Http/Controllers/PatientControllerTest.php:405` | Pasa (2026-12-09) |
| CP-183 | RF05–RF08 Pacientes | leaves the deleted-patient 422 of the registration unchanged | `tests/Feature/Http/Controllers/PatientControllerTest.php:415` | Pasa (2026-12-09) |
| CP-184 | RF05–RF08 Pacientes | updates only the given fields | `tests/Feature/Http/Controllers/PatientControllerTest.php:428` | Pasa (2026-12-09) |
| CP-185 | RF05–RF08 Pacientes | allows keeping the same cédula but not taking another patient\ | `tests/Feature/Http/Controllers/PatientControllerTest.php:438` | Pasa (2026-12-09) |
| CP-186 | RF05–RF08 Pacientes | returns 403 when the physician edits a patient | `tests/Feature/Http/Controllers/PatientControllerTest.php:450` | Pasa (2026-12-09) |
| CP-187 | RF05–RF08 Pacientes | soft deletes the patient and keeps the medical history | `tests/Feature/Http/Controllers/PatientControllerTest.php:461` | Pasa (2026-12-09) |
| CP-188 | RF05–RF08 Pacientes | returns 409 with the pending appointments when the patient has scheduled appointments ahead | `tests/Feature/Http/Controllers/PatientControllerTest.php:472` | Pasa (2026-12-09) |
| CP-189 | RF05–RF08 Pacientes | deletes the patient when the remaining appointments are finished, cancelled or already attended | `tests/Feature/Http/Controllers/PatientControllerTest.php:488` | Pasa (2026-12-09) |
| CP-190 | RF05–RF08 Pacientes | identifies a deleted patient in its past appointments | `tests/Feature/Http/Controllers/PatientControllerTest.php:502` | Pasa (2026-12-09) |
| CP-191 | RF05–RF08 Pacientes | returns 403 when the physician deletes a patient | `tests/Feature/Http/Controllers/PatientControllerTest.php:519` | Pasa (2026-12-09) |
| CP-192 | RF05–RF08 Pacientes | restores a deleted patient with its clinical record and lists it again | `tests/Feature/Http/Controllers/PatientControllerTest.php:530` | Pasa (2026-12-09) |
| CP-193 | RF05–RF08 Pacientes | leaves the patient\ | `tests/Feature/Http/Controllers/PatientControllerTest.php:546` | Pasa (2026-12-09) |
| CP-194 | RF05–RF08 Pacientes | returns 409 when the patient is not deleted | `tests/Feature/Http/Controllers/PatientControllerTest.php:560` | Pasa (2026-12-09) |
| CP-195 | RF05–RF08 Pacientes | returns 404 when the patient does not exist | `tests/Feature/Http/Controllers/PatientControllerTest.php:569` | Pasa (2026-12-09) |
| CP-196 | RF05–RF08 Pacientes | returns 403 to the physician and the administrator | `tests/Feature/Http/Controllers/PatientControllerTest.php:575` | Pasa (2026-12-09) |
| CP-197 | RF05–RF08 Pacientes | returns 401 when no token is provided | `tests/Feature/Http/Controllers/PatientControllerTest.php:585` | Pasa (2026-12-09) |
| CP-198 | RF05–RF08 Pacientes | retries with a free record number when a concurrent registration takes the number first | `tests/Feature/PatientRecordNumberRaceTest.php:18` | Pasa (2026-12-09) |
| CP-199 | RF05–RF08 Pacientes | does not retry a record number typed by hand | `tests/Feature/PatientRecordNumberRaceTest.php:39` | Pasa (2026-12-09) |
| CP-200 | RF09 Historia clínica | returns 401 when no token is provided | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:14` | Pasa (2026-12-09) |
| CP-201 | RF09 Historia clínica | returns the history to the physician | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:19` | Pasa (2026-12-09) |
| CP-202 | RF09 Historia clínica | returns an empty history with zero pregnancies when none was recorded | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:30` | Pasa (2026-12-09) |
| CP-203 | RF09 Historia clínica | returns 403 when the secretary reads the history | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:42` | Pasa (2026-12-09) |
| CP-204 | RF09 Historia clínica | lets the physician read the history of a deleted patient | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:51` | Pasa (2026-12-09) |
| CP-205 | RF09 Historia clínica | returns 403 when the secretary reads the history of a deleted patient | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:62` | Pasa (2026-12-09) |
| CP-206 | RF09 Historia clínica | returns 404 for a patient that does not exist | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:72` | Pasa (2026-12-09) |
| CP-207 | RF09 Historia clínica | creates the history the first time it is saved | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:80` | Pasa (2026-12-09) |
| CP-208 | RF09 Historia clínica | updates the existing history without creating another one | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:101` | Pasa (2026-12-09) |
| CP-209 | RF09 Historia clínica | records who changed the history, when, and only the changed fields with their previous and new values | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:113` | Pasa (2026-12-09) |
| CP-210 | RF09 Historia clínica | records the first save of the history as a creation without previous values | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:137` | Pasa (2026-12-09) |
| CP-211 | RF09 Historia clínica | records nothing when the saved values are the same | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:149` | Pasa (2026-12-09) |
| CP-212 | RF09 Historia clínica | does not save the change when the audit entry cannot be written | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:158` | Pasa (2026-12-09) |
| CP-213 | RF09 Historia clínica | returns 404 and changes nothing when editing the history of a deleted patient | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:171` | Pasa (2026-12-09) |
| CP-214 | RF09 Historia clínica | records nothing when the request is rejected | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:182` | Pasa (2026-12-09) |
| CP-215 | RF09 Historia clínica | returns 422 when gestas are fewer than the recorded outcomes | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:191` | Pasa (2026-12-09) |
| CP-216 | RF09 Historia clínica | returns 422 for out of range or future values | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:200` | Pasa (2026-12-09) |
| CP-217 | RF09 Historia clínica | returns 403 when the secretary edits the history, even with invalid data | `tests/Feature/Http/Controllers/MedicalHistoryControllerTest.php:214` | Pasa (2026-12-09) |
| CP-218 | RF09–RF13 Embarazos y controles | returns 401 when no token is provided | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:18` | Pasa (2026-12-09) |
| CP-219 | RF09–RF13 Embarazos y controles | returns 403 to the secretary and the administrator on every endpoint | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:22` | Pasa (2026-12-09) |
| CP-220 | RF09–RF13 Embarazos y controles | does not expose a delete endpoint: pregnancies are corrected, not deleted | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:39` | Pasa (2026-12-09) |
| CP-221 | RF09–RF13 Embarazos y controles | lists ongoing pregnancies first, then by most recent FUM, with the number of controls | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:47` | Pasa (2026-12-09) |
| CP-222 | RF09–RF13 Embarazos y controles | filters by patient, status and risk | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:61` | Pasa (2026-12-09) |
| CP-223 | RF09–RF13 Embarazos y controles | validates the filters | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:72` | Pasa (2026-12-09) |
| CP-224 | RF09–RF13 Embarazos y controles | registers an ongoing pregnancy and calculates its FPP and current weeks | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:82` | Pasa (2026-12-09) |
| CP-225 | RF09–RF13 Embarazos y controles | rejects a second ongoing pregnancy for the same patient | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:96` | Pasa (2026-12-09) |
| CP-226 | RF09–RF13 Embarazos y controles | tells how to close the ongoing pregnancy, and warns when it is probably abandoned | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:105` | Pasa (2026-12-09) |
| CP-227 | RF09–RF13 Embarazos y controles | accepts a new pregnancy whose FUM is after the closing date of the previous one | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:117` | Pasa (2026-12-09) |
| CP-228 | RF09–RF13 Embarazos y controles | uses the FUM plus four weeks of a previous pregnancy without closing date | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:127` | Pasa (2026-12-09) |
| CP-229 | RF09–RF13 Embarazos y controles | rejects a past finished pregnancy that overlaps with the ongoing one | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:137` | Pasa (2026-12-09) |
| CP-230 | RF09–RF13 Embarazos y controles | allows registering a past finished pregnancy while another is ongoing | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:149` | Pasa (2026-12-09) |
| CP-231 | RF09–RF13 Embarazos y controles | keeps a single ongoing pregnancy in the database even if validation is bypassed | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:158` | Pasa (2026-12-09) |
| CP-232 | RF09–RF13 Embarazos y controles | rejects an ongoing pregnancy whose FUM is too old | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:164` | Pasa (2026-12-09) |
| CP-233 | RF09–RF13 Embarazos y controles | validates the fields in spanish | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:172` | Pasa (2026-12-09) |
| CP-234 | RF09–RF13 Embarazos y controles | closes an ongoing pregnancy with its reason and date, and audits it | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:187` | Pasa (2026-12-09) |
| CP-235 | RF09–RF13 Embarazos y controles | accepts every closing reason | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:204` | Pasa (2026-12-09) |
| CP-236 | RF09–RF13 Embarazos y controles | validates the reason, the date and the notes | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:213` | Pasa (2026-12-09) |
| CP-237 | RF09–RF13 Embarazos y controles | rejects a birth or loss later than the longest plausible gestation, but not an abandonment | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:231` | Pasa (2026-12-09) |
| CP-238 | RF09–RF13 Embarazos y controles | does not close a pregnancy twice | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:241` | Pasa (2026-12-09) |
| CP-239 | RF09–RF13 Embarazos y controles | is only for the physician | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:249` | Pasa (2026-12-09) |
| CP-240 | RF09–RF13 Embarazos y controles | shows the pregnancy with its controls in chronological order | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:258` | Pasa (2026-12-09) |
| CP-241 | RF09–RF13 Embarazos y controles | shows the pregnancy of a deleted patient | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:273` | Pasa (2026-12-09) |
| CP-242 | RF09–RF13 Embarazos y controles | corrects the FUM, recalculates the FPP and the weeks of the controls, and audits the change | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:285` | Pasa (2026-12-09) |
| CP-243 | RF09–RF13 Embarazos y controles | requires the reason and date when it finishes an ongoing pregnancy | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:304` | Pasa (2026-12-09) |
| CP-244 | RF09–RF13 Embarazos y controles | corrects the closure of a finished pregnancy and audits it | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:320` | Pasa (2026-12-09) |
| CP-245 | RF09–RF13 Embarazos y controles | reopens a pregnancy closed by mistake and clears its closure | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:333` | Pasa (2026-12-09) |
| CP-246 | RF09–RF13 Embarazos y controles | rejects closure data for an ongoing pregnancy | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:346` | Pasa (2026-12-09) |
| CP-247 | RF09–RF13 Embarazos y controles | does not reopen a pregnancy when the patient has another ongoing one | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:354` | Pasa (2026-12-09) |
| CP-248 | RF09–RF13 Embarazos y controles | rejects a FUM later than an existing control | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:364` | Pasa (2026-12-09) |
| CP-249 | RF09–RF13 Embarazos y controles | does not write an audit entry when nothing changes | `tests/Feature/Http/Controllers/PregnancyControllerTest.php:376` | Pasa (2026-12-09) |
| CP-250 | RF09–RF13 Embarazos y controles | lists the controls of the pregnancy in chronological order | `tests/Feature/Http/Controllers/PrenatalControlControllerTest.php:25` | Pasa (2026-12-09) |
| CP-251 | RF09–RF13 Embarazos y controles | answers 404 for a control of another pregnancy | `tests/Feature/Http/Controllers/PrenatalControlControllerTest.php:33` | Pasa (2026-12-09) |
| CP-252 | RF09–RF13 Embarazos y controles | registers a control and calculates the gestational age | `tests/Feature/Http/Controllers/PrenatalControlControllerTest.php:42` | Pasa (2026-12-09) |
| CP-253 | RF09–RF13 Embarazos y controles | uses today when no date is given | `tests/Feature/Http/Controllers/PrenatalControlControllerTest.php:63` | Pasa (2026-12-09) |
| CP-254 | RF09–RF13 Embarazos y controles | links a consultation of the patient and takes its date | `tests/Feature/Http/Controllers/PrenatalControlControllerTest.php:69` | Pasa (2026-12-09) |
| CP-255 | RF09–RF13 Embarazos y controles | rejects a consultation of another patient, already linked, or on another date | `tests/Feature/Http/Controllers/PrenatalControlControllerTest.php:78` | Pasa (2026-12-09) |
| CP-256 | RF09–RF13 Embarazos y controles | rejects a date before the FUM, in the future or beyond 45 weeks | `tests/Feature/Http/Controllers/PrenatalControlControllerTest.php:92` | Pasa (2026-12-09) |
| CP-257 | RF09–RF13 Embarazos y controles | rejects new controls for a closed pregnancy | `tests/Feature/Http/Controllers/PrenatalControlControllerTest.php:103` | Pasa (2026-12-09) |
| CP-258 | RF09–RF13 Embarazos y controles | rejects a control without any measurement or observation | `tests/Feature/Http/Controllers/PrenatalControlControllerTest.php:113` | Pasa (2026-12-09) |
| CP-259 | RF09–RF13 Embarazos y controles | validates the ranges of the measurements | `tests/Feature/Http/Controllers/PrenatalControlControllerTest.php:121` | Pasa (2026-12-09) |
| CP-260 | RF09–RF13 Embarazos y controles | requires the diastolic pressure to be lower than the systolic one | `tests/Feature/Http/Controllers/PrenatalControlControllerTest.php:129` | Pasa (2026-12-09) |
| CP-261 | RF09–RF13 Embarazos y controles | corrects the measurements and the date, recalculating the weeks and auditing the change | `tests/Feature/Http/Controllers/PrenatalControlControllerTest.php:136` | Pasa (2026-12-09) |
| CP-262 | RF09–RF13 Embarazos y controles | checks the pressure against the stored value | `tests/Feature/Http/Controllers/PrenatalControlControllerTest.php:151` | Pasa (2026-12-09) |
| CP-263 | RF09–RF13 Embarazos y controles | does not change the date of a control linked to a consultation | `tests/Feature/Http/Controllers/PrenatalControlControllerTest.php:158` | Pasa (2026-12-09) |
| CP-264 | RF09–RF13 Embarazos y controles | notifies the physician about an ongoing pregnancy past 44 weeks without an outcome | `tests/Feature/PregnancyWithoutClosureNotificationTest.php:20` | Pasa (2026-12-09) |
| CP-265 | RF09–RF13 Embarazos y controles | does not notify recent, closed or deleted-patient pregnancies | `tests/Feature/PregnancyWithoutClosureNotificationTest.php:46` | Pasa (2026-12-09) |
| CP-266 | RF09–RF13 Embarazos y controles | uses more than 44 weeks since the FUM as the threshold | `tests/Feature/PregnancyWithoutClosureNotificationTest.php:60` | Pasa (2026-12-09) |
| CP-267 | RF09–RF13 Embarazos y controles | does not notify the same pregnancy twice while it stays open | `tests/Feature/PregnancyWithoutClosureNotificationTest.php:69` | Pasa (2026-12-09) |
| CP-268 | RF09–RF13 Embarazos y controles | waits for an active physician before recording the notification | `tests/Feature/PregnancyWithoutClosureNotificationTest.php:79` | Pasa (2026-12-09) |
| CP-269 | RF09–RF13 Embarazos y controles | marks the pregnancy as probably abandoned in its resource | `tests/Feature/PregnancyWithoutClosureNotificationTest.php:88` | Pasa (2026-12-09) |
| CP-270 | RF09–RF13 Embarazos y controles | schedules the check daily | `tests/Feature/PregnancyWithoutClosureNotificationTest.php:97` | Pasa (2026-12-09) |
| CP-271 | RF10–RF13 Consultas | returns 401 when no token is provided | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:32` | Pasa (2026-12-09) |
| CP-272 | RF10–RF13 Consultas | returns 403 to the secretary and the administrator on every endpoint | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:36` | Pasa (2026-12-09) |
| CP-273 | RF10–RF13 Consultas | does not expose a delete endpoint: consultations are corrected, not deleted | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:49` | Pasa (2026-12-09) |
| CP-274 | RF10–RF13 Consultas | lists the patient\ | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:57` | Pasa (2026-12-09) |
| CP-275 | RF10–RF13 Consultas | paginates in a stable order | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:72` | Pasa (2026-12-09) |
| CP-276 | RF10–RF13 Consultas | filters by patient and period | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:85` | Pasa (2026-12-09) |
| CP-277 | RF10–RF13 Consultas | lets the physician read the history of a deleted patient | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:97` | Pasa (2026-12-09) |
| CP-278 | RF10–RF13 Consultas | still hides the history of a deleted patient from the secretary | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:109` | Pasa (2026-12-09) |
| CP-279 | RF10–RF13 Consultas | returns 404 for the history of a patient that does not exist | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:116` | Pasa (2026-12-09) |
| CP-280 | RF10–RF13 Consultas | registers a consultation by the current physician, dated today, with the ICD-10 code in upper case | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:124` | Pasa (2026-12-09) |
| CP-281 | RF10–RF13 Consultas | accepts ICD-10 codes with and without decimal part | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:138` | Pasa (2026-12-09) |
| CP-282 | RF10–RF13 Consultas | rejects malformed ICD-10 codes | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:151` | Pasa (2026-12-09) |
| CP-283 | RF10–RF13 Consultas | returns 422 with spanish messages when required fields are missing | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:159` | Pasa (2026-12-09) |
| CP-284 | RF10–RF13 Consultas | rejects a future date and a deleted patient | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:171` | Pasa (2026-12-09) |
| CP-285 | RF10–RF13 Consultas | links a scheduled appointment, marks it as attended and takes its date | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:185` | Pasa (2026-12-09) |
| CP-286 | RF10–RF13 Consultas | links an appointment already marked as attended without changing it | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:197` | Pasa (2026-12-09) |
| CP-287 | RF10–RF13 Consultas | rejects invalid appointment links | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:212` | Pasa (2026-12-09) |
| CP-288 | RF10–RF13 Consultas | returns 422 instead of 500 and rolls back the attended status when another request links the appointment first | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:242` | Pasa (2026-12-09) |
| CP-289 | RF10–RF13 Consultas | keeps showing the patient after it was deleted | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:268` | Pasa (2026-12-09) |
| CP-290 | RF10–RF13 Consultas | lets the author correct the clinical fields and records the change in the audit log | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:282` | Pasa (2026-12-09) |
| CP-291 | RF10–RF13 Consultas | ignores the patient, appointment and date, and logs nothing when nothing changes | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:306` | Pasa (2026-12-09) |
| CP-292 | RF10–RF13 Consultas | lets the author correct a consultation of a deleted patient | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:320` | Pasa (2026-12-09) |
| CP-293 | RF10–RF13 Consultas | returns 403 to a physician who is not the author | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:333` | Pasa (2026-12-09) |
| CP-294 | RF10–RF13 Consultas | returns 422 when a required field is emptied or the ICD-10 code is malformed | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:343` | Pasa (2026-12-09) |
| CP-295 | RF10–RF13 Consultas | does not save the change when the audit entry cannot be written | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:354` | Pasa (2026-12-09) |
| CP-296 | RF10–RF13 Consultas | rolls back the audit entry when saving the consultation fails | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:367` | Pasa (2026-12-09) |
| CP-297 | RF10–RF13 Consultas | creates the consultation and its prenatal control together | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:389` | Pasa (2026-12-09) |
| CP-298 | RF10–RF13 Consultas | takes the appointment date for the control | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:404` | Pasa (2026-12-09) |
| CP-299 | RF10–RF13 Consultas | rejects a control when the patient has no ongoing pregnancy | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:417` | Pasa (2026-12-09) |
| CP-300 | RF10–RF13 Consultas | rejects a diastolic pressure not lower than the systolic | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:428` | Pasa (2026-12-09) |
| CP-301 | RF10–RF13 Consultas | validates the measurement ranges | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:435` | Pasa (2026-12-09) |
| CP-302 | RF10–RF13 Consultas | rolls back everything when the date is outside the pregnancy | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:442` | Pasa (2026-12-09) |
| CP-303 | RF10–RF13 Consultas | keeps the appointment scheduled when the control is rejected | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:452` | Pasa (2026-12-09) |
| CP-304 | RF10–RF13 Consultas | rejects an empty control | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:466` | Pasa (2026-12-09) |
| CP-305 | RF10–RF13 Consultas | keeps working without control_prenatal | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:478` | Pasa (2026-12-09) |
| CP-306 | RF10–RF13 Consultas | shows the linked control in the consultation detail | `tests/Feature/Http/Controllers/ConsultationControllerTest.php:486` | Pasa (2026-12-09) |
| CP-307 | RF10–RF13 Consultas y embarazos (fechas) | rejects a FUM before 1900 | `tests/Feature/Http/Controllers/ClinicalDateRulesTest.php:15` | Pasa (2026-12-09) |
| CP-308 | RF10–RF13 Consultas y embarazos (fechas) | rejects a prenatal control or a consultation dated before 1900 | `tests/Feature/Http/Controllers/ClinicalDateRulesTest.php:21` | Pasa (2026-12-09) |
| CP-309 | RF10–RF13 Consultas y embarazos (fechas) | refuses a prenatal control for a deleted patient | `tests/Feature/Http/Controllers/ClinicalDateRulesTest.php:36` | Pasa (2026-12-09) |
| CP-310 | RF10–RF13 Consultas y embarazos (fechas) | names the fields in Spanish in the validation messages | `tests/Feature/Http/Controllers/ClinicalDateRulesTest.php:45` | Pasa (2026-12-09) |
| CP-311 | RF14 y RF26–RF27 Horarios libres | returns 401 when no token is provided | `tests/Feature/Http/Controllers/AvailableSlotControllerTest.php:13` | Pasa (2026-12-09) |
| CP-312 | RF14 y RF26–RF27 Horarios libres | returns the free slots of the day | `tests/Feature/Http/Controllers/AvailableSlotControllerTest.php:17` | Pasa (2026-12-09) |
| CP-313 | RF14 y RF26–RF27 Horarios libres | frees the range of the appointment being edited | `tests/Feature/Http/Controllers/AvailableSlotControllerTest.php:32` | Pasa (2026-12-09) |
| CP-314 | RF14 y RF26–RF27 Horarios libres | returns no slots and the reason when the clinic does not attend | `tests/Feature/Http/Controllers/AvailableSlotControllerTest.php:41` | Pasa (2026-12-09) |
| CP-315 | RF14 y RF26–RF27 Horarios libres | returns 422 without a valid date | `tests/Feature/Http/Controllers/AvailableSlotControllerTest.php:51` | Pasa (2026-12-09) |
| CP-316 | RF14 y RF26–RF27 Horarios libres | answers the free slots of a day with a partial block and no appointments (B-22) | `tests/Feature/Http/Controllers/AvailableSlotControllerTest.php:59` | Pasa (2026-12-09) |
| CP-317 | RF14 y RF26–RF27 Horarios libres | accepts a free slot inside business hours | `tests/Feature/Services/AgendaServiceTest.php:25` | Pasa (2026-12-09) |
| CP-318 | RF14 y RF26–RF27 Horarios libres | rejects dates and times in the past | `tests/Feature/Services/AgendaServiceTest.php:35` | Pasa (2026-12-09) |
| CP-319 | RF14 y RF26–RF27 Horarios libres | rejects days without business hours | `tests/Feature/Services/AgendaServiceTest.php:42` | Pasa (2026-12-09) |
| CP-320 | RF14 y RF26–RF27 Horarios libres | rejects times outside the shifts or appointments that would end after closing | `tests/Feature/Services/AgendaServiceTest.php:46` | Pasa (2026-12-09) |
| CP-321 | RF14 y RF26–RF27 Horarios libres | rejects a fully blocked day with its reason | `tests/Feature/Services/AgendaServiceTest.php:53` | Pasa (2026-12-09) |
| CP-322 | RF14 y RF26–RF27 Horarios libres | rejects any day inside a multi-day block | `tests/Feature/Services/AgendaServiceTest.php:59` | Pasa (2026-12-09) |
| CP-323 | RF14 y RF26–RF27 Horarios libres | rejects only the blocked hours of a partial block | `tests/Feature/Services/AgendaServiceTest.php:66` | Pasa (2026-12-09) |
| CP-324 | RF14 y RF26–RF27 Horarios libres | rejects an appointment overlapping another scheduled one | `tests/Feature/Services/AgendaServiceTest.php:73` | Pasa (2026-12-09) |
| CP-325 | RF14 y RF26–RF27 Horarios libres | ignores cancelled appointments and the appointment being rescheduled | `tests/Feature/Services/AgendaServiceTest.php:79` | Pasa (2026-12-09) |
| CP-326 | RF14 y RF26–RF27 Horarios libres | accepts any range that fits in a shift, down to the minimum duration | `tests/Feature/Services/AgendaServiceTest.php:89` | Pasa (2026-12-09) |
| CP-327 | RF14 y RF26–RF27 Horarios libres | rejects an appointment that goes past the end of its shift | `tests/Feature/Services/AgendaServiceTest.php:97` | Pasa (2026-12-09) |
| CP-328 | RF14 y RF26–RF27 Horarios libres | rejects a range that crosses a partial block | `tests/Feature/Services/AgendaServiceTest.php:104` | Pasa (2026-12-09) |
| CP-329 | RF14 y RF26–RF27 Horarios libres | rejects a long appointment that runs into another one | `tests/Feature/Services/AgendaServiceTest.php:112` | Pasa (2026-12-09) |
| CP-330 | RF14 y RF26–RF27 Horarios libres | returns the shifts minus appointments, partial blocks and the past | `tests/Feature/Services/AgendaServiceTest.php:122` | Pasa (2026-12-09) |
| CP-331 | RF14 y RF26–RF27 Horarios libres | counts the ignored appointment as free | `tests/Feature/Services/AgendaServiceTest.php:135` | Pasa (2026-12-09) |
| CP-332 | RF14 y RF26–RF27 Horarios libres | lists every 15 minute start that leaves at least 15 free minutes | `tests/Feature/Services/AgendaServiceTest.php:144` | Pasa (2026-12-09) |
| CP-333 | RF14 y RF26–RF27 Horarios libres | excludes taken ranges, partially blocked hours and past times | `tests/Feature/Services/AgendaServiceTest.php:151` | Pasa (2026-12-09) |
| CP-334 | RF14 y RF26–RF27 Horarios libres | returns no slots for closed, blocked or past days | `tests/Feature/Services/AgendaServiceTest.php:162` | Pasa (2026-12-09) |
| CP-335 | RF14 y RF26–RF27 Horarios libres | returns the scheduled appointments inside the block | `tests/Feature/Services/AgendaServiceTest.php:170` | Pasa (2026-12-09) |
| CP-336 | RF14 y RF26–RF27 Horarios libres | leaves out appointments that already ended, comparing the date and the time in Guayaquil | `tests/Feature/Services/AgendaServiceTest.php:179` | Pasa (2026-12-09) |
| CP-337 | RF14–RF18 Citas | returns 401 when no token is provided | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:21` | Pasa (2026-12-09) |
| CP-338 | RF14–RF18 Citas | returns 403 when an admin lists appointments | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:25` | Pasa (2026-12-09) |
| CP-339 | RF14–RF18 Citas | filters by date, status and patient | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:32` | Pasa (2026-12-09) |
| CP-340 | RF14–RF18 Citas | orders by date and time | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:47` | Pasa (2026-12-09) |
| CP-341 | RF14–RF18 Citas | sorts by date descending, most recent first | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:58` | Pasa (2026-12-09) |
| CP-342 | RF14–RF18 Citas | sorts by status in both directions with date and time as tiebreakers | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:70` | Pasa (2026-12-09) |
| CP-343 | RF14–RF18 Citas | paginates appointments of the same slot in a stable order | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:85` | Pasa (2026-12-09) |
| CP-344 | RF14–RF18 Citas | returns 422 when the sort value is not allowed | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:94` | Pasa (2026-12-09) |
| CP-345 | RF14–RF18 Citas | returns the appointments, blocks and business hours of the range | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:102` | Pasa (2026-12-09) |
| CP-346 | RF14–RF18 Citas | returns 422 when the range is missing or longer than 62 days | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:122` | Pasa (2026-12-09) |
| CP-347 | RF14–RF18 Citas | schedules an appointment registered by the current user | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:134` | Pasa (2026-12-09) |
| CP-348 | RF14–RF18 Citas | returns 422 with the reason when the slot is not bookable | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:159` | Pasa (2026-12-09) |
| CP-349 | RF14–RF18 Citas | returns 422 when required fields are missing or the patient was deleted | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:179` | Pasa (2026-12-09) |
| CP-350 | RF14–RF18 Citas | returns 422 instead of 500 when another booking takes the slot first | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:193` | Pasa (2026-12-09) |
| CP-351 | RF14–RF18 Citas | returns 422 when a concurrent booking overlaps only part of the range | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:214` | Pasa (2026-12-09) |
| CP-352 | RF14–RF18 Citas | returns 403 when the physician schedules an appointment | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:235` | Pasa (2026-12-09) |
| CP-353 | RF14–RF18 Citas | rejects an appointment that runs into a partial block | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:244` | Pasa (2026-12-09) |
| CP-354 | RF14–RF18 Citas | lets an appointment be lengthened or moved over its own range | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:253` | Pasa (2026-12-09) |
| CP-355 | RF14–RF18 Citas | stores the consultation type and only accepts active ones | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:267` | Pasa (2026-12-09) |
| CP-356 | RF14–RF18 Citas | keeps a type deactivated after the appointment was booked | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:282` | Pasa (2026-12-09) |
| CP-357 | RF14–RF18 Citas | returns the appointment with the patient and who scheduled it | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:293` | Pasa (2026-12-09) |
| CP-358 | RF14–RF18 Citas | reschedules to a free slot | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:305` | Pasa (2026-12-09) |
| CP-359 | RF14–RF18 Citas | allows changing only the time of the same day, including its own slot | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:315` | Pasa (2026-12-09) |
| CP-360 | RF14–RF18 Citas | returns 422 when rescheduling into a blocked day | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:323` | Pasa (2026-12-09) |
| CP-361 | RF14–RF18 Citas | returns 422 when the appointment is no longer scheduled | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:333` | Pasa (2026-12-09) |
| CP-362 | RF14–RF18 Citas | cancels a future appointment and frees its slot | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:344` | Pasa (2026-12-09) |
| CP-363 | RF14–RF18 Citas | lets the physician mark today\ | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:356` | Pasa (2026-12-09) |
| CP-364 | RF14–RF18 Citas | returns 422 for invalid transitions | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:366` | Pasa (2026-12-09) |
| CP-365 | RF14–RF18 Citas | returns 403 when an admin changes the status | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:381` | Pasa (2026-12-09) |
| CP-366 | RF14–RF18 Citas | tells the physician which appointments already have a consultation | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:392` | Pasa (2026-12-09) |
| CP-367 | RF14–RF18 Citas | includes the consultation id in the appointment detail and after a status change for the physician | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:408` | Pasa (2026-12-09) |
| CP-368 | RF14–RF18 Citas | ignores a consultation that was soft deleted | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:424` | Pasa (2026-12-09) |
| CP-369 | RF14–RF18 Citas | omits the field for the secretary in every appointment endpoint | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:432` | Pasa (2026-12-09) |
| CP-370 | RF14–RF18 Citas | loads the consultations with a fixed number of queries | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:444` | Pasa (2026-12-09) |
| CP-371 | RF14–RF18 Citas | does not expose a delete endpoint: appointments are cancelled | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:470` | Pasa (2026-12-09) |
| CP-372 | RF14–RF18 Citas | keeps business hours as the only source of the agenda | `tests/Feature/Http/Controllers/AppointmentControllerTest.php:477` | Pasa (2026-12-09) |
| CP-373 | RF14–RF18 Citas | allows marking as attended an appointment of today that has already started | `tests/Feature/Http/Controllers/AppointmentStatusTimeTest.php:12` | Pasa (2026-12-09) |
| CP-374 | RF14–RF18 Citas | refuses marking as attended or no-show an appointment of today that has not started | `tests/Feature/Http/Controllers/AppointmentStatusTimeTest.php:18` | Pasa (2026-12-09) |
| CP-375 | RF14–RF18 Citas | still allows cancelling an appointment of today before it starts | `tests/Feature/Http/Controllers/AppointmentStatusTimeTest.php:28` | Pasa (2026-12-09) |
| CP-376 | RF14–RF18 Citas | lists the pending appointments the agenda no longer allows, with the reason | `tests/Feature/Http/Controllers/ToRescheduleTest.php:24` | Pasa (2026-12-09) |
| CP-377 | RF14–RF18 Citas | forbids the admin | `tests/Feature/Http/Controllers/ToRescheduleTest.php:38` | Pasa (2026-12-09) |
| CP-378 | RF14–RF18 Citas | drops an appointment once it is rescheduled or cancelled | `tests/Feature/Http/Controllers/ToRescheduleTest.php:44` | Pasa (2026-12-09) |
| CP-379 | RF14–RF18 Citas (aviso al médico) | notifies only the active physician when the secretary books an appointment | `tests/Feature/AppointmentCreatedNotificationTest.php:19` | Pasa (2026-12-09) |
| CP-380 | RF14–RF18 Citas (aviso al médico) | lets the physician read the appointment notification | `tests/Feature/AppointmentCreatedNotificationTest.php:39` | Pasa (2026-12-09) |
| CP-381 | RF14–RF18 Citas (aviso al médico) | notifies the physician when the secretary reschedules an appointment | `tests/Feature/AppointmentCreatedNotificationTest.php:58` | Pasa (2026-12-09) |
| CP-382 | RF14–RF18 Citas (aviso al médico) | does not notify when the secretary only edits the notes | `tests/Feature/AppointmentCreatedNotificationTest.php:68` | Pasa (2026-12-09) |
| CP-383 | RF14–RF18 Citas (aviso al médico) | does not notify when there is no active physician | `tests/Feature/AppointmentCreatedNotificationTest.php:77` | Pasa (2026-12-09) |
| CP-384 | RF19–RF21 Pagos | returns 401 when no token is provided | `tests/Feature/Http/Controllers/PaymentControllerTest.php:34` | Pasa (2026-12-09) |
| CP-385 | RF19–RF21 Pagos | lets the administrator read the cash closing totals, but not the payments, receipts nor change them | `tests/Feature/Http/Controllers/PaymentControllerTest.php:39` | Pasa (2026-12-09) |
| CP-386 | RF19–RF21 Pagos | returns 403 to the physician on every payment endpoint | `tests/Feature/Http/Controllers/PaymentControllerTest.php:54` | Pasa (2026-12-09) |
| CP-387 | RF19–RF21 Pagos | does not expose update or delete: payments are voided, never edited | `tests/Feature/Http/Controllers/PaymentControllerTest.php:67` | Pasa (2026-12-09) |
| CP-388 | RF19–RF21 Pagos | registers a cash payment as paid with the next receipt number | `tests/Feature/Http/Controllers/PaymentControllerTest.php:77` | Pasa (2026-12-09) |
| CP-389 | RF19–RF21 Pagos | registers a transfer as pending until it is confirmed | `tests/Feature/Http/Controllers/PaymentControllerTest.php:95` | Pasa (2026-12-09) |
| CP-390 | RF19–RF21 Pagos | rejects an amount above the price of the service but accepts the price and a discount | `tests/Feature/Http/Controllers/PaymentControllerTest.php:107` | Pasa (2026-12-09) |
| CP-391 | RF19–RF21 Pagos | requires the receipt reference of a transfer | `tests/Feature/Http/Controllers/PaymentControllerTest.php:120` | Pasa (2026-12-09) |
| CP-392 | RF19–RF21 Pagos | rejects invalid payments | `tests/Feature/Http/Controllers/PaymentControllerTest.php:128` | Pasa (2026-12-09) |
| CP-393 | RF19–RF21 Pagos | rejects an inactive service and a deleted patient | `tests/Feature/Http/Controllers/PaymentControllerTest.php:142` | Pasa (2026-12-09) |
| CP-394 | RF19–RF21 Pagos | links the payment to a consultation of the same patient only | `tests/Feature/Http/Controllers/PaymentControllerTest.php:154` | Pasa (2026-12-09) |
| CP-395 | RF19–RF21 Pagos | links the payment to the consultation of an attended appointment of the patient | `tests/Feature/Http/Controllers/PaymentControllerTest.php:166` | Pasa (2026-12-09) |
| CP-396 | RF19–RF21 Pagos | never reuses the number of a voided payment | `tests/Feature/Http/Controllers/PaymentControllerTest.php:190` | Pasa (2026-12-09) |
| CP-397 | RF19–RF21 Pagos | keeps receipt numbers unique in the database | `tests/Feature/Http/Controllers/PaymentControllerTest.php:200` | Pasa (2026-12-09) |
| CP-398 | RF19–RF21 Pagos | confirms a pending transfer and records who did it | `tests/Feature/Http/Controllers/PaymentControllerTest.php:209` | Pasa (2026-12-09) |
| CP-399 | RF19–RF21 Pagos | returns 409 for a payment that is not a pending transfer | `tests/Feature/Http/Controllers/PaymentControllerTest.php:221` | Pasa (2026-12-09) |
| CP-400 | RF19–RF21 Pagos | voids a payment with its reason, keeping who and when | `tests/Feature/Http/Controllers/PaymentControllerTest.php:232` | Pasa (2026-12-09) |
| CP-401 | RF19–RF21 Pagos | requires a reason | `tests/Feature/Http/Controllers/PaymentControllerTest.php:244` | Pasa (2026-12-09) |
| CP-402 | RF19–RF21 Pagos | returns 409 when the payment is already voided | `tests/Feature/Http/Controllers/PaymentControllerTest.php:254` | Pasa (2026-12-09) |
| CP-403 | RF19–RF21 Pagos | lists the most recent first and filters by patient, state, method and period | `tests/Feature/Http/Controllers/PaymentControllerTest.php:265` | Pasa (2026-12-09) |
| CP-404 | RF19–RF21 Pagos | searches by patient name or receipt number | `tests/Feature/Http/Controllers/PaymentControllerTest.php:276` | Pasa (2026-12-09) |
| CP-405 | RF19–RF21 Pagos | returns the receipt as an inline PDF named after its number | `tests/Feature/Http/Controllers/PaymentControllerTest.php:288` | Pasa (2026-12-09) |
| CP-406 | RF19–RF21 Pagos | prints a receipt, never an invoice, and marks it when voided | `tests/Feature/Http/Controllers/PaymentControllerTest.php:299` | Pasa (2026-12-09) |
| CP-407 | RF19–RF21 Pagos | warns on the receipt of a pending transfer | `tests/Feature/Http/Controllers/PaymentControllerTest.php:313` | Pasa (2026-12-09) |
| CP-408 | RF19–RF21 Pagos | lists the catalog with prices, optionally only the active ones | `tests/Feature/Http/Controllers/PaymentControllerTest.php:323` | Pasa (2026-12-09) |
| CP-409 | RF19–RF21 Pagos | stores the database checks: a cash payment is never pending and a transfer needs its reference | `tests/Feature/Http/Controllers/PaymentControllerTest.php:335` | Pasa (2026-12-09) |
| CP-410 | RF19–RF21 Pagos y cierre de caja | totals the day by method and leaves voided payments apart | `tests/Feature/Http/Controllers/CashClosingTest.php:14` | Pasa (2026-12-09) |
| CP-411 | RF19–RF21 Pagos y cierre de caja | closes a past day and rejects a future one | `tests/Feature/Http/Controllers/CashClosingTest.php:34` | Pasa (2026-12-09) |
| CP-412 | RF19–RF21 Pagos y cierre de caja | returns zero totals for a day without payments | `tests/Feature/Http/Controllers/CashClosingTest.php:43` | Pasa (2026-12-09) |
| CP-413 | RF19–RF21 Pagos y cierre de caja | shows the physician whether each consultation was paid | `tests/Feature/Http/Controllers/CashClosingTest.php:50` | Pasa (2026-12-09) |
| CP-414 | RF19–RF21 Pagos y cierre de caja | closes the till with a snapshot of the totals and flags later changes | `tests/Feature/Http/Controllers/CashClosingTest.php:65` | Pasa (2026-12-09) |
| CP-415 | RF19–RF21 Pagos y cierre de caja | closes a past day but not a future one | `tests/Feature/Http/Controllers/CashClosingTest.php:91` | Pasa (2026-12-09) |
| CP-416 | RF19–RF21 Pagos y cierre de caja | lets only the secretary close the till | `tests/Feature/Http/Controllers/CashClosingTest.php:100` | Pasa (2026-12-09) |
| CP-417 | RF19–RF21 Pagos y cierre de caja | prints the cash closing of the day as a PDF | `tests/Feature/Http/Controllers/CashClosingTest.php:107` | Pasa (2026-12-09) |
| CP-418 | RF22 Reporte de pacientes | reports the patients registered in a month day by day up to today | `tests/Feature/Http/Controllers/PatientsReportTest.php:14` | Pasa (2026-12-09) |
| CP-419 | RF22 Reporte de pacientes | reports the patients of a year month by month | `tests/Feature/Http/Controllers/PatientsReportTest.php:32` | Pasa (2026-12-09) |
| CP-420 | RF22 Reporte de pacientes | distributes the active patients by marital status and age without leaking personal data | `tests/Feature/Http/Controllers/PatientsReportTest.php:47` | Pasa (2026-12-09) |
| CP-421 | RF22 Reporte de pacientes | answers a month without registrations with zeros and every category | `tests/Feature/Http/Controllers/PatientsReportTest.php:64` | Pasa (2026-12-09) |
| CP-422 | RF22 Reporte de pacientes | validates the period of the report | `tests/Feature/Http/Controllers/PatientsReportTest.php:73` | Pasa (2026-12-09) |
| CP-423 | RF22 Reporte de pacientes | lets every role see the report and print it | `tests/Feature/Http/Controllers/PatientsReportTest.php:84` | Pasa (2026-12-09) |
| CP-424 | RF22 Reporte de pacientes | leaves out the days without registrations from the PDF when asked | `tests/Feature/Http/Controllers/PatientsReportTest.php:94` | Pasa (2026-12-09) |
| CP-425 | RF22 Reporte de pacientes | requires a session | `tests/Feature/Http/Controllers/PatientsReportTest.php:114` | Pasa (2026-12-09) |
| CP-426 | RF23 Reporte de citas | reports the appointments of a month per day and per state up to the end of the month | `tests/Feature/Http/Controllers/AppointmentsReportTest.php:29` | Pasa (2026-12-09) |
| CP-427 | RF23 Reporte de citas | reports the appointments of a year month by month | `tests/Feature/Http/Controllers/AppointmentsReportTest.php:51` | Pasa (2026-12-09) |
| CP-428 | RF23 Reporte de citas | computes the no-show rate only over the resolved appointments | `tests/Feature/Http/Controllers/AppointmentsReportTest.php:66` | Pasa (2026-12-09) |
| CP-429 | RF23 Reporte de citas | leaves the no-show rate empty when nothing was resolved | `tests/Feature/Http/Controllers/AppointmentsReportTest.php:79` | Pasa (2026-12-09) |
| CP-430 | RF23 Reporte de citas | breaks the appointments down by consultation type | `tests/Feature/Http/Controllers/AppointmentsReportTest.php:92` | Pasa (2026-12-09) |
| CP-431 | RF23 Reporte de citas | does not list patients nor appointments | `tests/Feature/Http/Controllers/AppointmentsReportTest.php:111` | Pasa (2026-12-09) |
| CP-432 | RF23 Reporte de citas | validates the period of the report and accepts a month still to come | `tests/Feature/Http/Controllers/AppointmentsReportTest.php:120` | Pasa (2026-12-09) |
| CP-433 | RF23 Reporte de citas | accepts the months ahead because appointments are scheduled in advance | `tests/Feature/Http/Controllers/AppointmentsReportTest.php:130` | Pasa (2026-12-09) |
| CP-434 | RF23 Reporte de citas | lets every role see the report and print it | `tests/Feature/Http/Controllers/AppointmentsReportTest.php:139` | Pasa (2026-12-09) |
| CP-435 | RF23 Reporte de citas | leaves out the days without appointments from the PDF when asked | `tests/Feature/Http/Controllers/AppointmentsReportTest.php:149` | Pasa (2026-12-09) |
| CP-436 | RF23 Reporte de citas | requires a session | `tests/Feature/Http/Controllers/AppointmentsReportTest.php:169` | Pasa (2026-12-09) |
| CP-437 | RF24 Reporte de pagos | reports the income of a month day by day up to today | `tests/Feature/Http/Controllers/ReportControllerTest.php:15` | Pasa (2026-12-09) |
| CP-438 | RF24 Reporte de pagos | reports the income of a year month by month | `tests/Feature/Http/Controllers/ReportControllerTest.php:47` | Pasa (2026-12-09) |
| CP-439 | RF24 Reporte de pagos | validates the period of the report | `tests/Feature/Http/Controllers/ReportControllerTest.php:63` | Pasa (2026-12-09) |
| CP-440 | RF24 Reporte de pagos | lets the administrator and the physician see the income report and print it | `tests/Feature/Http/Controllers/ReportControllerTest.php:74` | Pasa (2026-12-09) |
| CP-441 | RF24 Reporte de pagos | keeps the income report from the secretary, who sees the payments themselves (B-08) | `tests/Feature/Http/Controllers/ReportControllerTest.php:84` | Pasa (2026-12-09) |
| CP-442 | RF24 Reporte de pagos | leaves out the days without payments from the PDF when asked | `tests/Feature/Http/Controllers/ReportControllerTest.php:91` | Pasa (2026-12-09) |
| CP-443 | RF24 Reporte de pagos | requires a session | `tests/Feature/Http/Controllers/ReportControllerTest.php:111` | Pasa (2026-12-09) |
| CP-444 | RF25 Resumen de actividad (dashboard) | summarizes today, the month and the last six months | `tests/Feature/Http/Controllers/DashboardControllerTest.php:13` | Pasa (2026-12-09) |
| CP-445 | RF25 Resumen de actividad (dashboard) | keeps the secretary out of the income summary (B-08) | `tests/Feature/Http/Controllers/DashboardControllerTest.php:53` | Pasa (2026-12-09) |
| CP-446 | RF25 Resumen de actividad (dashboard) | shows zeros and empty lists for a day and a month without activity | `tests/Feature/Http/Controllers/DashboardControllerTest.php:59` | Pasa (2026-12-09) |
| CP-447 | RF26 Horario de atención | returns 401 when no token is provided | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:18` | Pasa (2026-12-09) |
| CP-448 | RF26 Horario de atención | lists the shifts ordered by weekday to the secretary | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:22` | Pasa (2026-12-09) |
| CP-449 | RF26 Horario de atención | creates a second shift on the same day | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:34` | Pasa (2026-12-09) |
| CP-450 | RF26 Horario de atención | allows up to the maximum of shifts per day and rejects one more | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:46` | Pasa (2026-12-09) |
| CP-451 | RF26 Horario de atención | returns 422 for overlapping shifts on the same day | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:59` | Pasa (2026-12-09) |
| CP-452 | RF26 Horario de atención | accepts a shift that starts exactly when another ends | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:74` | Pasa (2026-12-09) |
| CP-453 | RF26 Horario de atención | returns 422 for an invalid weekday or an end before the start | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:81` | Pasa (2026-12-09) |
| CP-454 | RF26 Horario de atención | updates a shift without counting it against itself | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:92` | Pasa (2026-12-09) |
| CP-455 | RF26 Horario de atención | deletes a shift | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:102` | Pasa (2026-12-09) |
| CP-456 | RF26 Horario de atención | returns 403 when the secretary changes the business hours | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:113` | Pasa (2026-12-09) |
| CP-457 | RF26 Horario de atención | returns on delete only the scheduled appointments that the shift covered | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:131` | Pasa (2026-12-09) |
| CP-458 | RF26 Horario de atención | does not report appointments that had already passed | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:145` | Pasa (2026-12-09) |
| CP-459 | RF26 Horario de atención | does not repeat appointments that were already outside the business hours | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:158` | Pasa (2026-12-09) |
| CP-460 | RF26 Horario de atención | returns on update the appointments left out when the hours change on the same day | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:167` | Pasa (2026-12-09) |
| CP-461 | RF26 Horario de atención | returns no appointments when the update keeps them inside the shift | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:180` | Pasa (2026-12-09) |
| CP-462 | RF26 Horario de atención | checks the previous weekday when the shift moves to another day | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:189` | Pasa (2026-12-09) |
| CP-463 | RF26 Horario de atención | filters the appointment by role on update and delete | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:202` | Pasa (2026-12-09) |
| CP-464 | RF26 Horario de atención | sends the physician the complete appointment | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:217` | Pasa (2026-12-09) |
| CP-465 | RF26 Horario de atención | returns 403 when the secretary updates a shift | `tests/Feature/Http/Controllers/BusinessHourControllerTest.php:228` | Pasa (2026-12-09) |
| CP-466 | RF27 Días no laborables | returns 401 when no token is provided | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:14` | Pasa (2026-12-09) |
| CP-467 | RF27 Días no laborables | lists current and future blocks to the secretary | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:19` | Pasa (2026-12-09) |
| CP-468 | RF27 Días no laborables | filters by date range | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:30` | Pasa (2026-12-09) |
| CP-469 | RF27 Días no laborables | creates a full-day block registered by the current user | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:43` | Pasa (2026-12-09) |
| CP-470 | RF27 Días no laborables | creates the block anyway and returns the scheduled appointments to reschedule | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:53` | Pasa (2026-12-09) |
| CP-471 | RF27 Días no laborables | returns 422 for past dates, inverted ranges or a single hour | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:76` | Pasa (2026-12-09) |
| CP-472 | RF27 Días no laborables | returns 403 when the secretary creates a block | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:93` | Pasa (2026-12-09) |
| CP-473 | RF27 Días no laborables | turns a partial block into a full-day one and reports the newly affected appointments | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:104` | Pasa (2026-12-09) |
| CP-474 | RF27 Días no laborables | returns 403 when the secretary updates a block | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:115` | Pasa (2026-12-09) |
| CP-475 | RF27 Días no laborables | sends the administrator only the id, date and time | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:145` | Pasa (2026-12-09) |
| CP-476 | RF27 Días no laborables | sends the physician the reason and the patient | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:162` | Pasa (2026-12-09) |
| CP-477 | RF27 Días no laborables | returns the pending appointments in order to the secretary, with no limit on how far ahead | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:179` | Pasa (2026-12-09) |
| CP-478 | RF27 Días no laborables | leaves out past appointments of a block already in progress | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:195` | Pasa (2026-12-09) |
| CP-479 | RF27 Días no laborables | applies the hours of a partial block | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:207` | Pasa (2026-12-09) |
| CP-480 | RF27 Días no laborables | includes appointments of a deleted patient so they are not lost | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:219` | Pasa (2026-12-09) |
| CP-481 | RF27 Días no laborables | returns 403 to the administrator without revealing the appointments | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:231` | Pasa (2026-12-09) |
| CP-482 | RF27 Días no laborables | returns 401 without a token and 404 for an unknown block | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:242` | Pasa (2026-12-09) |
| CP-483 | RF27 Días no laborables | removes the block and reopens the day | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:254` | Pasa (2026-12-09) |
| CP-484 | RF27 Días no laborables | returns 403 when the secretary deletes a block | `tests/Feature/Http/Controllers/ScheduleBlockControllerTest.php:263` | Pasa (2026-12-09) |
| CP-485 | RF27 Días no laborables | accepts an absence of exactly one month and rejects a longer one | `tests/Feature/Http/Controllers/ScheduleBlockPanelsTest.php:20` | Pasa (2026-12-09) |
| CP-486 | RF27 Días no laborables | also applies when editing an absence, but never to the admin closures | `tests/Feature/Http/Controllers/ScheduleBlockPanelsTest.php:30` | Pasa (2026-12-09) |
| CP-487 | RF27 Días no laborables | exposes the limit to the frontend | `tests/Feature/Http/Controllers/ScheduleBlockPanelsTest.php:41` | Pasa (2026-12-09) |
| CP-488 | RF27 Días no laborables | gives the secretary the physician absences of today, the next 7 days or the current month | `tests/Feature/Http/Controllers/ScheduleBlockPanelsTest.php:52` | Pasa (2026-12-09) |
| CP-489 | RF27 Días no laborables | returns only the current month by default and the requested period forwards | `tests/Feature/Http/Controllers/ScheduleBlockPanelsTest.php:67` | Pasa (2026-12-09) |
| CP-490 | RF27 Días no laborables | returns every closure with estado=todos: current and upcoming first, then the history | `tests/Feature/Http/Controllers/ScheduleBlockPanelsTest.php:81` | Pasa (2026-12-09) |
| CP-491 | RF27 Días no laborables | paginates on the server | `tests/Feature/Http/Controllers/ScheduleBlockPanelsTest.php:92` | Pasa (2026-12-09) |
| CP-492 | RF27 Días no laborables | picks the first period with closures, or the first one when there are none | `tests/Feature/Http/Controllers/ScheduleBlockPanelsTest.php:105` | Pasa (2026-12-09) |
| CP-493 | RF27 Días no laborables | moves the secretary absences from day to week to month | `tests/Feature/Http/Controllers/ScheduleBlockPanelsTest.php:118` | Pasa (2026-12-09) |
| CP-494 | RF27 Días no laborables | requires the candidate periods | `tests/Feature/Http/Controllers/ScheduleBlockPanelsTest.php:128` | Pasa (2026-12-09) |
| CP-495 | RF27 Días no laborables | lists only their own current absences, and their history backwards by period | `tests/Feature/Http/Controllers/ScheduleBlockPanelsTest.php:136` | Pasa (2026-12-09) |
| CP-496 | RF27 Días no laborables | lets the admin search all physician absences only when asked | `tests/Feature/Http/Controllers/ScheduleBlockPanelsTest.php:152` | Pasa (2026-12-09) |
| CP-497 | RF27 Días no laborables | reads the appointments of the page in one query, whatever the number of blocks | `tests/Feature/Http/Controllers/ScheduleBlockQueryCountTest.php:38` | Pasa (2026-12-09) |
| CP-498 | RF27 Días no laborables | makes the admin create clinic closures and the physician create absences | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:20` | Pasa (2026-12-09) |
| CP-499 | RF27 Días no laborables | rejects a type that does not belong to the role | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:34` | Pasa (2026-12-09) |
| CP-500 | RF27 Días no laborables | does not let the secretary create anything | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:46` | Pasa (2026-12-09) |
| CP-501 | RF27 Días no laborables | does not accept hours in a clinic closure | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:53` | Pasa (2026-12-09) |
| CP-502 | RF27 Días no laborables | does not let the admin edit, delete or end the physician absences | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:64` | Pasa (2026-12-09) |
| CP-503 | RF27 Días no laborables | does not let the physician change the clinic closures | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:74` | Pasa (2026-12-09) |
| CP-504 | RF27 Días no laborables | deletes an upcoming block | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:83` | Pasa (2026-12-09) |
| CP-505 | RF27 Días no laborables | does not delete a block in progress | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:91` | Pasa (2026-12-09) |
| CP-506 | RF27 Días no laborables | keeps a past block as history | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:101` | Pasa (2026-12-09) |
| CP-507 | RF27 Días no laborables | does not let a block in progress change its start | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:113` | Pasa (2026-12-09) |
| CP-508 | RF27 Días no laborables | ends an absence by hours at the current time rounded to 15 minutes and tells the secretary | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:128` | Pasa (2026-12-09) |
| CP-509 | RF27 Días no laborables | ends a multi-day absence that started earlier on the previous day | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:143` | Pasa (2026-12-09) |
| CP-510 | RF27 Días no laborables | turns a whole day that started today into hours ending now | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:150` | Pasa (2026-12-09) |
| CP-511 | RF27 Días no laborables | only ends blocks in progress | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:163` | Pasa (2026-12-09) |
| CP-512 | RF27 Días no laborables | tells the secretary about a new absence with its date, hours, reason and affected appointments | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:174` | Pasa (2026-12-09) |
| CP-513 | RF27 Días no laborables | also tells the secretary when the absence leaves no appointments, but not when it is edited | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:194` | Pasa (2026-12-09) |
| CP-514 | RF27 Días no laborables | counts the appointments left to reschedule in each block for the physician and the secretary only | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:202` | Pasa (2026-12-09) |
| CP-515 | RF27 Días no laborables | warns how many appointments a block would cover before saving it | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:216` | Pasa (2026-12-09) |
| CP-516 | RF27 Días no laborables | filters by type, status and reason, with past blocks only when asked | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:234` | Pasa (2026-12-09) |
| CP-517 | RF27 Días no laborables | turns every existing block into a clinic closure when migrating | `tests/Feature/Http/Controllers/ScheduleBlockRulesTest.php:252` | Pasa (2026-12-09) |
| CP-518 | Soporte: seeders | creates the staff accounts, and only the active ones can log in | `tests/Feature/DatabaseSeederTest.php:31` | Pasa (2026-12-09) |
| CP-519 | Soporte: seeders | creates 30 patients with a clinical history and one deleted patient | `tests/Feature/DatabaseSeederTest.php:39` | Pasa (2026-12-09) |
| CP-520 | Soporte: seeders | seeds fundal heights consistent with the gestational age | `tests/Feature/DatabaseSeederTest.php:45` | Pasa (2026-12-09) |
| CP-521 | Soporte: seeders | seeds the pregnancy scenarios with their notifications for the physician | `tests/Feature/DatabaseSeederTest.php:55` | Pasa (2026-12-09) |
| CP-522 | Soporte: seeders | never seeds a prenatal control after the closing date or overlapping pregnancies | `tests/Feature/DatabaseSeederTest.php:73` | Pasa (2026-12-09) |
| CP-523 | Soporte: seeders | books every scheduled appointment in a free range, except those an absence left to reschedule | `tests/Feature/DatabaseSeederTest.php:86` | Pasa (2026-12-09) |
| CP-524 | Soporte: seeders | leaves today\ | `tests/Feature/DatabaseSeederTest.php:103` | Pasa (2026-12-09) |
| CP-525 | Soporte: seeders | leaves an appointment out of hours after deleting the Saturday afternoon shift | `tests/Feature/DatabaseSeederTest.php:113` | Pasa (2026-12-09) |
| CP-526 | Soporte: seeders | closes the till of every past day with charges except yesterday and today | `tests/Feature/DatabaseSeederTest.php:122` | Pasa (2026-12-09) |
| CP-527 | Soporte: seeders | gives every attended appointment a consultation by the physician and a payment that counts | `tests/Feature/DatabaseSeederTest.php:133` | Pasa (2026-12-09) |
| CP-528 | Soporte: seeders | charges payments in order, voids mistakes with a reason and leaves data for today\ | `tests/Feature/DatabaseSeederTest.php:144` | Pasa (2026-12-09) |
| CP-529 | Soporte: seeders | runs the payment seeder again without duplicating charges | `tests/Feature/DatabaseSeederTest.php:163` | Pasa (2026-12-09) |
| CP-530 | Soporte: seeders | registers closures as the admin, absences as the physician, and notifies the secretary | `tests/Feature/DatabaseSeederTest.php:171` | Pasa (2026-12-09) |
| CP-531 | Soporte: seeders | serves the seeded data to each role through the API | `tests/Feature/DatabaseSeederTest.php:184` | Pasa (2026-12-09) |
| CP-532 | Soporte: seeders (B-01) | seeds only the administrator, the catalog and the hours in production | `tests/Feature/ProductionSeederTest.php:13` | Pasa (2026-12-09) |
| CP-533 | Soporte: seeders (B-01) | refuses to seed production without an administrator in the environment | `tests/Feature/ProductionSeederTest.php:29` | Pasa (2026-12-09) |
| CP-534 | Tipos de consulta (módulo adicional) | returns 401 when no token is provided | `tests/Feature/Http/Controllers/ConsultationTypeControllerTest.php:9` | Pasa (2026-12-09) |
| CP-535 | Tipos de consulta (módulo adicional) | loads the initial types with the migration | `tests/Feature/Http/Controllers/ConsultationTypeControllerTest.php:13` | Pasa (2026-12-09) |
| CP-536 | Tipos de consulta (módulo adicional) | lets every role read the catalog, optionally only the active types | `tests/Feature/Http/Controllers/ConsultationTypeControllerTest.php:24` | Pasa (2026-12-09) |
| CP-537 | Tipos de consulta (módulo adicional) | lets the admin create, edit and deactivate a type | `tests/Feature/Http/Controllers/ConsultationTypeControllerTest.php:34` | Pasa (2026-12-09) |
| CP-538 | Tipos de consulta (módulo adicional) | forbids the secretary and the physician from changing the catalog | `tests/Feature/Http/Controllers/ConsultationTypeControllerTest.php:53` | Pasa (2026-12-09) |
| CP-539 | Tipos de consulta (módulo adicional) | validates a unique name and a duration in steps of 15 minutes | `tests/Feature/Http/Controllers/ConsultationTypeControllerTest.php:62` | Pasa (2026-12-09) |
| CP-540 | Tipos de consulta (módulo adicional) | keeps its own name when editing | `tests/Feature/Http/Controllers/ConsultationTypeControllerTest.php:73` | Pasa (2026-12-09) |
| CP-541 | Tipos de consulta (módulo adicional) | rejects a duration that breaks the database check | `tests/Feature/Http/Controllers/ConsultationTypeControllerTest.php:80` | Pasa (2026-12-09) |
| CP-542 | Transversal (API) | answers 429 after 120 requests per minute from the same user | `tests/Feature/Http/Middleware/ApiRateLimitTest.php:11` | Pasa (2026-12-09) |
| CP-543 | Transversal (API) | counts the limit per user, so another user is not blocked | `tests/Feature/Http/Middleware/ApiRateLimitTest.php:21` | Pasa (2026-12-09) |
| CP-544 | Transversal (API) | answers a missing model in spanish without exposing the class name | `tests/Feature/Http/NotFoundResponseTest.php:10` | Pasa (2026-12-09) |
| CP-545 | Transversal (API) | answers an unknown api route in spanish | `tests/Feature/Http/NotFoundResponseTest.php:16` | Pasa (2026-12-09) |
| CP-546 | Transversal (API) | keeps the custom message of an explicit 404 | `tests/Feature/Http/NotFoundResponseTest.php:22` | Pasa (2026-12-09) |

