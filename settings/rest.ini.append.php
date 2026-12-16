<?php /* #?ini charset="utf-8"?

# /api/appconnect/v1/apple-app-site-association and /api/appconnect/v1/assetlinks.json: the app-link files,
# public (no sign-in). The kernel's well-known hook serves them at /.well-known/<name> (see doc/INSTALL.md).
[ApiProvider]
ProviderClass[appconnect]=expAppConnectRestProvider

[RouteSettings]
SkipFilter[]=expAppConnectRestController_appleAppSiteAssociation
SkipFilter[]=expAppConnectRestController_assetLinks

[expAppConnectRestController_CacheSettings]
ApplicationCache=disabled

[WellKnownSettings]
Map[apple-app-site-association]=/appconnect/v1/apple-app-site-association
Map[assetlinks.json]=/appconnect/v1/assetlinks.json

*/ ?>
