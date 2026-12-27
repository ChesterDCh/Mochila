#!/bin/sh
set -e

# Icecast no admite variables de entorno en su XML: se renderiza la
# plantilla con envsubst limitando la sustitución a nuestras variables.
envsubst '${ICECAST_SOURCE_PASSWORD} ${ICECAST_ADMIN_PASSWORD} ${ICECAST_HOSTNAME} ${RADIO_NAME} ${RADIO_DESCRIPTION} ${RADIO_GENRE}' \
    < /etc/icecast2/icecast.xml.template > /etc/icecast2/icecast.xml

# Arranca como root y baja a icecast2 vía <changeowner>; los logs se
# escriben en ficheros y se vuelcan a stdout con tail para `docker logs`.
mkdir -p /var/log/icecast2
touch /var/log/icecast2/error.log
chown -R icecast2 /var/log/icecast2
tail -F /var/log/icecast2/error.log &

exec icecast2 -c /etc/icecast2/icecast.xml
