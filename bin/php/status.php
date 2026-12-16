#!/usr/bin/env php
<?php
/**
 * Show what the Exponential App needs from this site and what is missing
 *
 * Usage:
 *   ./console ext:exp_app_connect:status 
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_app_connect
 */

require_once dirname( __FILE__ ) . '/../../../../autoload.php';

$cli = eZCLI::instance();
$script = eZScript::instance( array( 'description' => 'Show what the Exponential App needs from this site and what is missing', 'use-session' => false, 'use-modules' => true, 'use-extensions' => true ) );
$script->startup();
$script->getOptions( '', '', array() );
$script->initialize();

$s = expAppConnect::settings();
foreach ( expAppConnect::check( $s ) as $p )
    $cli->warning( $p );
$cli->output( 'Public OAuth clients: ' . ( expAppConnect::kernelSupportsPublicClients() ? 'supported by the kernel' : 'NOT supported by this kernel (needs 6.0.15 public clients)' ) );
foreach ( expAppConnect::clientPlan( $s, expAppConnect::existingClients( $s ) ) as $row )
    $cli->output( sprintf( '  %-20s %-9s %s', $row['id'], $row['action'], implode( ' ', $row['redirect_uris'] ) ) );
$cors = expAppConnect::corsState();
$missing = expAppConnect::missingOrigins( $s['origins'], $cors['origins'] );
$cli->output( 'CORS: ' . ( $cors['enabled'] ? 'enabled' : 'disabled' ) . '; allowed: ' . ( $cors['origins'] ? implode( ' ', $cors['origins'] ) : '(none)' ) . '; missing: ' . ( $missing ? implode( ' ', $missing ) : '(none)' ) );
$cli->output( 'apple-app-site-association: ' . ( expAppConnect::appleAppSiteAssociation( $s ) ? 'served' : 'not configured' ) );
$cli->output( 'assetlinks.json: ' . ( expAppConnect::assetLinks( $s ) ? 'served' : 'not configured' ) );
$script->shutdown( 0 );
