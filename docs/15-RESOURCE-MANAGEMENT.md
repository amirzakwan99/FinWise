# Resource management and performance
Target ASUS Vivobook X1502ZA, i5-1235U, 16GB RAM, ~512GB NVMe, external ADATA 1TB, UmbrelOS with Immich/Jellyfin/other apps. Dedicated PostgreSQL container, not Immich DB. No live capacity measurements available; budgets are targets, not guarantees.

| Service | Initial memory ceiling | Guidance |
|---|---:|---|
| PostgreSQL | 768 MiB | shared_buffers=128MB, work_mem=4MB per operation, maintenance_work_mem=64MB, max_connections=30, effective_cache_size=512MB planner estimate, shm_size=256MB |
| PHP-FPM | 384 MiB | start 2–3 workers, measure actual RSS |
| Redis | 128 MiB | maxmemory ~80 MiB, noeviction for queue integrity; cache TTLs and monitor; separate cache instance if pressure |
| Worker | 256 MiB | one worker, bounded batches, recycle max-jobs/max-time, timeout < retry_after |
| Scheduler | 128 MiB | one scheduler, no overlap |
| Nginx | 64 MiB | bounded uploads |

Ceilings sum ~1.69 GiB; target normal usage 1–1.5 GiB, not enforced guarantee. Start PostgreSQL CPU cap 1 equivalent only if needed; measure throttling. No always-on Node, Ollama, RabbitMQ, Meilisearch, Reverb, Grafana stack by default. CI builds off server. Use internal SSD for DB; encrypted backups external plus independent copy. Before deployment run free -h, uptime, df -h, docker stats --no-stream; measure during Immich indexing and Jellyfin transcoding. Aim >=2GB available before deployment, preferably >=4GB; if <2GB tune/defer optional services, <1GB do not deploy until capacity addressed. Benchmark idle and representative 2 concurrent users, 100k synthetic transactions and 10k CSV rows on isolated DB; initial targets p95 typical reads <500ms server-side, import bounded batches <=500 rows and no OOM. Record actual baseline, query plans, memory peaks and CPU; adjust limits based on evidence, not arbitrary estimates. Do not change existing Umbrel containers without permission.

## Phase 00 local observation

On 2026-12-25 around 14:46 UTC, Docker Desktop 29.10.1 on Windows/WSL2 reported the following with `docker stats --no-stream` after container recreation and the regression suite. The database held only the framework migration table. The optional Mailpit service was off.

| Service | Memory (MiB) | CPU |
|---|---:|---:|
| PostgreSQL | 22.46 | 0.03% |
| PHP-FPM | 30.48 | 0.01% |
| Redis | 5.75 | 0.15% |
| Worker | 31.08 | 0.00% |
| Scheduler | 30.35 | 0.07% |
| Nginx | 10.43 | 0.00% |

This single near-idle sample totals 130.55 MiB. It excludes the Docker VM, builds and test runners. Peak usage and host headroom remain unknown. The ledger and CSV workloads require later modules and were outside this foundation test. No UmbrelOS measurements were taken.
