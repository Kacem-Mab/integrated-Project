# 📄 Installation de wkhtmltopdf pour Export PDF

## 🎯 Pourquoi wkhtmltopdf ?

Le service `PdfGeneratorService` utilise maintenant un système **hybride** :

1. **wkhtmltopdf** (si disponible) - Meilleure qualité, rendu CSS parfait
2. **DOMPDF** (fallback) - Si wkhtmltopdf n'est pas installé

## 🚀 Installation de wkhtmltopdf

### Windows

#### Méthode 1 : Téléchargement Direct

1. Aller sur : https://wkhtmltopdf.org/downloads.html
2. Télécharger : **wkhtmltopdf 0.12.6 (with patched qt)** pour Windows
3. Installer dans : `C:\Program Files\wkhtmltopdf\`
4. Le service détectera automatiquement le chemin

#### Méthode 2 : Chocolatey

```powershell
choco install wkhtmltopdf
```

### Linux (Ubuntu/Debian)

```bash
sudo apt-get update
sudo apt-get install wkhtmltopdf
```

### macOS

```bash
brew install wkhtmltopdf
```

## 🔍 Vérification de l'Installation

### Tester dans le Terminal

```bash
# Windows
wkhtmltopdf --version

# Linux/Mac
wkhtmltopdf --version
```

**Résultat attendu** :
```
wkhtmltopdf 0.12.6 (with patched qt)
```

### Tester dans l'Application

Le service détecte automatiquement wkhtmltopdf au démarrage et logue l'information :

```php
// Dans les logs Symfony
[info] wkhtmltopdf found: C:\Program Files\wkhtmltopdf\bin\wkhtmltopdf.exe
```

## 📊 Fonctionnement du Service

### Architecture Hybride

```
PdfGeneratorService::generateSprintListPdf()
    ↓
Génère HTML avec Twig
    ↓
Essaye wkhtmltopdf
    ↓
    ├─ ✅ Succès → Retourne PDF haute qualité
    └─ ❌ Échec → Fallback sur DOMPDF
```

### Code du Service

```php
class PdfGeneratorService
{
    private ?string $wkhtmltopdfPath = null;

    public function __construct(
        private Environment $twig,
        private LoggerInterface $logger
    ) {
        // Détecte automatiquement wkhtmltopdf
        $this->detectWkhtmltopdf();
    }

    private function detectWkhtmltopdf(): void
    {
        $possiblePaths = [
            'C:\\Program Files\\wkhtmltopdf\\bin\\wkhtmltopdf.exe',
            'C:\\wkhtmltopdf\\bin\\wkhtmltopdf.exe',
            '/usr/local/bin/wkhtmltopdf',
            '/usr/bin/wkhtmltopdf',
        ];

        foreach ($possiblePaths as $path) {
            if (file_exists($path)) {
                $this->wkhtmltopdfPath = $path;
                return;
            }
        }
    }

