# 📐 Spécifications Techniques - UCB Attendance System v2.0

## 📋 Vue d'Ensemble

Le système UCB Attendance v2.0 introduit des fonctionnalités avancées de suivi d'assiduité, calcul automatique d'éligibilité aux examens, et un dashboard enseignant complet avec Material Design 3 et support mode sombre/clair.

---

## 🗄️ Architecture Base de Données

### Nouvelles Tables

#### 1. `course_schedules` - Séances Planifiées

Stocke les séances de cours planifiées pour permettre le calcul du taux d'assiduité.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED PK AUTO_INCREMENT | Identifiant unique |
| `cours_id` | INT UNSIGNED NOT NULL FK | Référence au cours |
| `teacher_id` | INT UNSIGNED NOT NULL FK | Référence à l'enseignant |
| `scheduled_date` | DATE NOT NULL | Date prévue de la séance |
| `scheduled_time` | TIME DEFAULT NULL | Heure prévue |
| `topic` | VARCHAR(200) | Sujet de la séance |
| `duration_minutes` | INT DEFAULT 90 | Durée en minutes |
| `is_cancelled` | BOOLEAN DEFAULT FALSE | Séance annulée? |
| `cancellation_reason` | TEXT | Motif d'annulation |
| `created_at` | TIMESTAMP | Date de création |
| `updated_at` | TIMESTAMP | Dernière modification |

**Index**:
- `idx_cours_date` sur (`cours_id`, `scheduled_date`)
- `idx_teacher_date` sur (`teacher_id`, `scheduled_date`)

**Relations**:
- FK `cours_id` → `cours.id` ON DELETE CASCADE
- FK `teacher_id` → `users.id` ON DELETE CASCADE

---

#### 2. `student_eligibility` - Éligibilité aux Examens

Stocke le statut d'éligibilité calculé et les modifications manuelles (overrides).

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED PK AUTO_INCREMENT | Identifiant unique |
| `student_id` | INT UNSIGNED NOT NULL | Référence à l'étudiant |
| `cours_id` | INT UNSIGNED NOT NULL | Référence au cours |
| `total_sessions` | INT DEFAULT 0 | Nombre total de séances |
| `attended_sessions` | INT DEFAULT 0 | Nombre de présences |
| `attendance_rate` | DECIMAL(5,2) DEFAULT 0.00 | Taux en % (0-100) |
| `is_eligible` | BOOLEAN DEFAULT FALSE | Éligible? |
| `eligibility_threshold` | DECIMAL(5,2) DEFAULT 70.00 | Seuil requis en % |
| `has_manual_override` | BOOLEAN DEFAULT FALSE | Override manuel actif? |
| `manual_override_value` | BOOLEAN DEFAULT NULL | Valeur override (true/false) |
| `override_reason` | TEXT | Motif de l'override |
| `override_by` | INT UNSIGNED FK | User ID auteur override |
| `override_date` | TIMESTAMP NULL | Date de l'override |
| `last_calculated` | TIMESTAMP | Dernier calcul |
| `created_at` | TIMESTAMP | Date de création |

**Index**:
- UNIQUE `unique_student_course` sur (`student_id`, `cours_id`)
- `idx_eligible` sur (`is_eligible`)
- `idx_attendance_rate` sur (`attendance_rate`)

**Relations**:
- FK `student_id` → `users.id` ON DELETE CASCADE
- FK `cours_id` → `cours.id` ON DELETE CASCADE
- FK `override_by` → `users.id` ON DELETE SET NULL

---

#### 3. `eligibility_logs` - Historique Modifications

Log de toutes les modifications d'éligibilité pour audit et traçabilité.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED PK AUTO_INCREMENT | Identifiant unique |
| `eligibility_id` | INT UNSIGNED NOT NULL FK | Référence à l'éligibilité |
| `action_type` | ENUM('auto_calculation', 'manual_override', 'threshold_change') | Type d'action |
| `old_value` | JSON | Anciennes valeurs |
| `new_value` | JSON | Nouvelles valeurs |
| `performed_by` | INT UNSIGNED FK | User ID auteur |
| `reason` | TEXT | Motif (pour overrides) |
| `created_at` | TIMESTAMP | Date de l'action |

