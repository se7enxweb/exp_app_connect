<?php
/**
 * Answers the app-link files from exp_app_connect.ini; 404 while nothing is configured.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_app_connect
 */

class expAppConnectRestController extends ezpRestMvcController
{
    public function doAppleAppSiteAssociation()
    {
        return self::answer( expAppConnect::appleAppSiteAssociation( expAppConnect::settings() ) );
    }

    public function doAssetLinks()
    {
        return self::answer( expAppConnect::assetLinks( expAppConnect::settings() ) );
    }

    private static function answer( $document )
    {
        $result = new ezpRestMvcResult();
        if ( $document === null )
        {
            $result->status = new ezpRestStatusResponse( 404, array( 'error' => 'not_configured' ) );
            return $result;
        }
        $result->variables = $document;
        $result->cache = new ezcMvcResultCache();
        $result->cache->controls = array( 'public', 'max-age=3600' );
        return $result;
    }
}
