$sourcePath = 'c:\laragon\www\poskasir'
$stagingRoot = 'c:\laragon\www\poskasir_infinityfree'
$htdocsPath = "$stagingRoot\htdocs"
$corePath = "$htdocsPath\core"
$zipPath = 'c:\laragon\www\poskasir_ready_to_upload.zip'

if (Test-Path $stagingRoot) { Remove-Item -Recurse -Force $stagingRoot }
if (Test-Path $zipPath) { Remove-Item -Force $zipPath }

Set-Location $sourcePath
php artisan optimize:clear

New-Item -ItemType Directory -Force -Path $corePath | Out-Null
robocopy $sourcePath $corePath /E /XD 'node_modules' '.git' 'storage\framework\cache' 'storage\logs' /XF 'package-lock.json' '*.sql' | Out-Null

Move-Item -Path "$corePath\public\*" -Destination $htdocsPath -Force
Remove-Item -Path "$corePath\public" -Recurse -Force

$indexPath = "$htdocsPath\index.php"
$indexContent = Get-Content $indexPath -Raw
$indexContent = $indexContent.Replace("__DIR__.'/../storage/", "__DIR__.'/core/storage/")
$indexContent = $indexContent.Replace("__DIR__.'/../vendor/", "__DIR__.'/core/vendor/")
$indexContent = $indexContent.Replace("__DIR__.'/../bootstrap/", "__DIR__.'/core/bootstrap/")
Set-Content -Path $indexPath -Value $indexContent

Compress-Archive -Path "$htdocsPath\*" -DestinationPath $zipPath -Force
Write-Host "PACKAGING_COMPLETE"
