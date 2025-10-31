/**
 * INTERFACES POUR LES STATISTIQUES
 */

export interface StudentAttendanceStats {
  student_id: number
  student_matricule: string
  student_nom: string
  student_prenom: string | null
  cours_id: number
  cours_titre: string
  cours_code: string
  total_sessions_scheduled: number
  total_presences: number
  attendance_rate: number
  is_eligible_calculated: boolean
  filiere: string | null
  orientation: string | null
  promotion_id: number | null
  is_eligible: boolean
  has_manual_override: boolean
  override_reason: string | null
  eligibility_threshold: number
}

export interface TeacherCourseSummary {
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
  eligible_percentage: number
}

export interface TeacherDashboardData {
  courses: TeacherCourseSummary[]
  total_unique_students: number
  total_courses: number
}

export interface CourseStudentStatsData {
  students: StudentAttendanceStats[]
  summary: {
    total_students: number
    eligible_students: number
    eligible_percentage: number
    average_attendance_rate: number
  }
}

export interface CourseSchedule {
  id: number
  cours_id: number
  teacher_id: number
  scheduled_date: string
  scheduled_time: string | null
  topic: string | null
  duration_minutes: number
  is_cancelled: boolean
  cancellation_reason: string | null
  created_at: string
  updated_at: string
}

export interface SystemSettings {
  default_attendance_threshold: number
  enable_manual_override: boolean
  session_qr_duration: number
  theme_mode: string
}

/**
 * SERVICE DE STATISTIQUES D'ASSIDUITÉ
 */
class StatisticsService {
  private apiBase: string

  constructor() {
    this.apiBase = import.meta.env.VITE_API_URL || 'https://backend-ipressence.onrender.com'
  }

  /**
   * Récupérer le dashboard complet de l'enseignant
   */
  async getTeacherDashboard(teacherId: number): Promise<TeacherDashboardData> {
    try {
      const response = await fetch(`${this.apiBase}/stats/teacher/dashboard?teacher_id=${teacherId}`)

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`)
      }

      const data = await response.json()

      if (data.success && data.data) {
        return data.data
      }

      throw new Error(data.error || 'Erreur lors du chargement du dashboard')
    } catch (error) {
      console.error('getTeacherDashboard error:', error)
      throw error
    }
  }

  /**
   * Récupérer les statistiques détaillées des étudiants pour un cours
   */
  async getCourseStudentStats(coursId: number, teacherId: number): Promise<CourseStudentStatsData> {
    try {
      const response = await fetch(
        `${this.apiBase}/stats/course/students?cours_id=${coursId}&teacher_id=${teacherId}`
      )

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`)
      }

      const data = await response.json()

      if (data.success && data.data) {
        return data.data
      }

