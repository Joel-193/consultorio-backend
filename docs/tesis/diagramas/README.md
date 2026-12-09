# Diagramas de la tesis (PlantUML)

Generados a partir del código, de las migraciones y de la base de desarrollo (2026-11-17; actualizados el 2026-11-24).
Si cambia el sistema, se corrige el `.puml` y se vuelve a exportar.

## Versión de figura y versión de detalle

Una figura de Word solo se lee si el texto del diagrama queda de unos 7 puntos o más al imprimir. Los diagramas que
no cumplían tienen dos versiones:

- **Figura** (`NN-nombre.puml`): resumen que se usa en el cuerpo de la memoria.
- **Detalle** (`NNd-nombre-detalle.puml`): versión completa; va en un anexo y en un enlace (Drive), y en `svg/` se amplía sin perder calidad.

| Archivo | Diagrama | Uso |
|---|---|---|
| `01-casos-de-uso.puml` | Casos de uso por módulo (3 roles, RF01–RF27) | Figura |
| `01d-casos-de-uso-detalle.puml` | Casos de uso detallados | Anexo |
| `02-entidad-relacion.puml` | Entidad-relación resumido (15 tablas con relaciones, sin columnas) | Figura |
| `02d-entidad-relacion-detalle.puml` | Entidad-relación físico de PostgreSQL (16 tablas, con columnas y notas) | Anexo |
| `03-clases.puml` | Clases del dominio (modelos, servicios, enums) | Anexo |
| `04-secuencia-iniciar-sesion.puml` | Secuencia: iniciar sesión | Anexo |
| `05-secuencia-agendar-cita.puml` | Secuencia resumida: agendar cita | Figura |
| `05d-secuencia-agendar-cita-detalle.puml` | Secuencia detallada: agendar cita | Anexo |
| `06-secuencia-registrar-consulta.puml` | Secuencia: consulta y control prenatal | Anexo |
| `07-secuencia-pago-y-cierre-de-caja.puml` | Secuencia resumida: pago, recibo y cierre de caja | Figura |
| `07d-secuencia-pago-y-cierre-de-caja-detalle.puml` | Secuencia detallada: pago, recibo y cierre de caja | Anexo |
| `08-secuencia-bloqueo-de-agenda.puml` | Secuencia: bloqueo de agenda | Anexo |
| `09-actividad-atencion-de-paciente.puml` | Actividades resumidas: atención a la paciente | Figura |
| `09d-actividad-atencion-de-paciente-detalle.puml` | Actividades detalladas: atención a la paciente | Anexo |
| `10-actividad-control-del-embarazo.puml` | Actividades: seguimiento del embarazo | Anexo |
| `11-actividad-cierre-de-caja.puml` | Actividades: cierre de caja | Anexo |
| `12-estados-cita.puml` | Estados: cita | Figura |
| `13` a `15` `-estados-*.puml` | Estados: pago, embarazo, bloqueo de agenda | Anexo |
| `16-componentes.puml` | Componentes resumido (3 bloques) | Figura |
| `16d-componentes-detalle.puml` | Componentes detallado (capas y módulos) | Anexo |
| `17-despliegue-propuesto.puml` | Despliegue **propuesto** (no implementado: la tesis abarca el desarrollo) | Recomendaciones |

## Cómo exportarlos

- PNG en `png/` y SVG en `svg/`, con el mismo nombre del `@startuml` (por ejemplo `componentes.png`). Los PNG no se versionan.
- Línea de comandos (Java y el `plantuml.jar` de la extensión de VS Code). PlantUML limita las imágenes a 4096 píxeles
  y recorta lo que pasa de ahí: hay que subir el límite.

  ```
  java -DPLANTUML_LIMIT_SIZE=16384 -jar plantuml.jar -tpng -o png *.puml
  java -DPLANTUML_LIMIT_SIZE=16384 -jar plantuml.jar -tsvg -o svg *.puml
  ```

- VS Code: extensión «PlantUML» (jebbs.plantuml); necesita Java. `Alt+D` muestra la vista previa.
- En Word, el SVG se inserta como imagen (Word 365) y se amplía sin perder calidad; el PNG sirve en cualquier versión.
