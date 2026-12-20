<?php

require_once realpath(__DIR__ . '/../vendor/autoload.php');

$basePath = realpath(__DIR__ . '/files/');
if (empty($basePath)) {
    mkdir(__DIR__ . '/files/');
    $basePath = realpath(__DIR__ . '/files/');
}

echo 'basePath : ' . $basePath . "\n";

// media/, thumbs/ and protect/ (the backups of the copyright examples)
$fs = new \JDZ\Image\Fs($basePath, 'media', 'thumbs', 'protect');
$created = $fs->check();
echo $created ? 'created: ' . implode(', ', $created) . "\n" : "nothing to create\n";
