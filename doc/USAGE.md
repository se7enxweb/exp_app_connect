# Using Exponential App Connect

## Settings (`exp_app_connect.ini`)

Change them in `settings/override/exp_app_connect.ini.append.php` or a siteaccess.

| Group | Key | Default | Meaning |
|---|---|---|---|
| `[AppSettings]` | `AppName` | `Exponential` | the app's name on the Setup page |
| | `StoreLinks[<name>]` | GitHub releases, web demo | where people get the app |
| | `WebAppUrl` | the web demo | the web build. `<WebAppUrl>#/add-site?url=<site>` opens it with this site ready to add. |
| `[OAuthSettings]` | `Clients[<id>]` | `exponential-app` | the public clients to register, by client id |
| | `RedirectUris_<id>[]` | native scheme, `http://127.0.0.1:47913/oauth/callback`, the web demo's `auth.html` | the redirect addresses of a client. The kernel compares them character by character. |
| | `OwnerId` | `14` | the user who owns the clients |
| `[CorsSettings]` | `Origins[]` | `https://se7enxweb.github.io` | browser origins of the app |
| `[AppleSettings]` | `AppIds[]` | none | `<team id>.<bundle id>`: `earth.exponential.app` (Flutter app) and `earth.exponential.app.native` (SwiftUI app) |
| | `Paths[]`, `ExcludedPaths[]` | `/*`, except `/user/*` and `/api/*` | the pages the app opens |
| `[AndroidSettings]` | `Packages[]` | `earth.exponential.app` | Android application ids |
| | `Sha256CertFingerprints[]` | none | SHA-256 of the app signing certificate (Play Console > App integrity) |

A white-label build lists its own ids, scheme, redirect addresses and origins here.

## Console

| Command | Does |
|---|---|
| `./console ext:exp_app_connect:status` | shows every part, and what is missing |
| `./console ext:exp_app_connect:clients [--apply]` | registers or updates the public clients. Without `--apply` it only shows the plan. |
| `./console ext:exp_app_connect:cors [--apply]` | allows the origins, and exposes `ETag`, `X-Request-Id`, `Retry-After` and `X-Exponential-Schema`, in `settings/override/rest.ini.append.php` (`[CorsSettings]`). Without `--apply` it only shows them. |
| `./console ext:exp_app_connect:wellknown [--write=<web root>]` | prints the app-link files, or writes them as static files for servers without the kernel hook |

Every change is written to the audit (`exp-app-connect`).

## Tests

`php tests/run.php` needs no kernel and no database.
