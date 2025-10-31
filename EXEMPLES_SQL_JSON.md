# 📊 Exemples SQL & JSON - UCB Attendance v2.0

## 🗄️ Requêtes SQL Complètes

### 1. Calculer l'Assiduité d'un Étudiant pour un Cours

```sql
-- Variables
SET @student_id = 10;
SET @cours_id = 1;

-- Calcul manuel (sans procédure)
SELECT
  u.id AS student_id,
  u.matricule,
  CONCAT(u.nom, ' ', COALESCE(u.prenom, '')) AS fullname,
  c.titre AS cours_titre,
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
    THEN 'Éligible'
    ELSE 'Non éligible'
  END AS eligibility_status
FROM users u
INNER JOIN cours c ON c.id = @cours_id
LEFT JOIN course_schedules cs ON cs.cours_id = c.id AND cs.is_cancelled = FALSE
LEFT JOIN sessions s ON s.cours_id = c.id
LEFT JOIN presences p ON p.etudiant_id = u.id AND p.session_id = s.id
WHERE u.id = @student_id
GROUP BY u.id, u.matricule, u.nom, u.prenom, c.titre;
```

**Résultat attendu**:
```
+------------+---------------+------------------+-------------+------------------------+------------------+-----------------+-------------------+
| student_id | matricule     | fullname         | cours_titre | total_sessions_scheduled| total_presences | attendance_rate | eligibility_status|
+------------+---------------+------------------+-------------+------------------------+------------------+-----------------+-------------------+
|         10 | 05/23.07433   | MUKOZI BUGUGU    | Algorithmique|                      10|                9|            90.00| Éligible          |
+------------+---------------+------------------+-------------+------------------------+------------------+-----------------+-------------------+
```

---

### 2. Top 10 Étudiants avec le Meilleur Taux d'Assiduité

```sql
SELECT
  student_matricule AS Matricule,
  student_nom AS Nom,
  student_prenom AS Prénom,
  cours_titre AS Cours,
  total_presences AS Présences,
  total_sessions_scheduled AS Séances,
  attendance_rate AS Taux,
  CASE WHEN is_eligible_calculated THEN 'Oui' ELSE 'Non' END AS Éligible
FROM v_student_attendance_stats
WHERE cours_id = 1
ORDER BY attendance_rate DESC
LIMIT 10;
```

---

### 3. Étudiants en Risque d'Échec (Taux < 70%)

```sql
SELECT
  student_matricule,
  CONCAT(student_nom, ' ', COALESCE(student_prenom, '')) AS student_name,
  cours_titre,
  total_presences,
  total_sessions_scheduled,
  attendance_rate,
  (70 - attendance_rate) AS points_manquants
FROM v_student_attendance_stats
WHERE attendance_rate < 70
  AND total_sessions_scheduled > 0
ORDER BY attendance_rate ASC;
```

---

### 4. Statistiques Globales par Cours pour un Enseignant

```sql
SELECT
  c.titre AS Cours,
  c.code AS Code,
  COUNT(DISTINCT cs.id) AS Séances_Planifiées,
  COUNT(DISTINCT s.id) AS Sessions_QR_Générées,
  COUNT(DISTINCT p.etudiant_id) AS Étudiants_Uniques,
  COUNT(DISTINCT p.id) AS Total_Présences,
  ROUND(AVG(stats.attendance_rate), 2) AS Taux_Moyen,
  SUM(CASE WHEN stats.is_eligible_calculated THEN 1 ELSE 0 END) AS Étudiants_Éligibles,
  COUNT(DISTINCT stats.student_id) AS Total_Inscrits
FROM teacher_courses tc
INNER JOIN cours c ON tc.cours_id = c.id
LEFT JOIN course_schedules cs ON c.id = cs.cours_id AND cs.is_cancelled = FALSE
LEFT JOIN sessions s ON s.cours_id = c.id AND s.enseignant_id = tc.teacher_id
LEFT JOIN presences p ON p.session_id = s.id
LEFT JOIN v_student_attendance_stats stats ON stats.cours_id = c.id
WHERE tc.teacher_id = 1
  AND tc.annee_academique = '2024-2025'
GROUP BY c.id, c.titre, c.code
ORDER BY c.titre;
```

