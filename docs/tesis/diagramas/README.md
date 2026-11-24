# Diagramas de la tesis (PlantUML)

Generados a partir del código, de las migraciones y de la base de desarrollo el 2026-11-17.
Si cambia el sistema, se corrige el `.puml` y se vuelve a exportar.

| Archivo | Diagrama | Capítulo sugerido |
|---|---|---|
| `01-casos-de-uso.puml` | Casos de uso general (3 actores, RF01–RF27) | Análisis / requisitos |
| `02-entidad-relacion.puml` | Entidad-relación físico de PostgreSQL (17 tablas) | Diseño de la base de datos |
| `03-clases.puml` | Clases del dominio (modelos, servicios, enums) | Diseño |
| `04` a `08` `-secuencia-*.puml` | Secuencia: iniciar sesión, agendar cita, registrar consulta, pago y cierre de caja, bloqueo de agenda | Diseño |
| `09` a `11` `-actividad-*.puml` | Actividades: atención de la paciente, seguimiento del embarazo, cierre de caja | Análisis de procesos |
| `12` a `15` `-estados-*.puml` | Estados: cita, pago, embarazo, bloqueo de agenda | Diseño |
| `16-componentes.puml` | Componentes (arquitectura en capas) | Arquitectura |
| `17-despliegue-propuesto.puml` | Despliegue **propuesto** (no implementado: la tesis abarca el desarrollo) | Recomendaciones |

## Cómo verlos y exportarlos

- VS Code: extensión «PlantUML» (jebbs.plantuml); necesita Java. `Alt+D` muestra la vista previa;
  «PlantUML: Export Current Diagram» exporta a PNG o SVG.
- Sin instalar nada: pegar el código en el servidor web de PlantUML (plantuml.com/plantuml) y descargar PNG o SVG.
  El contenido se envía a ese servidor (son diagramas sin datos de pacientes).
- Para Word conviene PNG a buena resolución o SVG.
