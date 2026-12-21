<?php

/*
 * Proxies whose X-Forwarded-For and X-Forwarded-Proto headers are trusted
 * (read by Laravel's TrustProxies middleware; the headers are chosen in
 * bootstrap/app.php).
 *
 * In production a request passes the Synology reverse proxy, then the
 * nginx container (docs/deployment-plan.md; no Cloudflare proxy, but its
 * ranges are kept in case it is put behind Cloudflare). Laravel walks
 * X-Forwarded-For from the right and skips the trusted addresses, so the
 * client IP (used by the login rate limit and the security event log) is
 * the first address that is not one of these:
 *
 * - 172.16.0.0/12: Docker networks. The Synology proxy reaches the
 *   published port through Docker, so the app sees a Docker gateway
 *   address. Not the whole LAN: a LAN client must not be able to set its
 *   own X-Forwarded-For.
 * - Cloudflare's ranges, from https://www.cloudflare.com/ips (checked
 *   2026-12-21; they change rarely, check them once a year).
 *
 * A client that bypasses Cloudflare (connects to the NAS directly) gets its
 * own address: the Synology proxy appends it, and it is not trusted.
 *
 * TRUSTED_PROXIES (comma-separated) replaces the whole list.
 */

$cloudflare = [
    '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22',
    '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
    '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
    '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
    '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32',
    '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
];

return [
    'proxies' => env('TRUSTED_PROXIES') ?: ['172.16.0.0/12', ...$cloudflare],
];
