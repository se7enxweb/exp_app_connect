<?php
/**
 * exp_app_connect tests that need no kernel and no database: the app-link documents, the checks of the
 * settings, the client plan and the origins. Run: php tests/run.php (exit 1 on a failure).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 */
error_reporting( E_ALL );
ini_set( 'display_errors', '1' );

require dirname( __DIR__ ) . '/classes/expappconnect.php';

$failures = 0;
$count = 0;
function check( $name, $ok )
{
    global $failures, $count;
    $count++;
    if ( !$ok )
    {
        $failures++;
        echo "FAIL $name\n";
    }
}

$base = array(
    'app_name' => 'Exponential', 'store_links' => array(), 'web_app_url' => 'https://se7enxweb.github.io/exponential-app/',
    'clients' => array( 'exponential-app' => array( 'name' => 'Exponential App', 'redirect_uris' => array(
        'earth.exponential.app:/oauth/callback', 'http://127.0.0.1:47913/oauth/callback', 'https://se7enxweb.github.io/exponential-app/auth.html' ) ) ),
    'owner_id' => 14, 'origins' => array( 'https://se7enxweb.github.io' ),
    'apple_app_ids' => array(), 'apple_paths' => array( '/*' ), 'apple_excluded' => array( '/user/*' ),
    'android_packages' => array( 'earth.exponential.app' ), 'android_fingerprints' => array(),
);

// app-link files
check( 'aasa: 404 without app ids', expAppConnect::appleAppSiteAssociation( $base ) === null );
$s = $base;
$s['apple_app_ids'] = array( 'ABCDE12345.earth.exponential.app', 'ABCDE12345.earth.exponential.app.native' );
$aasa = expAppConnect::appleAppSiteAssociation( $s );
check( 'aasa: app ids', $aasa['applinks']['details'][0]['appIDs'] === $s['apple_app_ids'] );
check( 'aasa: exclusions come first', $aasa['applinks']['details'][0]['components'][0] === array( '/' => '/user/*', 'exclude' => true ) );
check( 'aasa: paths', $aasa['applinks']['details'][0]['components'][1] === array( '/' => '/*' ) );
check( 'aasa: web credentials', $aasa['webcredentials']['apps'] === $s['apple_app_ids'] );

check( 'assetlinks: 404 without fingerprint', expAppConnect::assetLinks( $base ) === null );
$fp = implode( ':', array_fill( 0, 32, 'ab' ) );
$s = $base;
$s['android_fingerprints'] = array( $fp, 'nonsense' );
$al = expAppConnect::assetLinks( $s );
check( 'assetlinks: one statement per package', count( $al ) === 1 );
check( 'assetlinks: fingerprints upper case, invalid ones left out', $al[0]['target']['sha256_cert_fingerprints'] === array( strtoupper( $fp ) ) );
check( 'assetlinks: handle_all_urls', in_array( 'delegate_permission/common.handle_all_urls', $al[0]['relation'], true ) );
check( 'assetlinks: package', $al[0]['target']['package_name'] === 'earth.exponential.app' );

// checks
check( 'check: defaults are clean', expAppConnect::check( $base ) === array() );
$s = $base;
$s['apple_app_ids'] = array( 'earth.exponential.app' );
$s['origins'] = array( 'https://se7enxweb.github.io/exponential-app/' );
$s['clients']['bad'] = array( 'name' => 'Bad', 'redirect_uris' => array( 'http://example.org/cb', 'https://a.example/#x' ) );
check( 'check: finds 4 problems', count( expAppConnect::check( $s ) ) === 4 );

// redirect URIs (the kernel's rule for public clients)
foreach ( array( 'earth.exponential.app:/oauth/callback', 'http://127.0.0.1:47913/oauth/callback', 'http://[::1]:8080/cb', 'https://x.example/auth.html' ) as $ok )
    check( "redirect ok: $ok", expAppConnect::isRedirectUri( $ok ) );
foreach ( array( 'http://localhost:47913/cb', 'http://example.org/cb', 'myapp:/cb', 'https://u@x.example/cb', 'https://x.example/#f', '' ) as $bad )
    check( "redirect refused: $bad", !expAppConnect::isRedirectUri( $bad ) );

// origins
check( 'origin ok', expAppConnect::isOrigin( 'https://se7enxweb.github.io' ) );
check( 'origin with path refused', !expAppConnect::isOrigin( 'https://se7enxweb.github.io/x' ) );
check( 'missing origins', expAppConnect::missingOrigins( array( 'https://a.example', 'https://b.example/' ), array( 'https://A.example' ) ) === array( 'https://b.example' ) );
check( 'wildcard allows all', expAppConnect::missingOrigins( array( 'https://a.example' ), array( '*' ) ) === array() );

check( 'exposed headers missing', expAppConnect::missingExposedHeaders( array( 'etag' ) ) === array( 'X-Request-Id', 'Retry-After', 'X-Exponential-Schema' ) );

// client plan
$plan = expAppConnect::clientPlan( $base, array() );
check( 'plan: create', $plan[0]['action'] === 'create' );
$plan = expAppConnect::clientPlan( $base, array( 'exponential-app' => array( 'public' => true, 'redirect_uris' => $base['clients']['exponential-app']['redirect_uris'] ) ) );
check( 'plan: ok', $plan[0]['action'] === 'ok' );
$plan = expAppConnect::clientPlan( $base, array( 'exponential-app' => array( 'public' => true, 'redirect_uris' => array( 'earth.exponential.app:/oauth/callback' ) ) ) );
check( 'plan: update', $plan[0]['action'] === 'update' );
$plan = expAppConnect::clientPlan( $base, array( 'exponential-app' => array( 'public' => false, 'redirect_uris' => array() ) ) );
check( 'plan: conflict with a confidential client', $plan[0]['action'] === 'conflict' );
check( 'no kernel: no registration', !expAppConnect::kernelSupportsPublicClients() );
check( 'no kernel: apply explains', strpos( implode( ' ', expAppConnect::applyClientPlan( $plan, $base ) ), '6.0.15' ) !== false );

// add-site link
check( 'add-site link', expAppConnect::addSiteLink( 'https://se7enxweb.github.io/exponential-app/', 'https://www.example.com/' ) === 'https://se7enxweb.github.io/exponential-app/#/add-site?url=https%3A%2F%2Fwww.example.com' );

echo $failures ? "$failures of $count failed\n" : "PASS $count checks\n";
exit( $failures ? 1 : 0 );
