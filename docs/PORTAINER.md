# FinWise on Portainer

Use a Linux amd64 Docker Standalone endpoint. The GitHub runner builds for amd64. Check the architecture in Portainer before starting. Keep local development on compose.yaml.

## Publish the first release

1. Push the reviewed files to main. In GitHub open **Actions → Foundation → release**. Allow the workflow to write packages and update the portainer branch. Keep main protected and limit write access to trusted maintainers.
2. Wait for the release summary showing the source commit and both GHCR digests. The existing tests and image scans must pass. The workflow publishes the scanned images tagged with the source SHA and writes a standalone compose.portainer.yaml to the generated portainer branch. The app, worker and scheduler use the same image. The web image comes from that same run.
3. Check both packages under the GitHub owner's Packages tab. Keep them private. If GitHub denies a push to a pre-existing package, grant the repository write access under the package's Actions settings. The workflow uses GitHub's job token. No server credentials belong in GitHub.

Edit the template on main. Reserve the portainer branch for the workflow. Portainer reads that branch so a failed upload cannot give you a mix of old and new images.

## Connect Portainer once

For private images add a custom registry under **Registries**. Use `ghcr.io`, your GitHub username and a classic personal access token with `read:packages` and access to both packages. Grant the endpoint access to this registry. Use a separate read-only Git credential for a private repository, for example a fine-grained token restricted to FinWise with Contents read access.

**Existing installation** — pause writes and record the stack name, current image digests, environment settings and actual volume mounts. Verify an encrypted backup and isolated restore of PostgreSQL, private files and APP_KEY before changing the stack. Never run two PostgreSQL instances on the same data volume. For a stack created in the Web Editor, plan a maintenance window to replace the stack definition while retaining all named volumes. Do not remove volumes. If names differ from the defaults below, reconcile them in the template and publish again before switching.

In **Stacks → Add stack → Repository** enter these values.

| Field | Value |
|---|---|
| Name | `finwise` for a new install, or the existing project name |
| Repository URL | `https://github.com/amirzakwan99/FinWise.git` |
| Repository reference | `refs/heads/portainer` |
| Compose path | `compose.portainer.yaml` |
| GitOps automatic updates | Off |
| Skip TLS verification | Off |

In **Environment variables** enter the following. Use existing values for an upgrade. For a new installation generate secrets privately with OpenSSL and store them in a password manager. Keep these values out of Git and screenshots.

| Variable | Value |
|---|---|
| APP_URL | Exact private HTTPS origin without trailing slash |
| APP_KEY | `base64:` followed by the output of `openssl rand -base64 32` |
| DB_PASSWORD | Output of `openssl rand -hex 32` |
| POSTGRES_PASSWORD | A separate run of `openssl rand -hex 32` |
| HTTP_PORT | Optional, defaults to 8080 on 127.0.0.1 |
| FEATURE_*_ENABLED | Preserve enabled modules from your existing installation. All default to false. |

The generated file pins both images and explicitly maps runtime settings. No .env upload, registry credentials in the stack, or checkout directory on the Docker host is needed. The default volumes for stack finwise are finwise_pgdata, finwise_private and finwise_redisdata. A new stack name selects different volumes. Initialization runs only on an empty PostgreSQL data directory.

Configure a private HTTPS proxy on the host to forward to the loopback port, preserve Host and restrict access to authorized devices. See the [deployment gates](08-DEPLOYMENT-GUIDE.md). Keep access closed until initialization finishes.

## First installation

Select **Deploy the stack**. In **Containers → finwise-app-1 → Console** use `/bin/sh` and run these commands for a fresh installation.

```sh
cd /srv
php artisan migrate --force
php artisan migrate:status
php artisan finwise:owner
```

Follow the interactive owner prompts. Skip owner creation for an existing database. Verify all six services are healthy, open `/ready` through the private origin, then check sign-in, dashboard assets and expected balances. Readiness alone does not verify migrations. Use synthetic data until the project's security and recovery gates pass.

## Routine updates

1. Push the reviewed changes to main. Wait for the matching **Foundation → release** summary and review changes for migrations or new settings.
2. For a compatible code-only release, open **Stacks → finwise → Pull and redeploy → Update**. Re-pulling images is optional with digest pins. Check service health and the private site after the background job finishes.
3. For schema changes, first verify the backup and restore point, pause writes and prevent worker and scheduler processing for the maintenance window. Review migration compatibility before redeploying. The stack starts workers automatically, so use the [staged manual upgrade](08-DEPLOYMENT-GUIDE.md) with the exact release images if migrations must run before services start. Run approved migrations once and verify status before resuming traffic. Never use migrate:fresh on a populated installation.

If a release fails, keep writes paused. For a compatible schema, revert the source change on main and publish a tested release, or redeploy the prior generated Compose file with its recorded digests. Retain prior GHCR images for rollback. Follow the deployment guide for database recovery.

References include [Portainer repository stacks](https://docs.portainer.io/user/docker/stacks/add), [manual redeployment](https://docs.portainer.io/user/docker/stacks/edit) and [GitHub registry access](https://docs.github.com/en/packages/working-with-a-github-packages-registry/working-with-the-container-registry).
