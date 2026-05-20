<?php
session_start();
require_once 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in'])) {
    echo json_encode([]);
    exit;
}

try {
    $events = [];

    // Rabuan
    $stmt1 = $pdo->query("SELECT judul_rapat as title, tanggal_waktu as start FROM rabuan");
    while($row = $stmt1->fetch()) {
        $events[] = [
            'title' => 'Rabuan: ' . $row['title'],
            'start' => $row['start'],
            'color' => '#6366f1' // Indigo
        ];
    }

    // Mentoring
    $stmt2 = $pdo->query("SELECT judul_materi as title, tanggal_waktu as start FROM mentoring");
    while($row = $stmt2->fetch()) {
        $events[] = [
            'title' => 'Mentoring: ' . $row['title'],
            'start' => $row['start'],
            'color' => '#10b981' // Emerald
        ];
    }

    // Operasional (All day events)
    $stmt3 = $pdo->query("SELECT nama_kegiatan as title, tanggal_mulai as start, tanggal_selesai as end FROM operasional");
    while($row = $stmt3->fetch()) {
        // For fullcalendar, end date needs to be exclusive if all day, but date format is usually fine
        $events[] = [
            'title' => 'Giat: ' . $row['title'],
            'start' => $row['start'],
            'end' => $row['end'] ? date('Y-m-d', strtotime($row['end'] . ' +1 day')) : null,
            'color' => '#f59e0b', // Amber
            'allDay' => true
        ];
    }
    
    echo json_encode($events);
} catch (PDOException $e) {
    echo json_encode([]);
}
