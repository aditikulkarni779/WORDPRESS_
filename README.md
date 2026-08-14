# WooCommerce SmartStore

Custom e-commerce management & analytics plugin extending WooCommerce. Production-oriented portfolio project — modular architecture, REST API, AJAX UI, security-first design.

Full documentation lands in later phases (see `progress.md` for live status; `docs/` populated from Phase 16 onward).

## Quick start (Docker)

```bash
cp .env.example .env
docker compose up -d
```

WordPress: http://localhost:8080
phpMyAdmin (optional): `docker compose --profile tools up -d` → http://localhost:8081
WP-CLI: `docker compose --profile tools run --rm wpcli <command>`

## Status

See [progress.md](progress.md) for current phase and full action log.