---

### 5. Historique des Modifications d'Éligibilité (Audit)

```sql
SELECT
  u.matricule AS Matricule_Étudiant,
  CONCAT(u.nom, ' ', u.prenom) AS Nom_Étudiant,
  c.titre AS Cours,
  el.action_type AS Type_Action,
  JSON_EXTRACT(el.old_value, '$.is_eligible') AS Ancien_Statut,
  JSON_EXTRACT(el.new_value, '$.is_eligible') AS Nouveau_Statut,
  el.reason AS Motif,
  CONCAT(mod.nom, ' ', mod.prenom) AS Modifié_Par,
  el.created_at AS Date_Modification
FROM eligibility_logs el
INNER JOIN student_eligibility se ON el.eligibility_id = se.id
INNER JOIN users u ON se.student_id = u.id
INNER JOIN cours c ON se.cours_id = c.id
LEFT JOIN users mod ON el.performed_by = mod.id
WHERE c.id = 1
ORDER BY el.created_at DESC
LIMIT 20;
```

---

### 6. Séances avec Taux de Présence le Plus Bas

```sql
SELECT
  c.titre AS Cours,
  s.session_id AS Session_ID,
  DATE_FORMAT(s.created_at, '%Y-%m-%d %H:%i') AS Date_Heure,
  s.salle AS Salle,
  COUNT(DISTINCT p.id) AS Présences_Enregistrées,
  (
    SELECT COUNT(DISTINCT etudiant_id)
    FROM presences p2
    INNER JOIN sessions s2 ON p2.session_id = s2.id
    WHERE s2.cours_id = c.id
  ) AS Étudiants_Actifs_Cours,
  ROUND(
    (COUNT(DISTINCT p.id) * 100.0) / NULLIF(
      (
        SELECT COUNT(DISTINCT etudiant_id)
        FROM presences p2
        INNER JOIN sessions s2 ON p2.session_id = s2.id
        WHERE s2.cours_id = c.id
      ),
      0
    ),
    2
  ) AS Taux_Présence_Pct
FROM sessions s
INNER JOIN cours c ON s.cours_id = c.id
LEFT JOIN presences p ON p.session_id = s.id
WHERE s.enseignant_id = 1
GROUP BY s.id, c.titre, s.session_id, s.created_at, s.salle, c.id
HAVING Présences_Enregistrées > 0
ORDER BY Taux_Présence_Pct ASC
LIMIT 10;
```

---

### 7. Comparaison Assiduité Entre Filières

```sql
SELECT
  sp.filiere AS Filière,
  COUNT(DISTINCT stats.student_id) AS Nombre_Étudiants,
  ROUND(AVG(stats.attendance_rate), 2) AS Taux_Moyen,
  MIN(stats.attendance_rate) AS Taux_Min,
  MAX(stats.attendance_rate) AS Taux_Max,
  SUM(CASE WHEN stats.is_eligible_calculated THEN 1 ELSE 0 END) AS Éligibles,
  ROUND(
    (SUM(CASE WHEN stats.is_eligible_calculated THEN 1 ELSE 0 END) * 100.0) / COUNT(DISTINCT stats.student_id),
    2
  ) AS Pct_Éligibles
FROM v_student_attendance_stats stats
INNER JOIN student_profiles sp ON stats.student_id = sp.user_id
WHERE stats.cours_id = 1
  AND sp.filiere IS NOT NULL
GROUP BY sp.filiere
ORDER BY Taux_Moyen DESC;
```

---

### 8. Prédiction Éligibilité Future (Séances Restantes)

