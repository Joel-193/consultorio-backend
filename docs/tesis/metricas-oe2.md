# Métricas para el objetivo específico 2 (E-11)

Fecha de medición: 2026-12-09. Entorno: Windows 11, PHP 8.5 con servidor integrado (`php -S`), PostgreSQL local, base `tesis_bruno` recién sembrada (`migrate:fresh --seed`). Valores provisionales: se repetirán en un equipo fijo antes de la sustentación.

## 1. Tiempo de respuesta de cinco endpoints

Método: script `scripts/medir-endpoints.mjs` (Node, sin dependencias). Cada endpoint recibe 10 peticiones de calentamiento y 100 medidas, secuenciales, con token Bearer de su rol. Entre peticiones hay una pausa de 600 ms, fuera del cronómetro, para no superar el límite `throttle:api` (120 peticiones por minuto y usuario).

| Endpoint | Rol | Peticiones | No 200 | p50 (ms) | p95 (ms) | Máx. (ms) |
|---|---|---:|---:|---:|---:|---:|
| `GET /patients?per_page=15` | secretaria | 100 | 0 | 126.9 | 253.1 | 644.6 |
| `GET /appointments?date=…&status=programada` | secretaria | 100 | 0 | 130.6 | 256.1 | 276.3 |
| `GET /schedule/available-slots?date=…` | secretaria | 100 | 0 | 135.5 | 257.6 | 291.0 |
| `GET /dashboard` | admin | 100 | 0 | 128.7 | 257.6 | 266.3 |
| `GET /reports/payments?period=month` | admin | 100 | 0 | 124.3 | 242.4 | 253.7 |

Lectura: los cinco endpoints responden en torno a 125–135 ms (p50) y por debajo de 260 ms (p95) en el entorno de desarrollo. Son valores de un solo proceso y sin concurrencia; no representan carga de producción.

### Notas de método

- **Primer intento descartado.** En la primera corrida se obtuvieron 429 (`Too Many Attempts`) en tres endpoints. La causa fue el límite `throttle:api` (120 peticiones por minuto): el script enviaba 330 peticiones seguidas con la misma secretaria y 220 con el mismo admin. No es un fallo del API. Se añadió la pausa y se repitió la medición completa; todas las respuestas fueron 200.
- **Variación entre corridas.** La corrida corta inicial dio p50 cercanos a 80 ms; la corrida completa dio 125–135 ms. No se investigó la causa; probablemente influye la carga del equipo en cada momento. El código de la API no cambió entre ambas corridas. Por eso se reporta la corrida completa.
- **Herramienta.** El plan preveía `ab` o `k6`. Se usó un script propio porque las peticiones dependen de tokens por rol y de fechas relativas; `ab`/`k6` quedan como alternativa para medir concurrencia.
- **Límite de peticiones.** El 429 es el comportamiento esperado del límite: se documenta en la tesis como control de abuso, no como falla.

## 2. Tamaño del build del frontend

Medido sobre `frontend/dist` tras `bun run build` (gzip nivel 9 calculado con Node):

| Concepto | Bruto | Gzip |
|---|---:|---:|
| Total (6 archivos) | 1 837.6 KiB | 513.7 KiB |
| JavaScript | 1 709.5 KiB | 492.4 KiB |
| CSS | 127.0 KiB | 20.6 KiB |

El build muestra la advertencia de Vite por un fragmento JavaScript de más de 500 kB (`index`, 1 444.7 kB bruto, 423.1 kB gzip). Queda como mejora pendiente: división de código por ruta (`import()` dinámico).

## 3. Líneas de código por capa (backend)

Conteo de líneas de archivos `.php` con `wc -l` (no se usó `cloc`, que no está instalado).

| Capa | Ruta | Líneas |
|---|---|---:|
| Controladores | `app/Http/Controllers` | 2 135 |
| Validación (FormRequest) | `app/Http/Requests` | 3 112 |
| Recursos (API Resources) | `app/Http/Resources` | 619 |
| Modelos | `app/Models` | 1 661 |
| Servicios | `app/Services` | 971 |
| Políticas | `app/Policies` | 566 |
| Enumeraciones | `app/Enums` | 220 |
| Rutas de la API | `routes/api.php` | 95 |
| Migraciones (incluye funciones, triggers y procedimiento de PostgreSQL) | `database/migrations` | 2 004 |
| Pruebas | `tests` | 7 345 |

Nota: el conteo incluye líneas en blanco y comentarios; no es un conteo de líneas lógicas.

## Archivos

- `scripts/medir-endpoints.mjs`: script de medición (uso: `node scripts/medir-endpoints.mjs http://127.0.0.1:8001/api 100`).
- Salida de la corrida final: `storage/logs/medicion-resultado.md` (no versionada).
