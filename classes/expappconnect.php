<?php
/**
 * Exponential App Connect: the app-link files, the app's public OAuth clients and the CORS origins of a site.
 *
 * The documents and plans are built from plain arrays (the settings), so they are tested without a kernel; the
 * changes go through the kernel's own interfaces: expOAuthClientRegistration for clients (kernel G2, 6.0.15+)
 * and eZINI for rest.ini [CorsSettings].
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_app_connect
 */

class expAppConnect
{
    /** The response headers a browser app must read (rest.ini [CorsSettings] ExposedHeaders[], empty by default). */
    const EXPOSED_HEADERS = array( 'ETag', 'X-Request-Id', 'Retry-After', 'X-Exponential-Schema' );

    /** The kernel class that registers public OAuth clients (spec G2 of the app). */
    const REGISTRATION_CLASS = 'expOAuthClientRegistration';

    // ------------------------------------------------------------------ settings

    /**
     * The settings of exp_app_connect.ini as one array (also what tests pass in).
     *
     * @return array
     */
    public static function settings()
    {
        $ini = eZINI::instance( 'exp_app_connect.ini' );
        $get = function ( $group, $name, $default ) use ( $ini )
        {
            return $ini->hasVariable( $group, $name ) ? $ini->variable( $group, $name ) : $default;
        };
        $clients = array();
        foreach ( (array)$get( 'OAuthSettings', 'Clients', array() ) as $id => $name )
        {
            $clients[(string)$id] = array(
                'name' => (string)$name,
                'redirect_uris' => array_values( array_filter( (array)$get( 'OAuthSettings', 'RedirectUris_' . $id, array() ), 'strlen' ) ),
            );
        }
        return array(
            'app_name' => (string)$get( 'AppSettings', 'AppName', 'Exponential' ),
            'store_links' => array_filter( (array)$get( 'AppSettings', 'StoreLinks', array() ), 'strlen' ),
            'web_app_url' => (string)$get( 'AppSettings', 'WebAppUrl', 'https://se7enxweb.github.io/exponential-app/' ),
            'clients' => $clients,
            'owner_id' => (int)$get( 'OAuthSettings', 'OwnerId', 14 ),
            'origins' => array_values( array_filter( (array)$get( 'CorsSettings', 'Origins', array() ), 'strlen' ) ),
            'apple_app_ids' => array_values( array_filter( (array)$get( 'AppleSettings', 'AppIds', array() ), 'strlen' ) ),
            'apple_paths' => array_values( array_filter( (array)$get( 'AppleSettings', 'Paths', array() ), 'strlen' ) ),
            'apple_excluded' => array_values( array_filter( (array)$get( 'AppleSettings', 'ExcludedPaths', array() ), 'strlen' ) ),
            'android_packages' => array_values( array_filter( (array)$get( 'AndroidSettings', 'Packages', array() ), 'strlen' ) ),
            'android_fingerprints' => array_values( array_filter( (array)$get( 'AndroidSettings', 'Sha256CertFingerprints', array() ), 'strlen' ) ),
        );
    }

    // ------------------------------------------------------------------ app-link files

    /**
     * The apple-app-site-association document, or null when no app id is configured (the file then answers 404).
     *
     * @param array $s settings()
     * @return array|null
     */
    public static function appleAppSiteAssociation( array $s )
    {
        if ( empty( $s['apple_app_ids'] ) )
            return null;
        $components = array();
        foreach ( $s['apple_excluded'] as $path )
            $components[] = array( '/' => $path, 'exclude' => true );
        foreach ( $s['apple_paths'] ?: array( '/*' ) as $path )
            $components[] = array( '/' => $path );
        return array(
            'applinks' => array(
                'details' => array(
                    array( 'appIDs' => array_values( $s['apple_app_ids'] ), 'components' => $components ),
                ),
            ),
            'webcredentials' => array( 'apps' => array_values( $s['apple_app_ids'] ) ),
        );
    }

