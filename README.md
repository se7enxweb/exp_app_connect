# Exponential App Connect

Connects an Exponential site to the [Exponential App](https://github.com/se7enxweb/exponential-app) (iOS, Android,
macOS, Windows, Linux and the web) and to white-label builds of it. It covers three things:

- **Sign-in.** It registers the app's public OAuth clients (PKCE, no secret), with every redirect address the
  app uses: the native scheme, the desktop loopback address and the hosted web build. It does this through the
  kernel's own client registration.
- **The browser app.** It allows the app's web origins in `rest.ini [CorsSettings]`, so the web version can read
  the site.
- **Links open in the app.** It serves `/.well-known/apple-app-site-association` (iOS, macOS) and
  `/.well-known/assetlinks.json` (Android) from the settings.

All of it runs from **Setup > App Connect** or from the console (`ext:exp_app_connect:status|clients|cors|wellknown`).
The Setup page also shows a link that opens the web app with this site ready to add.

| | |
|---|---|
| Requires | Exponential 6.0.15 or later with public OAuth clients (upgrade step `6.0.15-oauth-public-clients`) for sign-in, and the kernel's well-known hook for the app-link files. Earlier kernels still get the CORS part and the static-file fallback. |
| PHP | 8.0 to 8.6 |
| License | GPL-2.0-or-later |

Install: [doc/INSTALL.md](doc/INSTALL.md). Settings and console: [doc/USAGE.md](doc/USAGE.md). Changes:
[doc/CHANGELOG.md](doc/CHANGELOG.md).
