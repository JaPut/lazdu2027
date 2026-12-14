$secret = Read-Host 'Ievadiet administratora paroli (12–72 UTF-8 baiti)' -AsSecureString
$plain = [System.Net.NetworkCredential]::new('', $secret).Password
try {
    $OutputEncoding = [System.Text.UTF8Encoding]::new($false)
    $plain | & 'C:\xampp\php\php.exe' (Join-Path $PSScriptRoot 'admin-password.php')
} finally {
    $plain = $null
    $secret.Dispose()
}
