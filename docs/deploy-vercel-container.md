# Deploying MySchool on Vercel

The root `vercel.json` selects Vercel's Container preset, which builds the
root `Dockerfile` with PHP 8.2, Apache, Composer production dependencies, and the
extensions required by the project. Apache serves `public/` as the document
root. `.dockerignore` excludes local environment files, private configuration,
and writable local storage from the image.

Vercel functions run in Tokyo (`hnd1`) to stay close to the TiDB Tokyo region.

## Production environment

Add the application's production variables in the Vercel project settings.
Use `.env.local` as the source for the database connection values, and enter
secrets directly in Vercel rather than committing or pasting them into source
control:

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_TIMEZONE`, `APP_KEY`
- `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`,
  `DB_PASSWORD`, `DB_CHARSET=utf8mb4`, `DB_COLLATION=utf8mb4_unicode_ci`
- The required session settings (`SESSION_SECURE`, `SESSION_HTTPONLY`,
  `SESSION_SAMESITE`, and `SESSION_LIFETIME`). Production sessions default to
  the shared database; `SESSION_DRIVER=database` can also be set explicitly.

After adding or changing variables, create a new production deployment.

## Multi-tenant data model

All schools use the same configured database. Provisioning creates a tenant
record with a unique auto-incremented `tenant_id`, then seeds school-specific
records using that ID. It does not create a database per school. Tenant-scoped
storage directories and school configuration files remain separate from the
shared database.

## Persistent storage requirement

Sessions are stored in the shared application database in production so they
survive requests reaching different Vercel instances. The database account must
be allowed to create the `app_sessions` table on first use. Rate-limit state,
uploads, tenant configuration, logs, and backups still use local directories;
Vercel instances do not provide durable shared storage for those files. Move
rate limits to a shared service and move uploads/configuration to durable shared
storage (for example, an S3-compatible object store) before relying on those
features across instances or deployments.

## Deployment verification

After a deployment, verify the production URL returns the application rather
than a Vercel error, confirm a verified-TLS connection to TiDB, and test login,
session continuity, core workflows, and upload/download behavior. The app
should not be considered production-ready until shared persistent storage and
the production environment variables are configured and verified.
