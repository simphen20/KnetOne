<?php
/**
 * QuickBooks Configuration File
 * Location:
 * C:\xampp\htdocs\KnetOne\api\openclinic\qb_config.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
|--------------------------------------------------------------------------
| QuickBooks Credentials
|--------------------------------------------------------------------------
*/
define('QB_CLIENT_ID', '9341457098433353');

/*
|--------------------------------------------------------------------------
| Replace with your actual Intuit secret
|--------------------------------------------------------------------------
*/
define('QB_CLIENT_SECRET', 'YOUR_ACTUAL_CLIENT_SECRET');

/*
|--------------------------------------------------------------------------
| Redirect URI
|--------------------------------------------------------------------------
*/
define(
    'QB_REDIRECT_URI',
    'https://3ad1-102-209-109-170.ngrok-free.app/knetone/api/openclinic/qb_callback.php'
);

/*
|--------------------------------------------------------------------------
| Environment
|--------------------------------------------------------------------------
*/
define('QB_ENVIRONMENT', 'sandbox');


/*
|--------------------------------------------------------------------------
| OAuth URL
|--------------------------------------------------------------------------
*/
function getQBAuthUrl()
{
    return 'https://appcenter.intuit.com/connect/oauth2';
}


/*
|--------------------------------------------------------------------------
| API URL
|--------------------------------------------------------------------------
*/
function getQBApiBaseUrl()
{
    if (QB_ENVIRONMENT === 'sandbox') {
        return 'https://sandbox-quickbooks.api.intuit.com';
    }

    return 'https://quickbooks.api.intuit.com';
}
?>