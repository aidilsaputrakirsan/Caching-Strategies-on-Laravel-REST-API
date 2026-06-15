<?php
/**
 * Synthetic EMR generator — entry point (documentation / pointer).
 *
 * The actual generation logic lives in the Laravel seeder so it can use
 * Eloquent/Faker and the app's DB connection:
 *
 *     app/database/seeders/SyntheticEmrSeeder.php
 *
 * Run it (dev scale, from project root):
 *
 *     docker compose run --rm app php artisan migrate:fresh --seed
 *
 * Or via the task runner:
 *
 *     .\tasks.ps1 seed            (Windows)
 *     make seed                   (Linux/macOS)
 *
 * Scale + determinism are controlled by env vars in app/.env:
 *     SEED_PATIENTS, SEED_DOCTORS, SEED_MEDICAL_RECORDS,
 *     SEED_APPOINTMENTS, SEED_HOT_FRACTION, RANDOM_SEED
 *
 * ETHICS: all data is synthetic (Faker id_ID); names are stored only as
 * SHA-256 tokens, MRNs are salted hashes. See docs/ETHICS.md.
 */

fwrite(STDERR, "This is a pointer file. Run the seeder via:\n");
fwrite(STDERR, "  docker compose run --rm app php artisan migrate:fresh --seed\n");
exit(0);
