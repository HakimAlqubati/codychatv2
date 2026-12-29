#!/usr/bin/env bash
set -Eeuo pipefail

# Standalone Mic Studio SFU deployment. Generates fresh credentials and keeps
# all runtime secrets under /opt (never in the CodyChat public addon directory).
# Example: DOMAIN=voice.example.com PHP_GROUP=www-data ./deploy-livekit.sh

SOURCE_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
DEPLOY_DIR="${MIC_STUDIO_DEPLOY_DIR:-/opt/mic-studio-livekit}"
DOMAIN="${DOMAIN:-}"
PHP_GROUP="${PHP_GROUP:-auto}"
if [[ "$PHP_GROUP" == "auto" ]]; then
  if getent group www-data >/dev/null 2>&1; then PHP_GROUP="www-data"
  elif getent group apache >/dev/null 2>&1; then PHP_GROUP="apache"
  elif getent group nginx >/dev/null 2>&1; then PHP_GROUP="nginx"
  else PHP_GROUP="root"; fi
fi
PHP_CONFIG_PATH="${MIC_STUDIO_LIVEKIT_CONFIG:-/etc/mic-studio/livekit.php}"
LIVEKIT_IMAGE_TAG="${LIVEKIT_IMAGE_TAG:-v1.14.1}"
REDIS_IMAGE_TAG="${REDIS_IMAGE_TAG:-7.4.12-bookworm}"
CADDY_IMAGE_TAG="${CADDY_IMAGE_TAG:-2.11.9-alpine}"
ROTATE_KEYS="${ROTATE_KEYS:-NO}"

fail(){ printf 'Mic Studio LiveKit: %s\n' "$1" >&2; exit 1; }
[[ "${EUID}" -eq 0 ]] || fail 'شغّل هذا الملف بصلاحية root على خادم الصوت.'
command -v docker >/dev/null 2>&1 || fail 'Docker غير مثبت.'
docker compose version >/dev/null 2>&1 || fail 'Docker Compose plugin غير متاح.'
command -v openssl >/dev/null 2>&1 || fail 'openssl غير متاح.'
command -v getent >/dev/null 2>&1 || fail 'getent غير متاح لفحص DNS.'
command -v curl >/dev/null 2>&1 || fail 'curl مطلوب لفحص إصدار شهادة TLS بعد التشغيل.'
[[ -n "$DOMAIN" ]] || read -r -p 'اسم نطاق خدمة الصوت (مثال voice.example.com): ' DOMAIN
[[ "$DOMAIN" =~ ^[A-Za-z0-9]([A-Za-z0-9.-]*[A-Za-z0-9])?\.[A-Za-z]{2,}$ ]] || fail 'اسم النطاق غير صالح.'
[[ "$LIVEKIT_IMAGE_TAG" =~ ^v[0-9]+\.[0-9]+\.[0-9]+$ ]] || fail 'وسم LiveKit يجب أن يكون إصداراً ثابتاً مثل v1.14.1.'
[[ "$REDIS_IMAGE_TAG" =~ ^[0-9]+\.[0-9]+\.[0-9]+-bookworm$ ]] || fail 'وسم Redis يجب أن يكون إصداراً ثابتاً مثل 7.4.12-bookworm.'
[[ "$CADDY_IMAGE_TAG" =~ ^[0-9]+\.[0-9]+\.[0-9]+-alpine$ ]] || fail 'وسم Caddy يجب أن يكون إصداراً ثابتاً مثل 2.11.9-alpine.'
getent ahostsv4 "$DOMAIN" >/dev/null 2>&1 || fail 'اسم النطاق لا يحل إلى عنوان IPv4 بعد؛ اضبط DNS ثم أعد المحاولة.'
getent group "$PHP_GROUP" >/dev/null 2>&1 || fail "المجموعة '$PHP_GROUP' غير موجودة. مرّر PHP_GROUP باسم مجموعة PHP-FPM إذا كان CodyChat على الخادم نفسه."

