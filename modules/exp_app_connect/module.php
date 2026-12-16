<?php
/**
 * exp_app_connect module: Setup > App Connect.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_app_connect
 */
$Module = array( 'name' => 'exp_app_connect', 'variable_params' => false );

$ViewList = array();
$ViewList['setup'] = array(
    'script' => 'setup.php',
    'functions' => array( 'setup' ),
    'default_navigation_part' => 'ezsetupnavigationpart',
    'single_post_actions' => array( 'RegisterClientsButton' => 'RegisterClients', 'WriteCorsButton' => 'WriteCors' ),
    'params' => array() );

$FunctionList = array();
$FunctionList['setup'] = array();
