FROM debian:bookworm-slim

RUN apt-get update \
    && apt-get install -y --no-install-recommends ices2 gettext-base wget ca-certificates \
    && rm -rf /var/lib/apt/lists/*

COPY ices.xml.template /etc/ices2/ices.xml.template
COPY ices-entrypoint.sh /usr/local/bin/ices-entrypoint.sh
COPY next-track.sh /usr/local/bin/next-track.sh
RUN chmod +x /usr/local/bin/ices-entrypoint.sh /usr/local/bin/next-track.sh

ENTRYPOINT ["/usr/local/bin/ices-entrypoint.sh"]
