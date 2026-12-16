<?php
/**
 * The REST routes of the app-link files (rest.ini [ApiProvider] ProviderClass[appconnect]), public:
 *
 *   GET /api/appconnect/v1/apple-app-site-association
 *   GET /api/appconnect/v1/assetlinks.json
 *
 * The kernel's well-known hook (rest.ini [WellKnownSettings] Map[]) answers them at /.well-known/<name>.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_app_connect
 */

class expAppConnectRestProvider implements ezpRestProviderInterface
{
    public function getRoutes()
    {
        return array(
            'appConnectAasa' => new ezpRestVersionedRoute(
                new ezpMvcRailsRoute( '/apple-app-site-association', 'expAppConnectRestController', array( 'http-get' => 'appleAppSiteAssociation' ) ), 1 ),
            'appConnectAssetLinks' => new ezpRestVersionedRoute(
                new ezpMvcRailsRoute( '/assetlinks.json', 'expAppConnectRestController', array( 'http-get' => 'assetLinks' ) ), 1 ),
        );
    }

    public function getViewController()
    {
        return new expAppConnectRestViewController();
    }
}
