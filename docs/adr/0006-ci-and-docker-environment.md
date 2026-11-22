# 0006 — CI split into stages and a Docker environment matching Warden

## Context
The pipeline must run on `push` and `pull_request`, validate installation, syntax, PHPUnit, PHPStan, the Magento
coding standard and the Docker environment build, and clearly identify each kind of failure.

## Decision
- **One job per check** (`composer` → `syntax` → `unit-tests` | `phpstan` | `coding-standard` → `docker` →
  `result`). The name of the failed job says what failed; `result` aggregates everything and is the only check to
  mark as required in branch protection.
- PR annotations: PHPStan `--error-format=github`, PHPCS through `cs2pr`, PHPUnit JUnit report as an artifact.
- Composite action `.github/actions/setup-magento` (PHP 8.3 + Composer cache + `composer install`).
- `repo.magento.com` credentials as the `MAGENTO_PUBLIC_KEY` / `MAGENTO_PRIVATE_KEY` secrets.
- `docker` job: builds `docker/ci` (`wardenenv/php-fpm:8.3-magento2` image + MariaDB 10.6, OpenSearch 2.12,
  RabbitMQ 3.13, Redis 7.2 — the same versions as the Warden `.env`) and runs the **integration tests inside it**.
  Service names match the defaults of `Test/Integration/etc/sandbox-install-config.php`.

## Alternatives
- **Mage-OS mirror** without credentials: `composer.lock` points to `repo.magento.com`, so a second lock file would
  have to be maintained. Exact reproducibility was preferred.
- **GitHub Actions services** instead of Compose: simpler, but it does not "build" a Docker environment nor match
  the development one.
- **Installing Warden in CI**: requires global Traefik/DNS services; unnecessary for tests.

## Consequences
- (+) Same stack locally and in CI; an integration failure can be reproduced with `docker compose -f docker/ci/...`.
- (−) Pull requests from forks do not receive secrets, so the Composer job fails with an explicit error.
- (−) The `docker` job is the slowest (it installs a Magento sandbox, ~10 min).
