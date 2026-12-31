# Installation facultative des dependances officielles, avant utilisation hors ligne.
# Lancer depuis PowerShell sur le serveur. Aucun droit administrateur requis.
[CmdletBinding(SupportsShouldProcess = $true)]
param([string]$Racine = (Split-Path -Parent $PSScriptRoot))
$ErrorActionPreference = 'Stop'
if (-not (Test-Path -LiteralPath (Join-Path $Racine 'config.php') -PathType Leaf)) {
    throw 'Le dossier de destination ne contient pas config.php.'
}
if (-not $PSCmdlet.ShouldProcess($Racine, 'Installer Bootstrap 5.3.3 et Bootstrap Icons 1.11.3 dans assets')) { return }
$temp = Join-Path ([IO.Path]::GetTempPath()) ('gestock-' + [guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Path $temp | Out-Null
function Take-File([string]$Directory, [string]$Name, [string]$Destination) {
    $found = @(Get-ChildItem -LiteralPath $Directory -Recurse -File -Filter $Name)
    if ($found.Count -ne 1 -or $found[0].Length -le 0) { throw "Fichier absent ou ambigu : $Name" }
    $target = Join-Path $Racine $Destination
    New-Item -ItemType Directory -Path (Split-Path -Parent $target) -Force | Out-Null
    Copy-Item -LiteralPath $found[0].FullName -Destination $target -Force
}
try {
    [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
    $bs = Join-Path $temp 'bootstrap.zip'
    $bi = Join-Path $temp 'icones.zip'
    Invoke-WebRequest -UseBasicParsing -Uri 'https://github.com/twbs/bootstrap/releases/download/v5.3.3/bootstrap-5.3.3-dist.zip' -OutFile $bs
    Invoke-WebRequest -UseBasicParsing -Uri 'https://github.com/twbs/icons/releases/download/v1.11.3/bootstrap-icons-1.11.3.zip' -OutFile $bi
    $cssDir = Join-Path $temp 'bootstrap'
    $iconDir = Join-Path $temp 'icones'
    Expand-Archive -LiteralPath $bs -DestinationPath $cssDir
    Expand-Archive -LiteralPath $bi -DestinationPath $iconDir
    Take-File $cssDir 'bootstrap.min.css' 'assets\bootstrap\css\bootstrap.min.css'
    Take-File $cssDir 'bootstrap.bundle.min.js' 'assets\bootstrap\js\bootstrap.bundle.min.js'
    Take-File $iconDir 'bootstrap-icons.min.css' 'assets\bootstrap-icons\font\bootstrap-icons.min.css'
    Take-File $iconDir 'bootstrap-icons.woff2' 'assets\bootstrap-icons\font\fonts\bootstrap-icons.woff2'
    Take-File $iconDir 'bootstrap-icons.woff' 'assets\bootstrap-icons\font\fonts\bootstrap-icons.woff'
    Invoke-WebRequest -UseBasicParsing -Uri 'https://raw.githubusercontent.com/twbs/bootstrap/v5.3.3/LICENSE' -OutFile (Join-Path $Racine 'assets\bootstrap\LICENSE')
    Invoke-WebRequest -UseBasicParsing -Uri 'https://raw.githubusercontent.com/twbs/icons/v1.11.3/LICENSE' -OutFile (Join-Path $Racine 'assets\bootstrap-icons\LICENSE')
    Write-Output 'Ressources installees. Les pages PHP utilisent maintenant les fichiers locaux.'
} finally {
    if (Test-Path -LiteralPath $temp) { Remove-Item -LiteralPath $temp -Recurse -Force }
}