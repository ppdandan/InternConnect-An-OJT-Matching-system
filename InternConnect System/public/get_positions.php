<?php
require_once __DIR__.'/../config/config.php';
secureSessionStart();

header('Content-Type: application/json');

if (!isset($_GET['company_id']) || !is_numeric($_GET['company_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid company ID']);
    exit;
}

$company_id = $_GET['company_id'];

try {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("
        SELECT id, title 
        FROM positions 
        WHERE company_id = ? 
        AND status = 'active'
        ORDER BY title
    ");
    $stmt->execute([$company_id]);
    $positions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'positions' => $positions
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error'
    ]);
}
?>