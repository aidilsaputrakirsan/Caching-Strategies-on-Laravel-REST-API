# Comparative Study of Caching Strategies on Laravel REST API for Healthcare Information Systems

Reproducible benchmark comparing **four cache strategies** — Redis 7, Memcached 1.6,
Laravel Octane (Swoole) in-memory, and File cache — on a Laravel 12 REST API serving a
**Zipfian healthcare workload** (synthetic SIM-RS / e-Puskesmas data, no real PII).

Companion artifact for a manuscript targeting **IJECE / BEEI / IJEECS** (IAES, Scopus).

---

## Reproduce in 5 commands (Windows / PowerShell)

```powershell
# 1. Build all images (Laravel app PHP 8.3 + Swoole, MySQL, Redis, Memcached, analyzer)
.\tasks.ps1 setup

# 2. Start the infra
.\tasks.ps1 up

# 3. Seed ~500k patients / 5M medical records (Fase 2)
.\tasks.ps1 seed

# 4. Run the full benchmark matrix: 4 drivers x 4 scenarios x 5 reps (Fase 4)
.\tasks.ps1 benchmark

# 5. Analyze + generate publication figures (Fase 5)
.\tasks.ps1 analyze
```

On Linux/macOS use the equivalent `make setup / up / seed / benchmark / analyze`.

---

## Stack

| Component        | Version / Image                    | Notes |
|------------------|------------------------------------|-------|
| Backend          | Laravel **12** (PHP **8.3**)       | verified 12.62.0 / PHP 8.3.31 |
| App servers      | PHP-FPM + Nginx (baseline), Octane/Swoole | two serving modes |
| Database         | MySQL 8.0                          | host port **3307** (3306 taken by native mysqld) |
| Cache drivers    | Redis 7, Memcached 1.6, Octane in-memory, File | the comparison subjects |
| Load generator   | k6 (primary)                       | Zipfian sampler |
| Analysis         | Python 3.11 (pandas, scipy, statsmodels, seaborn) | containerized |

## Ports (host)

| Service   | Host port |
|-----------|-----------|
| Nginx (FPM app) | 8000 |
| Octane (Swoole) | 8001 |
| MySQL     | 3307  |
| Redis     | 6379  |
| Memcached | 11211 |

## Repository layout

```
.
├── app/                  Laravel 12 project
├── docker/               Dockerfiles (app PHP 8.3+Swoole, analyzer, nginx conf)
├── seeds/                synthetic EMR generator                 [Fase 2]
├── workload/             k6 scripts + Zipfian sampler            [Fase 3]
├── benchmark/            orchestration (4x4x5 matrix)            [Fase 4]
├── results/             raw k6 JSON + monitoring CSV            [Fase 4]
├── analysis/             parse / stats / plots                   [Fase 5]
├── figures/              publication-ready figures               [Fase 5]
├── paper/                manuscript.md, references.bib, build     [Fase 6-8]
├── docs/                 METHODOLOGY.md, ETHICS.md, LITERATURE_REVIEW.md
├── docker-compose.yml
├── tasks.ps1 / Makefile  task runners
└── .env.example
```

## Reproducibility & ethics

- Random seed fixed via `RANDOM_SEED` in `.env` (deterministic data + workload).
- **All data is synthetic** (Faker `id_ID`), MRNs are hashed, no real patient information. See `docs/ETHICS.md` (added in Fase 2).
