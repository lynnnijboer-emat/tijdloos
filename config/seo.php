<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Site-wide SEO defaults
    |--------------------------------------------------------------------------
    |
    | Used for the server-rendered <title>, meta description, Open Graph and
    | Twitter tags when a page does not provide its own value. The site name
    | is also shared with the frontend so client-side titles stay identical.
    |
    */

    'site_name' => 'Tijdloos Thuis',

    'tagline' => 'Interieurontwerp advies & styling',

    'description' => 'Tijdloos Thuis helpt particulieren en bedrijven met interieurontwerp, advies en styling: een tijdloos interieur dat bij je past.',

    /*
     * Public path of the default Open Graph image, relative to the public folder.
     */
    'image' => 'images/home/hero.jpg',

    'locale' => 'nl_NL',

    /*
    |--------------------------------------------------------------------------
    | Business facts for structured data (schema.org JSON-LD)
    |--------------------------------------------------------------------------
    |
    | Rendered on every public page as a LocalBusiness block. Only fill in
    | facts that are true: empty values (null or []) are left out of the
    | markup. Still missing: address, area_served, opening_hours and
    | price_range. Never add reviews or ratings of the business itself here.
    |
    */

    'business' => [
        /*
         * schema.org type; schema.org has no InteriorDesigner type, so LocalBusiness it is.
         */
        'type' => 'LocalBusiness',

        /*
         * Public path of the logo, relative to the public folder.
         */
        'logo' => 'images/logo.png',

        'telephone' => '+31629511410',

        'email' => 'info@tijdloosthuis.nl',

        'same_as' => [
            'https://www.instagram.com/tijdloosthuis/',
            'https://www.facebook.com/p/Tijdloos-Thuis-100064033450910/',
            'https://www.linkedin.com/company/tijdloos-thuis/',
        ],

        /*
         * Places or regions served, e.g. ['Oldenzaal', 'Twente'].
         */
        'area_served' => [],

        /*
         * Postal address; leave every value null to omit the address. Country as ISO code, e.g. 'NL'.
         */
        'address' => [
            'street_address' => null,
            'postal_code' => null,
            'address_locality' => null,
            'address_region' => null,
            'address_country' => null,
        ],

        /*
         * Opening hours in schema.org notation, e.g. ['Mo-Fr 09:00-17:00'].
         */
        'opening_hours' => [],

        /*
         * Price indication, e.g. '€€'.
         */
        'price_range' => null,
    ],

];
