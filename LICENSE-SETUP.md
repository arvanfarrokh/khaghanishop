# Khaghani Shop offline license

The theme verifies an Ed25519 signature on a local JSON file. It reads WordPress’s **Site Address (URL)** (`home`, including any fixed `WP_HOME` override). The production license covers `khaghanishop.com` and `www.khaghanishop.com`. The separate `local-license.json` covers only `khaghanishop.local` when WordPress reports the `local` environment. All other domains are unlicensed. HTTP and HTTPS work; paths, case, and a single DNS root dot do not affect the comparison. Keep `WP_HOME` static; do not derive it from request headers.

This LocalWP installation reads `license-owner/local-license.json` outside the web root via `KHAGHANI_LICENSE_FILE` in the local `wp-config.php`. The working copy also requires `KHAGHANI_ALLOW_LOCAL_LICENSE` to be set to `true`. The production ZIP disallows local licenses even if both local settings are enabled. Keep the production config pointed at a production license.

## Production installation

The production theme includes a signed license for `khaghanishop.com` and `www.khaghanishop.com`. Install the theme ZIP through WordPress; a standard production installation does not need a separate JSON upload or a change to `wp-config.php`. If `KHAGHANI_LICENSE_FILE` is defined, that path takes precedence and must point to a valid license. An existing `wp-content/khaghani-shop-license.json` also takes precedence over the bundled license when no explicit path is defined.

## Install or replace an external license

1. Check the **web server’s PHP runtime** under **Tools → Site Health → Info → Server**. The theme requires PHP 7.4 or newer and a working WordPress installation. The verifier uses native Sodium when available and otherwise uses the `sodium_compat` library already loaded by WordPress when the extension is absent. No separate package or service is needed on the web server. If the host loads Sodium but specifically disables its verification function, ask the host to restore that function. If neither verifier can run securely, the dashboard shows a notice. PHP CLI and web PHP can have different settings.
2. Copy the issued JSON to a readable local file outside the public web root. Before WordPress loads in `wp-config.php`, set its absolute path: `define( 'KHAGHANI_LICENSE_FILE', '/absolute/local/path/khaghani-shop-license.json' );` On Windows, an absolute path with forward slashes also works. Without the constant, the theme reads `wp-content/khaghani-shop-license.json` (or the equivalent under a custom content directory). Install only the JSON; the web server never needs the signing key.
3. Open the dashboard as an administrator and check that the license warning is absent. On the frontend, check that the homepage hero and variation swatches are visible where configured. For renewal, replace the file with the new signed JSON. Keep the generator’s formatting; the verifier accepts LF and CRLF line endings. If a full page cache is in use, clear it after installing or replacing the license.

Verification happens at theme initialization and is reused within the request for the same site, configuration, and UTC date. The next PHP request reads the file again. A failed check displays a dashboard warning and skips the proprietary theme modules and templates. WordPress displays the site’s existing content in a basic layout, and WooCommerce uses its standard product, cart, checkout and account features. Theme settings are retained. Configure the production web server to serve only the intended domains: licensing checks the configured WordPress Site Address, rather than trusting HTTP host headers.

## Build a production ZIP

From the theme directory on Windows, run `powershell -NoProfile -File .\build-theme-release.ps1`. The builder packages the PHP templates, assets, WooCommerce overrides and production edition marker. Deploy the generated ZIP via WordPress. Do not ZIP the LocalWP site or the owner directory.

## Issue licenses offline (owner only)

The working copy's `license-owner` directory is next to `app` in the Local site folder, outside `app/public`. It contains the CLI utility, the signed sample, and the signing key. The utility uses `inc/license-format.php` from the theme in that directory layout. Keep the owner directory out of theme archives, source control, and web deployments. On another signing machine, preserve the relative layout or update the utility’s local `require` to point to a copy of `inc/license-format.php`.

Run these commands from `license-owner` using the PHP CLI with native Sodium enabled. If PHP is not on PATH, invoke the full path to `php.exe` from Local’s site shell or use another PHP installation with Sodium.

```sh
# First setup or intentional key rotation only. The current installation already has a key.
php license-tool.php keygen

# Issue a license dated today in UTC with no expiration.
php license-tool.php issue khaghanishop.com KHAGHANI-002 renewal.json

# Issue a separate license for the LocalWP site.
php license-tool.php issue khaghanishop.local KHAGHANI-LOCAL-002 local-renewal.json

# Example with explicit issue and expiration dates.
php license-tool.php issue www.khaghanishop.com KHAGHANI-003 annual.json 2027-01-01 2027-12-31 active
```

`keygen` writes the private key to `private.key` alongside the utility and prints only the Base64 public key. It refuses to overwrite the existing private key. Create keys only in a directory restricted to the owner (use a private Windows ACL or mode `0700` on Unix). Keep an encrypted offline backup. The theme pins the public key in `inc/license.php`. For rotation, back up or quarantine the old key, generate a new pair, update the pinned public key, and reissue and deploy licenses with the updated theme. Existing signatures cease to work with the replacement public key.

IDs use 1–64 ASCII letters, digits, dots, underscores or hyphens, starting with a letter or digit. Use `-` for an omitted issue or expiration date. An issue date starts at midnight UTC; a license remains valid through the entire expiration date in UTC. Status defaults to `active`; `inactive` licenses are signed but rejected. Replacing a local license file does not remotely revoke previously issued files. Offline verification does not make editable PHP tamper-proof.

## Reproduce the tests

From `license-owner`, create an expired fixture once (choose a new output name if it already exists), then run:

```sh
php license-tool.php issue khaghanishop.com TEST-EXPIRED expired-test-license.json 2020-01-01 2020-01-02
php test-license.php verify expired-test-license.json
php test-license.php wordpress https://khaghanishop.com/ valid
php test-license.php wordpress https://www.khaghanishop.com/shop/ valid
php test-license.php wordpress https://khaghanishop.local/ domain
```

The WordPress runs use per-process Site Address overrides and need the local WordPress database and WooCommerce running. They do not update the stored site address. The verifier cases cover exact domain matching, tampered and unsigned JSON, an invalid Ed25519 scalar, malformed input, and the UTC expiration boundary.

On PHP installations where Sodium is dynamically loaded, repeat the verifier suite with `php -n test-license.php verify expired-test-license.json` to exercise WordPress’s bundled verifier without the extension. Use `php -n test-license.php unavailable` to check what happens when neither backend is loaded. For full WordPress tests without Sodium, run the CLI with an alternate PHP configuration that keeps the site’s database driver and connection settings but omits Sodium. Set the test-only `KHAGHANI_TEST_BACKEND` environment variable to `native`, `compat`, or `none` to assert which path runs.

The verifier suite and the local WordPress 7.2 / WooCommerce 11.3.2 integration passed with both backends on Windows PHP 7.4.33, 8.2.29, and 8.4.1 (64-bit CLI). The verifier suite also passed without Sodium on 32-bit PHP 8.2.29. The unavailable backend was tested in LocalWP without granting access to the protected features. These tests do not establish the PHP configuration of any production host.
