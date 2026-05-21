<?php
$connection = mysqli_connect('127.0.0.1', 'root', '', 'carinderia_db');
if (!$connection) {
    echo 'CONNECT_FAIL: '.mysqli_connect_error();
    exit(1);
}
$result = mysqli_query($connection, 'DESCRIBE users');
if (!$result) {
    echo 'QUERY_FAIL: '.mysqli_error($connection);
    exit(1);
}
while ($row = mysqli_fetch_assoc($result)) {
    echo $row['Field'].' '.$row['Type'].' '.($row['Null'] === 'YES' ? 'NULL' : 'NOT_NULL')."\n";
}
