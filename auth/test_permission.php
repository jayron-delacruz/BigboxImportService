<?php
$path = 'C:/xampp/htdocs/Bigbox/config/db.php';

if (is_readable($path)) {
    echo "✅ Success! Nababasa na ng PHP ang db.php.";
} else {
    echo "❌ Error: Hindi pa rin mabasa ang file. Check mo uli ang Security settings.";
}
?>