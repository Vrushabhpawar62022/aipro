# CampusAI

The PHP application is in [`chetan-project/`](chetan-project/). It requires PHP 8+, MySQL-compatible storage, and the `pdo_mysql` and `curl` PHP extensions.

## Deploying

The simplest managed-hosting path for this stack is Railway: it can build the included Dockerfile and provides a MySQL service. Follow the [Railway deployment guide](chetan-project/DEPLOYMENT.md) before publishing; the guide covers required database setup, environment variables, uploaded-file persistence, and security limitations.
