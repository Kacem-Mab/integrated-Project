# ⚡ Setup Rapide wkhtmltopdf

## 🎯 Ce Qui a Changé

Le `PdfGeneratorService` utilise maintenant **wkhtmltopdf** au lieu de DOMPDF pour une meilleure qualité PDF.

## 🚀 Installation (2 minutes)

### Windows

1. **Télécharger** : https://wkhtmltopdf.org/downloads.html
2. **Installer** dans `C:\Program Files\wkhtmltopdf\`
3. **C'est tout!** Le service détecte automatiquement

### Vérification

```bash
wkhtmltopdf --version
```

## ✅ Avantages

| Avant (DOMPDF) | Après (wkhtmltopdf) |
|----------------|---------------------|
| CSS limité | CSS complet (Flexbox, Grid) |
| Rendu basique | Rendu professionnel |
| Fonts limitées | Toutes les fonts |
| Images moyennes | Images haute qualité |

## 🔄 Fallback Automatique

Si wkhtmltopdf n'est pas installé, le service utilise automatiquement DOMPDF.

**Aucune erreur, ça marche toujours!**

## 📊 Export PDF des Sprints

```
Supervisor → Sprints → Export PDF
    ↓
PdfGeneratorService::generateSprintListPdf()
    ↓
Essaye wkhtmltopdf
    ↓
    ├─ ✅ Installé → PDF haute qualité
    └─ ❌ Pas installé → DOMPDF (fallback)
```

## 🎨 Résultat

### Avec wkhtmltopdf
- ✅ Tableaux parfaits
- ✅ Couleurs exactes
- ✅ Fonts personnalisées
- ✅ Images nettes

### Sans wkhtmltopdf (DOMPDF)
- ⚠️ Rendu basique
- ⚠️ CSS limité
- ✅ Fonctionne quand même

## 💡 Recommandation

**Pour toi (développement)** : Pas obligatoire, DOMPDF suffit

**Pour production** : Installer wkhtmltopdf pour PDFs professionnels

---

**TL;DR** : Le service fonctionne avec ou sans wkhtmltopdf. Avec = meilleure qualité. Sans = fallback DOMPDF.
