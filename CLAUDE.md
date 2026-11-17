@.claude/docs/TITULACION.md

# Backend — Consultorio Dr. Freddy Pin P.

API REST en Laravel que consume el frontend en React (`../frontend`).
`TITULACION.md` es la fuente de verdad del proyecto y `.claude/docs/API.md` es la referencia oficial del contrato de la API.
`.claude/docs/PLAN.md` es la lista de tareas hasta la sustentación y `.claude/docs/ARQUITECTURA.md` el diagnóstico técnico que la respalda (revisión del 2026-11-12, ampliada el 2026-11-13; lo nuevo lleva la marca `[2ª pasada]`).

## Flujo de trabajo

### Al iniciar una sesión

1. Lee `.claude/docs/PLAN.md` y dime qué tarea sigue según el orden recomendado y qué `DECISIÓN DEL USUARIO` está pendiente. No empieces una tarea marcada así sin mi respuesta.
2. Lee el log más reciente de `.claude/docs/sesiones/` (si hay `-v2`, `-v3`, el de mayor sufijo). Úsalo como contexto, pero el código y el historial de Git prevalecen si hay diferencias.
3. Lee los archivos de coordinación del frontend, si existen, y avísame si hay entradas `Pendiente`. No las apliques sin mi aprobación.
4. Consulta `ARQUITECTURA.md` solo cuando la tarea toque un problema que allí se cita (tiene archivo y línea).

### Al terminar una tarea del plan

- Marca la tarea en `PLAN.md` con `[x]` y el hash del commit. Si descubres una tarea nueva o un problema, agrégalo a `PLAN.md` (o a `ARQUITECTURA.md` si es un hallazgo) en lugar de dejarlo solo en la bitácora.

### Al terminar una tarea

1. Formato y tests: sigue las reglas de Pint y Pest de Laravel Boost (más abajo). Corrige cualquier error.
2. Si cambió el contrato de la API, actualiza `.claude/docs/API.md` y la colección Bruno en `bruno/` si corresponde.
3. Revisa si la tarea afecta al frontend y regístralo según "Coordinación con el frontend". Indica qué registraste; si no hubo nada, escribe: `Coordinación: sin cambios`.
4. Haz los commits según "Commits".
5. Si la tarea fue grande (un módulo, un endpoint nuevo, un flujo completo o varias tareas seguidas), envíame una notificación por Telegram con un resumen corto: qué se aplicó, qué tests pasaron, los commits, y las decisiones pendientes o supuestos que tomaste.
   - Usa el mecanismo de Telegram que ya esté configurado en el proyecto o el entorno.
   - Si no existe ninguno, no inventes uno: deja el resumen en el log de la sesión y dime que no pudiste notificar.
   - Para cambios pequeños (un texto, un mensaje, un typo) no notifiques.

### Al cerrar una sesión

Cuando yo diga "termina la sesión", "cierra la sesión" o algo equivalente (o cuando la tarea pida dejar la sesión documentada):

1. Revisa si queda algo por registrar en los archivos de coordinación.
2. Crea un log en `.claude/docs/sesiones/` con el nombre `AAAA-MM-DD.md`, usando la fecha de hoy. Si ya existe, usa `AAAA-MM-DD-v2.md`, `-v3`, etc.
3. El log debe tener un máximo de 40 líneas, escritas en listas:
   - Qué se hizo (módulos, con hash de commit)
   - Decisiones tomadas y por qué
   - Pendiente / siguiente paso
4. Si quedan otros cambios sin commit, avísame y espera mis instrucciones.

### Commits

- Cambio grande (endpoint o módulo nuevo, migración, flujo completo): un commit propio con mensaje claro.
- Cambios pequeños (un mensaje, un texto de validación): agrúpalos en un solo commit cuando haya varios archivos modificados, no uno por cada cambio.
- **Nunca hagas `git push`.** Los push los hago yo.
- Incluye en cada commit el código y lo pendiente de `.claude/docs/` (logs de sesiones y archivos de coordinación), por ejemplo `git add <archivos del código> .claude/docs/`.
- No hagas un commit solo para guardar logs o archivos de coordinación: si todo el trabajo ya tiene commit, déjalos sin commit y entrarán en el siguiente.
- Antes de confirmar, revisa con `git status` que no quede ningún log ni archivo de coordinación sin commit. Si hay archivos que no son del trabajo actual ni de `.claude/docs/`, no los incluyas, avísame y espera mis instrucciones.
- No hagas commit en `../frontend`: ese repositorio es del frontend. Déjalo modificado y avísame.

