# Revisión de tesis-v2 (2026-11-25)

El documento **todavía no está listo**. Las figuras 3 a 8 están en su sitio y tienen enlace, pero faltan textos en el capítulo 4 y hay errores en la Tabla 1 y la bibliografía. Las imágenes llegaron vacías en el .md, así que no se revisó cómo se ven.

## A. Lo importante

| # | Problema | Qué hacer |
|---|---|---|
| 1 | Faltan RF26, RF27, RNF15 y RNF16, aunque la Tabla 7 y la Figura 3 citan RF26 y RF27 | Pegar B1 y B2 |
| 2 | 4.4.2.2 y 4.4.2.3 solo tienen la figura, y las figuras 3 a 9 no se mencionan en el texto | Pegar B1 (Figura 3) y B4 a B6 |
| 3 | La introducción de 4.4.2 promete las pruebas y esa sección no existe | Pegar B7 |
| 4 | La Tabla 1 propone portal de pacientes, agendamiento en línea, alertas y HL7, que el alcance excluye o el sistema no tiene | Cambiar las celdas (parte C) |
| 5 | Seis autores de la Tabla 1 no están en la bibliografía: Zevallos Gonzales, Manero Baquero, Vélez Macías, Marrufo-Perez, Camaño Gutiérrez y bMD Biomedical | Agregar sus referencias reales o quitar las filas |
| 6 | La Figura 10 (despliegue) está en el capítulo 4 | Guardarla para las recomendaciones del capítulo 6 |
| 7 | El diagrama detallado de la Figura 4 dice "HTTPS", y hoy el sistema usa HTTP | Corregido el 2026-11-25 (`svg/componentes-detalle.svg`): falta subirlo a Drive |

## B. Textos para pegar en Word

### B1. Al final de 4.4.1.1, antes de la Figura 3

Módulo de horario de atención y días no laborables

RF26: El sistema debe permitir registrar, modificar y eliminar los turnos de atención por día de la semana, con un máximo de ocho por día y sin cruces. Las citas fuera del horario se rechazan y se ofrecen los horarios libres de cada día. Al modificar o eliminar un turno, se informan las citas programadas que quedan fuera del horario.

RF27: El sistema debe permitir registrar bloqueos de agenda por rango de fechas, de día completo o por horas, con su motivo. Las citas en días bloqueados se rechazan con ese motivo. Al crear un bloqueo se informan las citas programadas afectadas, que pueden consultarse después.

Además, el sistema incorpora el catálogo de tipos de consulta, las notificaciones de cambios de horario, la lista de citas por reprogramar, el registro de embarazos y controles prenatales, el cierre de caja, el reporte de disponibilidad de la agenda y una bitácora de auditoría de los cambios en los datos clínicos.

La Figura 3 resume lo que hace cada rol. El administrador gestiona los usuarios y el horario, y consulta los pagos y los reportes. El médico consulta a las pacientes, registra la historia clínica y las consultas, sigue los embarazos, atiende las citas, configura el horario y consulta los reportes. La secretaria gestiona pacientes, citas y pagos, y consulta los reportes, sin acceso al contenido clínico.

### B2. Después de RNF14

RNF15: El sistema debe registrar en una bitácora de auditoría los cambios sobre los datos clínicos, y esta no debe poder modificarse ni borrarse.

RNF16: Los registros clínicos no deben eliminarse. Solo el médico puede editarlos, y las correcciones quedan registradas.

### B3. En 4.4.1.3, agregar a la lista

- Autenticación: Laravel Sanctum, con tokens de acceso que vencen a las 8 horas.
- Pruebas: Pest en el backend.
- Documentos PDF: dompdf, para recibos y reportes.
- Apoyo al frontend: bun como gestor de paquetes, TanStack Query para los datos del servidor y zod para validar formularios.
- Modelado: PlantUML, para los diagramas del sistema.

### B4. 4.4.2.2, antes de la Figura 4

El sistema usa una arquitectura cliente-servidor con dos aplicaciones separadas. El cliente es una aplicación de página única desarrollada con React y TypeScript. El servidor es una API REST desarrollada con Laravel, que responde en formato JSON y no genera la interfaz. La información se guarda en PostgreSQL. La Figura 4 resume estos tres bloques y su comunicación.

En el servidor, cada solicitud pasa por las rutas y la autenticación con Sanctum, la validación y autorización mediante FormRequest y políticas por rol, el controlador, los servicios y modelos, y los recursos que forman la respuesta. Las reglas de la agenda se concentran en un servicio propio. El inicio de sesión, el cambio de contraseña y la verificación de cédula tienen límite de solicitudes. El servidor solo admite solicitudes del origen del frontend (CORS).

