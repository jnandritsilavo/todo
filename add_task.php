<?php
$filename = 'data.json';

header('Content-Type: application/json');

// Refuser une tâche absente ou vide
$text = isset($_POST['task']) ? trim((string) $_POST['task']) : '';
if ($text === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'La tâche est vide.']);
    exit;
}

// Ouvrir le fichier et le verrouiller pendant la lecture et l'écriture,
// pour que deux ajouts simultanés ne s'écrasent pas
$handle = fopen($filename, 'c+');
if ($handle === false || !flock($handle, LOCK_EX)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Impossible d\'ouvrir data.json.']);
    exit;
}

$content = stream_get_contents($handle);
$tasks = json_decode($content ?: '[]', true);
if (!is_array($tasks)) {
    $tasks = [];
}

// Créer une nouvelle tâche
$tasks[] = [
    'id' => uniqid(),
    'text' => $text,
    'completed' => false
];

// Sauvegarder dans le fichier
ftruncate($handle, 0);
rewind($handle);
fwrite($handle, json_encode($tasks));
fflush($handle);
flock($handle, LOCK_UN);
fclose($handle);

echo json_encode(['success' => true]);
