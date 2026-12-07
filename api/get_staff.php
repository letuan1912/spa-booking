<?php
require_once __DIR__ . '/../config/config.php';

$serviceId = (int) ($_GET['service_id'] ?? 0);
if (!$serviceId) {
    jsonResponse(['error' => 'Thiếu service_id'], 400);
}

$stmt = $pdo->prepare("SELECT st.id, st.full_name FROM staff st
    JOIN staff_services ss ON ss.staff_id = st.id
    WHERE ss.service_id = ? AND st.status = 'active'");
$stmt->execute([$serviceId]);
jsonResponse(['staff' => $stmt->fetchAll()]);