    /**
     * The assetlinks.json document (a list), or null without a package or a fingerprint.
     *
     * @param array $s settings()
     * @return array|null
     */
    public static function assetLinks( array $s )
    {
        if ( empty( $s['android_packages'] ) || empty( $s['android_fingerprints'] ) )
            return null;
        $fingerprints = array();
        foreach ( $s['android_fingerprints'] as $f )
        {
            $f = strtoupper( trim( $f ) );
            if ( !preg_match( '/^([0-9A-F]{2}:){31}[0-9A-F]{2}$/', $f ) )
                continue;
            $fingerprints[] = $f;
        }
        if ( !$fingerprints )
            return null;
        $out = array();
        foreach ( $s['android_packages'] as $package )
        {
            $out[] = array(
                'relation' => array( 'delegate_permission/common.handle_all_urls', 'delegate_permission/common.get_login_creds' ),
                'target' => array( 'namespace' => 'android_app', 'package_name' => $package, 'sha256_cert_fingerprints' => $fingerprints ),
            );
        }
        return $out;
    }

    /**
     * Problems of the configured values that an administrator should see.
     *
     * @param array $s settings()
     * @return string[]
     */
    public static function check( array $s )
    {
        $problems = array();
        foreach ( $s['apple_app_ids'] as $id )
        {
            if ( !preg_match( '/^[A-Z0-9]{10}\.[A-Za-z0-9.\-]+$/', $id ) )
                $problems[] = "AppleSettings AppIds[] \"$id\" is not <team id>.<bundle id>.";
        }
        foreach ( $s['android_fingerprints'] as $f )
        {
            if ( !preg_match( '/^([0-9A-F]{2}:){31}[0-9A-F]{2}$/', strtoupper( trim( $f ) ) ) )
                $problems[] = "AndroidSettings Sha256CertFingerprints[] \"$f\" is not a SHA-256 fingerprint (32 bytes, colon separated).";
        }
        foreach ( $s['origins'] as $o )
        {
            if ( !self::isOrigin( $o ) )
                $problems[] = "CorsSettings Origins[] \"$o\" is not an origin (scheme://host[:port], no path).";
        }
        foreach ( $s['clients'] as $id => $c )
        {
            if ( !$c['redirect_uris'] )
                $problems[] = "OAuthSettings: the client $id has no redirect URI.";
            foreach ( $c['redirect_uris'] as $uri )
            {
                if ( !self::isRedirectUri( $uri ) )
                    $problems[] = "OAuthSettings: \"$uri\" of $id is not a redirect URI a public client may use.";
            }
        }
        return $problems;
    }

    /** An origin: https://host[:port] (http only for localhost addresses), nothing after it. */
    public static function isOrigin( $o )
    {
        return (bool)preg_match( '#^(https://[a-z0-9.\-]+(:\d{1,5})?|http://(127\.0\.0\.1|\[::1\]|localhost)(:\d{1,5})?)$#i', (string)$o );
    }

    /**
     * The rule of the kernel for a public client (the kernel checks again): https; http only on 127.0.0.1 or
     * [::1]; else a custom scheme in reverse-DNS form; never a fragment or user info.
     */
    public static function isRedirectUri( $uri )
    {
        $uri = (string)$uri;
        if ( $uri === '' || strpos( $uri, '#' ) !== false )
            return false;
        if ( preg_match( '#^https://([^/@]+)(/[^\s]*)?$#i', $uri ) )
            return true;
        if ( preg_match( '#^http://(127\.0\.0\.1|\[::1\])(:\d{1,5})?(/[^\s]*)?$#i', $uri ) )
            return true;
        return (bool)preg_match( '#^[a-z][a-z0-9+\-]*\.[a-z0-9+.\-]+:/?[^\s@]*$#i', $uri );
    }

    // ------------------------------------------------------------------ OAuth clients (kernel G2)

    /**
     * The OAuth clients are persistent objects of the REST layer; outside a REST request (the administration, the
     * console) its database and session callbacks are registered on first use. Loading ezpRestDbConfig does that.
     */
    public static function ensureRestSession()
    {
        if ( class_exists( 'ezpRestDbConfig' ) && method_exists( 'ezpRestDbConfig', 'registerCallbacks' ) )
            ezpRestDbConfig::registerCallbacks();
    }

