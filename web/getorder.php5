<?php
echo 123;
die();
$order = $_POST["order"];
$order = substr($order,3);

$dbhost = "localhost"; // Хост
$dbuser = "Pavel"; // Имя пользователя
$dbpassword = "8Pz8I2t5"; // Пароль
$dbname = "new"; // Имя базы данных

// mysql_connect() открывает соединение с сервером MySQL $dbhost
$link = mysql_connect($dbhost, $dbuser, $dbpassword);

mysql_select_db($dbname, $link); // Выбирает базу данных MySQL $dbname

$mysqli = @new mysqli('localhost', $dbuser, $dbpassword, $dbname);
if (mysqli_connect_errno()) {
    echo "Подключение невозможно: ".mysqli_connect_error();
}
$result = mysql_query("SELECT `value` FROM `shop_order_params` WHERE `order_id`='$order' AND `name`='auth_code'");
if (!$result) {
    echo 'Ошибка запроса: ' . mysql_error();
    exit;
}
$row = mysql_fetch_row($result);

print_r($row[0]);