### B5. 4.4.2.3, antes de la Figura 5

La base de datos se implementó en PostgreSQL y tiene 16 tablas del dominio, con nombres en inglés y columnas en español. La Figura 5 muestra las 15 que se relacionan entre sí; la tabla de horario de atención no tiene relaciones y no aparece. Una paciente tiene una historia clínica y puede tener citas, consultas, embarazos con sus controles prenatales y pagos.

Las reglas de negocio se aplican en Laravel, y PostgreSQL resuelve las agregaciones y protege la integridad mediante estos objetos:

- Funciones de reportes y resumen: fn_ingresos_por_periodo, fn_pacientes_por_periodo, fn_pacientes_distribucion, fn_citas_por_periodo, fn_citas_por_tipo, fn_citas_por_estado y fn_resumen_dashboard.
- Funciones de disponibilidad, basadas en rangos y multirangos: fn_horas, fn_disponibilidad_por_dia y fn_horas_de_bloqueo.
- Procedimiento: sp_cerrar_caja, que registra el cierre de caja de un día.
- Triggers: trg_pagos_inmutables (impide alterar los datos de un pago, eliminarlo o reactivar uno anulado), trg_bloqueo_citas_afectadas (guarda las citas afectadas por un bloqueo), trg_auditoria_inmutable y trg_auditoria_sin_vaciar (protegen la bitácora) y trg_clinico_sin_borrado (impide eliminar historias, consultas, embarazos y controles).
- Restricción: appointments_sin_solape, que impide el cruce de citas programadas o atendidas, incluso si dos solicitudes llegan a la vez.

### B6. 4.4.2.4, un párrafo por figura

La Figura 6 resume el agendamiento de una cita. La secretaria consulta los horarios libres, elige uno y guarda. El servidor valida el horario, los bloqueos y la disponibilidad, y rechaza la solicitud con el motivo si algo falla. Si dos reservas simultáneas coinciden, la base de datos impide la segunda. Una cita nace como programada, y solo desde ese estado pasa a atendida, no asistió o cancelada, que son estados finales.

La Figura 7 resume el cobro. La secretaria elige el servicio, el monto y el método. El pago en efectivo queda pagado y la transferencia queda pendiente. El sistema emite el recibo en PDF. La secretaria puede confirmar una transferencia o anular un pago con su motivo. Al cierre del día se guardan los totales y se genera el documento en PDF.

La Figura 8 ordena la atención entre la secretaria y el médico. La secretaria busca o registra a la paciente y agenda la cita. El médico revisa la agenda y, si la paciente asistió, registra la consulta y el control prenatal cuando hay un embarazo. La secretaria registra el pago e imprime el recibo.

La Figura 9 muestra el seguimiento del embarazo. El médico lo registra con la fecha de la última menstruación y el sistema calcula la fecha probable de parto y las semanas de gestación de cada control. Si pasan más de 44 semanas sin cierre, el sistema notifica al médico. El cierre queda en la bitácora de auditoría.

### B7. Nueva sección 4.4.2.5 Pruebas durante la construcción

El backend se verificó con pruebas automatizadas escritas con Pest sobre una base PostgreSQL dedicada, y el frontend con pruebas automatizadas, revisión de estilo y compilación. En la ejecución del 23 de noviembre de 2026 finalizaron correctamente las 664 pruebas del backend y las 30 del frontend. La API cuenta además con una colección de solicitudes en Bruno. Se configuró GitHub Actions para ejecutar las verificaciones al enviar cambios al repositorio. Los datos de prueba son ficticios.

## C. Correcciones puntuales

### Capítulos 1 a 4

| Dónde | Cambiar por |
|---|---|
| Portada: "TITULO" | "TÍTULO". El tema se deja como está en el oficio PT2-AVME-2026(1) del 24/04/2026 («DR FREDDY PIN P.», sin punto): es el título registrado |
| Todo el documento: "Dr Freddy" | "Dr. Freddy" |
| 1.1: "(se redacta al final)" | Borrar |
| Impacto social: "permitirá ampliar la capacidad" y "representará un beneficio" | "podría ampliar", "podría representar" |
| 2.1: "Según (Gonzales, 2020...)" | "Según Gonzales (2020, pp. 40-41)" |
| 2.1: "Él (Ministerio de Salud de Bolivia...)" | "El Ministerio de Salud de Bolivia (2020, pp. 5, 7)" |
| 2.1: "(Martínez & Pérez, 2022, p. 782) sostienen" | "Martínez y Pérez (2022, p. 782) sostienen" |
| 2.1: "consolidad" | Revisar la fuente, seguramente dice "consolidada" |
| 4.1: "Ademas", "para la implementación del sistema" | "Además", "para el desarrollo del sistema" |
| 4.2 y 4.3: "desarrollo e implementación" | "desarrollo" |
| Tabla 5, segunda columna "Recurso" | "Función" |
| "Framework para el frontend" | "Biblioteca para el frontend" |
| Título de Figura 9 | "Actividades del seguimiento del embarazo" |

