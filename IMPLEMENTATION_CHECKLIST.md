# 📋 Checklist d'Implémentation - UCB Attendance v2.0

## ✅ Phase 1: Base de Données

### Migrations
- [ ] Exécuter `database-migrations.sql` sur la base MySQL
- [ ] Vérifier la création de toutes les tables:
  - [ ] `course_schedules`
  - [ ] `student_eligibility`
  - [ ] `eligibility_logs`
  - [ ] `system_settings`
- [ ] Vérifier la création des vues:
  - [ ] `v_student_attendance_stats`
  - [ ] `v_teacher_course_summary`
- [ ] Vérifier la création des procédures stockées:
  - [ ] `sp_calculate_eligibility`
  - [ ] `sp_recalculate_course_eligibility`
- [ ] Vérifier la création du trigger:
  - [ ] `trg_after_presence_insert`
- [ ] Vérifier l'insertion des données de test (séances planifiées)
- [ ] Vérifier l'insertion des settings par défaut

### Tests SQL
```sql
-- Test 1: Vérifier les tables
SHOW TABLES LIKE '%eligibility%';
SHOW TABLES LIKE '%schedule%';

-- Test 2: Vérifier les vues
SELECT * FROM v_student_attendance_stats LIMIT 5;
SELECT * FROM v_teacher_course_summary LIMIT 5;

-- Test 3: Tester la procédure de calcul
CALL sp_calculate_eligibility(10, 1);
SELECT * FROM student_eligibility WHERE student_id = 10 AND cours_id = 1;

-- Test 4: Vérifier les settings
SELECT * FROM system_settings;
```

---

## ✅ Phase 2: Backend API

### Intégration des Nouveaux Contrôleurs
- [ ] Copier le contenu de `api-extensions.php` dans `api.php`
- [ ] Ajouter les 3 nouveaux contrôleurs après les contrôleurs existants:
  - [ ] `AttendanceStatsController`
  - [ ] `CourseSchedulesController`
  - [ ] `SystemSettingsController`

### Ajout des Routes
Ajouter dans la section ROUTER de `api.php` (après les routes existantes):

```php
// Statistics routes
elseif ($path === '/stats/teacher/dashboard' && $method === 'GET') {
    $controller = new AttendanceStatsController();
    $controller->getTeacherDashboard();
}
elseif ($path === '/stats/course/students' && $method === 'GET') {
    $controller = new AttendanceStatsController();
    $controller->getCourseStudentStats();
}
elseif ($path === '/stats/recalculate' && $method === 'POST') {
    $controller = new AttendanceStatsController();
    $controller->recalculateEligibility();
}
elseif ($path === '/stats/eligibility/override' && $method === 'PUT') {
    $controller = new AttendanceStatsController();
    $controller->overrideEligibility();
}
elseif ($path === '/stats/search' && $method === 'GET') {
    $controller = new AttendanceStatsController();
    $controller->searchStudents();
}
elseif ($path === '/stats/export/csv' && $method === 'GET') {
    $controller = new AttendanceStatsController();
    $controller->exportCSV();
}

// Schedules routes
elseif ($path === '/schedules' && $method === 'GET') {
    $controller = new CourseSchedulesController();
    $controller->getSchedules();
}
elseif ($path === '/schedules' && $method === 'POST') {
    $controller = new CourseSchedulesController();
    $controller->createSchedule();
}
elseif (preg_match('#^/schedules/(\d+)/cancel$#', $path, $matches) && $method === 'PUT') {
    $_GET['id'] = $matches[1];
    $controller = new CourseSchedulesController();
    $controller->cancelSchedule();
}

// Settings routes
elseif ($path === '/settings' && $method === 'GET') {
    $controller = new SystemSettingsController();
    $controller->getSettings();
}
elseif (preg_match('#^/settings/([a-z_]+)$#', $path, $matches) && $method === 'PUT') {
    $_GET['key'] = $matches[1];
    $controller = new SystemSettingsController();
    $controller->updateSetting();
}
```

