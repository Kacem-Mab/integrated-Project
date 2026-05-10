# 🚀 Installation wkhtmltopdf avec PowerShell

## ✅ Téléchargement Réussi!

L'installateur a été téléchargé avec succès :
- **Fichier** : `C:\Users\mayss\AppData\Local\Temp\wkhtmltopdf-installer.exe`
- **Taille** : 26.68 MB

## 📦 Installation

### Méthode 1 : Installation Automatique (Recommandée)

L'installateur devrait s'être ouvert automatiquement. Si ce n'est pas le cas :

```powershell
# Ouvrir l'installateur avec droits admin
Start-Process -FilePath "$env:TEMP\wkhtmltopdf-installer.exe" -Verb RunAs
```

**Étapes dans l'installateur** :
1. Cliquer "Next"
2. Accepter la licence
3. Laisser le chemin par défaut : `C:\Program Files\wkhtmltopdf\`
4. Cliquer "Install"
5. Attendre la fin de l'installation
6. Cliquer "Finish"

### Méthode 2 : Installation Manuelle

Si l'installateur ne s'ouvre pas :

```powershell
# Aller dans le dossier Temp
cd $env:TEMP

# Lister les fichiers
dir wkhtmltopdf*

# Double-cliquer sur wkhtmltopdf-installer.exe
# OU exécuter :
.\wkhtmltopdf-installer.exe
```

## ✅ Vérification de l'Installation

### Étape 1 : Vérifier le Fichier

```powershell
# Vérifier si wkhtmltopdf est installé
Test-Path "C:\Program Files\wkhtmltopdf\bin\wkhtmltopdf.exe"
```

**Résultat attendu** : `True`

### Étape 2 : Tester la Version

```powershell
# Tester wkhtmltopdf
& "C:\Program Files\wkhtmltopdf\bin\wkhtmltopdf.exe" --version
```

**Résultat attendu** :
```
wkhtmltopdf 0.12.6 (with patched qt)
```

### Étape 3 : Ajouter au PATH (Optionnel)

Pour utiliser `wkhtmltopdf` directement dans PowerShell :

```powershell
# Ajouter au PATH de la session actuelle
$env:Path += ";C:\Program Files\wkhtmltopdf\bin"

# Tester
wkhtmltopdf --version
```

Pour ajouter de façon permanente :

```powershell
# Ouvrir les variables d'environnement système
rundll32 sysdm.cpl,EditEnvironmentVariables
```

Puis ajouter `C:\Program Files\wkhtmltopdf\bin` au PATH.

## 🔄 Redémarrer le Serveur Symfony

Après l'installation, redémarrer le serveur pour que le service détecte wkhtmltopdf :

```powershell
# Arrêter le serveur (Ctrl+C)
# Puis redémarrer
symfony server:start
```

## 🧪 Tester dans l'Application

### Vérifier la Détection

Le service `PdfGeneratorService` détecte automatiquement wkhtmltopdf au démarrage.

**Vérifier les logs** :

```powershell
# Voir les logs en temps réel
tail -f var/log/dev.log | grep wkhtmltopdf
```

**Résultat attendu** :
```
[info] wkhtmltopdf found: C:\Program Files\wkhtmltopdf\bin\wkhtmltopdf.exe
```

### Tester l'Export PDF

1. Aller sur : http://127.0.0.1:8000/supervisor/sprints
2. Cliquer sur "Export PDF"
3. Le PDF devrait être généré avec wkhtmltopdf (meilleure qualité)

**Vérifier dans les logs** :
```
[info] PDF generated with wkhtmltopdf
```

## 🎨 Comparaison Avant/Après

### Avant (DOMPDF)
```
[warning] wkhtmltopdf not found, falling back to DOMPDF
[info] PDF generated with DOMPDF
```
- Rendu basique
- CSS limité

### Après (wkhtmltopdf)
```
[info] wkhtmltopdf found: C:\Program Files\wkhtmltopdf\bin\wkhtmltopdf.exe
[info] PDF generated with wkhtmltopdf
```
- Rendu professionnel
- CSS complet (Flexbox, Grid)
- Meilleure qualité

## 🐛 Dépannage

### Problème : "wkhtmltopdf not found"

**Solution 1** : Vérifier l'installation

```powershell
Test-Path "C:\Program Files\wkhtmltopdf\bin\wkhtmltopdf.exe"
```

Si `False`, réinstaller.

**Solution 2** : Vérifier les permissions

```powershell
# Donner les permissions de lecture/exécution
icacls "C:\Program Files\wkhtmltopdf" /grant Users:RX /T
```

**Solution 3** : Redémarrer le serveur

```powershell
# Arrêter (Ctrl+C) puis redémarrer
symfony server:start
```

### Problème : "Permission denied"

```powershell
# Exécuter PowerShell en tant qu'administrateur
# Puis réinstaller
Start-Process -FilePath "$env:TEMP\wkhtmltopdf-installer.exe" -Verb RunAs
```

### Problème : PDF vide ou corrompu

**Vérifier** :
1. Le template Twig génère du HTML valide
2. Les logs pour voir les erreurs :
```powershell
tail -f var/log/dev.log
```

## 📊 Script d'Installation Complet

Si tu veux réinstaller plus tard :

```powershell
# Télécharger et installer wkhtmltopdf
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
$url = "https://github.com/wkhtmltopdf/packaging/releases/download/0.12.6-1/wkhtmltox-0.12.6-1.msvc2015-win64.exe"
$installer = "$env:TEMP\wkhtmltopdf-installer.exe"

Write-Host "Téléchargement..." -ForegroundColor Yellow
Invoke-WebRequest -Uri $url -OutFile $installer -UseBasicParsing

Write-Host "Installation..." -ForegroundColor Yellow
Start-Process -FilePath $installer -Verb RunAs -Wait

Write-Host "Vérification..." -ForegroundColor Yellow
if (Test-Path "C:\Program Files\wkhtmltopdf\bin\wkhtmltopdf.exe") {
    Write-Host "✓ Installation réussie!" -ForegroundColor Green
    & "C:\Program Files\wkhtmltopdf\bin\wkhtmltopdf.exe" --version
} else {
    Write-Host "✗ Installation échouée" -ForegroundColor Red
}
```

## 🎯 Résumé

1. ✅ **Téléchargement** : Réussi (26.68 MB)
2. ⏳ **Installation** : En cours (suivre l'installateur)
3. 🔄 **Redémarrage** : Redémarrer Symfony après installation
4. ✅ **Test** : Exporter un PDF des sprints

## 📚 Ressources

- **Site officiel** : https://wkhtmltopdf.org/
- **Documentation** : https://wkhtmltopdf.org/usage/wkhtmltopdf.txt
- **GitHub** : https://github.com/wkhtmltopdf/wkhtmltopdf

---

**Status** : ✅ Téléchargement réussi, installation en cours  
**Prochaine étape** : Suivre l'installateur, puis redémarrer Symfony
