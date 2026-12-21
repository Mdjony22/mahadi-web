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

    'sms' => [
        'driver' => env('SMS_DRIVER', 'devbd'),
        'url' => env('SMS_URL'),
        'sender_id' => env('SMS_SENDER_ID'),
        'endpoint' => env('SMS_ENDPOINT'),
        'api_key' => env('SMS_API_KEY'),
        'bulksmsbd_endpoint' => env('BULKSMSBD_ENDPOINT'),
        'bulksmsbd_balance_endpoint' => env('BULKSMSBD_BALANCE_ENDPOINT'),
        'bulksmsbd_api_key' => env('BULKSMSBD_API_KEY'),
        'bulksmsbd_sender_id' => env('BULKSMSBD_SENDER_ID'),
        'bulksmsbd_type' => env('BULKSMSBD_TYPE', 'text'),
        'bulksmsbd_net_endpoint' => env('BULKSMSBD_NET_ENDPOINT'),
        'bulksmsbd_net_balance_endpoint' => env('BULKSMSBD_NET_BALANCE_ENDPOINT'),
        'bulksmsbd_net_api_key' => env('BULKSMSBD_NET_API_KEY'),
        'bulksmsbd_net_sender_id' => env('BULKSMSBD_NET_SENDER_ID'),
        'bulksmsbd_net_type' => env('BULKSMSBD_NET_TYPE', 'text'),
    ],

    'softapi' => [
        'api_url' => env('SOFTAPI_API_URL', ''),
        'home_url' => env('SOFTAPI_HOME_URL', env('APP_URL', '')),
        'token' => env('SOFTAPI_TOKEN'),
        'secret' => env('SOFTAPI_SECRET'),
    ],

    'mhpay' => [
        'base_url' => env('MHPAY_BASE_URL', ''),
        'checkout_origin' => env('MHPAY_CHECKOUT_ORIGIN', ''),
    ],

    'telegram' => [
        'api_base_url' => env('TELEGRAM_API_BASE_URL', ''),
    ],

    'tawk' => [
        'widget_url' => env('TAWK_WIDGET_URL', ''),
    ],

    'qr' => [
        'fallback_url' => env('QR_FALLBACK_URL', ''),
    ],

    'firebase' => [
        'web' => [
            'apiKey' => env('FIREBASE_API_KEY'),
            'authDomain' => env('FIREBASE_AUTH_DOMAIN'),
            'projectId' => env('FIREBASE_PROJECT_ID'),
            'storageBucket' => env('FIREBASE_STORAGE_BUCKET'),
            'messagingSenderId' => env('FIREBASE_MESSAGING_SENDER_ID'),
            'appId' => env('FIREBASE_APP_ID'),
            'measurementId' => env('FIREBASE_MEASUREMENT_ID'),
        ],
        'vapid_key' => env('FIREBASE_VAPID_KEY'),
        'oauth_token_url' => env('FIREBASE_OAUTH_TOKEN_URL', ''),
        'messaging_scope' => env('FIREBASE_MESSAGING_SCOPE', ''),
        'fcm_send_base_url' => env('FIREBASE_FCM_SEND_BASE_URL', ''),
    ],

];
