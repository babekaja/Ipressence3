# ⚡ Quick Start - UCB Attendance v2.0

## 🚀 Démarrage Rapide (5 minutes)

### Étape 1: Base de Données

```bash
# Connexion MySQL
mysql -u root -p

# Importer la migration
mysql -u root -p ucb_attendance < database-migrations.sql

# Vérifier les tables
mysql -u root -p ucb_attendance -e "SHOW TABLES LIKE '%eligibility%';"
```

**✅ Résultat attendu** : 3 nouvelles tables (`student_eligibility`, `eligibility_logs`, `course_schedules`)

---

### Étape 2: Backend API

**Option A : Fusion manuelle**

1. Ouvrir `api.php`
2. Copier le contenu de `api-extensions.php` :
   - Les 3 contrôleurs (AttendanceStatsController, CourseSchedulesController, SystemSettingsController)
   - Les routes (section commentée à la fin)
3. Coller après les contrôleurs existants
4. Ajouter les routes dans le routeur principal

**Option B : Remplacement complet** (si vous n'avez pas de modifications personnelles dans `api.php`)

```bash
# Backup de l'ancien
cp api.php api.php.backup

# Le nouveau api.php devra inclure :
# - Tous les contrôleurs existants
# - Les 3 nouveaux contrôleurs de api-extensions.php
# - Toutes les routes (anciennes + nouvelles)
```

**Test rapide**:
```bash
curl "http://localhost/api.php/stats/teacher/dashboard?teacher_id=1"
```

**✅ Résultat attendu** : JSON avec `{"success": true, "data": {...}}`

---

### Étape 3: Frontend

```bash
# Installation (si pas déjà fait)
npm install

# Build production
npm run build

# Ou mode développement
npm run dev
```

**✅ Résultat attendu** :
- Build sans erreur TypeScript
- `dist/` créé avec fichiers minifiés
- Dev server sur `http://localhost:5173`

---

### Étape 4: Test de Connexion

1. **Ouvrir le navigateur** : `http://localhost:5173` (dev) ou votre domaine
2. **Se connecter** avec un enseignant de test :
   - Matricule : `ENS001`
   - Mot de passe : `password123`
3. **Vérifier le dashboard** :
   - 3 cartes de statistiques en haut
   - Tableau des cours
   - Toggle thème (soleil/lune) fonctionne

**✅ Résultat attendu** : Dashboard complet affiché

---

## 🧪 Tests Essentiels (2 minutes)

### Test 1: Calcul Automatique Éligibilité

```sql
-- Insérer une présence de test
INSERT INTO presences (etudiant_id, session_id, date_heure)
VALUES (10, 1, NOW());

-- Vérifier le trigger a calculé l'éligibilité
SELECT * FROM student_eligibility WHERE student_id = 10 LIMIT 1;
```

**✅ Attendu** : 1 ligne retournée avec `attendance_rate` calculé

---

### Test 2: API Statistiques

```bash
# Dashboard enseignant
curl "http://localhost/api.php/stats/teacher/dashboard?teacher_id=1"

# Détails d'un cours
curl "http://localhost/api.php/stats/course/students?cours_id=1&teacher_id=1"
```

**✅ Attendu** : JSON avec données des cours et étudiants

---

### Test 3: Mode Sombre

1. Cliquer sur l'icône **lune** dans l'app bar
2. Interface passe en mode sombre
3. Rafraîchir la page (F5)
4. **Vérifier** : Mode sombre toujours actif

**✅ Attendu** : Thème persisté dans localStorage

---

### Test 4: Recherche & Filtres

1. Aller dans un cours (clic sur une ligne du tableau)
2. Taper `mukozi` dans la barre de recherche
3. **Vérifier** : Résultats filtrés instantanément
4. Sélectionner filtre **"Éligibles"**
5. **Vérifier** : Seuls les étudiants éligibles affichés

**✅ Attendu** : Filtrage réactif sans rechargement

---

### Test 5: Override Éligibilité

1. Dans le tableau des étudiants, cliquer sur **⋮** (3 points)
2. Choisir **"Modifier éligibilité"**
3. Toggle le switch
4. Remplir un motif (ex: "Test exception")
5. Cliquer **"Enregistrer"**
6. **Vérifier** : Icône "✏️ Modifié" apparaît sous le statut

**✅ Attendu** : Modification enregistrée et visible

---

### Test 6: Export CSV

1. Cliquer sur **"Export CSV"** en haut du tableau
2. **Vérifier** : Téléchargement automatique d'un fichier `.csv`
3. Ouvrir avec Excel/LibreOffice
4. **Vérifier** : Colonnes bien formatées avec UTF-8

**✅ Attendu** : CSV téléchargé et lisible

---

## 🔧 Configuration Optionnelle

### Changer le Seuil d'Éligibilité

**Via SQL** :
```sql
UPDATE system_settings
SET setting_value = '75.00'
WHERE setting_key = 'default_attendance_threshold';
```

**Via API** :
```bash
curl -X PUT "http://localhost/api.php/settings/default_attendance_threshold" \
  -H "Content-Type: application/json" \
  -d '{"value": 75.0, "user_id": 1}'
```

**✅ Effet** : Tous les futurs calculs utiliseront 75% au lieu de 70%

---

### Ajuster Durée QR Code

```sql
UPDATE system_settings
SET setting_value = '10'
WHERE setting_key = 'session_qr_duration';
```

**✅ Effet** : QR codes valides 10 minutes au lieu de 5

---

## 📊 Vérification Santé Système

### Commande tout-en-un

```bash
# Backend
curl -s "http://localhost/api.php/stats/teacher/dashboard?teacher_id=1" | grep -q success && echo "✅ API OK" || echo "❌ API ERROR"

# Frontend (si dev server actif)
curl -s http://localhost:5173 | grep -q "UCB" && echo "✅ Frontend OK" || echo "❌ Frontend ERROR"

# Base de données
mysql -u root -p -e "USE ucb_attendance; SELECT COUNT(*) FROM student_eligibility;" && echo "✅ DB OK" || echo "❌ DB ERROR"
```

---

## 🐛 Dépannage Rapide

### Erreur: "Database connection failed"

**Cause** : Credentials MySQL incorrects

**Solution** :
1. Éditer `api.php` lignes 32-36
2. Vérifier `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`
3. Tester connexion :
   ```bash
   mysql -h 127.0.0.1 -u root -p ucb_attendance
   ```

---

### Erreur: "Route non trouvée" pour `/stats/...`

**Cause** : Routes non ajoutées dans le routeur

**Solution** :
1. Ouvrir `api.php`
2. Chercher la section `// ROUTER`
3. Ajouter les nouvelles routes (voir `api-extensions.php` commentaires finaux)

---

### Dashboard vide ou ne charge pas

**Cause** : Variable `VITE_API_URL` incorrecte

**Solution** :
1. Vérifier `.env` :
   ```
   VITE_API_URL=http://localhost/api.php
   ```
2. Rebuild :
   ```bash
   npm run build
   ```

---

### Mode sombre ne fonctionne pas

**Cause** : Plugin Vuetify non chargé

**Solution** :
1. Vérifier `src/main.ts` importe bien :
   ```typescript
   import vuetify from './plugins/vuetify-material3'
   ```
2. Rebuild

---

## 📚 Documentation Complète

Pour aller plus loin, consulter :

1. **Guide Utilisateur** : `GUIDE.md`
2. **API REST** : `API_DOCUMENTATION.md`
3. **Spécifications Techniques** : `SPECIFICATIONS_TECHNIQUES.md`
4. **Exemples SQL/JSON** : `EXEMPLES_SQL_JSON.md`
5. **Checklist Déploiement** : `IMPLEMENTATION_CHECKLIST.md`
6. **Synthèse Projet** : `SYNTHESE_PROJET.md`

---

## ✅ Checklist Succès

- [ ] Base de données migrée avec succès
- [ ] Backend API répond sur `/stats/teacher/dashboard`
- [ ] Frontend build sans erreur TypeScript
- [ ] Login enseignant fonctionne (ENS001 / password123)
- [ ] Dashboard affiche 3 cartes statistiques
- [ ] Toggle thème sombre/clair fonctionne
- [ ] Clic sur un cours affiche tableau étudiants
- [ ] Recherche d'étudiants filtre instantanément
- [ ] Override d'éligibilité enregistre correctement
- [ ] Export CSV télécharge un fichier valide
- [ ] Génération QR code affiche un QR avec timer

**Si tous les items cochés** : ✅ **Système opérationnel !**

---

## 🚀 Prochaines Étapes

1. **Formation utilisateurs** : Sessions avec enseignants
2. **Tests en conditions réelles** : Générer QR et scanner avec étudiants
3. **Monitoring** : Vérifier performances et logs erreurs
4. **Backup** : Mettre en place sauvegarde automatique DB
5. **Support** : Créer canal de support (email/tickets)

---

**Version** : 2.0.0
**Date** : 2025-10-31
**Support** : dev@ucbukavu.ac.cd
