<?php
require 'vendor/autoload.php';

$db = \Config\Database::connect();

echo "=== CHECKING LAST ATTENDANCE ===\n\n";
$last = $db->query('SELECT * FROM attendances ORDER BY id DESC LIMIT 1')->getRowArray();
if ($last) {
    print_r($last);
} else {
    echo "No attendances found!\n";
}

echo "\n\n=== CHECKING TODAY'S ATTENDANCES ===\n\n";
$today = $db->query("SELECT * FROM attendances WHERE DATE(check_in) = CURDATE()")->getResultArray();
echo "Found " . count($today) . " attendances today:\n";
foreach ($today as $att) {
    echo "ID: {$att['id']}, User: {$att['user_id']}, Check-in: {$att['check_in']}, Check-out: {$att['check_out']}\n";
}

echo "\n\n=== CHECKING ATTENDANCES TABLE STRUCTURE ===\n\n";
$fields = $db->getFieldNames('attendances');
print_r($fields);
