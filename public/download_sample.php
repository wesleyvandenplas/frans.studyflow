<?php
require_once __DIR__ . "/../src/auth.php";
$user = require_login();
if (!in_array($user["role"], ["teacher", "admin"], true)) {
    http_response_code(403);
    exit('Geen toegang.');
}
$type = $_GET['type'] ?? '';
$map = [
    'vocabulary' => 'teacher_vocabulary_import_example.csv',
    'verbs' => 'teacher_verbs_import_example.csv',
    'users' => 'users_import_example.csv',
];
if (!isset($map[$type])) {
    http_response_code(404);
    exit('Bestand niet gevonden.');
}
$file = realpath(__DIR__ . '/../samples/' . $map[$type]);
$base = realpath(__DIR__ . '/../samples');
if (!$file || !$base || strpos($file, $base) !== 0 || !is_file($file)) {
    http_response_code(404);
    exit('Bestand niet gevonden.');
}
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . basename($file) . '"');
header('Content-Length: ' . filesize($file));
readfile($file);
exit;