      throw new Error(data.error || 'Erreur lors du chargement des statistiques')
    } catch (error) {
      console.error('getCourseStudentStats error:', error)
      throw error
    }
  }

  /**
   * Forcer le recalcul de l'éligibilité
   */
  async recalculateEligibility(coursId: number, studentId?: number): Promise<void> {
    try {
      const response = await fetch(`${this.apiBase}/stats/recalculate`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          cours_id: coursId,
          student_id: studentId,
        }),
      })

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`)
      }

      const data = await response.json()

      if (!data.success) {
        throw new Error(data.error || 'Erreur lors du recalcul')
      }
    } catch (error) {
      console.error('recalculateEligibility error:', error)
      throw error
    }
  }

  /**
   * Override manuel de l'éligibilité
   */
  async overrideEligibility(
    studentId: number,
    coursId: number,
    isEligible: boolean,
    reason: string,
    teacherId: number
  ): Promise<void> {
    try {
      const response = await fetch(`${this.apiBase}/stats/eligibility/override`, {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          student_id: studentId,
          cours_id: coursId,
          is_eligible: isEligible,
          reason,
          teacher_id: teacherId,
        }),
      })

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`)
      }

      const data = await response.json()

      if (!data.success) {
        throw new Error(data.error || 'Erreur lors de la modification')
      }
    } catch (error) {
      console.error('overrideEligibility error:', error)
      throw error
    }
  }

  /**
   * Rechercher des étudiants
   */
  async searchStudents(query: string, coursId?: number): Promise<StudentAttendanceStats[]> {
    try {
      const url = new URL(`${this.apiBase}/stats/search`)
      url.searchParams.append('query', query)
      if (coursId) {
        url.searchParams.append('cours_id', coursId.toString())
      }

      const response = await fetch(url.toString())

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`)
      }

      const data = await response.json()

      if (data.success && data.data) {
        return data.data
      }

      throw new Error(data.error || 'Erreur lors de la recherche')
    } catch (error) {
      console.error('searchStudents error:', error)
      throw error
    }
  }

  /**
   * Télécharger export CSV
   */
  downloadCSV(coursId: number): void {
    const url = `${this.apiBase}/stats/export/csv?cours_id=${coursId}`
    window.open(url, '_blank')
  }

  /**
   * Récupérer les séances planifiées d'un cours
   */
  async getCourseSchedules(coursId: number): Promise<CourseSchedule[]> {
    try {
      const response = await fetch(`${this.apiBase}/schedules?cours_id=${coursId}`)

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`)
      }

      const data = await response.json()

      if (data.success && data.data) {
        return data.data
      }

      throw new Error(data.error || 'Erreur lors du chargement des séances')
    } catch (error) {
      console.error('getCourseSchedules error:', error)
      throw error
    }
  }

  /**
   * Créer une nouvelle séance planifiée
   */
  async createSchedule(schedule: {
    cours_id: number
    teacher_id: number
    scheduled_date: string
    scheduled_time?: string
    topic?: string
    duration_minutes?: number
  }): Promise<number> {
    try {
      const response = await fetch(`${this.apiBase}/schedules`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify(schedule),
      })

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`)
      }

      const data = await response.json()

      if (data.success && data.id) {
        return data.id
      }

      throw new Error(data.error || 'Erreur lors de la création')
    } catch (error) {
      console.error('createSchedule error:', error)
      throw error
    }
  }

  /**
   * Annuler une séance
   */
  async cancelSchedule(scheduleId: number, reason: string): Promise<void> {
    try {
      const response = await fetch(`${this.apiBase}/schedules/${scheduleId}/cancel`, {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ reason }),
      })

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`)
      }

      const data = await response.json()

      if (!data.success) {
        throw new Error(data.error || 'Erreur lors de l\'annulation')
      }
    } catch (error) {
      console.error('cancelSchedule error:', error)
      throw error
    }
  }

  /**
   * Récupérer les paramètres système
   */
  async getSystemSettings(): Promise<SystemSettings> {
    try {
      const response = await fetch(`${this.apiBase}/settings`)

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`)
      }

      const data = await response.json()

      if (data.success && data.data) {
        return data.data
      }

      throw new Error(data.error || 'Erreur lors du chargement des paramètres')
    } catch (error) {
      console.error('getSystemSettings error:', error)
      // Retourner des valeurs par défaut en cas d'erreur
      return {
        default_attendance_threshold: 70,
        enable_manual_override: true,
        session_qr_duration: 5,
        theme_mode: 'light',
      }
    }
  }

  /**
   * Mettre à jour un paramètre système
   */
  async updateSystemSetting(key: string, value: any, userId: number): Promise<void> {
    try {
      const response = await fetch(`${this.apiBase}/settings/${key}`, {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ value, user_id: userId }),
      })

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`)
      }

      const data = await response.json()

      if (!data.success) {
        throw new Error(data.error || 'Erreur lors de la mise à jour')
      }
    } catch (error) {
      console.error('updateSystemSetting error:', error)
      throw error
    }
  }
}

export default new StatisticsService()
