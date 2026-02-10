<?php
session_start();
header('Content-Type: application/json');

// Restaurant information - You can modify these
$restaurant_info = array(
    'name' => 'Foodie Hunt',
    'tagline' => 'Food & Drink',
    'address' => 'Bangalore, India',
    'phone' => '+91 XXXXXX XXXX',
    'email' => 'info@foodiehunt.com',
    'website' => 'www.foodiehunt.com',
    'logo' => 'uploads/IMG_20250425_112659.png-removebg-preview.png'
);

echo json_encode($restaurant_info);
?>
