#!/usr/bin/env php
<?php
/**
 * Register or update the public OAuth clients of the Exponential App (dry run without --apply)
 *
 * Usage:
 *   ./console ext:exp_app_connect:clients [--apply]
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_app_connect
 */

require_once dirname( __FILE__ ) . '/../../../../autoload.php';

$cli = eZCLI::instance();
$script = eZScript::instance( array( 'description' => 'Register or update the public OAuth clients of the Exponential App (dry run without --apply)', 'use-session' => false, 'use-modules' => true, 'use-extensions' => true ) );
$script->startup();
$options = $script->getOptions( '[apply]', '', array( 'apply' => 'Carry out the plan (without it: only show it)' ) );
$script->initialize();

$s = expAppConnect::settings();
$plan = expAppConnect::clientPlan( $s, expAppConnect::existingClients( $s ) );
foreach ( $plan as $row )
    $cli->output( sprintf( '%-20s %-9s %s %s', $row['id'], $row['action'], implode( ' ', $row['redirect_uris'] ), $row['note'] ) );
if ( !$options['apply'] )
{
    $cli->output( 'Dry run. Add --apply to register.' );
    $script->shutdown( 0 );
}
$failed = false;
try
{
    foreach ( expAppConnect::applyClientPlan( $plan, $s ) as $m )
    {
        $cli->output( $m );
        $failed = $failed || stripos( $m, 'cannot' ) !== false;
    }
}
catch ( Exception $e )
{
    // a refusal of the database (a missing table or sequence of the kernel's OAuth schema) is reported, not hidden
    $cli->error( 'The kernel could not store the client: ' . $e->getMessage() );
    $script->shutdown( 1 );
}
eZAudit::writeAudit( 'exp-app-connect', array( 'action' => 'register-clients', 'via' => 'console' ) );
$script->shutdown( $failed ? 1 : 0 );
