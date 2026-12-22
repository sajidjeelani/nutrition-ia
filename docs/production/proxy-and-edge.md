# Proxy and edge configuration

Status: **application support implemented and tested; no load balancer, provider or network is provisioned.** Nothing in this document describes a deployed OVH or other environment.

## Intended topology

```
Internet ──HTTPS──▶ load balancer / reverse proxy (TLS termination)
                         │  private network only
                         ▼
                Laravel application tier (HTTP)  ──▶ MySQL (TLS)
```

- TLS terminates at the load balancer. The backend hop is on a private network.
- **The application tier must not be reachable from the public internet.** A firewall or security group must allow application traffic only from the load balancer's addresses. This is an infrastructure guarantee that the application cannot verify.

## How Laravel trusts the proxy

Laravel's own `TrustProxies` middleware is replaced in `bootstrap/app.php` by `App\Http\Middleware\TrustEdgeProxies`. That class is a thin subclass that reads `config/edge.php` on each request. Forwarded-header parsing stays in Symfony/Laravel; no controller or service reads `X-Forwarded-*` directly.

| Variable | Meaning | Default |
|---|---|---|
| `EDGE_BEHIND_LOAD_BALANCER` | `true` only when every request arrives through the load balancer | `false` (local: direct) |
| `TRUSTED_PROXIES` | Comma-separated load balancer IPs/CIDRs, e.g. its private subnet | empty |
| `TRUSTED_PROXY_HEADERS` | Forwarded headers to accept: `for`, `proto`, `port`, optionally `host` | `for,proto,port` |
| `EDGE_ORIGIN_PRIVATE` | Declares the origin is reachable only through the proxy; required for `*` | `false` |

Rules, enforced by `App\Services\Security\EdgeConfiguration`:

- **Fail closed.** If any edge setting is missing or invalid, no proxy is trusted at all. Production also lists the problem as a `ProductionSafety` issue, and `SecurityHeaders` then answers every request with 503.
- **No blanket wildcard.** `*` is accepted only together with `EDGE_ORIGIN_PRIVATE=true`, and is reported as edge mode `load_balancer_wildcard`. Use it only if the provider's load balancer addresses are dynamic, and record in the deployment review which firewall rule makes the origin private. `0.0.0.0/0`, `::/0` and other `/0` ranges are rejected as disguised wildcards.
- **Explicit ranges preferred.** Configure the load balancer's private address or subnet. Never use a public range, and never commit real addresses to the repository.
- **Minimum headers.** `for` (client IP) and `proto` (HTTPS) are required, and `port` is recommended. `host` is optional and off by default. `prefix`, `Forwarded` and AWS-ELB variants are refused.
- **Platform defaults are off.** The parent middleware auto-trusts every proxy on Laravel Cloud, Forge and Vapor; that path is disabled here.
- `TRUSTED_PROXIES` set while `EDGE_BEHIND_LOAD_BALANCER` is false is reported as `trusted_proxies_without_edge_mode`.

Diagnostic codes (no addresses are ever printed):

- `trusted_proxies_missing`
- `trusted_proxies_invalid`
- `trusted_proxies_wildcard_unjustified`
- `trusted_proxy_headers_incomplete`
- `trusted_proxy_headers_invalid`
- `trusted_proxies_without_edge_mode`

`php artisan seve:security-check` prints the edge mode, the number of proxy entries and the trusted header names.

## Canonical host stays separate

Trusting a proxy does not mean trusting any hostname it forwards.

- `CanonicalAccountHost` rejects every production request whose host differs from `APP_URL` with a 400. This applies even when `host` is a trusted forwarded header.
- Security links (password reset, email verification, patient and staff invitations) are built by `AccountLinks` from `APP_URL` only. Request `Host` and forwarded headers never affect them.
- If the load balancer rewrites `Host`, either forward the original `Host` header, or add `host` to `TRUSTED_PROXY_HEADERS` so the canonical check sees the public hostname.

## HTTPS, cookies and headers

- **HTTPS detection.** Behind a trusted proxy, `X-Forwarded-Proto: https` makes `$request->isSecure()` true. That satisfies the production HTTPS gate, enables HSTS, and makes generated URLs use `https://`.
- **Cookies.** Session and trusted-browser cookies use `SESSION_SECURE_COOKIE=true` explicitly in production, so they are `Secure` regardless of how the scheme was detected.
- **Untrusted sources are ignored.** A direct request that carries `X-Forwarded-Proto: https` is still plain HTTP, so production returns 503.
- **Response headers.** CSP, `X-Frame-Options: DENY`, `nosniff`, `no-referrer` and `no-store` are unchanged by the proxy.

## Client IP, audit and rate limits

- `$request->ip()` returns the client address that the trusted proxy appended. Symfony walks `X-Forwarded-For` from the right and skips trusted hops, so values the client prepends itself are ignored.
- Audit events store only an HMAC of that address (`ip_hash`). Raw IPs are not stored or shown.
- Login, reset, verification, MFA and invitation throttles key on that address. Different clients behind the same load balancer therefore keep separate budgets, and spoofing `X-Forwarded-For` does not reset a limit.
- From an untrusted source, `X-Forwarded-For` is ignored and `REMOTE_ADDR` is used.

## Still required before production

- Choose the provider and its load balancer. Confirm the addresses it connects from, whether it overwrites or appends `X-Forwarded-For`, and how it forwards `Host` and the port.
- Put the application tier on a private network with a firewall restricted to the load balancer, and document it.
- Set the variables above through the host's secret/config facility, then run `php artisan seve:security-check` on the target. The output must show no edge issues.
- Run an end-to-end check from outside: HTTPS only, HSTS present, direct origin access refused, audit IP hashes differ per client.
- Shared cache for rate limits and TOTP replay protection across application instances (already listed in `account-security.md`).

Automated coverage: `tests/Feature/EdgeProxyTest.php`.
