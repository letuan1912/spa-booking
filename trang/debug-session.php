<?php
require_once __DIR__ . '/khoitao.php';

echo "<h2>Session Debug</h2>";
echo "<pre>";
echo "SESSION data:\n";
print_r($_SESSION);
echo "\n\n";

if (isset($_SESSION['customer_id'])) {
    $customerId = $_SESSION['customer_id'];
    echo "Customer ID from session: " . $customerId . "\n\n";

    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->execute([$customerId]);
    $customer = $stmt->fetch();

    if ($customer) {
        echo "Customer found in database:\n";
        print_r($customer);
    } else {
        echo "ERROR: Customer ID " . $customerId . " NOT FOUND in database!\n";
        echo "This is why foreign key constraint fails.\n";
    }
} else {
    echo "ERROR: No customer_id in session!\n";
    echo "User is not logged in.\n";
}

echo "\n\nAll customers in database:\n";
$stmt = $pdo->query("SELECT id, phone, full_name, email FROM customers ORDER BY id");
while ($row = $stmt->fetch()) {
    echo "ID: {$row['id']} | Phone: {$row['phone']} | Name: {$row['full_name']} | Email: {$row['email']}\n";
}

echo "</pre>";
