<?php /* #?ini charset="utf-8"?

# Exponential App Connect: everything a site needs so the Exponential App (and white-label builds of it) can sign
# in, open shared links and run in a browser on another origin. Change these values in an override
# (settings/override/exp_app_connect.ini.append.php or a siteaccess), never here.

[AppSettings]
# The name of the app, as the Setup page shows it
AppName=Exponential
# Where people get the app (shown on the Setup page and in the "add this site" link)
StoreLinks[]
StoreLinks[github]=https://github.com/se7enxweb/exponential-app/releases/latest
StoreLinks[web]=https://se7enxweb.github.io/exponential-app/
# The web build of the app: <WebAppUrl>#/add-site?url=<this site> opens it with this site added
WebAppUrl=https://se7enxweb.github.io/exponential-app/

# The public OAuth clients the app signs in with (spec G2 of the app: the kernel matches redirect URIs exactly).
# One client per row: Clients[<id>]=<name>, RedirectUris_<id>[]=<uri>.
[OAuthSettings]
Clients[]
Clients[exponential-app]=Exponential App
RedirectUris_exponential-app[]
# iOS, Android, macOS (the native scheme of the app)
RedirectUris_exponential-app[]=earth.exponential.app:/oauth/callback
# Windows and Linux: the loopback address the desktop builds listen on
RedirectUris_exponential-app[]=http://127.0.0.1:47913/oauth/callback
# the hosted web build
RedirectUris_exponential-app[]=https://se7enxweb.github.io/exponential-app/auth.html
# The user who owns the clients (the administrator by default)
OwnerId=14

# Browser origins that may call the API of this site (written to rest.ini [CorsSettings] AllowedOrigins[] by the
# Setup page or ./console ext:exp_app_connect cors --apply)
[CorsSettings]
Origins[]
Origins[]=https://se7enxweb.github.io

# /.well-known/apple-app-site-association: iOS and macOS open links of this site in the app.
# AppIds[] are <Apple team id>.<bundle id>; empty = the file answers 404.
[AppleSettings]
AppIds[]
# AppIds[]=ABCDE12345.earth.exponential.app
# AppIds[]=ABCDE12345.earth.exponential.app.native
# The paths the app opens (Universal Links components); "/*" = every page
Paths[]
Paths[]=/*
ExcludedPaths[]
ExcludedPaths[]=/user/*
ExcludedPaths[]=/api/*

# /.well-known/assetlinks.json: Android opens links of this site in the app.
# Fingerprints are the SHA-256 of the app signing certificate (Play Console > App integrity); empty = 404.
[AndroidSettings]
Packages[]
Packages[]=earth.exponential.app
Sha256CertFingerprints[]
# Sha256CertFingerprints[]=AB:CD:...

*/ ?>
