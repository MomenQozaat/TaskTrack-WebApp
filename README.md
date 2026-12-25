# TaskTrack-WebApp

[![Docker CI](https://github.com/MomenQozaat/TaskTrack-WebApp/actions/workflows/docker-ci.yml/badge.svg)](https://github.com/MomenQozaat/TaskTrack-WebApp/actions/workflows/docker-ci.yml)

TaskTrack is a task management web app built with PHP and MySQL. It runs fully in
Docker. You can create, edit, delete, search and filter tasks, and the dashboard
shows how many tasks are pending, in progress and completed.

![Dashboard](docs/screenshots/3-home-page.png)

---

## Contents

- [Features](#features)
- [Tech stack](#tech-stack)
- [Quick start](#quick-start-docker)
- [Stop and clean up](#stop-and-clean-up)
- [Configuration](#configuration)
- [How to test it](#how-to-test-it)
- [Shortcut commands](#shortcut-commands-optional)
- [Project structure](#project-structure)
- [How the Docker setup works](#how-the-docker-setup-works)
- [Troubleshooting](#troubleshooting)
- [Screenshots](#screenshots)
- [Attribution](#attribution)

---

## Features

- **Tasks:** create, edit and delete tasks with a title, description, priority
  (Low / Medium / High), status (Pending / In Progress / Completed) and due date
- **Search** by title or description, and **filter** by status
- **Dashboard** with counts for each status
- **Arabic and other UTF-8 text:** titles are limited to 150 *characters* (`mb_strlen`), not bytes
- **Security:** CSRF tokens on every form, prepared SQL statements, escaped
  output (XSS), a non-root database user, and secrets kept in `.env`
- **Health endpoint** `/health.php` that checks the web server and the database

## Tech stack

| Layer | Technology |
|---|---|
| Language | PHP 8.3 (PDO) |
| Web server | Apache 2.4 (`php:8.3-apache` image) |
| Database | MySQL 8.4 |
| Frontend | HTML and CSS (no framework) |
| Containers | Docker, Docker Compose |
| CI | GitHub Actions |

---

## Quick start (Docker)

**Requirements:** [Docker Desktop](https://www.docker.com/products/docker-desktop/)
(or Docker Engine with the Compose plugin) and Git.

```bash
# 1. Clone the repository
git clone https://github.com/MomenQozaat/TaskTrack-WebApp.git
cd TaskTrack-WebApp

# 2. Create your .env file from the example
cp .env.example .env          # Windows PowerShell: Copy-Item .env.example .env

# 3. (Recommended) Open .env and change the two passwords

# 4. Build the image and start the containers
docker compose up -d --build
```

Open **http://localhost:8080** in your browser.

The first start takes about a minute: MySQL creates the database, the user and
the `tasks` table. Check the status with:

```bash
docker compose ps
```

Both containers should show `(healthy)`:

```
NAME            STATUS
tasktrack_db    Up 1 minute (healthy)
tasktrack_web   Up 1 minute (healthy)
```

## Stop and clean up

| Goal | Command | Your tasks |
|---|---|---|
| Stop the app | `docker compose down` | kept |
| Start it again | `docker compose up -d` | still there |
| See the logs | `docker compose logs -f` | - |
| Remove everything (containers, database volume, image) | `docker compose down -v --rmi local` | **deleted** |

The tasks are stored in the named volume `mysql_data`, not inside a container.
They survive `restart`, `down` and `up`. Only `down -v` deletes them.

---

## Configuration

All settings live in `.env`, which is **not** committed to Git.
`.env.example` is the template.

| Variable | Default | Used by | Description |
|---|---|---|---|
| `APP_PORT` | `8080` | web | Port on your machine: `http://localhost:APP_PORT` |
| `DB_HOST` | `db` | web | Database host (the Compose service name) |
| `DB_PORT` | `3306` | web | Database port inside the Docker network |
| `DB_NAME` | `tasktrack_db` | web, db | Database name |
| `DB_USER` | `tasktrack_user` | web, db | Non-root user the app connects with |
| `DB_PASSWORD` | *(change me)* | web, db | Password for `DB_USER` |
| `MYSQL_ROOT_PASSWORD` | *(change me)* | db only | MySQL root password. The app never uses it |

**Ports:**
- `8080` on your machine maps to port `80` (Apache) in the `web` container.
- MySQL (`3306`) is **not** published to your machine. Only the `web` container
  can reach it through the internal Docker network.

> If you start Compose without `.env`, it stops with a clear message such as
> `required variable DB_PASSWORD is missing a value: Set DB_PASSWORD in .env`.

> `DB_NAME`, `DB_USER` and `DB_PASSWORD` are applied by MySQL **only on the first
> start**, when the volume is empty. If you change them later, run
> `docker compose down -v` (this deletes the tasks) and start again.

---

## How to test it

### 1. Health endpoint

Open http://localhost:8080/health.php, or run:

```bash
curl http://localhost:8080/health.php
```

```json
{"status":"ok","database":"up"}
```

It returns HTTP `200` when the app and the database work, and `503` when the
database is down.

### 2. In the browser (UI steps)

1. Open http://localhost:8080. You see the dashboard with four counters.
2. Click **+ Add New Task**. Enter a title (Arabic works too), choose a priority,
   a status and a due date, then click **Save Task**. The task appears in the list
   and the counters update.
3. Click **Edit** on the task, change its status to **Completed**, then click
   **Update Task**.
4. Type part of the title in the search box and click **Search**. Only matching
   tasks are shown.
5. Click **Completed** in the sidebar. Only completed tasks are shown.
6. Click **Delete** and confirm. The task is removed.
7. Run `docker compose down`, then `docker compose up -d`. Your tasks are still there.

### 3. Automated smoke test

```bash
bash scripts/smoke-test.sh http://localhost:8080
```

It checks the health endpoint, CSRF protection, add, search, filter, edit and
delete, then removes the test task it created. GitHub Actions runs the same
script on every push and pull request (see `.github/workflows/docker-ci.yml`).

---

## Shortcut commands (optional)

| Linux / macOS (`make`) | Windows PowerShell | What it does |
|---|---|---|
| `make env` | `.\scripts\tasktrack.ps1 env` | Create `.env` from `.env.example` |
| `make up` | `.\scripts\tasktrack.ps1 up` | Build, start and wait until healthy |
| `make down` | `.\scripts\tasktrack.ps1 down` | Stop (data is kept) |
| `make logs` | `.\scripts\tasktrack.ps1 logs` | Follow the logs |
| `make ps` | `.\scripts\tasktrack.ps1 ps` | Show container status |
| `make health` | `.\scripts\tasktrack.ps1 health` | Call `/health.php` |
| `make clean` | `.\scripts\tasktrack.ps1 clean` | Remove everything, **including the tasks** |

> If PowerShell blocks the script, run:
> `powershell -ExecutionPolicy Bypass -File .\scripts\tasktrack.ps1 up`

---

## Project structure

```
TaskTrack-WebApp/
├── src/                          # Application source code (copied into the image)
│   ├── index.php                 # Dashboard: list, search, filter, counters
│   ├── add_task.php              # Add task form + validation + INSERT
│   ├── edit_task.php             # Edit task form + validation + UPDATE
│   ├── delete_task.php           # Delete a task (POST only)
│   ├── health.php                # Health endpoint (JSON) for Docker and CI
│   ├── config/
│   │   └── database.php          # PDO connection, reads DB_* environment variables
│   ├── includes/
│   │   └── helpers.php           # Session, e() escaping, CSRF helpers, error page
│   └── assets/css/style.css      # Styles
├── database/
│   └── init.sql                  # Creates the tasks table on the first start
├── docs/
│   ├── notes.md                  # Technical notes (Docker problem, Git lesson)
│   └── screenshots/              # Screenshots used in this README and the report
├── scripts/
│   ├── smoke-test.sh             # End-to-end HTTP test (used by CI)
│   └── tasktrack.ps1             # Windows shortcut commands
├── .github/workflows/
│   └── docker-ci.yml             # CI: build image, start stack, run smoke test
├── Dockerfile                    # Multi-stage build: lint, then PHP + Apache
├── docker-compose.yml            # web + db services, volume, healthchecks
├── Makefile                      # Linux/macOS shortcut commands
├── .env.example                  # Configuration template (copy to .env)
├── .dockerignore                 # Keeps .git, docs, .env etc. out of the image
├── .gitignore                    # Keeps .env and local files out of Git
└── .gitattributes                # Stores text files with LF line endings
```

## How the Docker setup works

```
 Browser ──► localhost:8080 ──► [ web: PHP 8.3 + Apache ] ──► [ db: MySQL 8.4 ]
                                     tasktrack_web                tasktrack_db
                                                                      │
                                                               volume: mysql_data
```

**Dockerfile (multi-stage):**
1. **`check` stage** (`php:8.3-cli`): copies `src/` and runs `php -l` on every PHP
   file. A syntax error stops the build, so a broken image is never produced.
2. **`runtime` stage** (`php:8.3-apache`):
   - sets `WORKDIR /var/www/html`
   - installs the `pdo_mysql` extension
   - uses the production `php.ini` (errors are logged, not shown to users)
   - hides the PHP and Apache versions
   - copies only the checked code from stage 1, owned by `www-data`
   - defines a `HEALTHCHECK` that calls `/health.php`
   - starts with `CMD ["apache2-foreground"]`

**docker-compose.yml:**
- `db` starts first. `web` waits until `db` is **healthy** (`depends_on: condition: service_healthy`).
- `db` reads `MYSQL_USER` / `MYSQL_PASSWORD` from `.env` and creates a user that
  can access only `tasktrack_db`.
- `database/init.sql` is mounted into `/docker-entrypoint-initdb.d/`, so MySQL
  runs it on the first start.
- Both services have healthchecks and `restart: unless-stopped`.

## Troubleshooting

| Problem | Fix |
|---|---|
| `port is already allocated` on 8080 | Set another port in `.env`, for example `APP_PORT=8081`, then run `docker compose up -d` |
| Page says "The database is not available right now" | MySQL is still starting. Wait a few seconds, or check with `docker compose ps` and `docker compose logs db` |
| `Access denied for user 'tasktrack_user'` after changing `.env` | The volume still has the old users. Run `docker compose down -v` (deletes the tasks), then `docker compose up -d` |
| `required variable ... is missing a value` | You have no `.env` file. Run `cp .env.example .env` |
| `container name "/tasktrack_web" is already in use` | Another copy of the project is running. Run `docker compose down` in that folder first |

---

## Screenshots

All screenshots are stored in [`docs/screenshots/`](docs/screenshots/).

| Docker build | Containers running |
|---|---|
| ![Docker build](docs/screenshots/1-docker-build.png) | ![Containers running](docs/screenshots/2-containers-running.png) |

| Add task | Edit task |
|---|---|
| ![Add task](docs/screenshots/4-add-task.png) | ![Edit task](docs/screenshots/5-edit-task.png) |

| Search | Health endpoint |
|---|---|
| ![Search](docs/screenshots/6-search.png) | ![Health endpoint](docs/screenshots/7-health-check.png) |

| GitHub Actions (CI) | Pull Request |
|---|---|
| ![GitHub Actions](docs/screenshots/9-github-actions.png) | ![Pull Request](docs/screenshots/10-pull-request.png) |

| Commit history |
|---|
| ![Commit history](docs/screenshots/8-github-commits.png) |

## Attribution

The original TaskTrack application (the PHP pages, database schema and design)
was created by **Momen Qozaat** (GitHub:
[MomenQozaat](https://github.com/MomenQozaat)) for the OS Lab Assignment #2
(Docker & GitHub). It is not based on any existing open-source project.

Claude Code was used to help with the Docker setup, CI, documentation and code fixes.

It uses these official Docker images:
[`php`](https://hub.docker.com/_/php) and [`mysql`](https://hub.docker.com/_/mysql).