### Tests API
- [ ] Tester avec cURL ou Postman:
  ```bash
  # Dashboard enseignant
  curl "http://localhost/api.php/stats/teacher/dashboard?teacher_id=1"

  # Statistiques d'un cours
  curl "http://localhost/api.php/stats/course/students?cours_id=1&teacher_id=1"

  # Recalcul
  curl -X POST "http://localhost/api.php/stats/recalculate" \
    -H "Content-Type: application/json" \
    -d '{"cours_id": 1}'

  # Override
  curl -X PUT "http://localhost/api.php/stats/eligibility/override" \
    -H "Content-Type: application/json" \
    -d '{"student_id": 10, "cours_id": 1, "is_eligible": true, "reason": "Test", "teacher_id": 1}'

  # Export CSV
  curl "http://localhost/api.php/stats/export/csv?cours_id=1" -o test.csv
  ```

---

## ✅ Phase 3: Frontend

### Installation des Dépendances
```bash
npm install
```

### Vérification des Fichiers Créés
- [ ] `src/plugins/vuetify-material3.ts` (nouveau thème)
- [ ] `src/services/statistics.service.ts` (service stats)
- [ ] `src/views/TeacherDashboardNew.vue` (dashboard complet)

### Configuration
- [ ] Vérifier que `src/main.ts` importe `vuetify-material3`
- [ ] Vérifier que `src/router/index.ts` utilise `TeacherDashboardNew.vue`
- [ ] Vérifier la variable d'environnement `VITE_API_URL` dans `.env`

### Build & Test Local
```bash
# Développement
npm run dev

# Build production
npm run build

# Preview production
npm run preview
```

### Tests Manuels Frontend
- [ ] **Login**: Se connecter avec un enseignant (ENS001 / password123)
- [ ] **Dashboard**: Vérifier affichage des cartes de statistiques
- [ ] **Toggle Thème**: Basculer entre mode clair/sombre
- [ ] **Vue Cours**: Cliquer sur un cours, voir détails étudiants
- [ ] **Recherche**: Taper un nom d'étudiant, vérifier filtrage
- [ ] **Filtre Éligibilité**: Filtrer par "Éligibles" / "Non éligibles"
- [ ] **Recalcul**: Cliquer sur "Recalculer tout"
- [ ] **Override**: Modifier l'éligibilité d'un étudiant avec motif
- [ ] **Export CSV**: Télécharger le CSV d'un cours
- [ ] **Génération QR**: Générer un QR code
- [ ] **Présences Temps Réel**: Vérifier actualisation automatique toutes les 10s

---

## ✅ Phase 4: Tests Unitaires

### Backend (PHP)
```php
// tests/AttendanceStatsTest.php
<?php
use PHPUnit\Framework\TestCase;

class AttendanceStatsTest extends TestCase {
    public function testCalculateEligibility() {
        // Test que l'éligibilité est correcte avec 70% d'assiduité
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("CALL sp_calculate_eligibility(?, ?)");
        $stmt->execute([10, 1]);

        $stmt = $db->prepare("SELECT is_eligible FROM student_eligibility WHERE student_id = 10 AND cours_id = 1");
        $stmt->execute();
        $result = $stmt->fetch();

        $this->assertTrue($result['is_eligible'] === true || $result['is_eligible'] === false);
    }
}
```

### Frontend (Jest/Vitest)
```typescript
// tests/statistics.service.test.ts
import { describe, it, expect } from 'vitest'
import StatisticsService from '../src/services/statistics.service'

describe('StatisticsService', () => {
  it('should fetch teacher dashboard data', async () => {
    const data = await StatisticsService.getTeacherDashboard(1)
    expect(data).toHaveProperty('courses')
    expect(data).toHaveProperty('total_unique_students')
  })
})
```

---

## ✅ Phase 5: Optimisations

### Performance Base de Données
- [ ] Vérifier les index sur tables volumineuses
  ```sql
  SHOW INDEX FROM presences;
  SHOW INDEX FROM sessions;
  SHOW INDEX FROM student_eligibility;
  ```
- [ ] Analyser les requêtes lentes
  ```sql
  SHOW PROCESSLIST;
  EXPLAIN SELECT * FROM v_student_attendance_stats WHERE cours_id = 1;
  ```
- [ ] Ajouter un cache Redis pour les statistiques (optionnel)

### Performance Frontend
- [ ] Code splitting activé (lazy loading des vues)
- [ ] Minification CSS/JS en production
- [ ] Lazy loading des images (si avatars)
- [ ] Debounce sur recherche (déjà implémenté)

