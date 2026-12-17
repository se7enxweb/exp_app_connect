# Changelog

## 0.1.0 (2026-12-16)

- Added: Setup > App Connect and the console commands `status`, `clients`, `cors` and `wellknown`.
- Added: registration of the Exponential App's public OAuth clients with all their redirect addresses, through the
  kernel's client registration (6.0.15 public clients).
- Added: the app's browser origins in `rest.ini [CorsSettings]`.
- Added: `/.well-known/apple-app-site-association` and `/.well-known/assetlinks.json` from the settings, as REST
  routes for the kernel's well-known hook, plus a static-file fallback.
- Added: English and German texts, and tests that need no database.
- Tested on an Exponential 6.0.15 installation (PostgreSQL): the Setup page in light and dark at 1440 px and at 960 px
  with 200 % zoom, the console status and the client plan.