if [[ -f "$DEPLOY_DIR/.env" || -f "$PHP_CONFIG_PATH" ]]; then
  [[ "$ROTATE_KEYS" == "YES" ]] || fail "يوجد إعداد سابق. لم يتم استبدال المفاتيح. للتدوير المقصود فقط أعد التشغيل مع ROTATE_KEYS=YES (سيؤدي إلى إعادة اتصال العملاء بالمفاتيح الجديدة)."
fi

for port in 80 443 6379 7880 7881; do
  if command -v ss >/dev/null 2>&1 && ss -ltn "sport = :$port" | grep -q LISTEN; then
    fail "المنفذ TCP $port مستخدم بالفعل. حرّر المنفذ أو خصص عنوان IP ونطاقاً مستقلاً قبل المتابعة."
  fi
done
if command -v ss >/dev/null 2>&1 && ss -lun "sport = :443" | grep -q UNCONN; then
  fail 'المنفذ UDP 443 مستخدم بالفعل؛ يلزم تحريره لخدمة TURN/UDP أو اختيار مخطط TURN مختلف.'
fi

install -d -m 0750 -o root -g root "$DEPLOY_DIR"
install -m 0640 -o root -g root "$SOURCE_DIR/docker-compose.yml" "$DEPLOY_DIR/docker-compose.yml"
API_KEY="$(openssl rand -hex 10 | tr '[:lower:]' '[:upper:]')"
API_SECRET="$(openssl rand -hex 32)"
REDIS_PASSWORD="$(openssl rand -hex 32)"

umask 077
cat > "$DEPLOY_DIR/.env" <<EOF
LIVEKIT_IMAGE_TAG=$LIVEKIT_IMAGE_TAG
REDIS_IMAGE_TAG=$REDIS_IMAGE_TAG
CADDY_IMAGE_TAG=$CADDY_IMAGE_TAG
REDIS_PASSWORD=$REDIS_PASSWORD
EOF
cat > "$DEPLOY_DIR/livekit.yaml" <<EOF
port: 7880
log_level: info
rtc:
  tcp_port: 7881
  port_range_start: 50000
  port_range_end: 60000
  use_external_ip: true
redis:
  address: 127.0.0.1:6379
  password: $REDIS_PASSWORD
keys:
  $API_KEY: $API_SECRET
turn:
  enabled: true
  domain: $DOMAIN
  udp_port: 443
EOF
cat > "$DEPLOY_DIR/Caddyfile" <<EOF
{
    # LiveKit uses UDP/443 for TURN/UDP. Disable Caddy HTTP/3 on this
    # dedicated voice hostname to avoid a UDP/443 socket collision.
    servers {
        protocols h1 h2
    }
}

$DOMAIN {
    reverse_proxy 127.0.0.1:7880
}
EOF

install -d -m 0750 -o root -g "$PHP_GROUP" "$(dirname "$PHP_CONFIG_PATH")"
cat > "$PHP_CONFIG_PATH" <<EOF
<?php
return array(
    'url' => 'wss://$DOMAIN',
    'api_key' => '$API_KEY',
    'api_secret' => '$API_SECRET',
);
EOF
chown root:"$PHP_GROUP" "$PHP_CONFIG_PATH"
chmod 0640 "$PHP_CONFIG_PATH"
chmod 0600 "$DEPLOY_DIR/.env" "$DEPLOY_DIR/livekit.yaml"
chmod 0640 "$DEPLOY_DIR/Caddyfile"

if command -v ufw >/dev/null 2>&1; then
  ufw allow 80/tcp >/dev/null || true
  ufw allow 443/tcp >/dev/null || true
  ufw allow 443/udp >/dev/null || true
  ufw allow 7881/tcp >/dev/null || true
  ufw allow 50000:60000/udp >/dev/null || true
fi

docker compose -f "$DEPLOY_DIR/docker-compose.yml" --env-file "$DEPLOY_DIR/.env" pull
docker compose -f "$DEPLOY_DIR/docker-compose.yml" --env-file "$DEPLOY_DIR/.env" up -d

