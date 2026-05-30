<?php




echo "<h2>Password Hash Generator</h2>";

$passwords = [
    'admin123'    => 'Untuk akun admin',
    'operator123' => 'Untuk akun operator',
];

foreach ($passwords as $pass => $keterangan) {
    $hash = password_hash($pass, PASSWORD_BCRYPT);
    echo "<p><strong>{$keterangan}</strong><br>";
    echo "Password: <code>{$pass}</code><br>";
    echo "Hash: <code>{$hash}</code></p><hr>";
}

echo "<p><em>Copy hash di atas ke file seed.sql pada kolom password_hash</em></p>";
