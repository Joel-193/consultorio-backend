#!/usr/bin/env bash
# Reinicia la base de pruebas de Bruno (tesis_bruno, nunca la de desarrollo), levanta la API,
# corre la colección y apaga el servidor. La salida queda en docs/tesis/pruebas/bru-run.txt.
#
# Uso: bash scripts/bruno-run.sh
set -uo pipefail

BASE_DIR="$(cd "$(dirname "$0")/.." && pwd)"
DB_NAME="tesis_bruno"
PORT=8001
SALIDA="$BASE_DIR/docs/tesis/pruebas/bru-run.txt"
TMP="$BASE_DIR/storage/logs/bruno-run-tmp"

cd "$BASE_DIR" || exit 1

# Windows no mata el php.exe que lanza Git Bash con $!: se apaga el proceso que escucha en el puerto.
pids_en_puerto() {
    netstat -ano | awk -v p=":$PORT" '$2 ~ (p "$") && $4 ~ /LISTEN|ESCUCHA/ {print $5}' | sort -u
}
apagar_servidor() {
    for pid in $(pids_en_puerto); do
        taskkill //PID "$pid" //T //F > /dev/null 2>&1
    done
}

# Si otro proceso ya usa el puerto, las peticiones se repartirían entre dos servidores sobre la misma base.
if [ -n "$(pids_en_puerto)" ]; then
    echo "El puerto $PORT ya está en uso. Ciérrelo antes de correr la colección." >&2
    exit 1
fi

# Salvaguarda: si la conexión no apunta a la base de pruebas, no se reinicia nada.
export DB_DATABASE="$DB_NAME"
if [ "$(php artisan tinker --execute 'echo DB::connection()->getDatabaseName();' 2>/dev/null)" != "$DB_NAME" ]; then
    echo "La conexión no apunta a $DB_NAME. No se reinicia ninguna base." >&2
    exit 1
fi

php artisan migrate:fresh --seed --force || exit 1

php -S "127.0.0.1:$PORT" -t public public/index.php > "$BASE_DIR/storage/logs/bruno-serve.log" 2>&1 &
trap apagar_servidor EXIT

for _ in $(seq 1 30); do
    curl -s -o /dev/null "http://127.0.0.1:$PORT/api/login" && break
    sleep 1
done

# Se corre una copia: bru escribe en el environment los IDs que crea, y el original no debe cambiar.
rm -rf "$TMP" && cp -r "$BASE_DIR/bruno" "$TMP"
(cd "$TMP" && npx --yes @usebruno/cli@latest run --env local --env-var "baseUrl=http://127.0.0.1:$PORT/api") > "$SALIDA" 2>&1
STATUS=$?
rm -rf "$TMP"

echo "bru run terminó con código $STATUS. Salida: $SALIDA"
exit $STATUS
