<?php
$host = "localhost";
$username = "root";
$password = "root123";
$dbname = "reclaim";

try {
  $db = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
  
  // set the PDO error mode to exception
  $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch(PDOException $e) {
  echo "Connection failed: " . $e->getMessage();
}

?>