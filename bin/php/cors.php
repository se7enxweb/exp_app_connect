#!/usr/bin/env php
<?php
/**
 * Allow the browser origins of the Exponential App in rest.ini [CorsSettings] (dry run without --apply)
 *
 * Usage:
 *   ./console ext:exp_app_connect:cors [--apply]
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_app_connect
 */

require_once dirname( __FILE__ ) . '/../../../../autoload.php';

$cli = eZCLI::instance();
$script = eZScript::instance( array( 'description' => 'Allow the browser origins of the Exponential App in rest.ini [CorsSettings] (dry run without --apply)', 'use-session' => false, 'use-modules' => true, 'use-extensions' => true ) );
$script->startup();
$options = $script->getOptions( '[apply]', '', array( 'apply' => 'Write settings/override/rest.ini.append.php' ) );
$script->initialize();

$s = expAppConnect::settings();
$state = expAppConnect::corsState();
$missing = expAppConnect::missingOrigins( $s['origins'], $state['origins'] );
$cli->output( 'CORS ' . ( $state['enabled'] ? 'enabled' : 'disabled' ) . '; missing origins: ' . ( $missing ? implode( ' ', $missing ) : '(none)' ) );
if ( !$options['apply'] )
{
    $cli->output( 'Dry run. Add --apply to write settings/override/rest.ini.append.php.' );
    $script->shutdown( 0 );
}
$added = expAppConnect::writeCorsOrigins( $s['origins'] );
eZAudit::writeAudit( 'exp-app-connect', array( 'action' => 'write-cors', 'origins' => implode( ',', $added ), 'via' => 'console' ) );
$cli->output( $added ? 'Allowed: ' . implode( ' ', $added ) : 'Nothing to change.' );
$script->shutdown( 0 );
