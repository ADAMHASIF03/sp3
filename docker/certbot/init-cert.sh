#!/usr/bin/env bash
# ---------------------------------------------------------------------------
# One-time TLS bootstrap for sp3.uis.edu.my
#
# The chicken-and-egg problem this solves:
#   nginx won't start without a certificate at the ssl_certificate path,
#   and certbot can't get a certificate without nginx answering the ACME
#   challenge on port 80.
#
# So: write a throwaway self-signed cert, start nginx with it, let certbot
# replace it over HTTP-01, reload nginx. Run this ONCE per server.
#
#   ./docker/certbot/init-cert.sh
#
# Re-running is safe but will re-issue; mind Let's Encrypt's rate limit of
# 5 duplicate certificates per week. Use STAGING=1 while testing.
# ---------------------------------------------------------------------------
set -euo pipefail

DOMAIN="${DOMAIN:-sp3.uis.edu.my}"
EMAIL="${EMAIL:?Set EMAIL=you@uis.edu.my — Let\'s Encrypt sends expiry warnings there}"
STAGING="${STAGING:-0}"

COMPOSE="docker compose"
CERT_PATH="/etc/letsencrypt/live/${DOMAIN}"

log() { printf '\n[init-cert] %s\n' "$*"; }

# ---------------------------------------------------------------------------
# Preflight. Each of these has bitten someone at 2am.
# ---------------------------------------------------------------------------
log "preflight"

[[ -f .env ]] || { echo "ERROR: ./.env missing. Copy it from /srv/esoalselidik/.env first."; exit 1; }

if ! getent hosts "${DOMAIN}" >/dev/null 2>&1; then
    echo "ERROR: ${DOMAIN} does not resolve from this host."; exit 1
fi

echo "  ${DOMAIN} resolves to: $(getent hosts "${DOMAIN}" | awk '{print $1}' | tr '\n' ' ')"
echo "  NOTE: Let's Encrypt validates from the PUBLIC internet, not from here."
echo "        The public A record must point at the address BTM forwards to this box."
read -rp "  Has BTM published the public A record AND forwarded ports 80+443? [y/N] " ok
[[ "${ok}" == "y" || "${ok}" == "Y" ]] || { echo "Stopping. Ask BTM first."; exit 1; }

# ---------------------------------------------------------------------------
# 1. Throwaway self-signed cert so nginx can boot
# ---------------------------------------------------------------------------
log "creating temporary self-signed certificate"

${COMPOSE} run --rm --entrypoint sh certbot -c "
    mkdir -p ${CERT_PATH} /var/www/certbot
    openssl req -x509 -nodes -newkey rsa:2048 -days 1 \
        -keyout ${CERT_PATH}/privkey.pem \
        -out    ${CERT_PATH}/fullchain.pem \
        -subj '/CN=${DOMAIN}'
"

# ---------------------------------------------------------------------------
# 2. Start nginx so it can serve the ACME challenge
# ---------------------------------------------------------------------------
log "starting web container"
${COMPOSE} up -d web
sleep 5

# ---------------------------------------------------------------------------
# 3. Remove the placeholder BEFORE asking certbot for the real one
#
# If live/<domain>/ already exists and certbot didn't create it (no
# renewal/<domain>.conf), certbot refuses to overwrite and silently creates a
# NEW lineage at live/<domain>-0001/. nginx keeps serving the self-signed file,
# the real certificate sits unused beside it, and the renewal loop tracks the
# wrong one. It reports success throughout.
#
# Safe to delete here: nginx has already loaded the placeholder into memory,
# and a reload is only attempted after certbot has written the real files.
# ---------------------------------------------------------------------------
log "removing placeholder so certbot creates a clean lineage"

${COMPOSE} run --rm --entrypoint sh certbot -c "
    rm -rf /etc/letsencrypt/live/${DOMAIN} \
           /etc/letsencrypt/archive/${DOMAIN} \
           /etc/letsencrypt/renewal/${DOMAIN}.conf
"

# ---------------------------------------------------------------------------
# 4. Request the real certificate
# ---------------------------------------------------------------------------
log "requesting certificate from Let's Encrypt"

STAGING_FLAG=""
if [[ "${STAGING}" == "1" ]]; then
    STAGING_FLAG="--staging"
    log "STAGING MODE — this certificate will NOT be trusted by browsers"
fi

if ! ${COMPOSE} run --rm --entrypoint certbot certbot \
        certonly --webroot -w /var/www/certbot \
        ${STAGING_FLAG} \
        --email "${EMAIL}" \
        --agree-tos \
        --no-eff-email \
        -d "${DOMAIN}"; then

    # Put a placeholder back, or the next nginx restart finds no certificate at
    # the configured path and refuses to start — turning a failed renewal
    # attempt into a full outage.
    log "certbot FAILED — restoring placeholder so nginx can still restart"
    ${COMPOSE} run --rm --entrypoint sh certbot -c "
        mkdir -p ${CERT_PATH}
        openssl req -x509 -nodes -newkey rsa:2048 -days 30 \
            -keyout ${CERT_PATH}/privkey.pem \
            -out    ${CERT_PATH}/fullchain.pem \
            -subj '/CN=${DOMAIN}' 2>/dev/null
    "
    echo
    echo "  Most likely causes:"
    echo "    - public A record for ${DOMAIN} missing or pointing elsewhere"
    echo "    - port 80 not forwarded to this host (ACME validates over HTTP)"
    echo "  Check from OUTSIDE campus:  curl -I http://${DOMAIN}/.well-known/acme-challenge/test"
    exit 1
fi

# Belt and braces: confirm certbot wrote to the path nginx actually reads.
if ${COMPOSE} run --rm --entrypoint sh certbot -c "ls -d /etc/letsencrypt/live/${DOMAIN}-0*" >/dev/null 2>&1; then
    log "WARNING: found a ${DOMAIN}-0001 lineage — nginx is NOT using the new certificate"
    exit 1
fi

# ---------------------------------------------------------------------------
# 5. Reload
# ---------------------------------------------------------------------------
log "reloading nginx"
${COMPOSE} exec web nginx -s reload

log "done"
echo "  Verify:  curl -sI https://${DOMAIN} | head -1"
echo "  Expiry:  ${COMPOSE} run --rm --entrypoint certbot certbot certificates"
echo
echo "  Renewal is automatic: the certbot sidecar tries every 12h and nginx"
echo "  reloads every 6h. You should never run this script again."
