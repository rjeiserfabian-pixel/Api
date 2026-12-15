#!/bin/sh
# Arranque en Render: Apache en el puerto que indica la plataforma + el worker en segundo plano.
set -e
cd /var/www/html
PORT="${PORT:-10000}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# La API llama a su propio motor por HTTP: debe usar el mismo puerto
export API_INTERNAL_URL="${API_INTERNAL_URL:-http://127.0.0.1:${PORT}}"

# Render termina el HTTPS delante de Apache: confiar en X-Forwarded-Proto (cookies seguras y enlaces https)
export PORTAL_PROXY_CONFIABLE="${PORTAL_PROXY_CONFIABLE:-1}"

# Carpetas de trabajo (el contenido se pierde al reiniciar en el plan gratis de Render)
mkdir -p storage logs
for d in XML FIRMA CDR PDF PDF_TICKET BAJA GUIA RESUMEN REVERSION RETENCION; do
    mkdir -p "files/facturacion_electronica/$d"
done
chown -R www-data:www-data storage logs files

# Worker (reintentos, avisos, vencimientos): se reinicia solo si se detiene
( while true; do php bin/worker.php; sleep 5; done ) &

exec apache2-foreground
