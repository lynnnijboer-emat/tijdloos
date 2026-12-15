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

    'wordpress' => [
        'url' => env('WORDPRESS_URL', 'https://tijdloosthuis.nl'),
        'uploads_path' => env('WORDPRESS_UPLOADS_PATH'),
    ],

    'google_reviews' => [
        'write_review_url' => env('GOOGLE_REVIEW_URL', 'https://g.page/r/Camgmzkh_NnAEAE/review'),
    ],

    'whatsapp' => [
        'number' => env('WHATSAPP_NUMBER'),
        'message' => env('WHATSAPP_MESSAGE', 'Hey! 👋 Wat leuk dat je hier bent! Heb je een vraag of kan ik je ergens mee helpen? Stuur me gerust een berichtje!'),
    ],

    'google_tag' => [
        'id' => env('GOOGLE_TAG_ID'),
    ],

    'elektramat' => [
        'client_id' => env('ELEKTRAMAT_CLIENT_ID'),
        'client_secret' => env('ELEKTRAMAT_CLIENT_SECRET'),
        'redirect' => env('ELEKTRAMAT_REDIRECT_URI'),
        'base_url' => env('ELEKTRAMAT_BASE_URL'),
    ],

];
