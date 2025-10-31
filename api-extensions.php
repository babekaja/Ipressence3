<?php
/**
 * UCB BUKAVU - ATTENDANCE SYSTEM API EXTENSIONS
 * Extensions pour statistiques d'assiduité et dashboard enseignant
 * Version: 2.0
 * Date: 2025-10-31
 */

// Ce fichier doit être intégré dans api.php après les contrôleurs existants

// ============================================
// ATTENDANCE STATISTICS CONTROLLER
// ============================================
class AttendanceStatsController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * GET /stats/teacher/dashboard?teacher_id={id}
     * Retourne le résumé complet du dashboard enseignant
     */
    public function getTeacherDashboard() {
        $teacherId = $_GET['teacher_id'] ?? '';
        if (empty($teacherId)) {
            http_response_code(400);
            echo json_encode(['error' => 'ID enseignant requis']);
            return;
        }

        try {
            // Statistiques globales des cours de l'enseignant
            $stmt = $this->db->prepare("
                SELECT * FROM v_teacher_course_summary
                WHERE teacher_id = ?
            ");
            $stmt->execute([$teacherId]);
            $courses = $stmt->fetchAll();

            // Nombre total d'étudiants uniques
            $stmt = $this->db->prepare("
                SELECT COUNT(DISTINCT p.etudiant_id) as total_unique_students
                FROM presences p
                INNER JOIN sessions s ON p.session_id = s.id
                WHERE s.enseignant_id = ?
            ");
            $stmt->execute([$teacherId]);
            $studentCount = $stmt->fetch();

            echo json_encode([
                'success' => true,
                'data' => [
                    'courses' => $courses,
                    'total_unique_students' => $studentCount['total_unique_students'] ?? 0,
                    'total_courses' => count($courses)
                ]
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur lors du chargement du dashboard', 'message' => $e->getMessage()]);
        }
    }

    /**
     * GET /stats/course/students?cours_id={id}&teacher_id={id}
     * Liste détaillée des étudiants avec assiduité pour un cours
     */
    public function getCourseStudentStats() {
        $coursId = $_GET['cours_id'] ?? '';
        $teacherId = $_GET['teacher_id'] ?? '';

        if (empty($coursId)) {
            http_response_code(400);
            echo json_encode(['error' => 'ID cours requis']);
            return;
        }

        try {
            // Récupérer les stats depuis la vue + éligibilité
            $stmt = $this->db->prepare("
                SELECT
                    stats.*,
                    sp.filiere,
                    sp.orientation,
                    sp.promotion_id,
                    elig.is_eligible,
                    elig.has_manual_override,
                    elig.override_reason,
                    elig.eligibility_threshold
                FROM v_student_attendance_stats stats
                LEFT JOIN student_profiles sp ON stats.student_id = sp.user_id
                LEFT JOIN student_eligibility elig ON stats.student_id = elig.student_id AND stats.cours_id = elig.cours_id
                WHERE stats.cours_id = ?
                ORDER BY stats.attendance_rate DESC, stats.student_nom ASC
            ");
            $stmt->execute([$coursId]);
            $students = $stmt->fetchAll();

            // Calculer des métriques agrégées
            $totalStudents = count($students);
            $eligibleCount = 0;
            $totalRate = 0;

            foreach ($students as $student) {
                if ($student['is_eligible']) $eligibleCount++;
                $totalRate += floatval($student['attendance_rate']);
            }

            $averageRate = $totalStudents > 0 ? round($totalRate / $totalStudents, 2) : 0;
            $eligiblePercentage = $totalStudents > 0 ? round(($eligibleCount / $totalStudents) * 100, 2) : 0;

            echo json_encode([
                'success' => true,
                'data' => [
                    'students' => $students,
                    'summary' => [
                        'total_students' => $totalStudents,
                        'eligible_students' => $eligibleCount,
                        'eligible_percentage' => $eligiblePercentage,
                        'average_attendance_rate' => $averageRate
                    ]
                ]
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur lors du chargement des statistiques', 'message' => $e->getMessage()]);
        }
    }

    /**
     * POST /stats/recalculate
     * Force le recalcul de l'éligibilité pour un étudiant ou un cours entier
     */
    public function recalculateEligibility() {
        $input = json_decode(file_get_contents('php://input'), true);
        $studentId = $input['student_id'] ?? null;
        $coursId = $input['cours_id'] ?? null;

        if (empty($coursId)) {
            http_response_code(400);
            echo json_encode(['error' => 'ID cours requis']);
            return;
        }

        try {
            if ($studentId) {
                // Recalcul pour un seul étudiant
                $stmt = $this->db->prepare("CALL sp_calculate_eligibility(?, ?)");
                $stmt->execute([$studentId, $coursId]);
                echo json_encode(['success' => true, 'message' => 'Éligibilité recalculée pour l\'étudiant']);
            } else {
                // Recalcul pour tout le cours
                $stmt = $this->db->prepare("CALL sp_recalculate_course_eligibility(?)");
                $stmt->execute([$coursId]);
                echo json_encode(['success' => true, 'message' => 'Éligibilité recalculée pour tous les étudiants du cours']);
            }
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur lors du recalcul', 'message' => $e->getMessage()]);
        }
    }

    /**
     * PUT /stats/eligibility/override
     * Override manuel de l'éligibilité par un enseignant
     */
    public function overrideEligibility() {
        $input = json_decode(file_get_contents('php://input'), true);

        $studentId = $input['student_id'] ?? null;
        $coursId = $input['cours_id'] ?? null;
        $newEligibility = $input['is_eligible'] ?? null;
        $reason = $input['reason'] ?? '';
        $teacherId = $input['teacher_id'] ?? null;

        if (empty($studentId) || empty($coursId) || is_null($newEligibility) || empty($teacherId)) {
            http_response_code(400);
            echo json_encode(['error' => 'Paramètres incomplets']);
            return;
        }

        try {
            $this->db->beginTransaction();

            // Vérifier que l'éligibilité existe
            $stmt = $this->db->prepare("SELECT id FROM student_eligibility WHERE student_id = ? AND cours_id = ?");
            $stmt->execute([$studentId, $coursId]);
            $existing = $stmt->fetch();

            if (!$existing) {
                // Créer l'entrée d'abord via recalcul
                $stmt = $this->db->prepare("CALL sp_calculate_eligibility(?, ?)");
                $stmt->execute([$studentId, $coursId]);

                $stmt = $this->db->prepare("SELECT id FROM student_eligibility WHERE student_id = ? AND cours_id = ?");
                $stmt->execute([$studentId, $coursId]);
                $existing = $stmt->fetch();
            }

            $eligibilityId = $existing['id'];

            // Sauvegarder l'ancienne valeur pour le log
            $stmt = $this->db->prepare("SELECT is_eligible, has_manual_override, manual_override_value FROM student_eligibility WHERE id = ?");
            $stmt->execute([$eligibilityId]);
            $oldValues = $stmt->fetch();

            // Mettre à jour avec override
            $stmt = $this->db->prepare("
                UPDATE student_eligibility
                SET has_manual_override = TRUE,
                    manual_override_value = ?,
                    is_eligible = ?,
                    override_reason = ?,
                    override_by = ?,
                    override_date = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$newEligibility, $newEligibility, $reason, $teacherId, $eligibilityId]);

            // Log
            $stmt = $this->db->prepare("
                INSERT INTO eligibility_logs (eligibility_id, action_type, old_value, new_value, performed_by, reason)
                VALUES (?, 'manual_override', ?, ?, ?, ?)
            ");
            $stmt->execute([
                $eligibilityId,
                json_encode($oldValues),
                json_encode(['is_eligible' => $newEligibility, 'manual_override' => true]),
                $teacherId,
                $reason
            ]);

            $this->db->commit();

            echo json_encode(['success' => true, 'message' => 'Éligibilité modifiée avec succès']);
        } catch (PDOException $e) {
            $this->db->rollBack();
            http_response_code(500);
            echo json_encode(['error' => 'Erreur lors de la modification', 'message' => $e->getMessage()]);
        }
    }

    /**
     * GET /stats/search?query={text}&cours_id={id}
     * Recherche d'étudiants dans un cours
     */
    public function searchStudents() {
        $query = $_GET['query'] ?? '';
        $coursId = $_GET['cours_id'] ?? null;

        if (empty($query) || strlen($query) < 2) {
            http_response_code(400);
            echo json_encode(['error' => 'Requête de recherche trop courte (min 2 caractères)']);
            return;
        }

        try {
            $searchPattern = '%' . $query . '%';

            $sql = "
                SELECT
                    stats.*,
                    sp.filiere,
                    sp.orientation,
                    elig.is_eligible
                FROM v_student_attendance_stats stats
                LEFT JOIN student_profiles sp ON stats.student_id = sp.user_id
                LEFT JOIN student_eligibility elig ON stats.student_id = elig.student_id AND stats.cours_id = elig.cours_id
                WHERE (
                    stats.student_nom LIKE ? OR
                    stats.student_prenom LIKE ? OR
                    stats.student_matricule LIKE ? OR
                    sp.filiere LIKE ? OR
                    sp.orientation LIKE ?
                )
            ";

            $params = [$searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern];

            if ($coursId) {
                $sql .= " AND stats.cours_id = ?";
                $params[] = $coursId;
            }

            $sql .= " ORDER BY stats.attendance_rate DESC LIMIT 50";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll();

            echo json_encode(['success' => true, 'data' => $results]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur lors de la recherche', 'message' => $e->getMessage()]);
        }
    }

    /**
     * GET /stats/export/csv?cours_id={id}
     * Export CSV des présences
     */
    public function exportCSV() {
        $coursId = $_GET['cours_id'] ?? '';
        $startDate = $_GET['start_date'] ?? null;
        $endDate = $_GET['end_date'] ?? null;

        if (empty($coursId)) {
            http_response_code(400);
            echo json_encode(['error' => 'ID cours requis']);
            return;
        }

        try {
            $sql = "
                SELECT
                    stats.student_matricule AS 'Matricule',
                    stats.student_nom AS 'Nom',
                    stats.student_prenom AS 'Prénom',
                    sp.filiere AS 'Filière',
                    sp.orientation AS 'Orientation',
                    stats.total_sessions_scheduled AS 'Séances Prévues',
                    stats.total_presences AS 'Présences',
                    stats.attendance_rate AS 'Taux (%)',
                    CASE WHEN elig.is_eligible = TRUE THEN 'Oui' ELSE 'Non' END AS 'Éligible',
                    elig.override_reason AS 'Motif Override'
                FROM v_student_attendance_stats stats
                LEFT JOIN student_profiles sp ON stats.student_id = sp.user_id
                LEFT JOIN student_eligibility elig ON stats.student_id = elig.student_id AND stats.cours_id = elig.cours_id
                WHERE stats.cours_id = ?
                ORDER BY stats.student_nom ASC
            ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$coursId]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Générer CSV
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="presences_cours_' . $coursId . '_' . date('Y-m-d') . '.csv"');

            $output = fopen('php://output', 'w');

            // BOM pour UTF-8
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

            // En-têtes
            if (!empty($data)) {
                fputcsv($output, array_keys($data[0]), ';');
                foreach ($data as $row) {
                    fputcsv($output, $row, ';');
                }
            }

            fclose($output);
            exit();
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur lors de l\'export', 'message' => $e->getMessage()]);
        }
    }
}

// ============================================
// COURSE SCHEDULES CONTROLLER
// ============================================
class CourseSchedulesController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * GET /schedules?cours_id={id}
     * Liste des séances planifiées pour un cours
     */
    public function getSchedules() {
        $coursId = $_GET['cours_id'] ?? '';
        if (empty($coursId)) {
            http_response_code(400);
            echo json_encode(['error' => 'ID cours requis']);
            return;
        }

        try {
            $stmt = $this->db->prepare("
                SELECT * FROM course_schedules
                WHERE cours_id = ?
                ORDER BY scheduled_date DESC, scheduled_time DESC
            ");
            $stmt->execute([$coursId]);
            $schedules = $stmt->fetchAll();

            echo json_encode(['success' => true, 'data' => $schedules]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur lors du chargement', 'message' => $e->getMessage()]);
        }
    }

    /**
     * POST /schedules
     * Créer une nouvelle séance planifiée
     */
    public function createSchedule() {
        $input = json_decode(file_get_contents('php://input'), true);

        $required = ['cours_id', 'teacher_id', 'scheduled_date'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                http_response_code(400);
                echo json_encode(['error' => "Le champ $field est requis"]);
                return;
            }
        }

        try {
            $stmt = $this->db->prepare("
                INSERT INTO course_schedules (cours_id, teacher_id, scheduled_date, scheduled_time, topic, duration_minutes)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $input['cours_id'],
                $input['teacher_id'],
                $input['scheduled_date'],
                $input['scheduled_time'] ?? '08:00:00',
                $input['topic'] ?? null,
                $input['duration_minutes'] ?? 90
            ]);

            http_response_code(201);
            echo json_encode(['success' => true, 'message' => 'Séance créée', 'id' => $this->db->lastInsertId()]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur lors de la création', 'message' => $e->getMessage()]);
        }
    }

    /**
     * PUT /schedules/{id}/cancel
     * Annuler une séance
     */
    public function cancelSchedule() {
        $scheduleId = $_GET['id'] ?? '';
        $input = json_decode(file_get_contents('php://input'), true);
        $reason = $input['reason'] ?? 'Non spécifié';

        if (empty($scheduleId)) {
            http_response_code(400);
            echo json_encode(['error' => 'ID séance requis']);
            return;
        }

        try {
            $stmt = $this->db->prepare("
                UPDATE course_schedules
                SET is_cancelled = TRUE, cancellation_reason = ?
                WHERE id = ?
            ");
            $stmt->execute([$reason, $scheduleId]);

            echo json_encode(['success' => true, 'message' => 'Séance annulée']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur lors de l\'annulation', 'message' => $e->getMessage()]);
        }
    }
}

// ============================================
// SYSTEM SETTINGS CONTROLLER
// ============================================
class SystemSettingsController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * GET /settings
     * Liste tous les paramètres système
     */
    public function getSettings() {
        try {
            $stmt = $this->db->query("SELECT * FROM system_settings ORDER BY setting_key");
            $settings = $stmt->fetchAll();

            $formatted = [];
            foreach ($settings as $setting) {
                $value = $setting['setting_value'];

                // Cast selon le type
                if ($setting['setting_type'] === 'number') {
                    $value = floatval($value);
                } elseif ($setting['setting_type'] === 'boolean') {
                    $value = $value === 'true' || $value === '1';
                } elseif ($setting['setting_type'] === 'json') {
                    $value = json_decode($value, true);
                }

                $formatted[$setting['setting_key']] = $value;
            }

            echo json_encode(['success' => true, 'data' => $formatted]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur lors du chargement', 'message' => $e->getMessage()]);
        }
    }

    /**
     * PUT /settings/{key}
     * Mettre à jour un paramètre
     */
    public function updateSetting() {
        $key = $_GET['key'] ?? '';
        $input = json_decode(file_get_contents('php://input'), true);
        $value = $input['value'] ?? null;
        $userId = $input['user_id'] ?? null;

        if (empty($key) || is_null($value)) {
            http_response_code(400);
            echo json_encode(['error' => 'Paramètres incomplets']);
            return;
        }

        try {
            // Convertir la valeur en string pour stockage
            $stringValue = is_bool($value) ? ($value ? 'true' : 'false') : (string)$value;

            $stmt = $this->db->prepare("
                UPDATE system_settings
                SET setting_value = ?, updated_by = ?, updated_at = NOW()
                WHERE setting_key = ?
            ");
            $stmt->execute([$stringValue, $userId, $key]);

            echo json_encode(['success' => true, 'message' => 'Paramètre mis à jour']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur lors de la mise à jour', 'message' => $e->getMessage()]);
        }
    }
}

// ============================================
// ROUTING ADDITIONS (à ajouter dans le routeur principal)
// ============================================
/*
// Ajouter ces routes dans la section ROUTER de api.php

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
*/
