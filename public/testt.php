<?php
// ყველა error-ის ჩვენება
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

header('Access-Control-Allow-Origin: *');
header('Content-Type: text/html; charset=utf-8');

echo "<h1>PHP Test</h1>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Current Directory: " . __DIR__ . "<br>";

// შემოწმება - არსებობს თუ არა კონტროლერები
$popularPath = __DIR__ . '/../controllers/PopularProducts.php';
$clientsPath = __DIR__ . '/../controllers/Clients.php';

echo "<br><h2>File Check:</h2>";
echo "PopularProducts.php exists: " . (file_exists($popularPath) ? 'YES' : 'NO') . "<br>";
echo "Clients.php exists: " . (file_exists($clientsPath) ? 'YES' : 'NO') . "<br>";

if (file_exists($popularPath)) {
    echo "Path: $popularPath<br>";
}