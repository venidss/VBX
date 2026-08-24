<?php
require 'c:\xampp\htdocs\capstone\config\db.php';
$res = $conn->query('SELECT * FROM vbnet_simulations');
while($row = $res->fetch_assoc()) {
    print_r($row);
}
?>
