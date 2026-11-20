<?php
// ==============================================================================
// Google OAuth 2.0 Official Authorization Redirect
// Directly opens Google Account Chooser (Sign in with Google)
// ==============================================================================

require_once dirname(__DIR__, 2) . '/config/app.php';

init_session();

$clientId = env('GOOGLE_CLIENT_ID', '230437955135-usep0jbgcvakbsdkjr5tp8q4v963a97s.apps.googleusercontent.com');
$redirectUri = base_url('client/api/google_callback.php');

$state = bin2hex(random_bytes(16));
$_SESSION['google_oauth_state'] = $state;

$params = [
    'client_id'             => $clientId,
    'redirect_uri'          => $redirectUri,
    'response_type'         => 'code',
    'scope'                 => 'openid email profile',
    'prompt'                => 'select_account',
    'access_type'           => 'online',
    'include_granted_scopes'=> 'true',
    'state'                 => $state
];

$authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);

header('Location: ' . $authUrl);
exit;

