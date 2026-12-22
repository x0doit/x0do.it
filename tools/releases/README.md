# Release delivery

These maintainer tools are not part of the installation archive.

## Publish

Publish a GitHub release with a versioned tag, matching `core/update/version.json`, and the attached clean installation archive `x0do.it-v<VERSION>.zip` generated with `git archive --format=zip`. The tag must be reachable from the official main branch. The release's prerelease flag must match an RC tag.

The signing workflow runs on publication and can be restarted manually for a published version. It uses the existing Ed25519 key in the protected GitHub environment `update-signing` as `UPDATE_SIGNING_KEY`. It checks each installation archive against its Git tag before packaging changes. For each compatible previous version, it uploads a version-specific ZIP followed by its signed JSON manifest. Assets are immutable; a retry verifies existing assets rather than replacing them.

Only same-schema engine changes supported by the current updater are packaged. A change to the updater bootstrap, schema, runtime service, or another unmanaged path needs a new base distribution or explicit migration support. Stable clients do not receive RC transitions.

The 0.2.0 base introduces browser-driven health checks instead of process execution. Do not publish a regular delta from the 0.1.x series to this base. Existing installations must use a controlled base upgrade with backups and runtime configuration preserved.

## Delivery host

Requirements: PHP CLI 8.1 or newer with cURL, Sodium and ZIP; an HTTPS static file host; outbound HTTPS access to GitHub. No GitHub secret or signing private key is needed.

Place `lib.php` and `sync.php` outside the public document root. Create a writable `stable` subdirectory of the updates document root. Run the following as a restricted deployment user every five minutes using cron or a systemd timer:

```bash
php /opt/x0doit-updates/sync.php /var/www/updates.x0do.it/stable
```

Use the actual paths on the host. The service reads release metadata from the official public repository, verifies the pinned public key, hashes, archive contents and allowed paths, writes the ZIP first and then the manifest atomically, and keeps existing ZIPs. A lock prevents overlapping runs. Missing or invalid assets never become a published manifest. The previously published version remains available on failures. Return 404 for versions without an update. Do not enable directory indexes, executable scripts or access to dotfiles. Serve JSON with a short or no cache and ZIPs as immutable files. Keep the service account separate from the main site.

For a local test, run `php tools/releases/test.php <empty directory>`.