    /** True when the kernel can register public clients. */
    public static function kernelSupportsPublicClients()
    {
        return class_exists( self::REGISTRATION_CLASS );
    }

    /**
     * What registering would do: per configured client, create it, update its redirect URIs, or nothing.
     *
     * @param array $s settings()
     * @param array $existing client id => array( 'public' => bool, 'redirect_uris' => string[] ) of the site
     * @return array[] each array( 'id', 'name', 'action' => create|update|ok|conflict, 'redirect_uris', 'note' )
     */
    public static function clientPlan( array $s, array $existing )
    {
        $plan = array();
        foreach ( $s['clients'] as $id => $c )
        {
            $want = array_values( $c['redirect_uris'] );
            $row = array( 'id' => $id, 'name' => $c['name'], 'redirect_uris' => $want, 'action' => 'create', 'note' => '' );
            if ( isset( $existing[$id] ) )
            {
                $have = array_values( (array)$existing[$id]['redirect_uris'] );
                if ( empty( $existing[$id]['public'] ) )
                {
                    $row['action'] = 'conflict';
                    $row['note'] = 'A confidential client with this id exists; the app cannot use it. Rename one of them.';
                }
                elseif ( $have == $want )
                    $row['action'] = 'ok';
                else
                {
                    $row['action'] = 'update';
                    $row['note'] = 'The redirect URIs differ: ' . implode( ', ', $have );
                }
            }
            $plan[] = $row;
        }
        return $plan;
    }

    /**
     * The clients of the site as clientPlan() reads them (empty without kernel support).
     *
     * @return array
     */
    public static function existingClients( array $s )
    {
        $out = array();
        if ( !class_exists( 'ezpRestClient' ) )
            return $out;
        self::ensureRestSession();
        foreach ( array_keys( $s['clients'] ) as $id )
        {
            $client = ezpRestClient::fetchByClientId( $id );
            if ( !$client )
                continue;
            // Exponential 6.0.15 (public OAuth clients): every redirect URI of the client and whether it is public
            $uris = method_exists( $client, 'redirectUris' ) ? (array)$client->redirectUris() : array( (string)$client->attribute( 'endpoint_uri' ) );
            $public = method_exists( $client, 'isPublic' ) ? (bool)$client->isPublic() : (string)$client->attribute( 'client_secret' ) === '';
            $out[$id] = array( 'public' => $public, 'redirect_uris' => array_values( $uris ) );
        }
        return $out;
    }

    /**
     * Carries out a plan through the kernel. Returns a message per client; never writes the table itself.
     *
     * @return string[]
     */
    public static function applyClientPlan( array $plan, array $s )
    {
        if ( !self::kernelSupportsPublicClients() )
            return array( 'This kernel cannot register public OAuth clients yet (needs Exponential 6.0.15 with public client support, the upgrade step 6.0.15-oauth-public-clients).' );
        self::ensureRestSession();
        $class = self::REGISTRATION_CLASS;
        $messages = array();
        foreach ( $plan as $row )
        {
            if ( $row['action'] === 'create' )
            {
                $r = $class::register( array(
                    'name' => $row['name'],
                    'public' => true,
                    'client_id' => $row['id'],
                    'redirect_uris' => $row['redirect_uris'],
                    'owner_id' => $s['owner_id'],
                ) );
                $messages[] = $r['client'] ? "Created the public client {$row['id']}." : "{$row['id']}: " . implode( ' ', $r['errors'] );
            }
            elseif ( $row['action'] === 'update' )
            {
                $client = ezpRestClient::fetchByClientId( $row['id'] );
                // returns the problems, an empty list when the URIs were stored
                $errors = $client ? (array)$class::setRedirectUris( $client, $row['redirect_uris'] ) : array( 'The client is gone.' );
                $messages[] = $errors ? "{$row['id']}: " . implode( ' ', $errors ) : "Updated the redirect URIs of {$row['id']}.";
            }
            elseif ( $row['action'] === 'conflict' )
                $messages[] = "{$row['id']}: {$row['note']}";
        }
        return $messages;
    }

    // ------------------------------------------------------------------ CORS (rest.ini [CorsSettings])

