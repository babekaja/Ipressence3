-- ============================================
-- MIGRATIONS UCB ATTENDANCE - ASSIDUITÉ & ÉLIGIBILITÉ
-- ============================================
-- Description: Extension du schéma pour tracking d'assiduité et éligibilité aux examens
-- Version: 2.0
-- Date: 2025-10-31
-- ============================================

USE ucb_attendance;

-- ============================================
-- TABLE: course_schedules (Séances prévues par cours)
-- ============================================
-- Stocke les séances planifiées pour chaque cours (permet calcul du taux d'assiduité)
CREATE TABLE IF NOT EXISTS course_schedules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cours_id INT UNSIGNED NOT NULL,
  teacher_id INT UNSIGNED NOT NULL,
  scheduled_date DATE NOT NULL,
  scheduled_time TIME DEFAULT NULL,
  topic VARCHAR(200) DEFAULT NULL COMMENT 'Sujet de la séance',
  duration_minutes INT DEFAULT 90 COMMENT 'Durée prévue en minutes',
  is_cancelled BOOLEAN DEFAULT FALSE COMMENT 'Séance annulée?',
  cancellation_reason TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (cours_id) REFERENCES cours(id) ON DELETE CASCADE,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_cours_date (cours_id, scheduled_date),
  INDEX idx_teacher_date (teacher_id, scheduled_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: student_eligibility (Éligibilité aux examens)
-- ============================================
-- Stocke l'éligibilité calculée et les overrides manuels
CREATE TABLE IF NOT EXISTS student_eligibility (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  cours_id INT UNSIGNED NOT NULL,
  total_sessions INT DEFAULT 0 COMMENT 'Nombre total de séances',
  attended_sessions INT DEFAULT 0 COMMENT 'Nombre de présences',
  attendance_rate DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Taux en %',
  is_eligible BOOLEAN DEFAULT FALSE COMMENT 'Éligible aux examens?',
  eligibility_threshold DECIMAL(5,2) DEFAULT 70.00 COMMENT 'Seuil requis en %',
  has_manual_override BOOLEAN DEFAULT FALSE,
  manual_override_value BOOLEAN DEFAULT NULL COMMENT 'Valeur override: true/false',
  override_reason TEXT DEFAULT NULL,
  override_by INT UNSIGNED DEFAULT NULL COMMENT 'User ID qui a fait override',
  override_date TIMESTAMP NULL DEFAULT NULL,
  last_calculated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (cours_id) REFERENCES cours(id) ON DELETE CASCADE,
  FOREIGN KEY (override_by) REFERENCES users(id) ON DELETE SET NULL,
  UNIQUE KEY unique_student_course (student_id, cours_id),
  INDEX idx_eligible (is_eligible),
  INDEX idx_attendance_rate (attendance_rate),
  INDEX idx_cours (cours_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: eligibility_logs (Logs des modifications d'éligibilité)
-- ============================================
CREATE TABLE IF NOT EXISTS eligibility_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  eligibility_id INT UNSIGNED NOT NULL,
  action_type ENUM('auto_calculation', 'manual_override', 'threshold_change') NOT NULL,
  old_value JSON DEFAULT NULL,
  new_value JSON DEFAULT NULL,
  performed_by INT UNSIGNED DEFAULT NULL,
  reason TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (eligibility_id) REFERENCES student_eligibility(id) ON DELETE CASCADE,
  FOREIGN KEY (performed_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_eligibility (eligibility_id),
  INDEX idx_date (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: system_settings (Configuration globale)
-- ============================================
CREATE TABLE IF NOT EXISTS system_settings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(100) UNIQUE NOT NULL,
  setting_value TEXT NOT NULL,
  setting_type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
  description TEXT DEFAULT NULL,
  updated_by INT UNSIGNED DEFAULT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INSERTION DES SETTINGS PAR DÉFAUT
-- ============================================
INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
  ('default_attendance_threshold', '70.00', 'number', 'Seuil d\'assiduité par défaut pour éligibilité aux examens (%)'),
  ('enable_manual_override', 'true', 'boolean', 'Permettre aux enseignants de modifier manuellement l\'éligibilité'),
  ('session_qr_duration', '5', 'number', 'Durée de validité QR code en minutes'),
  ('theme_mode', 'light', 'string', 'Mode thème par défaut: light ou dark')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- ============================================
-- VUES POUR REQUÊTES OPTIMISÉES
-- ============================================

-- Vue: Statistiques d'assiduité par étudiant et cours
CREATE OR REPLACE VIEW v_student_attendance_stats AS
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

-- Vue: Dashboard enseignant avec résumés par cours
CREATE OR REPLACE VIEW v_teacher_course_summary AS
SELECT
  tc.teacher_id,
  c.id AS cours_id,
  c.titre AS cours_titre,
  c.code AS cours_code,
  COUNT(DISTINCT cs.id) AS total_sessions_planned,
  COUNT(DISTINCT s.id) AS total_sessions_with_qr,
  COUNT(DISTINCT p.etudiant_id) AS total_unique_students,
  COUNT(DISTINCT p.id) AS total_presences_recorded,
  ROUND(AVG(
    CASE
      WHEN stats.total_sessions_scheduled > 0
      THEN (stats.total_presences * 100.0 / stats.total_sessions_scheduled)
      ELSE 0
    END
  ), 2) AS average_attendance_rate,
  SUM(CASE WHEN stats.is_eligible_calculated = TRUE THEN 1 ELSE 0 END) AS eligible_students_count,
  COUNT(DISTINCT stats.student_id) AS total_enrolled_students,
  ROUND(
    CASE
      WHEN COUNT(DISTINCT stats.student_id) > 0
      THEN (SUM(CASE WHEN stats.is_eligible_calculated = TRUE THEN 1 ELSE 0 END) * 100.0 / COUNT(DISTINCT stats.student_id))
      ELSE 0
    END,
    2
  ) AS eligible_percentage
FROM teacher_courses tc
INNER JOIN cours c ON tc.cours_id = c.id
LEFT JOIN course_schedules cs ON c.id = cs.cours_id AND cs.is_cancelled = FALSE
LEFT JOIN sessions s ON s.cours_id = c.id AND s.enseignant_id = tc.teacher_id
LEFT JOIN presences p ON p.session_id = s.id
LEFT JOIN v_student_attendance_stats stats ON stats.cours_id = c.id
WHERE tc.annee_academique = '2024-2025'
GROUP BY tc.teacher_id, c.id, c.titre, c.code;

-- ============================================
-- PROCÉDURES STOCKÉES
-- ============================================

DELIMITER $$

-- Procédure: Calcul automatique de l'éligibilité pour un étudiant/cours
CREATE PROCEDURE IF NOT EXISTS sp_calculate_eligibility(
  IN p_student_id INT,
  IN p_cours_id INT
)
BEGIN
  DECLARE v_total_sessions INT DEFAULT 0;
  DECLARE v_attended_sessions INT DEFAULT 0;
  DECLARE v_attendance_rate DECIMAL(5,2) DEFAULT 0.00;
  DECLARE v_threshold DECIMAL(5,2) DEFAULT 70.00;
  DECLARE v_is_eligible BOOLEAN DEFAULT FALSE;

  -- Récupérer le seuil configuré
  SELECT CAST(setting_value AS DECIMAL(5,2)) INTO v_threshold
  FROM system_settings
  WHERE setting_key = 'default_attendance_threshold'
  LIMIT 1;

  -- Compter séances prévues (non annulées)
  SELECT COUNT(DISTINCT cs.id) INTO v_total_sessions
  FROM course_schedules cs
  WHERE cs.cours_id = p_cours_id AND cs.is_cancelled = FALSE;

  -- Compter présences confirmées
  SELECT COUNT(DISTINCT p.id) INTO v_attended_sessions
  FROM presences p
  INNER JOIN sessions s ON p.session_id = s.id
  WHERE p.etudiant_id = p_student_id AND s.cours_id = p_cours_id;

  -- Calculer taux
  IF v_total_sessions > 0 THEN
    SET v_attendance_rate = (v_attended_sessions * 100.0) / v_total_sessions;
  ELSE
    SET v_attendance_rate = 0.00;
  END IF;

  -- Déterminer éligibilité
  SET v_is_eligible = (v_attendance_rate >= v_threshold);

  -- Insérer ou mettre à jour
  INSERT INTO student_eligibility (
    student_id, cours_id, total_sessions, attended_sessions,
    attendance_rate, is_eligible, eligibility_threshold
  )
  VALUES (
    p_student_id, p_cours_id, v_total_sessions, v_attended_sessions,
    v_attendance_rate, v_is_eligible, v_threshold
  )
  ON DUPLICATE KEY UPDATE
    total_sessions = v_total_sessions,
    attended_sessions = v_attended_sessions,
    attendance_rate = v_attendance_rate,
    is_eligible = CASE WHEN has_manual_override = TRUE THEN manual_override_value ELSE v_is_eligible END,
    eligibility_threshold = v_threshold,
    last_calculated = NOW();

  -- Log
  INSERT INTO eligibility_logs (eligibility_id, action_type, new_value)
  SELECT id, 'auto_calculation', JSON_OBJECT(
    'total_sessions', v_total_sessions,
    'attended_sessions', v_attended_sessions,
    'attendance_rate', v_attendance_rate,
    'is_eligible', v_is_eligible
  )
  FROM student_eligibility
  WHERE student_id = p_student_id AND cours_id = p_cours_id;
END$$

-- Procédure: Recalcul pour tous les étudiants d'un cours
CREATE PROCEDURE IF NOT EXISTS sp_recalculate_course_eligibility(IN p_cours_id INT)
BEGIN
  DECLARE done INT DEFAULT FALSE;
  DECLARE v_student_id INT;
  DECLARE cur CURSOR FOR
    SELECT DISTINCT u.id
    FROM users u
    WHERE u.type = 'student';
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;

  OPEN cur;
  read_loop: LOOP
    FETCH cur INTO v_student_id;
    IF done THEN
      LEAVE read_loop;
    END IF;
    CALL sp_calculate_eligibility(v_student_id, p_cours_id);
  END LOOP;
  CLOSE cur;
END$$

DELIMITER ;

-- ============================================
-- TRIGGERS AUTOMATIQUES
-- ============================================

-- Trigger: Recalcul auto après insertion d'une présence
DELIMITER $$
CREATE TRIGGER IF NOT EXISTS trg_after_presence_insert
AFTER INSERT ON presences
FOR EACH ROW
BEGIN
  DECLARE v_cours_id INT;
  SELECT cours_id INTO v_cours_id FROM sessions WHERE id = NEW.session_id;
  IF v_cours_id IS NOT NULL THEN
    CALL sp_calculate_eligibility(NEW.etudiant_id, v_cours_id);
  END IF;
END$$
DELIMITER ;

-- ============================================
-- DONNÉES DE TEST POUR COURSE_SCHEDULES
-- ============================================
-- Ajouter des séances planifiées pour tests
INSERT INTO course_schedules (cours_id, teacher_id, scheduled_date, scheduled_time, topic, is_cancelled)
SELECT
  c.id,
  tc.teacher_id,
  DATE_ADD(CURRENT_DATE, INTERVAL n DAY) AS scheduled_date,
  '08:00:00',
  CONCAT('Séance ', n+1, ' - ', c.titre),
  FALSE
FROM cours c
INNER JOIN teacher_courses tc ON c.id = tc.cours_id
CROSS JOIN (
  SELECT 0 AS n UNION SELECT 7 UNION SELECT 14 UNION SELECT 21 UNION SELECT 28 UNION
  SELECT 35 UNION SELECT 42 UNION SELECT 49 UNION SELECT 56 UNION SELECT 63
) AS numbers
WHERE c.code IN ('INFO101', 'INFO201', 'INFO202')
ON DUPLICATE KEY UPDATE topic = VALUES(topic);

-- ============================================
-- INDEX SUPPLÉMENTAIRES POUR PERFORMANCE
-- ============================================
ALTER TABLE presences ADD INDEX IF NOT EXISTS idx_etudiant_session (etudiant_id, session_id);
ALTER TABLE sessions ADD INDEX IF NOT EXISTS idx_cours_teacher (cours_id, enseignant_id);
ALTER TABLE sessions ADD INDEX IF NOT EXISTS idx_expiration (expiration);

-- ============================================
-- RÉSUMÉ DE LA MIGRATION
-- ============================================
-- Tables ajoutées: 4 (course_schedules, student_eligibility, eligibility_logs, system_settings)
-- Vues créées: 2 (v_student_attendance_stats, v_teacher_course_summary)
-- Procédures: 2 (sp_calculate_eligibility, sp_recalculate_course_eligibility)
-- Triggers: 1 (trg_after_presence_insert)
-- Index optimisés: 3
-- Données test: 30 séances planifiées pour 3 cours