```sql
-- Séances restantes dans le semestre
SET @remaining_sessions = 5;

SELECT
  student_matricule,
  student_nom,
  attendance_rate AS Taux_Actuel,
  total_presences AS Présences_Actuelles,
  total_sessions_scheduled AS Séances_Écoulées,
  (total_sessions_scheduled + @remaining_sessions) AS Séances_Totales,
  ROUND(
    (total_presences * 100.0) / (total_sessions_scheduled + @remaining_sessions),
    2
  ) AS Taux_Si_Aucune_Présence,
  ROUND(
    ((total_presences + @remaining_sessions) * 100.0) / (total_sessions_scheduled + @remaining_sessions),
    2
  ) AS Taux_Si_Tout_Présent,
  CASE
    WHEN (total_presences * 100.0) / (total_sessions_scheduled + @remaining_sessions) >= 70 THEN 'Déjà éligible'
    WHEN ((total_presences + @remaining_sessions) * 100.0) / (total_sessions_scheduled + @remaining_sessions) >= 70 THEN 'Peut rattraper'
    ELSE 'Échec certain'
  END AS Statut_Prédiction
FROM v_student_attendance_stats
WHERE cours_id = 1
  AND total_sessions_scheduled > 0
ORDER BY Taux_Actuel ASC;
```

---

## 📄 Exemples de Réponses JSON API

### 1. Dashboard Enseignant Complet

**Requête**: `GET /stats/teacher/dashboard?teacher_id=1`

**Réponse 200 OK**:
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
      },
      {
        "teacher_id": 1,
        "cours_id": 2,
        "cours_titre": "Base de Données",
        "cours_code": "INFO201",
        "total_sessions_planned": 12,
        "total_sessions_with_qr": 10,
        "total_unique_students": 42,
        "total_presences_recorded": 380,
        "average_attendance_rate": 82.30,
        "eligible_students_count": 39,
        "total_enrolled_students": 42
      },
      {
        "teacher_id": 1,
        "cours_id": 3,
        "cours_titre": "Programmation Orientée Objet",
        "cours_code": "INFO202",
        "total_sessions_planned": 8,
        "total_sessions_with_qr": 7,
        "total_unique_students": 40,
        "total_presences_recorded": 260,
        "average_attendance_rate": 75.60,
        "eligible_students_count": 35,
        "total_enrolled_students": 40
      }
    ],
    "total_unique_students": 48,
    "total_courses": 3
  }
}
```

---

### 2. Statistiques Détaillées d'un Cours

**Requête**: `GET /stats/course/students?cours_id=1&teacher_id=1`

**Réponse 200 OK**:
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
        "override_reason": "Raisons médicales justifiées avec certificat médical fourni",
        "eligibility_threshold": 70.00
      },
      {
        "student_id": 12,
        "student_matricule": "05/23.07435",
        "student_nom": "MUMBERE",
        "student_prenom": "Catherine",
        "cours_id": 1,
        "cours_titre": "Algorithmique et Structures de Données",
        "cours_code": "INFO101",
        "total_sessions_scheduled": 10,
        "total_presences": 8,
        "attendance_rate": 80.00,
        "is_eligible_calculated": true,
        "filiere": "Informatique",
        "orientation": "Génie Logiciel",
        "promotion_id": 1,
        "is_eligible": true,
        "has_manual_override": false,
        "override_reason": null,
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

### 3. Recherche d'Étudiants

**Requête**: `GET /stats/search?query=mukozi&cours_id=1`

**Réponse 200 OK**:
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
    }
  ]
}
```

---

### 4. Recalcul Éligibilité

**Requête**: `POST /stats/recalculate`

**Corps**:
```json
{
  "cours_id": 1,
  "student_id": 11
}
```

**Réponse 200 OK**:
```json
{
  "success": true,
  "message": "Éligibilité recalculée pour l'étudiant"
}
```

---

### 5. Override Manuel Éligibilité

**Requête**: `PUT /stats/eligibility/override`

**Corps**:
```json
{
  "student_id": 11,
  "cours_id": 1,
  "is_eligible": true,
  "reason": "L'étudiant a fourni un certificat médical justifiant ses absences. Autorisation exceptionnelle accordée par le chef de département.",
  "teacher_id": 1
}
```

**Réponse 200 OK**:
```json
{
  "success": true,
  "message": "Éligibilité modifiée avec succès"
}
```

---

### 6. Erreur: Paramètres Manquants

