<?php
require_once __DIR__.'/../config/config.php';
secureSessionStart();

if (!isset($_SESSION['user_id'])) {
    header("HTTP/1.1 401 Unauthorized");
    exit(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

$pdo = getDBConnection();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("HTTP/1.1 400 Bad Request");
    exit(json_encode(['success' => false, 'message' => 'Invalid application ID']));
}

$application_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

try {
    // Get application details
    $stmt = $pdo->prepare("
        SELECT a.*, c.name AS company_name, p.title AS position_title 
        FROM applications a
        JOIN companies c ON a.company_id = c.id
        JOIN positions p ON a.position_id = p.id
        WHERE a.id = ? AND a.student_id = ?
    ");
    $stmt->execute([$application_id, $user_id]);
    $application = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$application) {
        header("HTTP/1.1 404 Not Found");
        exit(json_encode(['success' => false, 'message' => 'Application not found']));
    }

    // Get application documents
    $stmt = $pdo->prepare("
        SELECT id, document_type, file_path, uploaded_at 
        FROM application_documents 
        WHERE application_id = ?
    ");
    $stmt->execute([$application_id]);
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($documents as $key=>$doc) $documents[$key]["file_path"] = "attachment.php?kind=application&id=".(int)$doc["id"];
    foreach (["notes","company_name","position_title","review_notes"] as $field) $application[$field] = htmlspecialchars($application[$field] ?? "", ENT_QUOTES);
    // Prepare response
    $response = [
        'success' => true,
        'data' => [
            'application' => $application,
            'documents' => $documents
        ]
    ];

    header('Content-Type: application/json');
    echo json_encode($response);

} catch (PDOException $e) {
    header("HTTP/1.1 500 Internal Server Error");
    exit(json_encode(['success' => false, 'message' => 'Database error']));
}
?>
