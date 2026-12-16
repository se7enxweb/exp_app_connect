{* exp_app_connect/setup: what the Exponential App needs from this site. Uses the shared admin components only
   (components.css): no inline CSS, no script. *}

<div class="context-block a4-page">

<div class="box-header"><div class="box-ml">
<h1 class="context-title">{'App Connect'|i18n( 'extension/exp_app_connect' )}</h1>
</div></div>

<div class="box-bc"><div class="box-ml"><div class="box-content">

<p class="a4-intro">{'Everything this site needs so that the %app app can sign people in, open shared links and run in a browser: the app’s public sign-in clients, the browser origins it may call from, and the app-link files.'|i18n( 'extension/exp_app_connect',, hash( '%app', $settings.app_name|wash ) )}</p>

{foreach $messages as $eac_message}<div class="a4-notice is-ok" role="status"><p>{$eac_message|wash}</p></div>{/foreach}
{foreach $errors as $eac_error}<div class="a4-notice is-bad" role="alert"><p>{$eac_error|wash}</p></div>{/foreach}
{if $problems|count}
<div class="a4-notice is-warn" role="alert">
<p class="a4-notice-title">{'Settings to check'|i18n( 'extension/exp_app_connect' )}</p>
<ul>{foreach $problems as $eac_problem}<li>{$eac_problem|wash}</li>{/foreach}</ul>
</div>
{/if}

<section class="a4-card" aria-labelledby="eac-app-title">
    <div class="a4-card-head"><h2 class="a4-h2" id="eac-app-title">{'Get the app'|i18n( 'extension/exp_app_connect' )}</h2></div>
    <div class="a4-card-body">
    <dl class="a4-facts is-rows">
    {foreach $settings.store_links as $eac_store => $eac_url}
        <dt>{$eac_store|wash}</dt><dd><a href="{$eac_url|wash}" rel="noopener">{$eac_url|wash}</a></dd>
    {/foreach}
        <dt>{'Add this site in the app'|i18n( 'extension/exp_app_connect' )}</dt>
        <dd><a href="{$add_site_link|wash}">{$add_site_link|wash}</a><br /><span class="a4-meta">{'Or enter this address in the app:'|i18n( 'extension/exp_app_connect' )} <code class="a4-code">{$site_url|wash}</code></span></dd>
    </dl>
    </div>
</section>

<section class="a4-card" aria-labelledby="eac-oauth-title">
    <div class="a4-card-head"><h2 class="a4-h2" id="eac-oauth-title">{'Sign-in clients'|i18n( 'extension/exp_app_connect' )}</h2></div>
    <div class="a4-card-body">
    {if $kernel_support|not}
    <p class="a4-bad-text">{'This installation cannot register public sign-in clients yet. It needs Exponential 6.0.15 with public OAuth clients (upgrade step 6.0.15-oauth-public-clients). Until then the app can be used with a personal API key.'|i18n( 'extension/exp_app_connect' )}</p>
    {/if}
    <table class="a4-table">
    <caption class="a4-sr-only">{'Sign-in clients'|i18n( 'extension/exp_app_connect' )}</caption>
    <thead><tr><th scope="col">{'Client'|i18n( 'extension/exp_app_connect' )}</th><th scope="col">{'Redirect addresses'|i18n( 'extension/exp_app_connect' )}</th><th scope="col">{'State'|i18n( 'extension/exp_app_connect' )}</th></tr></thead>
    <tbody>
    {foreach $plan as $eac_row}
    <tr>
        <td><code class="a4-code">{$eac_row.id|wash}</code><br />{$eac_row.name|wash}</td>
        <td>{foreach $eac_row.redirect_uris as $eac_uri}<code class="a4-code">{$eac_uri|wash}</code><br />{/foreach}</td>
        <td>
        {switch match=$eac_row.action}
        {case match='ok'}<span class="a4-tag is-ok">{'registered'|i18n( 'extension/exp_app_connect' )}</span>{/case}
        {case match='create'}<span class="a4-tag is-warn">{'not registered'|i18n( 'extension/exp_app_connect' )}</span>{/case}
        {case match='update'}<span class="a4-tag is-warn">{'redirect addresses differ'|i18n( 'extension/exp_app_connect' )}</span>{/case}
        {case}<span class="a4-tag is-bad">{'conflict'|i18n( 'extension/exp_app_connect' )}</span>{/case}
        {/switch}
        {if $eac_row.note}<br /><span class="a4-meta">{$eac_row.note|wash}</span>{/if}
        </td>
    </tr>
    {/foreach}
    </tbody>
    </table>
    {if $kernel_support}
    <form method="post" action={'exp_app_connect/setup'|ezurl}>
        <button type="submit" class="a4-btn a4-btn-primary" name="RegisterClientsButton">{'Register or update the clients'|i18n( 'extension/exp_app_connect' )}</button>
    </form>
    {/if}
    </div>
