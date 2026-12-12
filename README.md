# AnyOAuth Login for WordPress

A WordPress plugin for Google, GitHub and passwordless email through AnyOAuth. It provides a
settings screen, a shortcode, a server-rendered block, the OAuth callback and role assignment.

The plugin is built and tested in `integrations/kits/wordpress`. The WordPress.org SVN submission
and review are human gates.

## Install for development

Copy or symlink this directory into `wp-content/plugins/anyoauth-login`, then activate it in
**Plugins**. The plugin has no build step or Composer dependencies.

## Configure

1. Create a project at `https://app.anyoauth.com`.
2. Open **Settings → AnyOAuth Login**.
3. Copy the callback URL shown on the page into the AnyOAuth project.
4. Paste the client ID and secret, choose the default provider and role, and save.

The callback is normally:

```
https://example.com/wp-admin/admin-post.php?action=anyoauth_callback
```

## Shortcode and block

```text
[anyoauth_login]
[anyoauth_login provider="github" label="Continue with GitHub"]
```

The block is registered as `anyoauth/login` and renders server-side, so no JavaScript build is
needed.

## Security model

- Every login creates a one-time state transient and a PKCE S256 verifier.
- The callback consumes the state once and exchanges the code with the verifier.
- The profile token is used only for the profile request; it is not stored.
- New users are created with the configured role. Existing users are found by the AnyOAuth
  `subject`, never by email.
- If the email belongs to an existing WordPress user, sign-in fails instead of linking accounts.
- The client secret is stored in the WordPress options table, like other OAuth plugins. Restrict
  administrator access and use HTTPS.

## Test

```sh
php -l anyoauth-login.php
php -l includes/class-anyoauth-client.php
php -l includes/class-anyoauth-settings.php
php -l includes/class-anyoauth-plugin.php
php tests/client-test.php
```

The dependency-free test covers the PKCE challenge, authorize URL, configured state, token
generation and uniqueness. A full WordPress integration test requires the WordPress PHPUnit test
library and a database.

## Release checklist

- [ ] Run the PHP lint and client test above.
- [ ] Test the settings screen and callback on a staging WordPress site.
- [ ] Add screenshots to `readme.txt`.
- [ ] Submit the plugin to WordPress.org for review (human gate).
- [ ] Tag `v0.1.0` and attach a zip to the GitHub release.
