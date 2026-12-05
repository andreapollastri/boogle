<?php

return [
    'path' => '/docs/single-sign-on/',
    'title' => 'Single sign-on',
    'description' => 'Sign in to Boogle with Checkin, Microsoft Entra ID, Google, Okta, Keycloak, Authentik, Pocket ID, Zitadel or any OpenID Connect provider: who gets in, with which role, and the second factor.',
    'lead' => 'People sign in with the account of your organisation: the provider says who they are and which role they have, and answers for the second factor unless you ask for Boogle’s own too.',
    'og' => ['title' => 'One account, {every door}', 'kicker' => 'Docs · Run'],
    'body' => function () { ?>

<h2 id="providers">Add a provider</h2>
<p><strong>Administration → Single sign-on</strong> (administrators) connects any OpenID Connect provider. Presets fill in the usual values for <strong>Checkin, Microsoft Entra ID, Google, Okta, Keycloak, Authentik, Pocket ID and Zitadel</strong>; any other provider works from its issuer address.</p>
<ol>
  <li><strong>Add a provider</strong>, pick its preset, and register the <strong>callback address</strong> it shows at the provider: <code>https://your-boogle/auth/sso/{name}/callback</code>.</li>
  <li>Paste the <strong>client ID</strong> and the <strong>secret</strong> (none for a public client: PKCE is always used). <strong>Test the connection</strong> reads the provider's configuration and keys without signing anybody in.</li>
  <li>Decide <strong>who gets in</strong>: only the people who already have an account, or everyone the provider vouches for — optionally only from some email domains.</li>
</ol>
<?= shot('sso', 'Single sign-on: a Checkin provider with its callback address, and the switch for single sign-on only') ?>
<?= shot('login', 'The sign-in page: Continue with Checkin, a passkey, or the email and password') ?>
<p>Sign-in uses the Authorization Code flow with PKCE, a <code>state</code> and a <code>nonce</code>; ID tokens are verified against the provider's published keys (RS256, ES256…), their issuer, audience and expiry. An account is found by its email only when the provider says the address is verified (or when you trust its addresses), and by the provider's subject from then on, so a changed email at the provider does not move the sign-in to somebody else.</p>

<h2 id="roles">Roles from the provider</h2>
<p>Boogle has 2 roles. The provider can choose them, with the <strong>claim that carries groups or roles</strong> and a few rules.</p>
<?= table(['Role', 'What it can do'], [
    ['Administrator', "Every project, groups, users, single sign-on, the audit log and updates"],
    ['Member', "The projects assigned to them, to their groups, and those they created"],
]) ?>
<ul>
  <li><strong>Claim that carries groups or roles</strong> — the name of the claim in the ID token: <code>roles</code> with <a href="https://checkin.web.ap.it/">Checkin</a>, <code>groups</code> with Entra ID, Okta, Keycloak, Authentik and Pocket ID; a nested claim with dots, like <code>realm_access.roles</code>. Ask for it in the scopes when the provider needs that (<code>roles</code> with Checkin, <code>groups</code> with Okta).</li>
  <li><strong>Rules</strong> — <em>value → role</em>, in order: the first value found in the claim wins, so put the administrators first.</li>
  <li><strong>Role of new accounts</strong> — what an account created at the first sign-in gets when no rule matches.</li>
  <li><strong>Follow the provider at every sign-in</strong> — off, the rules apply only when the account is created and the role is then yours to change in Boogle; on, every sign-in applies them again, except when no rule matches (the role stays) and to the last administrator, who is never demoted.</li>
</ul>
<?= shot('sso-provider', 'A Checkin provider: the roles claim, its rules and “Follow the provider at every sign-in”') ?>
<p><strong>With Checkin</strong>: give each person their roles in the application there (<em>Applications → Boogle → Roles</em>) or default roles to everyone, then map them here: <code>admin</code> → Administrator, <code>member</code> → Member. The projects a member sees are still assigned in Users and Groups.</p>

<h2 id="second-factor">The second factor</h2>
<p>By default the provider answers for the second factor — Checkin asks for a passkey, the authenticator app or a code by email, and says so in the token. Turn on <strong>Still ask for our second factor</strong> to also ask for the one set up in Boogle, after the provider. <strong>Sign out at the provider too</strong> ends the session there as well when people sign out of Boogle.</p>

<h2 id="only">Single sign-on only</h2>
<p><strong>Single sign-on only</strong> leaves passwords and passkeys to the administrators, at <code>/login?local=1</code>, as the way back in when the provider is not available: everyone else signs in with the account of the organisation. It turns itself off when the last provider is removed or disabled, so nobody is locked out.</p>

<h2 id="environment">In the environment</h2>
<p>One provider can be described in <code>.env</code> instead of the interface — handy for installations set up as code; it shows as read-only.</p>
<?= code('SSO_OIDC_NAME=Checkin
SSO_OIDC_ISSUER=https://checkin.example.com
SSO_OIDC_CLIENT_ID=
SSO_OIDC_CLIENT_SECRET=
SSO_OIDC_SCOPES="openid profile email roles"
SSO_OIDC_CREATE_USERS=true
SSO_OIDC_ALLOWED_DOMAINS=example.com
SSO_OIDC_ROLE_CLAIM=roles
SSO_OIDC_ROLE_MAP="admin=admin,member=member"
SSO_OIDC_SYNC_ROLES=true
SSO_OIDC_REQUIRES_SECOND_FACTOR=false
SSO_OIDC_LOGOUT_AT_PROVIDER=true', 'dotenv') ?>
<p>Providers must be reached over HTTPS; plain HTTP is accepted for a provider on the same machine, or everywhere with <code>SSO_ALLOW_INSECURE_HTTP=true</code> — for development only.</p>
<?php },
];
