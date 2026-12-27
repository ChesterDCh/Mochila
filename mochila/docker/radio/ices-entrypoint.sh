#!/bin/sh
# Supervisor de ices2: lo arranca/detiene según /control/state (on_air=1|0)
# y atiende las peticiones de "saltar pista" (/control/skip → SIGHUP, que en
# ices2 pasa a la siguiente pista; SIGUSR1 solo refresca metadatos) que deja el
# panel de administración a través de Laravel.
set -e

envsubst '${ICECAST_HOST} ${ICECAST_SOURCE_PASSWORD} ${RADIO_NAME} ${RADIO_DESCRIPTION} ${RADIO_GENRE}' \
    < /etc/ices2/ices.xml.template > /etc/ices2/ices.xml

# PHP-FPM (www-data) escribe en estas carpetas compartidas.
mkdir -p /control
chmod 0777 /control /music 2>/dev/null || true

PID=
stop_ices() {
    if [ -n "$PID" ]; then
        kill "$PID" 2>/dev/null || true
        wait "$PID" 2>/dev/null || true
        PID=
        rm -f /control/current
        echo "[ices] Emisión detenida"
    fi
}
trap 'stop_ices; exit 0' TERM INT

echo "[ices] Esperando a icecast en ${ICECAST_HOST}:8000..."
# Icecast 2.4 no acepta HEAD (--spider): se hace un GET real.
until wget -q -O /dev/null "http://${ICECAST_HOST}:8000/status-json.xsl"; do
    sleep 2
done

reported=
while true; do
    if grep -q '^on_air=1$' /control/state 2>/dev/null && grep -q . /control/playlist.txt 2>/dev/null; then
        want=1
    else
        want=0
    fi

    # ices2 terminó por su cuenta (p. ej. archivo ilegible): se relanza.
    if [ -n "$PID" ] && ! kill -0 "$PID" 2>/dev/null; then
        wait "$PID" 2>/dev/null || true
        PID=
        echo "[ices] ices2 terminó; reintentando en 5 s"
        sleep 5
    fi

    if [ "$want" = 1 ] && [ -z "$PID" ]; then
        echo "[ices] Iniciando emisión"
        ices2 /etc/ices2/ices.xml &
        PID=$!
        reported=
    elif [ "$want" = 0 ]; then
        stop_ices
        if [ -z "$reported" ]; then
            echo "[ices] Fuera del aire (apagada desde el panel o playlist vacía)"
            reported=1
        fi
    fi

    if [ -f /control/skip ]; then
        rm -f /control/skip
        [ -n "$PID" ] && kill -HUP "$PID" && echo "[ices] Saltando pista"
    fi

    sleep 1
done