    private function generatePdf(string $html): string
    {
        // Essayer wkhtmltopdf d'abord
        $pdf = $this->generateWithWkhtmltopdf($html);
        
        // Fallback sur DOMPDF si échec
        if ($pdf === null) {
            $pdf = $this->generateWithDompdf($html);
        }
        
        return $pdf;
    }
}
```

## 🎨 Avantages de wkhtmltopdf vs DOMPDF

| Fonctionnalité | wkhtmltopdf | DOMPDF |
|----------------|-------------|--------|
| **Rendu CSS** | ✅ Parfait (WebKit) | ⚠️ Limité |
| **Flexbox/Grid** | ✅ Supporté | ❌ Non supporté |
| **Fonts** | ✅ Toutes les fonts | ⚠️ Limité |
| **Images** | ✅ Excellente qualité | ⚠️ Moyenne |
| **Performance** | ✅ Rapide | ⚠️ Plus lent |
| **Installation** | ⚠️ Requise | ✅ Aucune |

## 📝 Utilisation dans le Contrôleur

Le contrôleur n'a pas besoin de changer, le service gère tout automatiquement :

```php
#[Route('/export/pdf', name: 'supervisor_sprint_export_pdf')]
public function exportPdf(): Response
{
    $sprints = $this->sprintRepository->findAll();
    
    // Le service utilise automatiquement wkhtmltopdf si disponible
    $pdfContent = $this->pdfGenerator->generateSprintListPdf(
        $sprints,
        $stats,
        $supervisor->getName()
    );
    
    return new Response(
        $pdfContent,
        Response::HTTP_OK,
        [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="sprints.pdf"',
        ]
    );
}
```

## 🔧 Configuration Avancée

### Chemins Personnalisés

Si wkhtmltopdf est installé dans un chemin personnalisé, ajouter dans `.env` :

```env
WKHTMLTOPDF_PATH="C:\custom\path\wkhtmltopdf.exe"
```

Puis modifier le service :

```php
public function __construct(
    private Environment $twig,
    private LoggerInterface $logger,
    string $wkhtmltopdfPath = null
) {
    if ($wkhtmltopdfPath && file_exists($wkhtmltopdfPath)) {
        $this->wkhtmltopdfPath = $wkhtmltopdfPath;
    } else {
        $this->detectWkhtmltopdf();
    }
}
```

### Options wkhtmltopdf

Le service utilise ces options par défaut :

```bash
wkhtmltopdf \
  --page-size A4 \
  --margin-top 10mm \
  --margin-bottom 10mm \
  --margin-left 10mm \
  --margin-right 10mm \
  --enable-local-file-access \
  input.html output.pdf
```

Pour personnaliser, modifier la méthode `generateWithWkhtmltopdf()`.

## 🐛 Dépannage

### Erreur : "wkhtmltopdf not found"

**Solution** :
1. Vérifier l'installation : `wkhtmltopdf --version`
2. Vérifier les logs Symfony : `tail -f var/log/dev.log`
3. Le service utilisera DOMPDF automatiquement

### Erreur : "Permission denied"

**Windows** :
```powershell
# Exécuter PowerShell en administrateur
icacls "C:\Program Files\wkhtmltopdf" /grant Users:RX /T
```

**Linux** :
```bash
sudo chmod +x /usr/bin/wkhtmltopdf
```

### PDF vide ou corrompu

**Vérifier** :
1. Le template Twig génère du HTML valide
2. Les chemins des images sont absolus
3. Les logs pour voir les erreurs

## 📊 Comparaison des Résultats

### Avec DOMPDF (Fallback)
- Rendu basique
- CSS limité
- Fonts limitées
- Rapide à installer

### Avec wkhtmltopdf
- Rendu professionnel
- CSS complet (Flexbox, Grid)
- Toutes les fonts
- Meilleure qualité d'image

## ✅ Vérifier Quel Moteur est Utilisé

### Dans les Logs

```bash
tail -f var/log/dev.log | grep PDF
```

**Avec wkhtmltopdf** :
```
[info] wkhtmltopdf found: C:\Program Files\wkhtmltopdf\bin\wkhtmltopdf.exe
[info] PDF generated with wkhtmltopdf
```

**Avec DOMPDF** :
```
[warning] wkhtmltopdf not found, falling back to DOMPDF
[info] PDF generated with DOMPDF
```

### Via l'API

```php
// Vérifier si wkhtmltopdf est disponible
if ($this->pdfGenerator->isWkhtmltopdfAvailable()) {
    echo "Using wkhtmltopdf: " . $this->pdfGenerator->getWkhtmltopdfPath();
} else {
    echo "Using DOMPDF (fallback)";
}
```

## 🎯 Recommandations

### Pour le Développement
- DOMPDF suffit (pas besoin d'installer wkhtmltopdf)
- Plus rapide à configurer

### Pour la Production
- **Installer wkhtmltopdf** pour meilleure qualité
- Meilleur rendu CSS
- PDFs plus professionnels

## 📚 Ressources

- **wkhtmltopdf** : https://wkhtmltopdf.org/
- **Documentation** : https://wkhtmltopdf.org/usage/wkhtmltopdf.txt
- **DOMPDF** : https://github.com/dompdf/dompdf

---

**Date** : 2026-02-23  
**Service** : `PdfGeneratorService`  
**Moteur** : wkhtmltopdf (avec fallback DOMPDF)  
**Status** : ✅ Opérationnel
