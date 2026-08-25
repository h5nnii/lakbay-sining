<?php
// Quick database check
$conn = new mysqli('localhost', 'root', '');
echo "Databases:<br>";
$result = $conn->query("SHOW DATABASES");
while ($row = $result->fetch_assoc()) {
    echo $row['Database'] . "<br>";
}
echo "<br>Tables in cultural_platform:<br>";
$conn->select_db('cultural_platform');
$result = $conn->query("SHOW TABLES");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo key($row) . ": " . current($row) . "<br>";
    }
} else {
    echo "Error: " . $conn->error;
}
?>
