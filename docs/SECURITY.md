# Security Notes

## Authentication and authorization
The project uses Laravel authentication and Spatie Laravel Permission. Documented roles: `administrator`, `staff`, and `manager`. Enforce permissions server-side through middleware, policies, and permission checks. Hiding UI controls alone is not authorization.

## Public demo risk
The current administrator role includes broad privileges such as user administration, document deletion, document-type management, reporting, and audit visibility. Publishing its password publicly would grant visitors those privileges.

Before exposing an admin-like demo account:
1. Create a separate least-privilege role, e.g. `demo_administrator`.
2. Grant only permissions needed for demonstration.
3. Exclude destructive actions such as user deactivation and document deletion.
4. Review routes and policies for hard-coded role-name assumptions.
5. Test forbidden actions directly through requests/URLs.
6. Keep the real initial administrator private.

Until then, show Staff and Manager credentials only.

## Documents and secrets
- Keep document files private and authorize every view/download.
- Validate file type, size, and content.
- Use synthetic documents in public demos.
- Keep `.env` out of Git and set `APP_DEBUG=false` in public environments.
- Use unique strong demo passwords and protect/rotate AI API keys.
- Do not log secrets.

## Deployment
A Quick Tunnel is a temporary preview, not production hosting. Verify production database, private storage, queue worker, logging, backups, HTTPS, and monitoring separately.
