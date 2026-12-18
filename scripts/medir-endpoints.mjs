// Mide el tiempo de respuesta de cinco endpoints del API (E-11) contra la base de pruebas sembrada.
// Uso: node scripts/medir-endpoints.mjs <baseUrl> [peticiones]   (p. ej. http://127.0.0.1:8001/api 100)
// Las peticiones son secuenciales: no mide concurrencia. Sin dependencias externas.

const base = process.argv[2] ?? 'http://127.0.0.1:8001/api';
const repeticiones = Number(process.argv[3] ?? 100);
const calentamiento = 10;
const ZONA_MS = -5 * 60 * 60 * 1000; // America/Guayaquil (UTC-5, sin horario de verano)

const hoy = new Date(Date.now() + ZONA_MS);
const iso = (d) => d.toISOString().slice(0, 10);
const manana = new Date(hoy.getTime() + 24 * 60 * 60 * 1000);
const fechaCita = iso(manana.getUTCDay() === 0 ? new Date(manana.getTime() + 86400000) : manana);

async function login(email, password) {
    const res = await fetch(`${base}/login`, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, password }),
    });
    if (res.status !== 200) throw new Error(`login ${email}: ${res.status}`);
    return (await res.json()).token;
}

const endpoints = [
    { nombre: 'GET /patients?per_page=15', rol: 'secretaria', ruta: '/patients?per_page=15' },
    { nombre: 'GET /appointments?date=…&status=programada', rol: 'secretaria', ruta: `/appointments?date=${fechaCita}&status=programada` },
    { nombre: 'GET /schedule/available-slots?date=…', rol: 'secretaria', ruta: `/schedule/available-slots?date=${fechaCita}` },
    { nombre: 'GET /dashboard', rol: 'admin', ruta: '/dashboard' },
    {
        nombre: 'GET /reports/payments (mes)',
        rol: 'admin',
        ruta: `/reports/payments?period=month&year=${hoy.getUTCFullYear()}&month=${hoy.getUTCMonth() + 1}`,
    },
];

const tokens = {
    secretaria: await login('secretaria@consultorio.com', '$secretaria-193'),
    admin: await login('admin@consultorio.com', '$admin-193'),
};

function percentil(valores, p) {
    const orden = [...valores].sort((a, b) => a - b);
    return orden[Math.min(orden.length - 1, Math.ceil((p / 100) * orden.length) - 1)];
}

const filas = [];
for (const e of endpoints) {
    const tiempos = [];
    let errores = 0;
    let primerError = '';
    for (let i = 0; i < repeticiones + calentamiento; i++) {
        const inicio = performance.now();
        const res = await fetch(base + e.ruta, { headers: { Accept: 'application/json', Authorization: `Bearer ${tokens[e.rol]}` } });
        const cuerpo = await res.text();
        const duracion = performance.now() - inicio;
        if (i < calentamiento) continue;
        if (res.status !== 200) {
            errores++;
            if (!primerError) primerError = `${res.status} ${cuerpo.slice(0, 120)}`;
        }
        tiempos.push(duracion);
        // Pausa fuera de la medición: throttle:api permite 120 peticiones por minuto y usuario.
        await new Promise((resolver) => setTimeout(resolver, 600));
    }
    filas.push({
        endpoint: e.nombre,
        rol: e.rol,
        peticiones: tiempos.length,
        errores,
        p50: percentil(tiempos, 50),
        p95: percentil(tiempos, 95),
        max: Math.max(...tiempos),
        primerError,
    });
}

console.log(`Fecha de cita usada: ${fechaCita}. Peticiones medidas por endpoint: ${repeticiones} (tras ${calentamiento} de calentamiento).`);
console.log('| Endpoint | Rol | Peticiones | No 200 | p50 (ms) | p95 (ms) | Máx. (ms) |');
console.log('|---|---|---:|---:|---:|---:|---:|');
for (const f of filas) {
    console.log(`| ${f.endpoint} | ${f.rol} | ${f.peticiones} | ${f.errores} | ${f.p50.toFixed(1)} | ${f.p95.toFixed(1)} | ${f.max.toFixed(1)} |`);
}
for (const f of filas.filter((x) => x.primerError)) {
    console.log(`\nPrimera respuesta distinta de 200 en «${f.endpoint}»: ${f.primerError}`);
}
