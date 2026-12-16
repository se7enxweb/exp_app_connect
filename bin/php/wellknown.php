#!/usr/bin/env php
<?php
/**
 * Print the app-link files, or write them as static files where the kernel has no well-known hook yet
 *
 * Usage:
 *   ./console ext:exp_app_connect:wellknown [--write=<docroot>]
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_app_connect
 */

require_once dirname( __FILE__ ) . '/../../../../autoload.php';

$cli = eZCLI::instance();
$script = eZScript::instance( array( 'description' => 'Print the app-link files, or write them as static files where the kernel has no well-known hook yet', 'use-session' => false, 'use-modules' => true, 'use-extensions' => true ) );
$script->startup();
$options = $script->getOptions( '[write:]', '', array( 'write' => 'The web root to write .well-known/<name> into (fallback for servers without the kernel hook)' ) );
$script->initialize();

$s = expAppConnect::settings();
$files = array(
    'apple-app-site-association' => expAppConnect::appleAppSiteAssociation( $s ),
    'assetlinks.json' => expAppConnect::assetLinks( $s ),
);
$flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
foreach ( $files as $name => $doc )
{
    if ( $doc === null )
    {
        $cli->output( $name . ': not configured' );
        continue;
    }
    $json = json_encode( $doc, $flags ) . "\n";
    if ( !$options['write'] )
    {
        $cli->output( "== /.well-known/$name\n" . $json );
        continue;
    }
    $dir = rtrim( $options['write'], '/' ) . '/.well-known';
    if ( !is_dir( $dir ) && !mkdir( $dir, 0755, true ) )
    {
        $cli->error( "Cannot create $dir" );
        $script->shutdown( 1 );
    }
    file_put_contents( "$dir/$name", $json );
    $cli->output( "Wrote $dir/$name" );
}
$script->shutdown( 0 );
