# Railway configuration

Aftermint's Railway project in code: `railway.ts` replaced `railway.json` on December 13, 2026. It sets the Dockerfile
build, the health check (`/robots.txt`, 300 s), the restart policy (always), the 500 MB volume at `/app/data` and the
service's variables. Variable values are never in the file: `preserve()` keeps what is set on Railway.

Before any apply, read the plan. The file owns the service's variables: a variable added on Railway later must be added
to `railway.ts` as `preserve()` first, or the apply removes it.

```bash
npm install --prefix .railway                      # the "railway" package the CLI uses to evaluate railway.ts
RAILWAY_TOKEN=<project token> railway config plan   # a project token works without "railway link"
RAILWAY_TOKEN=<project token> railway config apply
```

Deploys do not read this folder: `railway up` builds from the settings stored on Railway, which this file sets.

The rest of this page is Railway's generic guide.

```txt
.railway/railway.ts
```

Use this file to describe the Railway project you want: services, databases, buckets, custom domains, replicas, groups, and environment variables.

## Common commands

Create the configuration files:

```bash
railway config init
```

Import an existing Railway project into code:

```bash
railway config pull
```

Preview what Railway would change:

```bash
railway config plan
```

Apply the planned changes:

```bash
railway config apply
```

## Notes

- `railway config plan` is safe and does not change Railway.
- `railway config apply` previews changes and asks before applying unless you pass `--yes`.
- Destructive changes in non-interactive or agent sessions require `railway config apply --confirm-destructive` after reviewing the plan.
- CI should pin a plan (`railway config plan --out railway-plan.json`) and apply that file on merge (`railway config apply --plan railway-plan.json --yes --confirm-destructive`) so the reviewed change set is what lands.
- Services already managed by `railway.json` must be migrated before `.railway/railway.ts` can manage them.
- Keep one `.railway` file for the whole project. A named `export const partial` (or `PARTIAL` / `const Partial`) is a last resort for separate repos that cannot share that file. Do not add it unless omit=delete across repos is a blocker.
- Use `replicas` for scaling; advanced placement can still specify region names.
- Use `group("Name", [resources])` to keep large projects organized on the Railway canvas.
- Secrets imported from Railway are rendered as `preserve()` so existing values are retained without writing secret values to source. Use `railway config pull --omit-preserved-variables` for a smaller import.
