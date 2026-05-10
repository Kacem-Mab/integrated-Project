# Filtrage par Établissement - Résumé des Modifications

## Modifications Symfony (Smart_PFE)

### État Actuel
✅ **Déjà implémenté correctement** - Aucune modification nécessaire

Le filtrage par établissement fonctionne déjà :
- **Établissements** voient uniquement leurs propres offres et candidatures
- **Étudiants** voient uniquement les offres de leur établissement
- **Étudiants** voient uniquement leurs propres candidatures

### Repositories Utilisés
- `ProjectOfferRepository::findForEstablishment($establishment, $filters)` - Offres filtrées
- `CandidatureRepository::findForEstablishment($establishment, $filters)` - Candidatures filtrées
- `CandidatureRepository::findForStudent($user, $filters)` - Candidatures de l'étudiant

---

## Modifications JavaFX (Esprit-PIDEV-3A48-2526-SmartPFE)

### Fichiers Modifiés

#### 1. `OfferDAO.java`
**Ajout de la méthode `findOpenByEstablishment()`**

```java
// Nouvelle méthode pour filtrer les offres ouvertes par établissement
public List<Offer> findOpenByEstablishment(int establishmentId) throws SQLException {
    List<Offer> list = new ArrayList<>();
    String sql = SELECT_BASE +
        "WHERE o.establishment_id = ? AND (o.status = 'open' OR o.status IS NULL) " +
        "ORDER BY o.created_at DESC";
    try (PreparedStatement ps = DatabaseConfig.getConnection().prepareStatement(sql)) {
        ps.setInt(1, establishmentId);
        ResultSet rs = ps.executeQuery();
        while (rs.next()) list.add(mapRow(rs));
    }
    return list;
}
```

#### 2. `StudentOffersController.java`
**Modification de `loadOffers()` pour filtrer par établissement**

```java
private void loadOffers() {
    try {
        User user = SessionManager.getCurrentUser();
        Integer estId = user.getEstablishmentId();
        
        if (estId == null || estId == 0) {
            // Fallback: try to resolve establishment from database
            estId = resolveEstablishmentId(user.getId());
        }
        
        if (estId != null && estId > 0) {
            // Load only offers from student's establishment
            allOffers = offerDAO.findOpenByEstablishment(estId);
        } else {
            // No establishment linked - show empty
            allOffers = new ArrayList<>();
        }
        applyFilter();
    } catch (Exception e) {
        e.printStackTrace();
    }
}

private int resolveEstablishmentId(int userId) {
    try {
        java.sql.Connection conn = org.example.config.DatabaseConfig.getConnection();
        java.sql.PreparedStatement ps = conn.prepareStatement(
            "SELECT establishment_id FROM users WHERE id = ?");
        ps.setInt(1, userId);
        java.sql.ResultSet rs = ps.executeQuery();
        if (rs.next()) {
            int id = rs.getInt(1);
            if (!rs.wasNull() && id > 0) return id;
        }
    } catch (Exception e) {
        e.printStackTrace();
    }
    return 0;
}
```

---

## Comportement Après Modifications

### Pour les Établissements
- ✅ Voient uniquement **leurs propres offres**
- ✅ Voient uniquement **les candidatures de leurs offres**
- ✅ Ne peuvent pas accéder aux offres/candidatures d'autres établissements

### Pour les Étudiants
- ✅ Voient uniquement **les offres de leur établissement**
- ✅ Voient uniquement **leurs propres candidatures**
- ✅ Ne peuvent postuler qu'aux offres de leur établissement

### Pour les Superviseurs
- ✅ Liés à un établissement via `users.establishment_id`
- ✅ Accès limité aux données de leur établissement

---

## Base de Données - État Actuel

### Établissements Créés
| ID | Nom |
|----|-----|
| 2  | Institut superieur des etudes technologique |
| 13 | ISET Bizerte |

### Utilisateurs Configurés
| Email | Rôle | Établissement | Mot de passe |
|-------|------|---------------|--------------|
| `admin@smartpfe.com` | admin | - | `Admin@1234` |
| `iset.bizerte@smartpfe.com` | establishment | ISET Bizerte (13) | `Iset@1234` |
| `Rana@gmail.com` | student | ISET Bizerte (13) | - |
| `student@smartpfe.com` | student | ISET (2) | `Student@1234` |
| `supervisor@smartpfe.com` | supervisor | ISET (2) | `Supervisor@1234` |

### Offres par Établissement
- **ISET Bizerte (13)** : 1 offre (id=51)
- **ISET (2)** : 1 offre (id=50)

---

## Tests à Effectuer

### Symfony (http://127.0.0.1:8000)
1. Se connecter avec `iset.bizerte@smartpfe.com` / `Iset@1234`
   - Vérifier que seule l'offre id=51 est visible
   - Créer une nouvelle offre et vérifier qu'elle apparaît

2. Se connecter avec `Rana@gmail.com`
   - Vérifier que seule l'offre de ISET Bizerte est visible
   - Postuler à une offre et vérifier la candidature

### JavaFX
1. Lancer l'application : `mvn javafx:run`
2. Se connecter avec un étudiant lié à ISET Bizerte
   - Vérifier que seules les offres de ISET Bizerte sont affichées
3. Se connecter avec un établissement
   - Vérifier que seules ses propres offres et candidatures sont visibles

---

## Compilation

```bash
# Symfony - Aucune modification nécessaire
cd Smart_PFE
php bin/console cache:clear

# JavaFX - Recompiler après modifications
cd Esprit-PIDEV-3A48-2526-SmartPFE
mvn clean compile
mvn javafx:run
```