Introducción de 4.4, reemplazar por: "Para el desarrollo del sistema se adoptó la metodología Scrum, organizada en dos fases. En la Fase I se definieron los requisitos y las herramientas. En la Fase II se diseñó y construyó el sistema mediante sprints. La evaluación de los resultados se presenta en el capítulo 5."

### Tabla 1, columna "Aporte"

| Fila | Texto nuevo |
|---|---|
| Guevara | Aporta criterios sobre el efecto del agendamiento en la espera y la inasistencia. |
| Guzmán | Proporciona la estructura de campos obstétricos (G, P, A, C). |
| bMD | Referencia de historias clínicas por especialidad y de acceso seguro. |
| Vélez | Muestra la importancia de registrar completos los datos prenatales. |
| Camaño | Aporta criterios de seguridad de la paciente. |
| Salud Bonaerense | Referencia sobre integridad y autenticidad de los datos clínicos. |

### Capítulo 3, títulos con texto de plantilla

Confirmar con la tutora si deben quedar literales: "Fuentes primarias", "Población y muestra", "Entrevista y observación", "Estructura de los instrumentos de recolección de datos" y "Tabulación y análisis de los datos".

### Bibliografía

- Reemplazar "https://doi.org/https://doi.org/" por "https://doi.org/".
- Carvajal tiene "(2024)" repetido y Mastarreno repite los autores.
- Pioquinto y Hernández son el mismo artículo: dejar una sola referencia, con los autores que figuren en la publicación.
- Falta GitHub (2026) y sobra Fastly.

### Al final

- Actualizar los índices (clic derecho, Actualizar campos), porque no incluyen los capítulos 3 y 4 ni las figuras y tablas nuevas.
- Revisar que en el diagrama causa-efecto no esté repetido "Manejo manual de los procesos".
- Probar los enlaces de Drive en una ventana de incógnito.

## D. Antes de entregar

- El texto afirma que se revisó la interfaz en computador y móvil. Las pantallas de los reportes de pacientes y de citas aún no se han revisado visualmente: abrirlas en ambos.
- Confirmar con el doctor el umbral de 44 semanas.
- Faltan los datos reales del capítulo 3, los capítulos 5 y 6, el resumen y el anexo, que está vacío.

## E. Agregado el 2026-11-26

### Figura 2 (diagrama causa-efecto)

- El recuadro azul de arriba dice «Manejo manual de los procesos administrativos y operativos», que es una causa (ya está en blanco abajo a la derecha). El azul corresponde a los efectos.
- Cambiar su texto por: **Errores en los expedientes clínicos y pérdida de tiempo y recursos.** (sale de 1.4.1).
- No borrar el recuadro blanco «Manejo manual…»: esa es la causa correcta. Quedan 4 causas y 4 efectos.

### Objetivo 2 y la palabra «implementación»

- «Adecuadas para la implementación del sistema web» se puede leer como construir el sistema (sí se cumple: 4.4.1.3) o como instalarlo en un servidor (no se hace: fuera de alcance).
- No cambiar el objetivo sin permiso de la tutora. Solo corregir «Dr Freddy» por «Dr. Freddy» en el objetivo 1.
- En 4.2, buscar «No incluye su implementación en un servidor» y agregar al final de esa oración: «En relación con el segundo objetivo específico, la implementación se entiende como la construcción del sistema; la infraestructura para ponerlo en funcionamiento se presenta como propuesta en las recomendaciones.»
- En el capítulo 6, presentar la Figura 10 (despliegue propuesto) como la infraestructura recomendada.
- Preguntar a la tutora si se puede cambiar «implementación» por «desarrollo» en el objetivo 2. Si aprueba, cambiarlo también en la Tabla 2.
- El único documento oficial disponible es el oficio PT2-AVME-2026(1) del 24/04/2026, que cambia el tema y dice adjuntar el formato PAT-04-F-002 actualizado. Los objetivos registrados estarían en ese formato: pedir una copia a la tutora o a la secretaría de titulación y comparar los objetivos con la tesis antes de cambiar nada.

### Figuras según APA 7

