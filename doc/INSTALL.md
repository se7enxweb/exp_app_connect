# Installing Exponential App Connect

1. `composer require se7enxweb/exp_app_connect`. You can also clone it into `extension/exp_app_connect`.
2. Activate it in `settings/override/site.ini.append.php`:

   ```ini
   [ExtensionSettings]
   ActiveExtensions[]=exp_app_connect
   ```

3. Regenerate the autoloads and clear the INI and template caches:

   ```bash
   php bin/php/ezpgenerateautoloads.php -e
   php bin/php/ezcache.php --clear-tag=ini --clear-tag=template
   ```

4. Give the administrators' role the policy `exp_app_connect/setup`. The Administrator role holds every policy
   already.
5. Open **Setup > App Connect**, or run `./console ext:exp_app_connect:status`.

## Requirements by feature

| Feature | Needs |
|---|---|
| Register the app's sign-in clients | the kernel class `expOAuthClientRegistration` (Exponential 6.0.15 with public OAuth clients, upgrade step `6.0.15-oauth-public-clients`). Without it the page says so and registers nothing. People can then sign in with a personal API key. |
| Allow browser origins | `rest.ini [CorsSettings]` (every 6.x kernel). The page writes `settings/override/rest.ini.append.php` and keeps the file's other values. |
| `/.well-known/*` app-link files | the kernel's well-known hook `rest.ini [WellKnownSettings] Map[]` (Exponential 6.0.15), which this extension fills in. On an older kernel, write the two files as static files: `./console ext:exp_app_connect:wellknown --write=<web root>`. Run it again after changing the settings. The REST routes `/api/appconnect/v1/apple-app-site-association` and `/api/appconnect/v1/assetlinks.json` always answer. |

## Further reading

The kernel guide [OAuth for apps](https://github.com/se7enxweb/exponential/blob/main/doc/eng-us/headless/oauth-for-apps.md)
describes public clients, the redirect rules, the metadata and the CORS settings this extension writes.

## Web server

The kernel's rewrite rules send `/.well-known/<name>` to `index_rest.php` for the names in `Map[]`. Apple requires
`apple-app-site-association` over https, without a redirect, with `Content-Type: application/json`. The REST answer
has that content type.
