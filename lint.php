<?php
$output = [];
exec('php -l c:\laragon\www\travelmate1\api\booking.php 2>&1', $output);
echo implode("\n", $output);
if (empty($output)) {
  // exec failed or php not found
  echo "Trying PHP parsing...\n";
  try {
     $code = file_get_contents('c:\laragon\www\travelmate1\api\booking.php');
     eval('return true; ?' . '>' . $code);
  } catch (ParseError $e) {
     echo "Syntax error: " . $e->getMessage() . " on line " . $e->getLine();
  }
}
