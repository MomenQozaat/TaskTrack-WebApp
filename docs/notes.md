# Technical Notes

## Biggest Docker problem: the database user was never created

**Problem.** I moved the database credentials to a `.env` file and asked the
MySQL container to create a non-root user (`MYSQL_USER` / `MYSQL_PASSWORD`).
After `docker compose up --build` the app still could not log in with the new
user, and changes in `database/init.sql` had no effect.

**Cause.** The official MySQL image runs its first-time setup (creating the
database, the user, and running the scripts in `/docker-entrypoint-initdb.d/`)
**only when the data directory is empty**. My `mysql_data` volume already held
a database from earlier runs, so MySQL skipped the whole setup and kept the old
users and tables.

**Solution.**
1. Backed up the existing tasks with `mysqldump`.
2. Removed the old volume with `docker compose down -v`.
3. Started again with `docker compose up -d --build`. MySQL found an empty
   volume, created `tasktrack_user` and ran `init.sql`.
4. Restored the tasks from the backup.

**Lesson.** A named volume keeps data between restarts (good), but it also keeps
old configuration. Any change to init scripts or database users needs a fresh
volume, or a manual SQL migration.

### Other Docker issues solved

- **"headers already sent".** A blank line before `<?php` was sent to the
  browser before `header('Location: ...')`, so redirects after saving failed.
  Removing the blank line fixed it (302 instead of 200 + warning).
- **Error details shown to users.** When the database was down, PHP printed a
  fatal error with server file paths. The image now uses `php.ini-production`
  and the app shows a friendly 503 page.
- **Line endings.** The files were written on Windows (CRLF). A
  `.gitattributes` file stores them as LF, so they work the same inside the
  Linux container and on any developer's machine.

## Most important Git/GitHub lesson

**Small, focused commits make the history tell a story, and `.gitignore`
patterns must be tested.**

- My `.gitignore` had `.env.*` to hide secrets, but this also hid
  `.env.example`, the file a new developer needs. `git check-ignore -v` showed
  the problem, and the fix was the exception `!.env.example`.
- Once I committed two different changes (CSRF protection and the Arabic title
  length fix) in the wrong commits. Because they were not pushed yet, I used
  `git reset --soft HEAD~2` (keeps all changes) and committed them again, one
  topic per commit.
- Working on a feature branch (`feature/docker-setup`) and merging through a
  Pull Request keeps `main` stable and gives a place to review and show
  screenshots before merging.
