# =====================================================================
# Makefile — Linux/macOS reproducibility mirror of tasks.ps1.
# (On the Windows dev host we use tasks.ps1; this file makes the repo
#  reproducible for reviewers on Linux/macOS.)
# =====================================================================
.PHONY: help setup up down seed benchmark analyze paper clean

help:
	@echo "make setup      Build all Docker images (.env auto-created)"
	@echo "make up         Start infra services (detached)"
	@echo "make down       Stop services"
	@echo "make seed       Seed synthetic EMR data        [Fase 2]"
	@echo "make benchmark  Run full benchmark matrix      [Fase 4]"
	@echo "make analyze    Run statistical analysis       [Fase 5]"
	@echo "make paper      Build manuscript .docx         [Fase 8]"
	@echo "make clean      Stop + remove volumes"

setup:
	@test -f .env || cp .env.example .env
	docker compose build

up:
	docker compose up -d mysql redis memcached app nginx
	docker compose ps

down:
	docker compose down

seed:
	@echo "[not implemented until Fase 2]"

benchmark:
	@echo "[not implemented until Fase 4]"

analyze:
	@echo "[not implemented until Fase 5]"

paper:
	@echo "[not implemented until Fase 8]"

clean:
	docker compose down -v
