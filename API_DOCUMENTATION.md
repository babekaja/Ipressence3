# API Documentation - UCB Attendance System v2.0

## 📋 Table des Matières

1. [Endpoints Statistiques d'Assiduité](#endpoints-statistiques-dassiduité)
2. [Endpoints Gestion des Séances](#endpoints-gestion-des-séances)
3. [Endpoints Paramètres Système](#endpoints-paramètres-système)
4. [Modèles de Données](#modèles-de-données)
5. [Exemples de Réponses](#exemples-de-réponses)

---

## Endpoints Statistiques d'Assiduité

### GET /stats/teacher/dashboard

**Description**: Récupère le résumé complet du dashboard enseignant avec statistiques par cours.

**Paramètres**:
- `teacher_id` (required): ID de l'enseignant

**Exemple de requête**:
```bash
GET /stats/teacher/dashboard?teacher_id=1
```

**Réponse (200 OK)**:
```json
{
  "success": true,
  "data": {
    "courses": [
      {
        "teacher_id": 1,
        "cours_id": 1,
        "cours_titre": "Algorithmique et Structures de Données",
        "cours_code": "INFO101",
        "total_sessions_planned": 10,
        "total_sessions_with_qr": 8,
        "total_unique_students": 45,
        "total_presences_recorded": 340,
        "average_attendance_rate": 78.50,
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

### GET /stats/course/students

**Description**: Liste détaillée des étudiants avec statistiques d'assiduité pour un cours spécifique.

**Paramètres**:
- `cours_id` (required): ID du cours
- `teacher_id` (optional): ID de l'enseignant (pour validation)

**Exemple de requête**:
```bash
GET /stats/course/students?cours_id=1&teacher_id=1
```

**Réponse (200 OK)**:
```json
{
  "success": true,
  "data": {
    "students": [
      {
        "student_id": 10,
        "student_matricule": "05/23.07433",
        "student_nom": "MUKOZI KAJABIKA",
        "student_prenom": "BUGUGU",
        "cours_id": 1,
        "cours_titre": "Algorithmique et Structures de Données",
        "cours_code": "INFO101",
        "total_sessions_scheduled": 10,
        "total_presences": 9,
        "attendance_rate": 90.00,
        "is_eligible_calculated": true,
        "filiere": "Informatique",
        "orientation": "Génie Logiciel",
        "promotion_id": 1,
        "is_eligible": true,
        "has_manual_override": false,
        "override_reason": null,
        "eligibility_threshold": 70.00
      },
      {
        "student_id": 11,
        "student_matricule": "05/23.07434",
        "student_nom": "AMANI BAPOLISI",
        "student_prenom": "Jean",
        "cours_id": 1,
        "cours_titre": "Algorithmique et Structures de Données",
        "cours_code": "INFO101",
        "total_sessions_scheduled": 10,
        "total_presences": 6,
        "attendance_rate": 60.00,
        "is_eligible_calculated": false,
        "filiere": "Informatique",
        "orientation": "Génie Logiciel",
        "promotion_id": 1,
        "is_eligible": true,
        "has_manual_override": true,
        "override_reason": "Raisons médicales justifiées",
        "eligibility_threshold": 70.00
      }
    ],
    "summary": {
      "total_students": 45,
      "eligible_students": 38,
      "eligible_percentage": 84.44,
      "average_attendance_rate": 78.50
    }
  }
}
```

---

### POST /stats/recalculate

**Description**: Force le recalcul de l'éligibilité pour un étudiant spécifique ou tous les étudiants d'un cours.

**Corps de la requête**:
```json
{
  "cours_id": 1,
  "student_id": 10  // Optionnel: si omis, recalcule pour tous les étudiants
}
```

**Réponse (200 OK)**:
```json
{
  "success": true,
  "message": "Éligibilité recalculée pour l'étudiant"
}
```

---

### PUT /stats/eligibility/override

**Description**: Permet à un enseignant de modifier manuellement l'éligibilité d'un étudiant (override).

**Corps de la requête**:
```json
{
  "student_id": 11,
  "cours_id": 1,
  "is_eligible": true,
  "reason": "Raisons médicales justifiées avec certificat médical",
  "teacher_id": 1
}
```

**Réponse (200 OK)**:
```json
{
  "success": true,
  "message": "Éligibilité modifiée avec succès"
}
```

**Notes**:
- Toutes les modifications sont loguées dans `eligibility_logs`
- Un override reste actif jusqu'à ce qu'il soit explicitement retiré ou qu'un recalcul manuel soit demandé

---

### GET /stats/search

**Description**: Recherche d'étudiants par nom, matricule, filière ou orientation dans un cours ou globalement.

**Paramètres**:
- `query` (required): Texte de recherche (min 2 caractères)
- `cours_id` (optional): ID du cours pour filtrer

**Exemple de requête**:
```bash
GET /stats/search?query=mukozi&cours_id=1
```

**Réponse (200 OK)**:
```json
{
  "success": true,
  "data": [
    {
      "student_id": 10,
      "student_matricule": "05/23.07433",
      "student_nom": "MUKOZI KAJABIKA",
      "student_prenom": "BUGUGU",
      "cours_id": 1,
      "total_sessions_scheduled": 10,
      "total_presences": 9,
      "attendance_rate": 90.00,
      "filiere": "Informatique",
      "orientation": "Génie Logiciel",
      "is_eligible": true
    }
  ]
}
```

---

### GET /stats/export/csv

**Description**: Export CSV des statistiques de présence pour un cours.

**Paramètres**:
- `cours_id` (required): ID du cours
- `start_date` (optional): Date de début (format: YYYY-MM-DD)
- `end_date` (optional): Date de fin (format: YYYY-MM-DD)

**Exemple de requête**:
```bash
GET /stats/export/csv?cours_id=1
```

**Réponse**: Fichier CSV téléchargé directement

**Format CSV** (séparateur: point-virgule):
```csv
Matricule;Nom;Prénom;Filière;Orientation;Séances Prévues;Présences;Taux (%);Éligible;Motif Override
05/23.07433;MUKOZI KAJABIKA;BUGUGU;Informatique;Génie Logiciel;10;9;90.00;Oui;
05/23.07434;AMANI BAPOLISI;Jean;Informatique;Génie Logiciel;10;6;60.00;Oui;Raisons médicales justifiées
```

---

## Endpoints Gestion des Séances

### GET /schedules

**Description**: Liste des séances planifiées pour un cours.

**Paramètres**:
- `cours_id` (required): ID du cours

**Exemple de requête**:
```bash
GET /schedules?cours_id=1
```

**Réponse (200 OK)**:
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "cours_id": 1,
      "teacher_id": 1,
      "scheduled_date": "2025-11-07",
      "scheduled_time": "08:00:00",
      "topic": "Introduction aux algorithmes",
      "duration_minutes": 90,
      "is_cancelled": false,
      "cancellation_reason": null,
      "created_at": "2025-10-31T10:00:00Z",
      "updated_at": "2025-10-31T10:00:00Z"
    }
  ]
}
```

---

### POST /schedules

**Description**: Créer une nouvelle séance planifiée.

**Corps de la requête**:
```json
{
  "cours_id": 1,
  "teacher_id": 1,
  "scheduled_date": "2025-11-14",
  "scheduled_time": "10:00:00",
  "topic": "Structures de données avancées",
  "duration_minutes": 120
}
```

**Réponse (201 Created)**:
```json
{
  "success": true,
  "message": "Séance créée",
  "id": 42
}
```

---

### PUT /schedules/{id}/cancel

**Description**: Annuler une séance planifiée.

**Corps de la requête**:
```json
{
  "reason": "Enseignant absent pour raisons professionnelles"
}
```

**Réponse (200 OK)**:
```json
{
  "success": true,
  "message": "Séance annulée"
}
```

---

## Endpoints Paramètres Système

### GET /settings

**Description**: Récupère tous les paramètres système configurables.

**Exemple de requête**:
```bash
GET /settings
```

**Réponse (200 OK)**:
```json
{
  "success": true,
  "data": {
    "default_attendance_threshold": 70.0,
    "enable_manual_override": true,
    "session_qr_duration": 5,
    "theme_mode": "light"
  }
}
```

---

### PUT /settings/{key}

**Description**: Met à jour un paramètre système spécifique.

**Corps de la requête**:
```json
{
  "value": 75.0,
  "user_id": 1
}
```

**Exemple de requête**:
```bash
PUT /settings/default_attendance_threshold
```

**Réponse (200 OK)**:
```json
{
  "success": true,
  "message": "Paramètre mis à jour"
}
```

---

## Modèles de Données

### StudentAttendanceStats

```typescript
interface StudentAttendanceStats {
  student_id: number
  student_matricule: string
  student_nom: string
  student_prenom: string | null
  cours_id: number
  cours_titre: string
  cours_code: string
  total_sessions_scheduled: number
  total_presences: number
  attendance_rate: number  // Pourcentage (0-100)
  is_eligible_calculated: boolean
  filiere: string | null
  orientation: string | null
  promotion_id: number | null
  is_eligible: boolean
  has_manual_override: boolean
  override_reason: string | null
  eligibility_threshold: number
}
```

### TeacherCourseSummary

```typescript
interface TeacherCourseSummary {
  teacher_id: number
  cours_id: number
  cours_titre: string
  cours_code: string
  total_sessions_planned: number
  total_sessions_with_qr: number
  total_unique_students: number
  total_presences_recorded: number
  average_attendance_rate: number
  eligible_students_count: number
  total_enrolled_students: number
}
```

### CourseSchedule

```typescript
interface CourseSchedule {
  id: number
  cours_id: number
  teacher_id: number
  scheduled_date: string  // Format: YYYY-MM-DD
  scheduled_time: string | null  // Format: HH:MM:SS
  topic: string | null
  duration_minutes: number
  is_cancelled: boolean
  cancellation_reason: string | null
  created_at: string
  updated_at: string
}
```

### StudentEligibility

```typescript
interface StudentEligibility {
  id: number
  student_id: number
  cours_id: number
  total_sessions: number
  attended_sessions: number
  attendance_rate: number
  is_eligible: boolean
  eligibility_threshold: number
  has_manual_override: boolean
  manual_override_value: boolean | null
  override_reason: string | null
  override_by: number | null
  override_date: string | null
  last_calculated: string
  created_at: string
}
```

---

## Codes d'Erreur

| Code | Description |
|------|-------------|
| 200 | Succès |
| 201 | Ressource créée |
| 400 | Paramètres manquants ou invalides |
| 401 | Non authentifié |
| 403 | Non autorisé (permissions insuffisantes) |
| 404 | Ressource non trouvée |
| 409 | Conflit (ex: doublon) |
| 410 | Session expirée |
| 500 | Erreur serveur |

---

## Authentification

Pour les routes protégées, l'authentification se fait via:
1. Session utilisateur stockée côté client (localStorage)
2. Validation du `teacher_id` ou `student_id` dans les requêtes
3. Vérification du type d'utilisateur (`type` = 'teacher', 'student', 'admin')

**Note de sécurité**: Dans une version production, implémenter JWT ou OAuth2 pour une sécurité renforcée.

---

## Rate Limiting

**Recommandations**:
- Dashboard enseignant: max 60 requêtes/min
- Export CSV: max 10 requêtes/min
- Recherche: max 30 requêtes/min
- Modifications d'éligibilité: max 20 requêtes/min

---

## Webhooks (Future)

**En développement**: Notifications en temps réel via WebSockets pour:
- Nouvelles présences enregistrées
- Alertes d'assiduité faible
- Modifications d'éligibilité

---

## Tests API

### Exemple avec cURL

```bash
# Récupérer dashboard enseignant
curl -X GET "http://localhost/api.php/stats/teacher/dashboard?teacher_id=1" \
  -H "Content-Type: application/json"

# Modifier éligibilité
curl -X PUT "http://localhost/api.php/stats/eligibility/override" \
  -H "Content-Type: application/json" \
  -d '{
    "student_id": 11,
    "cours_id": 1,
    "is_eligible": true,
    "reason": "Cas exceptionnel",
    "teacher_id": 1
  }'

# Export CSV
curl -X GET "http://localhost/api.php/stats/export/csv?cours_id=1" \
  --output presences.csv
```

### Exemple avec JavaScript (Fetch API)

```javascript
// Récupérer statistiques d'un cours
const response = await fetch('/api.php/stats/course/students?cours_id=1&teacher_id=1')
const data = await response.json()

console.log('Taux moyen:', data.data.summary.average_attendance_rate)
console.log('Étudiants éligibles:', data.data.summary.eligible_students)

// Recherche d'étudiants
const searchResults = await fetch('/api.php/stats/search?query=mukozi&cours_id=1')
const students = await searchResults.json()

console.log('Résultats:', students.data)
```

---

## Support

Pour toute question technique concernant l'API, consultez:
- README principal du projet
- Code source des contrôleurs dans `api-extensions.php`
- Schéma de base de données dans `database-migrations.sql`
