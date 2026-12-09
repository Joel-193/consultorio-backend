# Capítulo V: Evaluación de resultados (borrador 2026-11-26, sobre tesis-v3)

Estados y puntajes en blanco hasta aplicar las pruebas. El texto en pasado solo es válido después.

## 5.1 Introducción

En este capítulo se presenta la evaluación del sistema web desarrollado para la gestión de los procesos administrativos y operativos del consultorio gineco-obstetra “Dr. Freddy Pin P.”, en correspondencia con el tercer objetivo específico. La evaluación comprende dos instrumentos. El primero son las pruebas de aceptación por requisito funcional, en las que se ejecutan las tareas del sistema y se registra si el resultado coincide con el esperado. El segundo es el cuestionario System Usability Scale (SUS), orientado a medir la usabilidad percibida por el médico y la secretaria (Brooke, 1996). Las pruebas se realizan con datos ficticios, sin información real de pacientes. A diferencia de las pruebas automatizadas descritas en el capítulo 4, que verifican el funcionamiento del código, esta evaluación recoge la validación de las personas que utilizan el sistema.

## 5.2 Presentación y monitoreo de resultados

Las pruebas de aceptación se organizaron según los requisitos funcionales definidos en la Fase I. En cada una se registraron el usuario que la ejecutó, la acción realizada, el resultado esperado y su estado, indicado como «Cumple» o «No cumple». Las funciones del administrador fueron ejecutadas por el investigador con ese rol. La Tabla 9 resume el seguimiento.

**Tabla 9** *Pruebas de aceptación por requisito funcional* — mismas filas que `pruebas/acta-pruebas-aceptacion.docx`, con columnas RF, Usuario, Prueba, Resultado esperado y Estado. Usuarios: RF01 y RF25 todos; RF02–RF03 investigador; RF04–RF08, RF14–RF17, RF19–RF21 y RF24 secretaria; RF09–RF13, RF18, RF22–RF23 y RF26–RF27 médico.

Las Figuras 11 a 17 muestran la evidencia de las pruebas por módulo.
11 Inicio de sesión y menú según el rol · 12 Registro y búsqueda de pacientes · 13 Historia clínica y consulta · 14 Agenda y control de citas · 15 Registro de pago y recibo · 16 Reportes y resumen de actividad · 17 Bloqueo de agenda con citas afectadas.
Nota de cada una: Fuente propia, Joel Cedeño (2026).

La usabilidad se midió con el cuestionario SUS, formado por diez afirmaciones que se califican de 1 a 5. En las impares se resta 1 a la respuesta y en las pares se resta la respuesta a 5. La suma se multiplica por 2,5 para obtener un puntaje de 0 a 100 (Brooke, 1996). La Tabla 10 presenta los resultados.

**Tabla 10** *Resultados del cuestionario SUS*

| Participante | Puntaje SUS |
|---|---:|
| Médico | |
| Secretaria | |
| Promedio | |

Referencia (agregar en Zotero, tipo Sección de un libro): Brooke, J. (1996). SUS: A "quick and dirty" usability scale. En P. W. Jordan, B. Thomas, B. A. Weerdmeester e I. L. McClelland (Eds.), *Usability evaluation in industry* (pp. 189–194). Taylor & Francis.

## Figuras 11 a 17 (capturas del 2026-11-27 en `pruebas/capturas/`, datos ficticios)

Nota de todas: «Nota. … Fuente propia, Joel Cedeño (2026). Datos ficticios.»

- 11 *Inicio de sesión y menú según el rol* (`figura-11a-login`, `figura-11b-menu-secretaria`): Pantalla de acceso y página de inicio de la secretaria, con el menú de su rol y las citas del día.
- 12 *Búsqueda de pacientes* (`figura-12-busqueda-pacientes`): La búsqueda «cordoba», sin tilde, encuentra a la paciente de apellido Córdoba.
- 13 *Consulta médica registrada* (`figura-13-consulta`): Motivo, CIE-10, examen físico, diagnóstico, tratamiento e indicaciones.
- 14 *Rechazo de una cita en un día no laborable* (`figura-14-cita-dia-bloqueado`): El 25/12/2026 el sistema informa el motivo y no ofrece horarios.
- 15 *Registro de pagos y recibo en PDF* (`figura-15a-pagos`, `figura-15b-recibo`): Lista de pagos con su estado y recibo n.º 000077, que no constituye factura.
- 16 *Reportes de ingresos y de citas* (`figura-16-reporte-ingresos`, `figura-16b-reporte-citas`): Totales, gráfico y detalle de noviembre de 2026.
- 17 *Bloqueo de agenda con citas afectadas* (`figura-17-bloqueo-citas-afectadas`): El bloqueo por congreso muestra una cita por reprogramar.

## 5.3 Interpretación objetiva

Pendiente de los resultados.