**Requête**: `PUT /stats/eligibility/override`

**Corps** (incomplet):
```json
{
  "student_id": 11,
  "cours_id": 1
}
```

**Réponse 400 Bad Request**:
```json
{
  "error": "Paramètres incomplets"
}
```

---

### 7. Erreur: Session Expirée

**Requête**: `GET /sessions/validate?session_id=session_123&token=abc123`

**Réponse 410 Gone**:
```json
{
  "valid": false,
  "error": "Session expirée"
}
```

---

### 8. Paramètres Système

**Requête**: `GET /settings`

**Réponse 200 OK**:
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

### 9. Mise à Jour Paramètre

**Requête**: `PUT /settings/default_attendance_threshold`

**Corps**:
```json
{
  "value": 75.0,
  "user_id": 1
}
```

**Réponse 200 OK**:
```json
{
  "success": true,
  "message": "Paramètre mis à jour"
}
```

---

### 10. Export CSV (Headers HTTP)

**Requête**: `GET /stats/export/csv?cours_id=1`

**Réponse 200 OK**:

**Headers**:
```
Content-Type: text/csv; charset=utf-8
Content-Disposition: attachment; filename="presences_cours_1_2025-10-31.csv"
```

**Corps** (exemple):
```csv
Matricule;Nom;Prénom;Filière;Orientation;Séances Prévues;Présences;Taux (%);Éligible;Motif Override
05/23.07433;MUKOZI KAJABIKA;BUGUGU;Informatique;Génie Logiciel;10;9;90.00;Oui;
05/23.07434;AMANI BAPOLISI;Jean;Informatique;Génie Logiciel;10;6;60.00;Oui;Raisons médicales justifiées
05/23.07435;MUMBERE;Catherine;Informatique;Génie Logiciel;10;8;80.00;Oui;
```

---

## 🧪 Scripts de Test SQL

### Test 1: Insérer Séances Planifiées

```sql
-- Planifier 10 séances pour le cours INFO101
INSERT INTO course_schedules (cours_id, teacher_id, scheduled_date, scheduled_time, topic)
VALUES
  (1, 1, '2025-11-07', '08:00:00', 'Introduction aux algorithmes'),
  (1, 1, '2025-11-14', '08:00:00', 'Complexité algorithmique'),
  (1, 1, '2025-11-21', '08:00:00', 'Structures de données linéaires'),
  (1, 1, '2025-11-28', '08:00:00', 'Piles et files'),
  (1, 1, '2025-12-05', '08:00:00', 'Listes chaînées'),
  (1, 1, '2025-12-12', '08:00:00', 'Arbres binaires'),
  (1, 1, '2025-12-19', '08:00:00', 'Arbres de recherche'),
  (1, 1, '2026-01-09', '08:00:00', 'Graphes'),
  (1, 1, '2026-01-16', '08:00:00', 'Algorithmes de tri'),
  (1, 1, '2026-01-23', '08:00:00', 'Révision générale');
```

---

### Test 2: Simuler Présences d'un Étudiant

```sql
-- Étudiant 10 présent à 9 sessions sur 10
INSERT INTO presences (etudiant_id, session_id, date_heure)
SELECT 10, s.id, NOW()
FROM sessions s
WHERE s.cours_id = 1 AND s.enseignant_id = 1
LIMIT 9;

-- Vérifier le trigger a calculé l'éligibilité
SELECT * FROM student_eligibility WHERE student_id = 10 AND cours_id = 1;
```

---

### Test 3: Override Manuel

```sql
-- Étudiant 11 avec seulement 60% d'assiduité
-- Calcul automatique
CALL sp_calculate_eligibility(11, 1);

-- Vérifier qu'il n'est pas éligible
SELECT is_eligible FROM student_eligibility WHERE student_id = 11 AND cours_id = 1;
-- Résultat attendu: FALSE

-- Override manuel
UPDATE student_eligibility
SET has_manual_override = TRUE,
    manual_override_value = TRUE,
    is_eligible = TRUE,
    override_reason = 'Cas exceptionnel approuvé',
    override_by = 1,
    override_date = NOW()
WHERE student_id = 11 AND cours_id = 1;

-- Vérifier le log
SELECT * FROM eligibility_logs
WHERE eligibility_id = (SELECT id FROM student_eligibility WHERE student_id = 11 AND cours_id = 1)
ORDER BY created_at DESC
LIMIT 1;
```

