# Deploying MySchool on Vercel

The root `vercel.json` selects Vercel's Container preset, which builds the
root `Dockerfile` with PHP 8.2, Apache, Composer production dependencies, and the
extensions required by the project. Apache serves `public/` as the document
root. `.dockerignore` excludes local environment files, private configuration,
and writable local storage from the image.

## Production environment

Add the application's production variables in the Vercel project settings.
Use `.env.local` as the source for the database connection values, and enter
secrets directly in Vercel rather than committing or pasting them into source
control:

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_TIMEZONE`, `APP_KEY`
- `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`,
  `DB_PASSWORD`, `DB_CHARSET=utf8mb4`, `DB_COLLATION=utf8mb4_unicode_ci`
- The required session settings (`SESSION_SECURE`, `SESSION_HTTPONLY`,
  `SESSION_SAMESITE`, and `SESSION_LIFETIME`)

After adding or changing variables, create a new production deployment.

## Persistent storage requirement

This application stores sessions, uploads, tenant configuration, rate-limit
state, logs, and backups in local directories. Vercel function/container
instances do not provide durable shared local storage. Do not treat these
directories as persistent across instances or deployments. Before using this
deployment for real school operations, move sessions and rate limiting to a
shared service, and move uploaded files and tenant configuration to durable
shared storage (for example, an S3-compatible object store), updating the
application paths and access logic accordingly.

## Deployment verification

After a deployment, verify the production URL returns the application rather
than a Vercel error, confirm a verified-TLS connection to TiDB, and test login,
session continuity, core workflows, and upload/download behavior. The app
should not be considered production-ready until shared persistent storage and
the production environment variables are configured and verified.
