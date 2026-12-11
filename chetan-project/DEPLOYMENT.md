# Railway deployment

Railway is the recommended first hosting option for this repository because the app is PHP 8 with PDO MySQL, and Railway can build the included Apache/PHP Dockerfile and provide a MySQL service. Railway's managed database is MySQL, not MariaDB; the app's PDO MySQL driver and schema use MySQL-compatible SQL. This configuration has not been deployed to a Railway account.

## Before you start

- Create or use a Railway account and connect this GitHub repository. The account owner must review Railway's current pricing before provisioning services.
- Railway's current pricing lists Hobby at **US$5/month**, including US$5 of usage credits. Managed databases start on Hobby; resource usage beyond included credits, storage, and bandwidth can cost extra. Prices and plan limits can change; confirm them on [Railway pricing](https://railway.com/pricing) before deploying.
- The app seeds a known administrator account (`admin` / `admin123`) in `database.sql`. Do not expose the site publicly with that password. Change it in the imported database before generating a public domain.
- The current AI implementation falls back to the third-party `text.pollinations.ai` service when Ollama or a configured provider is unavailable, and disables TLS certificate verification for that request. Do not send real student or confidential data through the AI feature until this behavior has been reviewed and secured.

## Create the services

1. In Railway, create a project from this GitHub repository.
2. Set the application service's **Root Directory** to `/chetan-project`. Railway will find the `Dockerfile` there and build PHP 8.2 with Apache, `pdo_mysql`, `curl`, and `mbstring`.
3. Add a Railway **MySQL** database service to the same project. Keep its public TCP access disabled; the application connects over Railway's private service network.
4. On the application service, add these variables using Railway's reference-variable syntax. If you named the database service something other than `MySQL`, use its actual service name in each reference.

   | Application variable | Value |
   | --- | --- |
   | `DB_HOST` | `${{MySQL.MYSQLHOST}}` |
   | `DB_PORT` | `${{MySQL.MYSQLPORT}}` |
   | `DB_NAME` | `${{MySQL.MYSQLDATABASE}}` |
   | `DB_USER` | `${{MySQL.MYSQLUSER}}` |
   | `DB_PASS` | `${{MySQL.MYSQLPASSWORD}}` |

   Do not commit the resulting credentials to GitHub. Set any AI-provider API key as a Railway secret variable, not in this repository.
5. Import `database.sql` into the database named by `MYSQLDATABASE`. For an existing installation, use a secured database backup instead so that existing accounts and records are retained. The Railway CLI can open a private database tunnel with `railway connect MySQL --tunnel-only`; keep the tunnel process open, then in Command Prompt run `mysql -h 127.0.0.1 -P LOCAL_PORT -u MYSQL_USER -p MYSQL_DATABASE < chetan-project\database.sql`, replacing the uppercase placeholders with the values Railway prints. The MySQL client prompts for the password. The SQL schema file no longer creates or selects a hard-coded database; select the target database in the client before importing.
6. Before opening the site to the public, use a private database connection to replace the seeded admin password with a unique, strong password. Generate a PHP password hash on a trusted machine with `php -r "echo password_hash('REPLACE_WITH_STRONG_PASSWORD', PASSWORD_DEFAULT), PHP_EOL;"`, then update the `admin` row's `password_hash` using that hash. Do not save the password or hash in the repository. Do not use the repository's password-reset or diagnostic scripts; they are excluded from the Docker image or blocked by Apache rules.
7. If users will upload documents, create a Railway volume mounted at `/var/www/html/uploads`; without it, uploads are lost when the application container is replaced. Railway volumes have separate storage charges. Apply the same persistence decision to any other runtime-generated files.
8. In the application service's **Settings > Networking**, generate a Railway domain. Railway provides HTTPS for its generated domain. Test sign-in, admin/student pages, database operations, and document uploads before sharing the URL.

## Limitations

- The included Docker image runs the PHP application only. It does not run Ollama or create/import a database automatically.
- Railway's managed MySQL service and persistent volumes are billable features. The app also needs a database schema import and secure admin-password change before public use.
- Railway documents no public uptime SLA for its managed databases. Configure and verify backups before storing important records.

Official references: [Railway Dockerfiles](https://docs.railway.com/builds/dockerfiles), [MySQL service](https://docs.railway.com/databases/mysql), [variables](https://docs.railway.com/variables), [private/public networking](https://docs.railway.com/networking/public-networking), [volumes](https://docs.railway.com/volumes), and [pricing](https://railway.com/pricing).
