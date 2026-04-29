<?php
$pdo = new PDO('mysql:host=127.0.0.1;port=3307;dbname=loyalty_tgdd', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);

try {
    $pdo->exec("ALTER TABLE users ADD COLUMN oauth_provider VARCHAR(20) DEFAULT NULL AFTER status");
    echo "1. Added oauth_provider\n";
} catch (Exception $e) {
    echo "1. oauth_provider exists: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec("ALTER TABLE users ADD COLUMN oauth_id VARCHAR(100) DEFAULT NULL AFTER oauth_provider");
    echo "2. Added oauth_id\n";
} catch (Exception $e) {
    echo "2. oauth_id exists: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec("ALTER TABLE users MODIFY password_hash VARCHAR(255) DEFAULT NULL");
    echo "3. password_hash now nullable\n";
} catch (Exception $e) {
    echo "3. Error: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec("ALTER TABLE users MODIFY phone VARCHAR(15) DEFAULT NULL");
    echo "4. phone now nullable\n";
} catch (Exception $e) {
    echo "4. Error: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec("ALTER TABLE users ADD UNIQUE INDEX uq_oauth (oauth_provider, oauth_id)");
    echo "5. Added unique index uq_oauth\n";
} catch (Exception $e) {
    echo "5. Index exists: " . $e->getMessage() . "\n";
}

echo "Migration done!\n";
