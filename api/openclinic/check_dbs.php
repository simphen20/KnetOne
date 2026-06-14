<?php
$conn = new mysqli('localhost', 'root', '');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>Databases visible to PHP:</h2><ul>";
$res = $conn->query("SHOW DATABASES");
while ($row = $res->fetch_assoc()) {
    echo "<li>" . $row['Database'] . "</li>";
}
echo "</ul>";
$conn->close();
?>