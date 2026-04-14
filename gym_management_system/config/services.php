<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'esewa' => [
        'mode' => env('ESEWA_MODE', 'test'),
        'product_code' => env('ESEWA_PRODUCT_CODE', 'EPAYTEST'),
        'secret_key' => env('ESEWA_SECRET_KEY', '8gBm/:&EnhH.1/q'),
        'form_url' => env('ESEWA_FORM_URL', env('ESEWA_MODE', 'test') === 'live'
            ? 'https://epay.esewa.com.np/api/epay/main/v2/form'
            : 'https://rc-epay.esewa.com.np/api/epay/main/v2/form'),
        'status_url' => env('ESEWA_STATUS_URL', env('ESEWA_MODE', 'test') === 'live'
            ? 'https://esewa.com.np/api/epay/transaction/status/'
            : 'https://rc.esewa.com.np/api/epay/transaction/status/'),
        'success_url' => env('ESEWA_SUCCESS_URL', env('APP_URL').'/payments/esewa/callback/success'),
        'failure_url' => env('ESEWA_FAILURE_URL', env('APP_URL').'/payments/esewa/callback/failure'),
        'signed_field_names' => env('ESEWA_SIGNED_FIELD_NAMES', 'total_amount,transaction_uuid,product_code'),
    ],

    'khalti' => [
        'mode' => env('KHALTI_MODE', 'test'),
        'secret_key' => env('KHALTI_SECRET_KEY', ''),
        'initiate_url' => env('KHALTI_INITIATE_URL', env('KHALTI_MODE', 'test') === 'live'
            ? 'https://khalti.com/api/v2/epayment/initiate/'
            : 'https://dev.khalti.com/api/v2/epayment/initiate/'),
        'lookup_url' => env('KHALTI_LOOKUP_URL', env('KHALTI_MODE', 'test') === 'live'
            ? 'https://khalti.com/api/v2/epayment/lookup/'
            : 'https://dev.khalti.com/api/v2/epayment/lookup/'),
        'return_url' => env('KHALTI_RETURN_URL', env('APP_URL').'/payments/khalti/callback'),
        'website_url' => env('KHALTI_WEBSITE_URL', env('APP_URL')),
        'merchant_username' => env('KHALTI_MERCHANT_USERNAME'),
        'merchant_extra' => env('KHALTI_MERCHANT_EXTRA'),
    ],

    'rfid' => [
        'device_key' => env('RFID_DEVICE_KEY', ''),
    ],

    'sms' => [
        'webhook_url' => env('SMS_WEBHOOK_URL', ''),
        'api_key' => env('SMS_API_KEY', ''),
    ],

];