## Skills

- Cuando uses una skill, avísame al inicio qué skill vas a usar y por qué.
- Para cambios pequeños (un texto, un color, un typo) no uses brainstorming ni planificación; hazlo directo.

## Coordinación con el frontend

### Archivos

- Yo escribo en (repo del backend):
  - `.claude/docs/cambios-para-frontend.md`: cambios ya hechos que afectan al frontend.
  - `.claude/docs/recomendaciones-para-frontend.md`: problemas, sugerencias y decisiones pendientes.
- Yo leo (repo del frontend):
  - `../frontend/.claude/docs/cambios-para-backend.md`
  - `../frontend/.claude/docs/recomendaciones-para-backend.md`

Tienes autorización explícita para crear y actualizar estos archivos y los logs de sesión. Esto tiene prioridad sobre la regla general de Laravel Boost sobre archivos de documentación.

### Registro automático

No esperes a que yo te lo pida. Antes de dar por terminada una tarea, revisa si afecta al frontend:

- Si hiciste un cambio que afecta al frontend, regístralo en `cambios-para-frontend.md`.
- Si detectaste un problema o una mejora para el frontend, regístralo en `recomendaciones-para-frontend.md`. No lo corrijas por tu cuenta.

### Formato de cambios

```markdown
## AAAA-MM-DD - Título breve
**Estado:** Pendiente

- Qué cambió:
- Endpoints o datos afectados:
- Qué debe hacer el frontend:
- Commit relacionado:
```

### Formato de recomendaciones

```markdown
## AAAA-MM-DD - Título breve
**Estado:** Pendiente
**Detectado en:** módulo o tarea

### Problema
Qué ocurre, dónde ocurre y cómo afecta al usuario o al sistema.

### Opciones
Cada opción con sus ventajas y desventajas. Indica cuál es la recomendada y por qué.

### Al implementarlo
Cambios necesarios, tests y documentación que se debe actualizar.
```

### Reglas

- Usa estos estados: `Pendiente`, `Aprobado`, `Aplicado` o `Descartado`.
- En los archivos del frontend, cambia solo el estado de la entrada que atendiste:
  - `Aplicado`: indica la fecha y el hash del commit del backend.
  - `Descartado`: indica el motivo.
- Los archivos del frontend se modifican pero no se commitean desde aquí (ver "Commits").
- `API.md` sigue siendo la referencia oficial de la API.

### Palabras clave

- `revisa coordinación`: lee los archivos del frontend y muéstrame las entradas `Pendiente`.
- `avisa al otro proyecto`: registra en `cambios-para-frontend.md` los cambios hechos que le afecten.
- `recomienda al otro proyecto`: registra en `recomendaciones-para-frontend.md` el problema o la sugerencia.
- `aplica pendiente`: aplica la entrada que yo indique y actualiza su estado al terminar.
- `descarta pendiente`: marca la entrada que yo indique como `Descartado`, con el motivo.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application running on PHP 8.5. You are an expert with the Laravel ecosystem. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists (settled decisions, non-obvious traps, standing constraints). Framework and package guidelines that only apply to specific paths (testing, frontend, components) also live there, under `.ai/rules/boost` — this is not just recorded decisions, it is load-bearing guidance you have not seen inline. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.
- Record a rule with `record-rule` only when the user explicitly asks for one. Instructions for the work at hand are not rules, no matter how emphatic: "remove this typo", "use X here" are work to do, not rules to record. Never record a rule on your own initiative, as a byproduct of a change, or to summarize what you just did. When the user does ask, pass a `glob` (e.g. `app/Http/Controllers/**`), a short `title`, and a few-line `note`. Use `record-rule` rather than your native memory or notes tool, because native memory is personal and session-scoped, while only `.ai/rules` is shared with the team and persists in the repo.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.
- After the feature tests pass, ask the user to run the complete suite with `php artisan test --compact`.

</laravel-boost-guidelines>