    /**
     * The origins rest.ini allows now, and whether CORS is on.
     *
     * @return array( 'enabled' => bool, 'origins' => string[] )
     */
    public static function corsState()
    {
        $ini = eZINI::instance( 'rest.ini' );
        $origins = $ini->hasVariable( 'CorsSettings', 'AllowedOrigins' ) ? (array)$ini->variable( 'CorsSettings', 'AllowedOrigins' ) : array();
        $exposed = $ini->hasVariable( 'CorsSettings', 'ExposedHeaders' ) ? (array)$ini->variable( 'CorsSettings', 'ExposedHeaders' ) : array();
        return array(
            'enabled' => $ini->hasVariable( 'CorsSettings', 'Cors' ) && $ini->variable( 'CorsSettings', 'Cors' ) === 'enabled',
            'origins' => array_values( array_filter( $origins, 'strlen' ) ),
            'exposed' => array_values( array_filter( $exposed, 'strlen' ) ),
        );
    }

    /**
     * The origins that are missing from rest.ini.
     *
     * @return string[]
     */
    public static function missingOrigins( array $wanted, array $allowed )
    {
        $have = array_map( 'strtolower', $allowed );
        $missing = array();
        foreach ( $wanted as $o )
        {
            if ( !in_array( strtolower( rtrim( $o, '/' ) ), $have, true ) && !in_array( '*', $have, true ) )
                $missing[] = rtrim( $o, '/' );
        }
        return $missing;
    }

    /**
     * The exposed headers the app needs that rest.ini does not list (case-insensitive).
     *
     * @return string[]
     */
    public static function missingExposedHeaders( array $exposed )
    {
        $have = array_map( 'strtolower', $exposed );
        return array_values( array_filter( self::EXPOSED_HEADERS, function ( $h ) use ( $have ) { return !in_array( strtolower( $h ), $have, true ); } ) );
    }

    /**
     * Adds the origins to settings/override/rest.ini.append.php through eZINI (keeps every other value of the
     * file) and switches CORS on. Returns the origins added.
     *
     * @return string[]
     */
    public static function writeCorsOrigins( array $origins )
    {
        $state = self::corsState();
        $missing = self::missingOrigins( $origins, $state['origins'] );
        $missingHeaders = self::missingExposedHeaders( $state['exposed'] );
        if ( !$missing && !$missingHeaders && $state['enabled'] )
            return array();
        $ini = eZINI::instance( 'rest.ini.append.php', 'settings/override', null, null, false, true );
        $current = $ini->hasVariable( 'CorsSettings', 'AllowedOrigins' ) ? (array)$ini->variable( 'CorsSettings', 'AllowedOrigins' ) : array();
        $ini->setVariable( 'CorsSettings', 'Cors', 'enabled' );
        $ini->setVariable( 'CorsSettings', 'AllowedOrigins', array_values( array_unique( array_merge( array_filter( $current, 'strlen' ), $missing ) ) ) );
        if ( $missingHeaders )
        {
            $exposed = $ini->hasVariable( 'CorsSettings', 'ExposedHeaders' ) ? (array)$ini->variable( 'CorsSettings', 'ExposedHeaders' ) : array();
            $ini->setVariable( 'CorsSettings', 'ExposedHeaders', array_values( array_unique( array_merge( array_filter( $exposed, 'strlen' ), $missingHeaders ) ) ) );
        }
        if ( !$ini->save( false, false, false, false, true, true ) )
            throw new RuntimeException( 'settings/override/rest.ini.append.php could not be written.' );
        eZCache::clearByTag( 'ini' );
        return $missing;
    }

    // ------------------------------------------------------------------ the "add this site" link

    /**
     * <web app>#/add-site?url=<site> opens the web build of the app with this site to add (app route /add-site).
     * The native apps take the same route once the app-link files of this site are live.
     */
    public static function addSiteLink( $webAppUrl, $siteUrl )
    {
        return rtrim( (string)$webAppUrl, '/' ) . '/#/add-site?url=' . rawurlencode( rtrim( (string)$siteUrl, '/' ) );
    }
}
