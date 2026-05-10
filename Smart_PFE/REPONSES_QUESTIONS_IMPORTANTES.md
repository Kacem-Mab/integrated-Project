# ❓ RÉPONSES AUX QUESTIONS IMPORTANTES

## 🤔 QUESTION 1: C'EST UN TRAVAIL INDIVIDUEL OU EN GROUPE?

### 📝 Ce que dit le prof:

> "Il s'agira d'un travail de groupe. Vous trouverez ci-joints les ateliers nécessaires ainsi que le rapport à remplir **(un rapport par équipe)**."

### ✅ RÉPONSE:

**C'EST UN TRAVAIL DE GROUPE!**

Mais attention:
- ✅ **Le rapport est commun** (1 seul rapport pour toute l'équipe)
- ✅ **Chaque personne travaille sur SA partie** du projet
- ✅ **Vous remplissez le rapport ensemble**

### 💡 Exemple concret:

Imagine que vous êtes 3 dans l'équipe:
- **Toi**: Tu travailles sur Projects, Comments, Documents
- **Collègue 1**: Il travaille sur Meetings, Sprints
- **Collègue 2**: Il travaille sur Tasks, Offers, Candidatures

**Ce que vous faites:**
1. **Chacun fait les tests/PHPStan/Doctrine Doctor sur SA partie**
   - Toi → Tests sur Projects
   - Collègue 1 → Tests sur Meetings
   - Collègue 2 → Tests sur Tasks

2. **Vous remplissez UN SEUL rapport ensemble**
   - Section 1: Tests de Projects (toi)
   - Section 2: Tests de Meetings (collègue 1)
   - Section 3: Tests de Tasks (collègue 2)

3. **Vous rendez 1 seul document pour toute l'équipe**

---

## 🤔 QUESTION 2: ON FAIT ÇA AVANT OU APRÈS L'INTÉGRATION?

### 📝 Ce que dit le prof:

> "Le travail à faire pour le suivi noté de la séance PIDEV sprint WEB de la **semaine prochaine (semaine du 02/03/2026)**"

Et aussi:

> "- Valeur ajoutée dans l'application (L'intégration et l'amélioration des fonctionnalités IA, ...)
> - L'intégration des travaux sur **une seule machine avec GitHub**"

### ✅ RÉPONSE:

**C'EST FAIT EN PARALLÈLE AVEC L'INTÉGRATION!**

Voici le timing:

---

## 📅 CALENDRIER DÉTAILLÉ

### 🗓️ CETTE SEMAINE (23-28 Février 2026)
**= Continuer le développement normal**

✅ **Ce que tu fais:**
- Continuer à développer tes fonctionnalités
- Ajouter des améliorations IA
- Travailler sur ton code normalement

❌ **Ce que tu NE fais PAS encore:**
- Les tests unitaires
- PHPStan
- Doctrine Doctor

**POURQUOI?** Parce que tu dois d'abord finir ton code!

---

### 🗓️ SEMAINE PROCHAINE (02-07 Mars 2026)
**= Faire les tests + intégration + rapport**

✅ **Ce que tu fais (dans l'ordre):**

#### JOUR 1-2 (Lundi-Mardi):
1. **Intégration sur GitHub**
   - Chaque personne push son code
   - Vous fusionnez tout sur une seule machine
   - Vous résolvez les conflits

#### JOUR 3-4 (Mercredi-Jeudi):
2. **Tests + PHPStan + Doctrine Doctor**
   - Chacun fait les tests sur SA partie
   - Chacun lance PHPStan sur SA partie
   - Chacun vérifie Doctrine Doctor
   - Chacun prend des captures d'écran

#### JOUR 5 (Vendredi):
3. **Remplir le rapport ensemble**
   - Vous mettez toutes les captures d'écran
   - Vous écrivez les explications
   - Vous rendez le rapport

---

## 🎯 ORDRE LOGIQUE DES CHOSES

### ❌ MAUVAIS ORDRE:
```
1. Faire les tests maintenant
2. Développer après
3. Intégrer à la fin
```
**PROBLÈME:** Si tu changes ton code après les tests, les tests ne marchent plus!

### ✅ BON ORDRE:
```
1. Finir le développement (cette semaine)
2. Intégrer tout le code (début semaine prochaine)
3. Faire les tests sur le code final (milieu semaine prochaine)
4. Remplir le rapport (fin semaine prochaine)
```
**LOGIQUE:** Tu testes le code FINAL, pas le code en cours!

---

## 📊 SCHÉMA VISUEL

```
CETTE SEMAINE (23-28 Février)
│
├─ Toi: Développer Projects/Comments/Documents
├─ Collègue 1: Développer Meetings/Sprints
└─ Collègue 2: Développer Tasks/Offers
│
│
SEMAINE PROCHAINE (02-07 Mars)
│
├─ JOUR 1-2: INTÉGRATION
│  └─ Fusionner tout le code sur GitHub
│     └─ Une seule machine avec tout le code
│
├─ JOUR 3-4: TESTS + ANALYSE
│  ├─ Toi: Tests sur Projects
│  ├─ Collègue 1: Tests sur Meetings
│  └─ Collègue 2: Tests sur Tasks
│
└─ JOUR 5: RAPPORT
   └─ Remplir le rapport ensemble
      └─ Rendre 1 seul document
```

---

## 💡 RÉPONSE SIMPLE À TES QUESTIONS

### Question: "C'est individuel ou en groupe?"
**Réponse:** En groupe, mais chacun travaille sur SA partie, puis vous faites 1 rapport commun.

### Question: "Avant ou après l'intégration?"
**Réponse:** APRÈS l'intégration! Tu intègres d'abord, puis tu testes.

---

## 🎯 CE QUE TU DOIS FAIRE MAINTENANT

### CETTE SEMAINE (Maintenant):
1. ✅ Continue ton développement normal
2. ✅ Améliore tes fonctionnalités IA
3. ✅ Prépare ton code pour l'intégration
4. ❌ NE fais PAS encore les tests

### SEMAINE PROCHAINE:
1. ✅ Intègre ton code avec tes collègues (Lundi-Mardi)
2. ✅ Fais les tests sur le code intégré (Mercredi-Jeudi)
3. ✅ Remplis le rapport avec ton équipe (Vendredi)

---

## 📝 EXEMPLE DE RAPPORT D'ÉQUIPE

```
RAPPORT DE PERFORMANCE & OPTIMISATION
Nom du groupe: Équipe Smart PFE
Membres: [Ton nom], [Collègue 1], [Collègue 2]

═══════════════════════════════════════════════

PARTIE 1: PROJECTS, COMMENTS, DOCUMENTS
(Travail de: [Ton nom])

1. PHPStan
   Avant: 15 erreurs
   [Capture d'écran]
   Après: 3 erreurs
   [Capture d'écran]

2. Tests Unitaires
   - Test ProjectManager: ✅ OK
   - Test CommentManager: ✅ OK
   [Capture d'écran]

3. Doctrine Doctor
   Avant: 8 problèmes
   [Capture d'écran]
   Après: 2 problèmes
   [Capture d'écran]

═══════════════════════════════════════════════

PARTIE 2: MEETINGS, SPRINTS
(Travail de: [Collègue 1])

1. PHPStan
   Avant: 12 erreurs
   [Capture d'écran]
   Après: 2 erreurs
   [Capture d'écran]

2. Tests Unitaires
   - Test MeetingManager: ✅ OK
   [Capture d'écran]

3. Doctrine Doctor
   Avant: 5 problèmes
   [Capture d'écran]
   Après: 1 problème
   [Capture d'écran]

═══════════════════════════════════════════════

PARTIE 3: TASKS, OFFERS
(Travail de: [Collègue 2])

[Même structure...]

═══════════════════════════════════════════════

TABLEAU GLOBAL DE PERFORMANCE

| Indicateur | Avant | Après |
|------------|-------|-------|
| Temps page d'accueil | 300ms | 200ms |
| Erreurs PHPStan | 42 | 8 |
| Problèmes Doctrine | 20 | 5 |
```

---

## ✅ RÉSUMÉ FINAL

### 🤝 Travail de groupe:
- Chacun travaille sur SA partie
- 1 seul rapport pour toute l'équipe
- Vous le remplissez ensemble

### 📅 Timing:
- **Cette semaine:** Développement normal
- **Semaine prochaine:** Intégration → Tests → Rapport

### 🎯 Ordre:
1. Finir le code
2. Intégrer sur GitHub
3. Faire les tests
4. Remplir le rapport

**C'est clair maintenant?** 😊
