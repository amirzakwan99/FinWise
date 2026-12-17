# Technology stack and version policy
Baseline verified 2026-12-14: PHP 8.5 latest patch, Laravel 13 latest patch, official React starter kit (React 19, TypeScript, Inertia, Vite, Tailwind 4, shadcn/ui/Radix). PHP 8.6 is released but Laravel official compatibility currently ends at 8.5. Upgrade only after official support and CI. PostgreSQL 18 latest patch is deliberately selected for maturity; Redis supported stable image. Node active LTS for build only; no SSR/Node runtime initially. Composer 2 and npm lockfiles; never ignore platform requirements. Record resolved versions and image digests in Phase 00. Sources: https://www.php.net/releases/ ; https://laravel.com/php/docs/13.x/releases ; https://laravel.com/php/docs/13.x/starter-kits ; https://www.postgresql.org/support/versioning/ .

| Stage | Tools | Policy |
|---|---|---|
| Core | Fortify, Eloquent, Laravel Scheduler/Queue, Redis, Nginx, PHP-FPM, Docker Compose | required when applicable |
| Quality | Pint, Larastan/PHPStan, Pest/PHPUnit, ESLint, Prettier, Vitest, Testing Library, Playwright, Laravel Boost | dev/CI only; compatible versions |
| UI | Lucide, Recharts, TanStack Table, date-fns, Sonner, i18next | add when needed |
| Optional UI | React Hook Form/Zod, TanStack Query/Virtual, Zustand, Motion, Storybook | avoid duplicating Inertia forms/state; justify |
| Imports/reports | League CSV, OpenSpout, Dompdf; PhpSpreadsheet only for advanced needs | respective phases |
| PWA | Workbox or equivalent | phase 20 |
| Integrations | Sanctum, OpenAPI, Laravel Notifications, optional Reverb/Echo | corresponding phases |
| Operations | GitHub Actions/GHCR, Trivy, Gitleaks, Dependabot, Restic, k6, Mailpit, Horizon/Pulse | scoped by phase |
| Optional | Scout/Meilisearch, Socialite, Telescope, Rector, RabbitMQ, S3-compatible storage, pgvector, Ollama, AI SDK, OCR/Tesseract, OpenTelemetry, Prometheus/Grafana/Loki/Alloy | require justification, compatible versions and resource measurement; no mandatory runtime dependency |

Do not install every package upfront. Verify license, maintenance, vulnerability status and compatibility before adoption. Commit lockfiles; use reproducible installs and pinned image digests for releases.
