<?php
require 'config/helpers.php';
$m = getDBConnection();
$m->query("ALTER TABLE hotels ADD COLUMN available_rooms INT DEFAULT 10");
echo "Added available_rooms to hotels\n";
