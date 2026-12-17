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
