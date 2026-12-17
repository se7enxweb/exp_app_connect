<?php
/**
 * exp_app_connect/setup: what the Exponential App needs from this site, and two actions: register the app's
 * public OAuth clients (through the kernel) and allow the app's browser origins (rest.ini [CorsSettings]).
 * Changes only on POST with the form token (ezformtoken checks every POST of the administration).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_app_connect
 */

/** @var eZModule $Module */
$Module = $Params['Module'];
$settings = expAppConnect::settings();
$messages = array();
$errors = array();

if ( $Module->isCurrentAction( 'RegisterClients' ) )
{
    $plan = expAppConnect::clientPlan( $settings, expAppConnect::existingClients( $settings ) );
    try
    {
        $messages = array_merge( $messages, expAppConnect::applyClientPlan( $plan, $settings ) );
        eZAudit::writeAudit( 'exp-app-connect', array( 'action' => 'register-clients', 'clients' => implode( ',', array_column( $plan, 'id' ) ) ) );
    }
    catch ( Exception $e )
    {
        $errors[] = $e->getMessage();
    }
}
elseif ( $Module->isCurrentAction( 'WriteCors' ) )
{
    try
    {
        $added = expAppConnect::writeCorsOrigins( $settings['origins'] );
        $messages[] = $added
            ? ezpI18n::tr( 'extension/exp_app_connect', 'Allowed the origins: %origins', null, array( '%origins' => implode( ', ', $added ) ) )
            : ezpI18n::tr( 'extension/exp_app_connect', 'Nothing to change.' );
        eZAudit::writeAudit( 'exp-app-connect', array( 'action' => 'write-cors', 'origins' => implode( ',', $added ) ) );
    }
    catch ( Exception $e )
    {
        $errors[] = $e->getMessage();
    }
}

$siteUrl = rtrim( eZSys::serverURL() . eZSys::wwwDir(), '/' );
$cors = expAppConnect::corsState();
$aasa = expAppConnect::appleAppSiteAssociation( $settings );
$assetLinks = expAppConnect::assetLinks( $settings );
$json = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

$tpl = eZTemplate::factory();
$tpl->setVariable( 'settings', $settings );
$tpl->setVariable( 'messages', $messages );
$tpl->setVariable( 'errors', $errors );
$tpl->setVariable( 'problems', expAppConnect::check( $settings ) );
$tpl->setVariable( 'kernel_support', expAppConnect::kernelSupportsPublicClients() );
$tpl->setVariable( 'plan', expAppConnect::clientPlan( $settings, expAppConnect::existingClients( $settings ) ) );
$tpl->setVariable( 'cors_enabled', $cors['enabled'] );
$tpl->setVariable( 'cors_origins', $cors['origins'] );
$tpl->setVariable( 'cors_missing', expAppConnect::missingOrigins( $settings['origins'], $cors['origins'] ) );
$tpl->setVariable( 'cors_missing_headers', expAppConnect::missingExposedHeaders( $cors['exposed'] ) );
$tpl->setVariable( 'aasa', $aasa === null ? '' : json_encode( $aasa, $json ) );
$tpl->setVariable( 'asset_links', $assetLinks === null ? '' : json_encode( $assetLinks, $json ) );
$tpl->setVariable( 'site_url', $siteUrl );
$tpl->setVariable( 'add_site_link', expAppConnect::addSiteLink( $settings['web_app_url'], $siteUrl ) );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:exp_app_connect/setup.tpl' );
$Result['path'] = array(
    array( 'url' => false, 'text' => ezpI18n::tr( 'extension/exp_app_connect', 'App Connect' ) ),
);
