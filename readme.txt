=== AnyOAuth Login ===
Contributors: anyoauth
Tags: oauth, social login, google, github, passwordless
Requires at least: 6.4
Tested up to: 6.8
Requires PHP: 8.0
Stable tag: 0.1.0
License: MIT
License URI: https://opensource.org/license/mit

Sign in with Google, GitHub or passwordless email through AnyOAuth.

== Description ==

AnyOAuth Login adds a social and passwordless sign-in button to WordPress. It uses AnyOAuth as the
OAuth 2.0 broker, so the site owner does not need to create a Google or GitHub app. AnyOAuth verifies
the provider identity and returns a profile; the plugin creates or finds the WordPress user and sets
the normal WordPress auth cookie.

Features:

* Google, GitHub and passwordless email through one provider.
* State and PKCE S256 on every authorization request.
* Shortcode `[anyoauth_login]` and a server-rendered **AnyOAuth Login** block.
* Default role for new users.
* No provider tokens are stored in WordPress.

The plugin does **not** link an AnyOAuth identity to an existing WordPress account by email. If the
email already belongs to a user, sign-in stops with an error; this prevents account takeover. A
future version can add an explicit account-linking flow.

== External services ==

This plugin connects to the AnyOAuth API at `https://api.anyoauth.com` (or the origin configured by
the site owner):

* `/authorize` — the browser is redirected here to choose a provider.
* `/v1/token` — exchanges the authorization code for a short-lived profile token.
* `/v1/profile` — returns the verified profile.

The site owner supplies an AnyOAuth project ID and secret. No data is sent until the site owner
configures the plugin. AnyOAuth's terms: https://anyoauth.com/terms/ · privacy:
https://anyoauth.com/privacy/ · DPA: https://anyoauth.com/dpa/.

== Installation ==

1. Upload the plugin directory to `/wp-content/plugins/anyoauth-login`, or install the zip.
2. Activate **AnyOAuth Login**.
3. Open **Settings → AnyOAuth Login**.
4. Create a project at https://app.anyoauth.com, add the callback URL shown on the settings page,
   and paste the client ID and secret.
5. Add `[anyoauth_login]` to a page, or insert the **AnyOAuth Login** block.

== Frequently Asked Questions ==

= Do I need a Google or GitHub app? =

No. AnyOAuth manages the provider apps. You only create an AnyOAuth project.

= Where is the callback URL? =

Settings → AnyOAuth Login shows it. It is normally
`https://example.com/wp-admin/admin-post.php?action=anyoauth_callback`.

= Can I use two providers? =

Yes. Use the shortcode with a provider attribute twice:
`[anyoauth_login provider="google"]` and `[anyoauth_login provider="github"]`, or two block instances.

= What happens if a user with the same email already exists? =

Sign-in stops with an error instead of linking the accounts automatically. This is deliberate: an
email match is not proof that the same person owns both accounts. Ask the user to sign in with the
existing method.

== Screenshots ==

1. Settings screen with the callback URL.
2. A login button rendered by the shortcode.

== Changelog ==

= 0.1.0 =
* Initial release: Google, GitHub and passwordless email, state/PKCE, shortcode and block.