</section>

<section class="a4-card" aria-labelledby="eac-cors-title">
    <div class="a4-card-head"><h2 class="a4-h2" id="eac-cors-title">{'Browser origins'|i18n( 'extension/exp_app_connect' )}</h2></div>
    <div class="a4-card-body">
    <p>{'The web version of the app runs on another address and may call this site’s API only from the origins allowed in rest.ini [CorsSettings].'|i18n( 'extension/exp_app_connect' )}</p>
    <dl class="a4-facts is-rows">
        <dt>{'Cross-origin requests'|i18n( 'extension/exp_app_connect' )}</dt>
        <dd>{if $cors_enabled}<span class="a4-tag is-ok">{'enabled'|i18n( 'extension/exp_app_connect' )}</span>{else}<span class="a4-tag is-warn">{'disabled'|i18n( 'extension/exp_app_connect' )}</span>{/if}</dd>
        <dt>{'Allowed now'|i18n( 'extension/exp_app_connect' )}</dt>
        <dd>{if $cors_origins|count}{foreach $cors_origins as $eac_o}<code class="a4-code">{$eac_o|wash}</code> {/foreach}{else}{'none'|i18n( 'extension/exp_app_connect' )}{/if}</dd>
        <dt>{'Needed by the app'|i18n( 'extension/exp_app_connect' )}</dt>
        <dd>{foreach $settings.origins as $eac_o}<code class="a4-code">{$eac_o|wash}</code> {/foreach}</dd>
        <dt>{'Response headers the app reads'|i18n( 'extension/exp_app_connect' )}</dt>
        <dd>{if $cors_missing_headers|count}{'missing:'|i18n( 'extension/exp_app_connect' )} {foreach $cors_missing_headers as $eac_h}<code class="a4-code">{$eac_h|wash}</code> {/foreach}{else}<span class="a4-tag is-ok">{'exposed'|i18n( 'extension/exp_app_connect' )}</span>{/if}</dd>
    </dl>
    {if or( $cors_missing|count, $cors_missing_headers|count, $cors_enabled|not )}
    <form method="post" action={'exp_app_connect/setup'|ezurl}>
        <button type="submit" class="a4-btn a4-btn-primary" name="WriteCorsButton">{'Allow these origins and headers'|i18n( 'extension/exp_app_connect' )}</button>
        <span class="a4-meta">{'Writes settings/override/rest.ini.append.php and keeps its other values.'|i18n( 'extension/exp_app_connect' )}</span>
    </form>
    {/if}
    </div>
</section>

<section class="a4-card" aria-labelledby="eac-links-title">
    <div class="a4-card-head"><h2 class="a4-h2" id="eac-links-title">{'App links'|i18n( 'extension/exp_app_connect' )}</h2></div>
    <div class="a4-card-body">
    <p>{'With these files, links to this site open in the app on iPhone, iPad, Mac and Android.'|i18n( 'extension/exp_app_connect' )}</p>
    <h3 class="a4-h3"><code class="a4-code">/.well-known/apple-app-site-association</code></h3>
    {if $aasa}<pre class="a4-pre">{$aasa|wash}</pre>{else}<p class="a4-empty">{'Not served: no app id in exp_app_connect.ini [AppleSettings] AppIds[].'|i18n( 'extension/exp_app_connect' )}</p>{/if}
    <h3 class="a4-h3"><code class="a4-code">/.well-known/assetlinks.json</code></h3>
    {if $asset_links}<pre class="a4-pre">{$asset_links|wash}</pre>{else}<p class="a4-empty">{'Not served: no certificate fingerprint in exp_app_connect.ini [AndroidSettings] Sha256CertFingerprints[].'|i18n( 'extension/exp_app_connect' )}</p>{/if}
    </div>
</section>

</div></div></div>
</div>
