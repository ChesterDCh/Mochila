#!/bin/sh
# Lo invoca ices2 cada vez que necesita la siguiente pista: debe imprimir la
# ruta de un .ogg. La playlist (pistas activas en orden) y el modo los
# escribe Laravel en /control (ver App\Services\RadioService).
PLAYLIST=/control/playlist.txt
STATE=/control/state
POSITION=/control/position
CURRENT=/control/current

[ -s "$PLAYLIST" ] || exit 1
total=$(grep -c . "$PLAYLIST")
[ "$total" -gt 0 ] || exit 1

last=$(cat "$POSITION" 2>/dev/null || echo 0)
case "$last" in ''|*[!0-9]*) last=0 ;; esac

if grep -q '^shuffle=1$' "$STATE" 2>/dev/null && [ "$total" -gt 1 ]; then
    # Aleatorio sin repetir la pista que acaba de sonar.
    idx=$last
    while [ "$idx" -eq "$last" ]; do
        idx=$(( $(od -An -N2 -tu2 /dev/urandom) % total + 1 ))
    done
else
    idx=$(( last % total + 1 ))
fi

track=$(grep . "$PLAYLIST" | sed -n "${idx}p")
echo "$idx" > "$POSITION"
printf '%s\n' "$track" > "$CURRENT.tmp" && mv "$CURRENT.tmp" "$CURRENT"
printf '%s\n' "$track"