printf '\nانتظار شهادة TLS وفحص مصادقة LiveKit API…\n'
endpoint_ready=0
api_ready=0
b64url(){ base64 | tr -d '\n=' | tr '+/' '-_'; }
for attempt in $(seq 1 30); do
  if curl --silent --show-error --fail --max-time 5 "https://$DOMAIN/" >/dev/null 2>&1; then endpoint_ready=1; fi
  if [[ "$endpoint_ready" -eq 1 ]]; then
    now="$(date +%s)"
    header="$(printf '%s' '{"alg":"HS256","typ":"JWT"}' | b64url)"
    payload="$(printf '{"iss":"%s","sub":"mic-studio-deploy-check","nbf":%s,"iat":%s,"exp":%s,"video":{"roomList":true}}' "$API_KEY" "$((now-5))" "$now" "$((now+60))" | b64url)"
    signing="$header.$payload"
    signature="$(printf '%s' "$signing" | openssl dgst -sha256 -mac HMAC -macopt "hexkey:$API_SECRET" -binary | b64url)"
    token="$signing.$signature"
    if curl --silent --show-error --fail --max-time 5 -X POST "https://$DOMAIN/twirp/livekit.RoomService/ListRooms" \
      -H "Authorization: Bearer $token" -H 'Content-Type: application/json' -d '{}' >/dev/null 2>&1; then
      api_ready=1
      break
    fi
  fi
  sleep 4
done

printf '\nMic Studio LiveKit deployment result\n'
printf 'Runtime directory: %s\n' "$DEPLOY_DIR"
printf 'WebSocket URL: wss://%s\n' "$DOMAIN"
printf 'Private PHP credentials: %s\n' "$PHP_CONFIG_PATH"
printf 'Pinned LiveKit server: %s\n' "$LIVEKIT_IMAGE_TAG"
printf 'Pinned Redis image: %s\n' "$REDIS_IMAGE_TAG"
printf 'Pinned Caddy image: %s\n' "$CADDY_IMAGE_TAG"
printf 'Required public inbound ports: TCP 80,443,7881; UDP 443,50000-60000.\n'
if [[ "$endpoint_ready" -eq 1 ]]; then
  printf 'HTTPS endpoint check: passed.\n'
else
  printf 'HTTPS endpoint check: not ready. Verify DNS A record, cloud firewall, TCP 80/443 and Caddy logs.\n' >&2
fi
if [[ "$api_ready" -eq 1 ]]; then
  printf 'Authenticated LiveKit RoomService check: passed.\n'
else
  printf 'Authenticated LiveKit RoomService check: not ready. Check server logs, API key/secret and TLS reverse proxy.\n' >&2
fi
if [[ "$api_ready" -ne 1 ]]; then
  docker compose -f "$DEPLOY_DIR/docker-compose.yml" --env-file "$DEPLOY_DIR/.env" logs --tail=40 caddy livekit >&2 || true
  printf 'Deployment is NOT ready. Fix the reported DNS/firewall/TLS/API issue, then verify with the Mic Studio admin health check.\n' >&2
  exit 1
fi
printf 'Service status: docker compose -f "%s/docker-compose.yml" --env-file "%s/.env" ps\n' "$DEPLOY_DIR" "$DEPLOY_DIR"
printf 'Runtime credentials are stored outside the public addon directory with root-only permissions.\n'
if [[ "$PHP_GROUP" == 'root' ]]; then
  printf 'PHP_GROUP is root-only. If CodyChat is on this server, rerun with PHP_GROUP set to its PHP-FPM group. If CodyChat is remote, copy the private config securely to that host and set owner root plus its PHP-FPM group, mode 0640.\n'
else
  printf 'The private config is readable by PHP group %s. If CodyChat is on another server, transfer it securely and set the PHP-FPM group and mode 0640 there.\n' "$PHP_GROUP"
fi
