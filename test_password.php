<?php
$hash = '$2y$10$WUdG8iJS5zPAYfOtHYAMzudtDkfL04rcBK7bo8LoxpUQAHwPZ065i';
echo password_verify("admin123", $hash) ? "OK" : "FAIL";
echo "\n";
?>