---

### Test 4: Performance Vue Matérialisée

```sql
-- Mesurer le temps d'exécution
SET @start_time = NOW(6);

SELECT * FROM v_student_attendance_stats WHERE cours_id = 1;

SET @end_time = NOW(6);

SELECT TIMESTAMPDIFF(MICROSECOND, @start_time, @end_time) / 1000 AS execution_time_ms;
-- Objectif: < 500ms pour 50 étudiants
```

---

### Test 5: Cohérence des Données

```sql
-- Vérifier qu'aucun étudiant n'a plus de présences que de séances planifiées
SELECT
  student_matricule,
  total_presences,
  total_sessions_scheduled,
  CASE
    WHEN total_presences > total_sessions_scheduled THEN 'ERREUR: Plus de présences que de séances!'
    ELSE 'OK'
  END AS data_integrity_check
FROM v_student_attendance_stats
WHERE cours_id = 1
  AND total_sessions_scheduled > 0
HAVING data_integrity_check = 'ERREUR: Plus de présences que de séances!';
-- Résultat attendu: 0 lignes (aucune incohérence)
```

---

## 📊 Requêtes d'Analyse Avancées

### Analyse 1: Corrélation Assiduité vs Filière

```sql
SELECT
  sp.filiere,
  COUNT(DISTINCT stats.student_id) AS nb_etudiants,
  ROUND(AVG(stats.attendance_rate), 2) AS taux_moyen,
  STDDEV(stats.attendance_rate) AS ecart_type,
  MIN(stats.attendance_rate) AS taux_min,
  MAX(stats.attendance_rate) AS taux_max
FROM v_student_attendance_stats stats
INNER JOIN student_profiles sp ON stats.student_id = sp.user_id
WHERE stats.cours_id = 1
GROUP BY sp.filiere
HAVING nb_etudiants >= 5
ORDER BY taux_moyen DESC;
```

---

### Analyse 2: Évolution Assiduité dans le Temps

```sql
SELECT
  DATE_FORMAT(s.created_at, '%Y-%m-%d') AS date_session,
  COUNT(DISTINCT p.id) AS presences_jour,
  (
    SELECT COUNT(DISTINCT etudiant_id)
    FROM presences p2
    INNER JOIN sessions s2 ON p2.session_id = s2.id
    WHERE s2.cours_id = 1
  ) AS total_etudiants_actifs,
  ROUND(
    (COUNT(DISTINCT p.id) * 100.0) / (
      SELECT COUNT(DISTINCT etudiant_id)
      FROM presences p2
      INNER JOIN sessions s2 ON p2.session_id = s2.id
      WHERE s2.cours_id = 1
    ),
    2
  ) AS taux_jour
FROM sessions s
LEFT JOIN presences p ON p.session_id = s.id
WHERE s.cours_id = 1
GROUP BY DATE_FORMAT(s.created_at, '%Y-%m-%d')
ORDER BY date_session;
```

---

### Analyse 3: Identification Étudiants à Risque

```sql
SELECT
  student_matricule,
  student_nom,
  attendance_rate,
  total_presences,
  total_sessions_scheduled,
  (total_sessions_scheduled - total_presences) AS absences,
  CASE
    WHEN attendance_rate >= 70 THEN 'Sûr'
    WHEN attendance_rate >= 60 THEN 'Attention'
    WHEN attendance_rate >= 50 THEN 'Risque'
    ELSE 'Critique'
  END AS niveau_risque
FROM v_student_attendance_stats
WHERE cours_id = 1
  AND attendance_rate < 70
  AND total_sessions_scheduled > 0
ORDER BY attendance_rate ASC;
```

---

**Date**: 2025-10-31
**Version**: 2.0
**Auteur**: Équipe Développement UCB Bukavu