**Relations**:
- FK `eligibility_id` → `student_eligibility.id` ON DELETE CASCADE
- FK `performed_by` → `users.id` ON DELETE SET NULL

---

#### 4. `system_settings` - Configuration Système

Paramètres globaux configurables.

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED PK AUTO_INCREMENT | Identifiant unique |
| `setting_key` | VARCHAR(100) UNIQUE NOT NULL | Clé du paramètre |
| `setting_value` | TEXT NOT NULL | Valeur (stockée en string) |
| `setting_type` | ENUM('string', 'number', 'boolean', 'json') | Type de données |
| `description` | TEXT | Description du paramètre |
| `updated_by` | INT UNSIGNED FK | Dernier modificateur |
| `updated_at` | TIMESTAMP | Dernière modification |

**Settings par défaut**:
- `default_attendance_threshold`: `70.00` (seuil d'éligibilité)
- `enable_manual_override`: `true` (permet overrides manuels)
- `session_qr_duration`: `5` (durée QR en minutes)
- `theme_mode`: `light` (thème par défaut)

---

### Vues Matérialisées

#### `v_student_attendance_stats`

Vue optimisée pour récupérer les statistiques d'assiduité de tous les étudiants.

**Colonnes retournées**:
- `student_id`, `student_matricule`, `student_nom`, `student_prenom`
- `cours_id`, `cours_titre`, `cours_code`
- `total_sessions_scheduled` (count séances planifiées non annulées)
- `total_presences` (count présences confirmées)
- `attendance_rate` (taux en %)
- `is_eligible_calculated` (éligibilité calculée, >= 70%)

**Requête SQL**:
```sql
SELECT
  u.id AS student_id,
  u.matricule AS student_matricule,
  u.nom AS student_nom,
  u.prenom AS student_prenom,
  c.id AS cours_id,
  c.titre AS cours_titre,
  c.code AS cours_code,
  COUNT(DISTINCT cs.id) AS total_sessions_scheduled,
  COUNT(DISTINCT p.id) AS total_presences,
  ROUND(
    CASE
      WHEN COUNT(DISTINCT cs.id) > 0
      THEN (COUNT(DISTINCT p.id) * 100.0 / COUNT(DISTINCT cs.id))
      ELSE 0
    END,
    2
  ) AS attendance_rate,
  CASE
    WHEN COUNT(DISTINCT cs.id) > 0 AND (COUNT(DISTINCT p.id) * 100.0 / COUNT(DISTINCT cs.id)) >= 70
    THEN TRUE
    ELSE FALSE
  END AS is_eligible_calculated
FROM users u
CROSS JOIN cours c
LEFT JOIN course_schedules cs ON c.id = cs.cours_id AND cs.is_cancelled = FALSE
LEFT JOIN sessions s ON s.cours_id = c.id
LEFT JOIN presences p ON p.etudiant_id = u.id AND p.session_id = s.id
WHERE u.type = 'student'
GROUP BY u.id, u.matricule, u.nom, u.prenom, c.id, c.titre, c.code;
```

---

#### `v_teacher_course_summary`

Vue pour résumé rapide des cours d'un enseignant.

**Colonnes retournées**:
- `teacher_id`, `cours_id`, `cours_titre`, `cours_code`
- `total_sessions_planned`
- `total_sessions_with_qr`
- `total_unique_students`
- `total_presences_recorded`
- `average_attendance_rate`
- `eligible_students_count`
- `total_enrolled_students`

**Utilisation**:
```sql
SELECT * FROM v_teacher_course_summary WHERE teacher_id = 1;
```

---

### Procédures Stockées

#### `sp_calculate_eligibility(p_student_id, p_cours_id)`

Calcule et met à jour l'éligibilité d'un étudiant pour un cours spécifique.

**Paramètres**:
- `p_student_id` (INT): ID de l'étudiant
- `p_cours_id` (INT): ID du cours

**Logique**:
1. Récupère le seuil configuré depuis `system_settings`
2. Compte les séances planifiées (non annulées) pour le cours
3. Compte les présences confirmées de l'étudiant
4. Calcule le taux d'assiduité (présences / séances) × 100
5. Détermine l'éligibilité (taux >= seuil)
6. INSERT ou UPDATE dans `student_eligibility`
7. Respecte les overrides manuels existants
8. Log l'action dans `eligibility_logs`

**Exemple d'appel**:
```sql
CALL sp_calculate_eligibility(10, 1);
```

---

#### `sp_recalculate_course_eligibility(p_cours_id)`

Recalcule l'éligibilité de tous les étudiants pour un cours.

**Paramètres**:
- `p_cours_id` (INT): ID du cours

**Logique**:
1. Parcourt tous les étudiants (type='student')
2. Appelle `sp_calculate_eligibility` pour chacun
3. Retourne après traitement complet

**Exemple d'appel**:
```sql
CALL sp_recalculate_course_eligibility(1);
```

---

### Triggers

#### `trg_after_presence_insert`

Trigger automatique après insertion d'une nouvelle présence.

**Événement**: AFTER INSERT ON `presences`

**Action**:
1. Récupère `cours_id` depuis la session
2. Appelle `sp_calculate_eligibility(NEW.etudiant_id, cours_id)`
3. Met à jour automatiquement l'éligibilité de l'étudiant

**Avantage**: Calculs en temps réel sans intervention manuelle.

---

## 🔌 Architecture API

### Nouveaux Endpoints

#### 1. Statistiques d'Assiduité

##### `GET /stats/teacher/dashboard?teacher_id={id}`

**Description**: Récupère le dashboard complet avec résumés de tous les cours.

**Réponse**:
```json
{
  "success": true,
  "data": {
    "courses": [
      {
        "teacher_id": 1,
        "cours_id": 1,
        "cours_titre": "Algorithmique",
        "cours_code": "INFO101",
        "total_sessions_planned": 10,
        "total_sessions_with_qr": 8,
        "total_unique_students": 45,
        "average_attendance_rate": 78.5,
        "eligible_students_count": 38,
        "total_enrolled_students": 45
      }
    ],
    "total_unique_students": 45,
    "total_courses": 3
  }
}
```

---

##### `GET /stats/course/students?cours_id={id}&teacher_id={id}`

**Description**: Liste détaillée des étudiants avec statistiques pour un cours.

**Réponse**:
```json
{
  "success": true,
  "data": {
    "students": [
      {
        "student_id": 10,
        "student_matricule": "05/23.07433",
        "student_nom": "MUKOZI",
        "student_prenom": "BUGUGU",
        "total_sessions_scheduled": 10,
        "total_presences": 9,
        "attendance_rate": 90.0,
        "is_eligible": true,
        "has_manual_override": false,
        "filiere": "Informatique",
        "orientation": "Génie Logiciel"
      }
    ],
    "summary": {
      "total_students": 45,
      "eligible_students": 38,
      "eligible_percentage": 84.44,
      "average_attendance_rate": 78.5
    }
  }
}
```

---

##### `POST /stats/recalculate`

**Description**: Force le recalcul de l'éligibilité.

**Corps**:
```json
{
  "cours_id": 1,
  "student_id": 10  // optionnel
}
```

**Réponse**:
```json
{
  "success": true,
  "message": "Éligibilité recalculée"
}
```

---

##### `PUT /stats/eligibility/override`

**Description**: Modification manuelle de l'éligibilité (override).

**Corps**:
```json
{
  "student_id": 11,
  "cours_id": 1,
  "is_eligible": true,
  "reason": "Raisons médicales justifiées",
  "teacher_id": 1
}
```

**Réponse**:
```json
{
  "success": true,
  "message": "Éligibilité modifiée avec succès"
}
```

**Effet**:
- Met `has_manual_override = TRUE`
- Stocke `manual_override_value` et `override_reason`
- Log l'action dans `eligibility_logs`
- L'override prend priorité sur les calculs automatiques

---

##### `GET /stats/search?query={text}&cours_id={id}`

**Description**: Recherche d'étudiants par nom, matricule, filière.

**Paramètres**:
- `query`: Texte de recherche (min 2 caractères)
- `cours_id`: Optionnel, filtre par cours

**Réponse**: Liste d'étudiants correspondants (max 50 résultats).

---

##### `GET /stats/export/csv?cours_id={id}`

**Description**: Export CSV des présences.

**Réponse**: Fichier CSV téléchargé directement.

**Format**:
```csv
Matricule;Nom;Prénom;Filière;Orientation;Séances Prévues;Présences;Taux (%);Éligible;Motif Override
05/23.07433;MUKOZI;BUGUGU;Informatique;Génie Logiciel;10;9;90.00;Oui;
```

---

#### 2. Gestion des Séances

##### `GET /schedules?cours_id={id}`
Liste des séances planifiées.

##### `POST /schedules`
Créer une nouvelle séance.

**Corps**:
```json
{
  "cours_id": 1,
  "teacher_id": 1,
  "scheduled_date": "2025-11-14",
  "scheduled_time": "10:00:00",
  "topic": "Structures de données",
  "duration_minutes": 120
}
```

##### `PUT /schedules/{id}/cancel`
Annuler une séance.

---

#### 3. Paramètres Système

##### `GET /settings`
Récupère tous les paramètres.

##### `PUT /settings/{key}`
Met à jour un paramètre spécifique.

---

## 🎨 Frontend Material Design 3

### Palette de Couleurs

#### Mode Clair
- **Primary**: `#003366` (Bleu UCB)
- **Secondary**: `#1abc9c` (Vert émeraude)
- **Tertiary**: `#f39c12` (Orange)
- **Error**: `#e74c3c`
- **Success**: `#27ae60`
- **Background**: `#F5F7FA`
- **Surface**: `#FDFCFF`

#### Mode Sombre
- **Primary**: `#8ECFFF`
- **Secondary**: `#5EDFC5`
- **Tertiary**: `#FFB865`
- **Error**: `#FF897A`
- **Success**: `#6DD58C`
- **Background**: `#121212`
- **Surface**: `#1A1C1E`

### Composants Vuetify Personnalisés

#### Boutons
```typescript
VBtn: {
  rounded: 'pill',
  variant: 'elevated',
  elevation: 2,
}
```

#### Cartes
```typescript
VCard: {
  rounded: 'lg',
  elevation: 1,
}
```

#### Champs de Formulaire
```typescript
VTextField: {
  variant: 'outlined',
  density: 'comfortable',
  color: 'primary',
}
```

### Toggle Mode Sombre/Clair

**Implémentation**:
```typescript
import { useTheme } from 'vuetify'

const theme = useTheme()
const isDark = computed(() => theme.global.name.value === 'dark')

const toggleTheme = () => {
  const newTheme = isDark.value ? 'light' : 'dark'
  theme.global.name.value = newTheme
  localStorage.setItem('ucb-theme', newTheme)
}
```

**Persistance**: Le thème choisi est sauvegardé dans `localStorage` clé `ucb-theme`.

---

## 📊 Indicateurs Visuels d'Assiduité

### Codes Couleur

| Taux d'Assiduité | Couleur (Clair) | Couleur (Sombre) | Statut |
|------------------|-----------------|-------------------|---------|
| >= 70% | `#27ae60` (Vert) | `#6DD58C` | Éligible |
| 50-69% | `#f39c12` (Orange) | `#FFB865` | Risque |
| < 50% | `#e74c3c` (Rouge) | `#FF897A` | Non éligible |

### Composants UI

#### Chip d'Éligibilité
```vue
<v-chip
  :color="student.is_eligible ? 'success' : 'error'"
  variant="flat"
  size="small"
>
  <v-icon start size="small">
    {{ student.is_eligible ? 'mdi-check-circle' : 'mdi-close-circle' }}
  </v-icon>
  {{ student.is_eligible ? 'Oui' : 'Non' }}
</v-chip>
```

#### Progress Circulaire Assiduité
```vue
<v-progress-circular
  :model-value="student.attendance_rate"
  :color="getAttendanceColor(student.attendance_rate)"
  :size="50"
  :width="5"
>
  <span class="text-caption">{{ student.attendance_rate.toFixed(0) }}%</span>
</v-progress-circular>
```

---

## 🔍 Fonctionnalités de Recherche & Filtrage

### Recherche Instantanée

**Debounce**: 300ms

**Champs recherchés**:
- Nom étudiant
- Prénom étudiant
- Matricule
- Filière
- Orientation

**Implémentation**:
```typescript
const searchQuery = ref('')
const debouncedSearch = (() => {
  let timeout: NodeJS.Timeout
  return () => {
    clearTimeout(timeout)
    timeout = setTimeout(() => {
      // Recherche effectuée via computed property
    }, 300)
  }
})()
```

### Filtres Disponibles

1. **Par Éligibilité**:
   - Tous
   - Éligibles uniquement
   - Non éligibles uniquement

2. **Tri**:
   - Par nom (A-Z)
   - Par matricule
   - Par taux d'assiduité (décroissant)

---

## 🔐 Sécurité

### Permissions & Rôles

| Action | Enseignant | Admin | Étudiant |
|--------|-----------|-------|----------|
| Voir dashboard enseignant | ✅ | ✅ | ❌ |
| Modifier éligibilité | ✅ | ✅ | ❌ |
| Recalculer éligibilité | ✅ | ✅ | ❌ |
| Export CSV | ✅ | ✅ | ❌ |
| Planifier séances | ✅ | ✅ | ❌ |
| Voir propre assiduité | ✅ | ✅ | ✅ |
| Générer QR | ✅ | ✅ | ❌ |
| Scanner QR | ❌ | ❌ | ✅ |

### Validation Côté Serveur

Toutes les modifications d'éligibilité vérifient:
1. Utilisateur authentifié
2. Type utilisateur = 'teacher' ou 'admin'
3. Enseignant a bien ce cours assigné (`teacher_courses`)
4. Motif obligatoire pour overrides (min 10 caractères)

---

## 📈 Performance & Optimisations

### Base de Données

**Index Critiques**:
- `presences (etudiant_id, session_id)`
- `sessions (cours_id, enseignant_id)`
- `student_eligibility (student_id, cours_id)`
- `course_schedules (cours_id, scheduled_date)`

**Vues Matérialisées**:
- Recalculées à la demande via procédures stockées
- Évite joins complexes répétitifs

**Triggers**:
- Calculs automatiques post-présence
- Pas de cron job nécessaire

### Frontend

**Code Splitting**:
- Lazy loading des vues (Vue Router)
- Composants chargés à la demande

**Debounce**:
- Recherche: 300ms
- Auto-refresh présences QR: 10s

**Cache Local**:
- Thème: `localStorage`
- Session utilisateur: `localStorage`

---

## 🧪 Tests Recommandés

### Tests Unitaires Backend

```php
// Test calcul éligibilité
testCalculateEligibility70Percent()
testCalculateEligibility50Percent()
testManualOverrideTakesPrecedence()

// Test vues
testStudentAttendanceStatsView()
testTeacherCourseSummaryView()

// Test procédures
testRecalculateCourseEligibility()
```

### Tests Unitaires Frontend

```typescript
// Service statistiques
testFetchTeacherDashboard()
testRecalculateEligibility()
testOverrideEligibility()

// Composants
testThemeTogglePersistence()
testSearchDebounce()
testEligibilityChipColors()
```

### Tests d'Intégration

1. **Flux complet enseignant**:
   - Login → Dashboard → Voir cours → Modifier éligibilité → Export CSV

2. **Flux complet étudiant**:
   - Login → Scan QR → Voir historique

3. **Calcul automatique**:
   - Insérer présence → Vérifier trigger → Confirmer mise à jour éligibilité

---

## 📱 Responsive Design

### Breakpoints Vuetify

| Breakpoint | Largeur | Usage |
|------------|---------|-------|
| xs | 0-599px | Mobile portrait |
| sm | 600-959px | Mobile paysage / Petite tablette |
| md | 960-1279px | Tablette |
| lg | 1280-1919px | Desktop |
| xl | 1920px+ | Grand écran |

### Adaptations

- **Mobile** (xs, sm):
  - Dashboard: Cartes empilées verticalement
  - Tableaux: Mode responsive Vuetify (scroll horizontal)
  - Actions: Menu dropdown au lieu de boutons inline

- **Tablette** (md):
  - Dashboard: 2 colonnes
  - Recherche et filtres sur même ligne

- **Desktop** (lg, xl):
  - Dashboard: 3-4 colonnes
  - Tableaux pleine largeur
  - Sidebar optionnel

---

## 🚀 Déploiement

### Prérequis Serveur

- **OS**: Ubuntu 20.04+ ou CentOS 7+
- **Web Server**: Apache 2.4+ ou Nginx 1.18+
- **PHP**: 7.4+ avec extensions PDO, JSON, mbstring
- **MySQL**: 5.7+ ou MariaDB 10.3+
- **Node.js**: 16+ (pour build frontend uniquement)
- **SSL**: Certificat Let's Encrypt ou équivalent

### Configuration Apache

```apache
<VirtualHost *:443>
    ServerName attendance.ucbukavu.ac.cd
    DocumentRoot /var/www/ucb-attendance

    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/attendance.ucbukavu.ac.cd/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/attendance.ucbukavu.ac.cd/privkey.pem

    <Directory /var/www/ucb-attendance>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Compression
    AddOutputFilterByType DEFLATE text/html text/css application/javascript application/json

    # Cache
    ExpiresActive On
    ExpiresByType image/jpg "access plus 1 year"
    ExpiresByType image/jpeg "access plus 1 year"
    ExpiresByType image/png "access plus 1 year"
    ExpiresByType text/css "access plus 1 month"
    ExpiresByType application/javascript "access plus 1 month"
</VirtualHost>
```

### Build Production

```bash
# Frontend
npm run build
# Génère: dist/

# Déployer
scp -r dist/* user@server:/var/www/ucb-attendance/

# Backend
scp api.php user@server:/var/www/ucb-attendance/
```

---

## 📞 Support & Maintenance

### Logs

**PHP Errors**: `/var/log/apache2/error.log`

**MySQL Slow Queries**:
```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 2;
```

**Frontend Errors**: Console navigateur (F12)

### Backup

**Automatisé (cron quotidien)**:
```bash
#!/bin/bash
mysqldump -u backup_user -p'password' ucb_attendance | gzip > /backups/ucb_$(date +%Y%m%d).sql.gz
find /backups -name "ucb_*.sql.gz" -mtime +30 -delete
```

### Monitoring

**Métriques à surveiller**:
- Temps de réponse API (< 2s)
- Taux d'erreur (< 1%)
- Espace disque (> 20% libre)
- Connexions DB simultanées (< 80% max_connections)

---

**Version**: 2.0
**Date**: 2025-10-31
**Auteur**: Équipe Développement UCB Bukavu