- Formato: **Figura N** en negrita, título en cursiva en la línea siguiente, imagen y *Nota.* con la fuente.
- No poner descripción debajo de la imagen: la explicación va en un párrafo antes de la figura que la nombra («La Figura 4 resume…»). Eso lo cubren B1, B4, B5 y B6.
- La caja «Seguir embarazos y controles prenatales» de la Figura 3 no tiene RF: se explica como función adicional en B1 (o se define un RF28 si la tutora lo pide).

### Tabla 1 y bibliografía

- Los autores de la Tabla 1 deben escribirse igual que en la bibliografía: «Gonzales Paz (2020/2021)» → «Gonzales (2020)»; «UNFPA Bolivia» → «Ministerio de Salud de Bolivia»; «MINSA Nicaragua» → «Ministerio de Salud Nicaragua»; «Macena / Geclisa» → «Geclisa»; «Julio Guzmán / AgendaPro» → «Guzmán».
- Falta la referencia de GitHub (2026): «GitHub. (2026). *Documentación de GitHub Actions*. https://docs.github.com/es/actions» (verificar el enlace).
- Pioquinto y Hernández: revisar en la primera página del artículo quién es el primer autor, dejar una sola referencia y corregir las citas «Pioquinto et al.» y «Hernández et al.» del texto.
- «consolidad por» (2.1): si es cita textual, copiar tal cual está en la fuente.

### Diagrama detallado de la Figura 4

- «HTTPS» corregido por «HTTP» en `16d-componentes-detalle.puml`. Falta subir `svg/componentes-detalle.svg` a Drive con «Administrar versiones → Subir nueva versión» para conservar el enlace.

### Uso de IA

- Los bloques B1 a B7 se redactan con palabras propias antes de pegarlos. No se usan herramientas para ocultar el uso de IA.
- Preguntar a la tutora si la Uleam pide una declaración de uso de IA; APA 7 tiene formato para citar estas herramientas.

## F. Sesión del 2026-11-26

### Qué se hizo

- Se comparó `tesis-v2` con esta revisión y se revisaron las imágenes de las figuras 3 a 10 (`diagramas/png/`): coinciden con el sistema.
- Se corrigió «HTTPS» por «HTTP» en `16d-componentes-detalle.puml` y se regeneraron `png/componentes-detalle.png` y `svg/componentes-detalle.svg`.
- Se definió el texto del recuadro repetido de la Figura 2 y la aclaración de «implementación» del objetivo 2 (sección E).
- Se revisó el oficio PT2-AVME-2026(1): el tema queda como está registrado; los objetivos estarían en el formato PAT-04-F-002 adjunto.
- Se preparó la referencia de GitHub (2026) para Zotero (tipo Página web).
- Según el autor, el resto de las correcciones de la lista ya se aplicaron en Word.

### Pendiente para mañana

- [x] **Seis autores de la Tabla 1 sin referencia en la bibliografía:** Zevallos Gonzales (2025), Manero Baquero et al. (2024), Vélez Macías (2022), Marrufo-Perez et al. (2024), Camaño Gutiérrez et al. (2010) y bMD Biomedical (2026). Buscar cada fuente real, agregarla en Zotero y refrescar la bibliografía; si alguna no se encuentra, quitar su fila de la Tabla 1. No inventar datos.
- [ ] Preguntar a la tutora por el PAT-04-F-002 y por la palabra «implementación» del objetivo 2.
- [x] Subir `svg/componentes-detalle.svg` a Drive como nueva versión.

## G. Capítulo 5 y revisión de `tesis-v3` (2026-11-26)

- [x] Borrador de 5.1 y 5.2: `capitulo-5-borrador.md`.
- [x] Acta de aceptación y cuestionario SUS en `pruebas/` (traducción del SUS propia: confirmar con la tutora si exige una versión validada).
- [ ] Aplicar las pruebas al médico y a la secretaria, y RF02–RF03 como investigador (confirmar con la tutora). Antes, revisar los reportes de pacientes y de citas en computador y móvil.
- [ ] Llenar Tablas 9 y 10, tomar Figuras 11–17 y redactar 5.3; luego capítulo 6.
- [ ] 4.4.2.5: la fecha dice 23 nov. y la captura es del 26; citar «(Tabla 8, Figura 10)».
- [ ] Bibliografía: Pioquinto y Hernández siguen duplicados (mismo título y DOI); agregar Brooke (1996).
- [ ] Capítulo 3: Tabla 4 y 3.6 sin datos reales de la entrevista y observación.
- [ ] Quitar «(se redacta al final)» del título 1.1.
