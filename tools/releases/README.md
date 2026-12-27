# Release delivery

These maintainer tools are not part of the installation archive.

## Publish

Publish a GitHub release with a versioned tag, matching `core/update/version.json`, and the attached clean installation archive `x0do.it-v<VERSION>.zip` generated with `git archive --format=zip`. The tag must be reachable from the official main branch. The release's prerelease flag must match an RC tag.

The signing workflow runs on publication and can be restarted manually for a published version. It uses the existing Ed25519 key in the protected GitHub environment `update-signing` as `UPDATE_SIGNING_KEY`. It checks each installation archive against its Git tag before packaging changes. For each compatible previous version, it uploads a version-specific ZIP followed by its signed JSON manifest. Assets are immutable; a retry verifies existing assets rather than replacing them.

The bootstrap and base schema stay at format 1. Node.js and unmanaged files require a separate base upgrade. Stable clients do not receive RC transitions.

## Database revisions

Version 0.2.0-rc.7 adds an empty migration history. Older installations must receive this bridge before a nonempty history. The signer skips incompatible direct transitions, so the feed retains a path to the bridge.

Append sequential revisions starting at 2 to core/install/migrations.json. Use migration_bytes() for the canonical UTF-8 JSON with a final newline. Never rewrite an earlier step. Both Launch Studio and the HTTP probe apply the same plan. No SQL scripts are accepted. A step can add new empty InnoDB tables with a primary key and change known defaults only when their previous value matches (null means missing). The supplied suffix is limited to 13 characters for the longest supported site prefix. See tools/test-migrations.php for an example.

The panel checks the signed steps, history digest, namespace and direct MySQL grants before staging. The package must contain the exact signed history. The database revision is stored in the reserved __engine_schema setting; an absent marker means revision 1. The file version remains the commit decision. After interruption, the next request reconciles the database journal before the site reads settings. Conflicts or nonempty new tables stop recovery for manual review. Keep backups; this journal protects affected settings, not the whole server.

Run php tools/test-migrations.php test_database [port] against an isolated local MySQL database with MYSQL_USER and MYSQL_PASSWORD. The test creates and removes its own random-prefixed tables.

The 0.2.0 base introduces browser-driven health checks instead of process execution. Do not publish a regular delta from the 0.1.x series to this base. Existing installations must use a controlled base upgrade with backups and runtime configuration preserved.

## Delivery host

Requirements: PHP CLI 8.1 or newer with cURL, Sodium and ZIP; an HTTPS static file host; outbound HTTPS access to GitHub. No GitHub secret or signing private key is needed.

Place `lib.php` and `sync.php` outside the public document root. Create a writable `stable` subdirectory of the updates document root. Run the following as a restricted deployment user every five minutes using cron or a systemd timer:

```bash
php /opt/x0doit-updates/sync.php /var/www/updates.x0do.it/stable
php /opt/x0doit-updates/sync.php /var/www/updates.x0do.it/preview
```

The second job is optional and needs a separate writable directory named `preview`. Deploy matching versions of both publisher files. New RC manifests use `FROM--TO.preview.json` on GitHub, so older stable publishers ignore them. The preview job also processes stable releases. Both jobs publish `FROM.json` and `FROM--TO.zip` in their own directory and use the same verification key.

For a staging copy on 0.2.0 only, set `feed` in `core/update/channel.json` to `https://updates.x0do.it/preview` without changing the public key. From 0.3.0-rc.1 the primary owner can switch channels under **Settings → Updates**. Returning to stable stops preview offers; it does not roll back an installed release.

Use the actual paths on the host. The service reads release metadata from the official public repository, verifies the pinned public key, hashes, archive contents and allowed paths, writes the ZIP first and then the manifest atomically, and keeps existing ZIPs. A lock prevents overlapping runs. Missing or invalid assets never become a published manifest. The previously published version remains available on failures. Return 404 for versions without an update. Do not enable directory indexes, executable scripts or access to dotfiles. Serve JSON with a short or no cache and ZIPs as immutable files. Keep the service account separate from the main site.

For a local test, run `php tools/releases/test.php <empty directory>`.
