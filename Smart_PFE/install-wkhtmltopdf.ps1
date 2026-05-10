# Installation automatique de wkhtmltopdf
Write-Host "=== Installation de wkhtmltopdf ===" -ForegroundColor Green

# URL de téléchargement direct
$url = "https://github.com/wkhtmltopdf/packaging/releases/download/0.12.6-1/wkhtmltox-0.12.6-1.msvc2015-win64.exe"
$installerPath = "$env:TEMP\wkhtmltopdf-installer.exe"

Write-Host "`nÉtape 1: Téléchargement..." -ForegroundColor Yellow
Write-Host "URL: $url"

try {
    [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
    $ProgressPreference = 'SilentlyContinue'
    Invoke-WebRequest -Uri $url -OutFile $installerPath -UseBasicParsing
    Write-Host " Téléchargement réussi!" -ForegroundColor Green
    Write-Host "Fichier: $installerPath"
    Write-Host "Taille: $([math]::Round((Get-Item $installerPath).Length / 1MB, 2)) MB"
} catch {
    Write-Host " Erreur de téléchargement: $_" -ForegroundColor Red
    Write-Host "`nTéléchargement manuel requis:"
    Write-Host "1. Aller sur: https://wkhtmltopdf.org/downloads.html"
    Write-Host "2. Télécharger: Windows 64-bit installer"
    Write-Host "3. Exécuter l'installateur"
    exit 1
}

Write-Host "`nÉtape 2: Installation..." -ForegroundColor Yellow
Write-Host "Installation dans: C:\Program Files\wkhtmltopdf\"

try {
    Start-Process -FilePath $installerPath -ArgumentList "/S" -Wait -NoNewWindow
    Write-Host " Installation réussie!" -ForegroundColor Green
} catch {
    Write-Host " Erreur d'installation: $_" -ForegroundColor Red
    Write-Host "`nInstallation manuelle:"
    Write-Host "Exécuter: $installerPath"
    exit 1
}

Write-Host "`nÉtape 3: Vérification..." -ForegroundColor Yellow
$wkhtmltopdfPath = "C:\Program Files\wkhtmltopdf\bin\wkhtmltopdf.exe"

if (Test-Path $wkhtmltopdfPath) {
    Write-Host " wkhtmltopdf installé!" -ForegroundColor Green
    Write-Host "Chemin: $wkhtmltopdfPath"
    
    # Tester la version
    $version = & $wkhtmltopdfPath --version 2>&1 | Select-Object -First 1
    Write-Host "Version: $version"
    
    Write-Host "`n=== Installation terminée avec succès! ===" -ForegroundColor Green
    Write-Host "`nRedémarrer le serveur Symfony pour que le service détecte wkhtmltopdf."
} else {
    Write-Host " wkhtmltopdf non trouvé après installation" -ForegroundColor Red
    Write-Host "Vérifier manuellement: $wkhtmltopdfPath"
}

# Nettoyer
Remove-Item $installerPath -ErrorAction SilentlyContinue