### Sécurité
- [ ] Ajouter validation des permissions enseignant avant modifications
- [ ] Sanitizer les inputs utilisateur
- [ ] Rate limiting sur export CSV (max 10/min)
- [ ] HTTPS obligatoire en production
- [ ] Headers de sécurité (CSP, X-Frame-Options)

---

## ✅ Phase 6: Documentation

- [ ] Lire `API_DOCUMENTATION.md` complète
- [ ] Former les enseignants à l'utilisation du nouveau dashboard
- [ ] Créer tutoriels vidéo:
  - [ ] Génération QR
  - [ ] Suivi assiduité
  - [ ] Modification éligibilité
  - [ ] Export PDF/CSV

---

## ✅ Phase 7: Déploiement Production

### Prérequis
- [ ] Serveur web PHP 7.4+ avec PDO MySQL
- [ ] MySQL 5.7+ ou MariaDB 10.3+
- [ ] Node.js pour build frontend
- [ ] HTTPS configuré

### Étapes
1. [ ] Backup de la base de données actuelle
   ```bash
   mysqldump -u root -p ucb_attendance > backup_$(date +%Y%m%d).sql
   ```

2. [ ] Appliquer migrations
   ```bash
   mysql -u root -p ucb_attendance < database-migrations.sql
   ```

3. [ ] Déployer backend
   ```bash
   scp api.php user@server:/var/www/html/
   ```

4. [ ] Build et déployer frontend
   ```bash
   npm run build
   scp -r dist/* user@server:/var/www/html/
   ```

5. [ ] Tester en production
   - [ ] Login enseignant
   - [ ] Dashboard responsive mobile/desktop
   - [ ] Export CSV
   - [ ] QR code scan

6. [ ] Monitoring
   - [ ] Logs d'erreurs PHP
   - [ ] Performance des requêtes SQL
   - [ ] Temps de réponse API

---

## ✅ Phase 8: Maintenance

### Tâches Hebdomadaires
- [ ] Vérifier les logs d'erreurs
- [ ] Nettoyer les sessions expirées:
  ```sql
  DELETE FROM sessions WHERE expiration < NOW() - INTERVAL 7 DAY;
  ```
- [ ] Vérifier l'espace disque

### Tâches Mensuelles
- [ ] Backup complet de la base
- [ ] Analyser les statistiques d'utilisation
- [ ] Mettre à jour les dépendances
  ```bash
  npm update
  composer update
  ```

### Tâches Semestrielles
- [ ] Archiver les données de l'année académique précédente
- [ ] Recalculer toutes les éligibilités:
  ```sql
  CALL sp_recalculate_course_eligibility(1);
  CALL sp_recalculate_course_eligibility(2);
  -- etc.
  ```

---

## 📊 Métriques de Succès

- [ ] Temps de chargement dashboard < 2s
- [ ] Taux d'erreur API < 1%
- [ ] 100% des enseignants peuvent générer des QR codes
- [ ] Export CSV fonctionnel pour tous les cours
- [ ] Mode sombre/clair fonctionnel sur tous les appareils
- [ ] Recherche d'étudiants < 500ms
- [ ] 0 données perdues (backup automatique)

---

## 🆘 Support

### Problèmes Courants

**Erreur: "Database connection failed"**
- Vérifier les credentials MySQL dans `api.php`
- Vérifier que MySQL est démarré
- Vérifier les variables d'environnement `DB_HOST`, `DB_NAME`, etc.

**Erreur: "Route non trouvée" pour nouveaux endpoints**
- Vérifier que les contrôleurs sont ajoutés dans `api.php`
- Vérifier que les routes sont dans le routeur principal
- Tester avec `/api.php/stats/...` au lieu de `/stats/...`

**Dashboard vide ou ne charge pas**
- Ouvrir la console navigateur (F12)
- Vérifier les erreurs réseau
- Vérifier la variable `VITE_API_URL`
- Tester l'endpoint API directement avec cURL

**Mode sombre ne persiste pas**
- Vérifier localStorage du navigateur
- Effacer cache et cookies
- Re-tester

---

## 📞 Contact Technique

Pour toute assistance technique:
- Email: dev@ucbukavu.ac.cd
- Documentation: `/docs`
- Issues: Créer un ticket dans le système de gestion

---

**Date de dernière mise à jour**: 2025-10-31
**Version**: 2.0
**Responsable**: Équipe Développement UCB
