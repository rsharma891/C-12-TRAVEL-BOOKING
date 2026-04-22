<?php
/**
 * Global Configuration — TravelMate
 * Defines base URLs used for all asset links throughout the app.
 */

// Base URL for absolute links (no trailing slash after path)
define('BASE_URL', '/travelmate1');

// Shorthand for assets
define('ASSET_URL', BASE_URL . '/assets');
define('CSS_URL',   ASSET_URL . '/css');
define('JS_URL',    ASSET_URL . '/js');
define('IMG_URL',   ASSET_URL . '/images');

// Fallback images per service type (Unsplash, served over CDN — no local dependency)
define('FALLBACK_IMAGES', [
    'train'  => 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?w=800&q=80',
    'bus'    => 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?w=800&q=80',
    'flight' => 'https://images.unsplash.com/photo-1436491865332-7a61a109cc05?w=800&q=80',
    'cab'    => 'https://images.unsplash.com/photo-1559416523-140ddc3d238c?w=800&q=80',
    'hotel'  => 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&q=80',
    'default'=> 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&q=80',
]);
