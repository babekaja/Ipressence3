<template>
  <v-app>
    <!-- App Bar avec toggle thème -->
    <v-app-bar color="primary" dark elevation="2">
      <v-app-bar-title>
        <v-icon class="mr-2">mdi-school</v-icon>
        <span class="text-h6">Tableau de Bord Enseignant</span>
      </v-app-bar-title>

      <v-spacer />

      <!-- Toggle mode sombre/clair -->
      <v-btn icon @click="toggleThemeMode" title="Changer le thème">
        <v-icon>{{ isDark ? 'mdi-weather-sunny' : 'mdi-weather-night' }}</v-icon>
      </v-btn>

      <!-- Actualiser -->
      <v-btn icon @click="refreshDashboard" :loading="loadingDashboard" title="Actualiser">
        <v-icon>mdi-refresh</v-icon>
      </v-btn>

      <!-- Déconnexion -->
      <v-btn icon @click="logout" title="Déconnexion">
        <v-icon>mdi-logout</v-icon>
      </v-btn>
    </v-app-bar>

    <v-main>
      <v-container fluid>
        <!-- Carte de bienvenue -->
        <v-row>
          <v-col cols="12">
            <v-card elevation="2" rounded="lg">
              <v-card-title class="d-flex align-center">
                <v-avatar color="primary" size="56" class="mr-3">
                  <v-icon size="32">mdi-account-tie</v-icon>
                </v-avatar>
                <div>
                  <h2 class="text-h5">Bienvenue, {{ user?.nom }} {{ user?.prenom }}</h2>
                  <span class="text-subtitle-2 text-medium-emphasis">Matricule: {{ user?.matricule }}</span>
                </div>
              </v-card-title>
            </v-card>
          </v-col>
        </v-row>

        <!-- Statistiques globales -->
        <v-row v-if="dashboardData" class="mt-2">
          <v-col cols="12" md="4">
            <v-card elevation="2" rounded="lg" color="primary" dark>
              <v-card-text>
                <div class="d-flex align-center">
                  <v-icon size="48" class="mr-3">mdi-book-multiple</v-icon>
                  <div>
                    <p class="text-subtitle-2 mb-1">Cours enseignés</p>
                    <h3 class="text-h4">{{ dashboardData.total_courses }}</h3>
                  </div>
                </div>
              </v-card-text>
            </v-card>
          </v-col>

          <v-col cols="12" md="4">
            <v-card elevation="2" rounded="lg" color="secondary" dark>
              <v-card-text>
                <div class="d-flex align-center">
                  <v-icon size="48" class="mr-3">mdi-account-group</v-icon>
                  <div>
                    <p class="text-subtitle-2 mb-1">Étudiants uniques</p>
                    <h3 class="text-h4">{{ dashboardData.total_unique_students }}</h3>
                  </div>
                </div>
              </v-card-text>
            </v-card>
          </v-col>

          <v-col cols="12" md="4">
            <v-card elevation="2" rounded="lg" color="tertiary" dark>
              <v-card-text>
                <div class="d-flex align-center">
                  <v-icon size="48" class="mr-3">mdi-chart-line</v-icon>
                  <div>
                    <p class="text-subtitle-2 mb-1">Assiduité moyenne</p>
                    <h3 class="text-h4">{{ averageGlobalRate.toFixed(1) }}%</h3>
                  </div>
                </div>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>

        <!-- Tabs: Vue d'ensemble / Détails Cours / Paramètres -->
        <v-row class="mt-4">
          <v-col cols="12">
            <v-card elevation="2" rounded="lg">
              <v-tabs v-model="activeTab" bg-color="primary" dark>
                <v-tab value="overview">
                  <v-icon start>mdi-view-dashboard</v-icon>
                  Vue d'ensemble
                </v-tab>
                <v-tab value="course-detail" :disabled="!selectedCourse">
                  <v-icon start>mdi-account-details</v-icon>
                  Détails Cours
                </v-tab>
                <v-tab value="schedules">
                  <v-icon start>mdi-calendar-clock</v-icon>
                  Séances
                </v-tab>
                <v-tab value="qr-session">
                  <v-icon start>mdi-qrcode</v-icon>
                  Générer QR
                </v-tab>
              </v-tabs>

              <v-card-text class="pa-4">
                <v-window v-model="activeTab">
                  <!-- TAB 1: Vue d'ensemble des cours -->
                  <v-window-item value="overview">
                    <v-row>
                      <v-col cols="12">
                        <h3 class="text-h6 mb-4">Mes Cours</h3>

                        <v-data-table
                          :headers="courseHeaders"
                          :items="dashboardData?.courses || []"
                          :loading="loadingDashboard"
                          :items-per-page="10"
                          class="elevation-1"
                          hover
                          @click:row="selectCourseRow"
                        >
                          <template #item.cours_titre="{ item }">
                            <div>
                              <strong>{{ item.cours_titre }}</strong>
                              <br />
                              <span class="text-caption text-medium-emphasis">{{ item.cours_code }}</span>
                            </div>
                          </template>

                          <template #item.average_attendance_rate="{ item }">
                            <v-chip
                              :color="getAttendanceChipColor(item.average_attendance_rate)"
                              variant="flat"
                              size="small"
                            >
                              {{ item.average_attendance_rate?.toFixed(1) || 0 }}%
                            </v-chip>
                          </template>

                          <template #item.eligible_students_count="{ item }">
                            <span :class="getAttendanceClass(item.eligible_percentage)">
                              {{ item.eligible_students_count }} / {{ item.total_enrolled_students }}
                              ({{ item.eligible_percentage.toFixed(0) }}%)
                            </span>
                          </template>

                          <template #item.actions="{ item }">
                            <v-btn
                              icon
                              size="small"
                              variant="text"
                              @click.stop="viewCourseDetails(item)"
                              title="Voir les détails"
                            >
                              <v-icon>mdi-eye</v-icon>
                            </v-btn>
                          </template>
                        </v-data-table>
                      </v-col>
                    </v-row>
                  </v-window-item>

                  <!-- TAB 2: Détails d'un cours spécifique -->
                  <v-window-item value="course-detail">
                    <div v-if="selectedCourse">
                      <!-- En-tête du cours -->
                      <div class="d-flex align-center mb-4">
                        <v-btn icon variant="text" @click="backToOverview">
                          <v-icon>mdi-arrow-left</v-icon>
                        </v-btn>
                        <div class="ml-3">
                          <h3 class="text-h6">{{ selectedCourse.cours_titre }}</h3>
                          <span class="text-caption text-medium-emphasis">{{ selectedCourse.cours_code }}</span>
                        </div>
                        <v-spacer />
                        <v-btn
                          color="primary"
                          variant="outlined"
                          @click="downloadCSVForCourse"
                          prepend-icon="mdi-download"
                        >
                          Export CSV
                        </v-btn>
                      </div>

                      <!-- Statistiques du cours -->
                      <v-row class="mb-4">
                        <v-col cols="12" md="3">
                          <v-card variant="outlined">
                            <v-card-text class="text-center">
                              <p class="text-caption">Étudiants inscrits</p>
                              <h3 class="text-h5 text-primary">{{ courseStats?.summary.total_students || 0 }}</h3>
                            </v-card-text>
                          </v-card>
                        </v-col>
                        <v-col cols="12" md="3">
                          <v-card variant="outlined">
                            <v-card-text class="text-center">
                              <p class="text-caption">Étudiants éligibles</p>
                              <h3 class="text-h5 text-success">{{ courseStats?.summary.eligible_students || 0 }}</h3>
                            </v-card-text>
                          </v-card>
                        </v-col>
                        <v-col cols="12" md="3">
                          <v-card variant="outlined">
                            <v-card-text class="text-center">
                              <p class="text-caption">Taux d'éligibilité</p>
                              <h3 class="text-h5">{{ courseStats?.summary.eligible_percentage.toFixed(1) || 0 }}%</h3>
                            </v-card-text>
                          </v-card>
                        </v-col>
                        <v-col cols="12" md="3">
                          <v-card variant="outlined">
                            <v-card-text class="text-center">
                              <p class="text-caption">Assiduité moyenne</p>
                              <h3 class="text-h5">{{ courseStats?.summary.average_attendance_rate.toFixed(1) || 0 }}%</h3>
                            </v-card-text>
                          </v-card>
                        </v-col>
                      </v-row>

                      <!-- Barre de recherche et filtres -->
                      <v-row class="mb-4">
                        <v-col cols="12" md="6">
                          <v-text-field
                            v-model="searchQuery"
                            label="Rechercher un étudiant"
                            prepend-inner-icon="mdi-magnify"
                            variant="outlined"
                            density="comfortable"
                            clearable
                            @input="debouncedSearch"
                          />
                        </v-col>
                        <v-col cols="12" md="3">
                          <v-select
                            v-model="filterEligibility"
                            label="Filtrer par éligibilité"
                            :items="eligibilityFilters"
                            variant="outlined"
                            density="comfortable"
                            @update:model-value="applyFilters"
                          />
                        </v-col>
                        <v-col cols="12" md="3">
                          <v-btn
                            color="secondary"
                            block
                            @click="recalculateAll"
                            :loading="recalculating"
                            prepend-icon="mdi-calculator"
                          >
                            Recalculer tout
                          </v-btn>
                        </v-col>
                      </v-row>

                      <!-- Tableau des étudiants -->
                      <v-data-table
                        :headers="studentHeaders"
                        :items="filteredStudents"
                        :loading="loadingCourseStats"
                        :items-per-page="25"
                        class="elevation-1"
                        hover
                      >
                        <template #item.student_nom="{ item }">
                          <div>
                            <strong>{{ item.student_nom }} {{ item.student_prenom }}</strong>
                            <br />
                            <span class="text-caption text-medium-emphasis">{{ item.student_matricule }}</span>
                          </div>
                        </template>

                        <template #item.filiere="{ item }">
                          <div v-if="item.filiere">
                            <span class="text-body-2">{{ item.filiere }}</span>
                            <br />
                            <span class="text-caption text-medium-emphasis">{{ item.orientation }}</span>
                          </div>
                          <span v-else class="text-medium-emphasis">—</span>
                        </template>

                        <template #item.attendance="{ item }">
                          {{ item.total_presences }} / {{ item.total_sessions_scheduled }}
                        </template>

                        <template #item.attendance_rate="{ item }">
                          <v-progress-circular
                            :model-value="item.attendance_rate"
                            :color="getAttendanceChipColor(item.attendance_rate)"
                            :size="50"
                            :width="5"
                          >
                            <span class="text-caption">{{ item.attendance_rate.toFixed(0) }}%</span>
                          </v-progress-circular>
                        </template>

                        <template #item.is_eligible="{ item }">
                          <v-chip
                            :color="item.is_eligible ? 'success' : 'error'"
                            variant="flat"
                            size="small"
                          >
                            <v-icon start size="small">{{ item.is_eligible ? 'mdi-check-circle' : 'mdi-close-circle' }}</v-icon>
                            {{ item.is_eligible ? 'Oui' : 'Non' }}
                          </v-chip>
                          <div v-if="item.has_manual_override" class="text-caption text-warning mt-1">
                            <v-icon size="small">mdi-pencil</v-icon> Modifié
                          </div>
                        </template>

                        <template #item.actions="{ item }">
                          <v-menu>
                            <template v-slot:activator="{ props }">
                              <v-btn icon size="small" variant="text" v-bind="props">
                                <v-icon>mdi-dots-vertical</v-icon>
                              </v-btn>
                            </template>
                            <v-list>
                              <v-list-item @click="openOverrideDialog(item)">
                                <v-list-item-title>
                                  <v-icon start size="small">mdi-pencil</v-icon>
                                  Modifier éligibilité
                                </v-list-item-title>
                              </v-list-item>
                              <v-list-item @click="recalculateOne(item)">
                                <v-list-item-title>
                                  <v-icon start size="small">mdi-calculator</v-icon>
                                  Recalculer
                                </v-list-item-title>
                              </v-list-item>
                            </v-list>
                          </v-menu>
                        </template>
                      </v-data-table>
                    </div>
                  </v-window-item>

                  <!-- TAB 3: Gestion des séances -->
                  <v-window-item value="schedules">
                    <h3 class="text-h6 mb-4">Gestion des Séances Planifiées</h3>
                    <p class="text-body-2 text-medium-emphasis mb-4">
                      Planifiez vos séances de cours pour calculer correctement le taux d'assiduité.
                    </p>
                    <!-- Placeholder: À implémenter si besoin -->
                    <v-alert type="info" variant="tonal">
                      Fonctionnalité de planification de séances à venir.
                    </v-alert>
                  </v-window-item>

                  <!-- TAB 4: Génération QR (reprise de l'ancien système) -->
                  <v-window-item value="qr-session">
                    <v-row>
                      <v-col cols="12" md="6">
                        <v-card variant="outlined">
                          <v-card-title>Générer QR Code</v-card-title>
                          <v-card-text>
                            <v-select
                              v-model="qrSelectedCourse"
                              :items="dashboardData?.courses || []"
                              item-title="cours_titre"
                              item-value="cours_id"
                              label="Sélectionner un cours"
                              variant="outlined"
                              prepend-inner-icon="mdi-book-open-variant"
                              class="mb-3"
                            />

                            <v-text-field
                              v-model="qrSalle"
                              label="Salle (optionnel)"
                              variant="outlined"
                              prepend-inner-icon="mdi-door"
                              class="mb-3"
                            />

                            <v-btn
                              color="primary"
                              size="large"
                              block
                              @click="generateQR"
                              :loading="generatingQR"
                              :disabled="!qrSelectedCourse"
                              prepend-icon="mdi-qrcode-plus"
                            >
                              Nouvelle Session
                            </v-btn>

                            <div v-if="currentSession" class="text-center mt-4">
                              <v-card variant="outlined" class="pa-4">
                                <div v-html="qrCodeSVG" class="mb-4"></div>
                                <v-chip color="success" class="mb-2">
                                  <v-icon start>mdi-clock</v-icon>
                                  Expire dans: {{ timeRemaining }}
                                </v-chip>
                                <div class="text-caption mb-2">Cours: {{ qrSelectedCourseName }}</div>
                                <div class="text-caption">Salle: {{ qrSalle || 'Non spécifiée' }}</div>
                              </v-card>
                            </div>
                          </v-card-text>
                        </v-card>
                      </v-col>

                      <v-col cols="12" md="6">
                        <v-card variant="outlined">
                          <v-card-title>Présences en Direct</v-card-title>
                          <v-card-text>
                            <div v-if="currentSession">
                              <v-list-item>
                                <v-list-item-title>Session Active</v-list-item-title>
                                <v-list-item-subtitle>{{ currentSession.session_id }}</v-list-item-subtitle>
                              </v-list-item>
                              <v-list-item>
                                <v-list-item-title>Présences Enregistrées</v-list-item-title>
                                <v-list-item-subtitle>{{ qrPresences.length }} étudiant(s)</v-list-item-subtitle>
                              </v-list-item>
                              <v-btn
                                color="secondary"
                                variant="outlined"
                                block
                                @click="refreshQRPresences"
                                :loading="loadingQRPresences"
                                class="mt-3"
                                prepend-icon="mdi-refresh"
                              >
                                Actualiser
                              </v-btn>

                              <!-- Liste des présences -->
                              <v-list v-if="qrPresences.length > 0" class="mt-4">
                                <v-list-item v-for="p in qrPresences" :key="p.id">
                                  <v-list-item-title>{{ p.student_name }}</v-list-item-title>
                                  <v-list-item-subtitle>{{ p.student_matricule }}</v-list-item-subtitle>
                                </v-list-item>
                              </v-list>
                            </div>
                            <div v-else class="text-center text-medium-emphasis py-8">
                              <v-icon size="64" color="grey">mdi-qrcode-scan</v-icon>
                              <p class="mt-2">Aucune session active</p>
                            </div>
                          </v-card-text>
                        </v-card>
                      </v-col>
                    </v-row>
                  </v-window-item>
                </v-window>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>
      </v-container>
    </v-main>

    <!-- Dialog: Override Éligibilité -->
    <v-dialog v-model="overrideDialog" max-width="500">
      <v-card>
        <v-card-title>Modifier l'éligibilité</v-card-title>
        <v-card-text>
          <v-alert type="info" variant="tonal" class="mb-4">
            <strong>{{ overrideStudent?.student_nom }} {{ overrideStudent?.student_prenom }}</strong>
            <br />
            Matricule: {{ overrideStudent?.student_matricule }}
            <br />
            Assiduité actuelle: {{ overrideStudent?.attendance_rate.toFixed(1) }}%
          </v-alert>

          <v-switch
            v-model="overrideEligible"
            label="Éligible aux examens"
            color="success"
            :true-value="true"
            :false-value="false"
            hide-details
            class="mb-4"
          />

          <v-textarea
            v-model="overrideReason"
            label="Motif (requis)"
            variant="outlined"
            rows="3"
            :rules="[v => !!v || 'Le motif est obligatoire']"
          />
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn text @click="overrideDialog = false">Annuler</v-btn>
          <v-btn color="primary" :loading="savingOverride" @click="saveOverride" :disabled="!overrideReason">
            Enregistrer
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Snackbar pour notifications -->
    <v-snackbar v-model="snackbar.show" :color="snackbar.color" :timeout="3000">
      {{ snackbar.text }}
    </v-snackbar>
  </v-app>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useTheme } from 'vuetify'
import QRCode from 'qrcode'
import AuthService from '../services/auth.service'
import StatisticsService, {
  type TeacherDashboardData,
  type TeacherCourseSummary,
  type CourseStudentStatsData,
  type StudentAttendanceStats,
} from '../services/statistics.service'
import AttendanceService, { type AttendanceRecord } from '../services/attendance.service'

const router = useRouter()
const theme = useTheme()

// État utilisateur et thème
const user = ref<any>(null)
const isDark = computed(() => theme.global.name.value === 'dark')

// Dashboard data
const dashboardData = ref<TeacherDashboardData | null>(null)
const loadingDashboard = ref(false)

// Tabs
const activeTab = ref('overview')

// Statistiques globales
const averageGlobalRate = computed(() => {
  if (!dashboardData.value || dashboardData.value.courses.length === 0) return 0
  const total = dashboardData.value.courses.reduce((sum, c) => sum + (c.average_attendance_rate || 0), 0)
  return total / dashboardData.value.courses.length
})

// Cours sélectionné
const selectedCourse = ref<TeacherCourseSummary | null>(null)
const courseStats = ref<CourseStudentStatsData | null>(null)
const loadingCourseStats = ref(false)

// Recherche et filtres
const searchQuery = ref('')
const filterEligibility = ref('all')
const eligibilityFilters = [
  { title: 'Tous', value: 'all' },
  { title: 'Éligibles', value: 'eligible' },
  { title: 'Non éligibles', value: 'not_eligible' },
]

// Étudiants filtrés
const filteredStudents = computed(() => {
  if (!courseStats.value) return []

  let students = courseStats.value.students

  // Filtre par éligibilité
  if (filterEligibility.value === 'eligible') {
    students = students.filter(s => s.is_eligible)
  } else if (filterEligibility.value === 'not_eligible') {
    students = students.filter(s => !s.is_eligible)
  }

  // Filtre par recherche (si query vide, retourne tous)
  if (searchQuery.value && searchQuery.value.length >= 2) {
    const query = searchQuery.value.toLowerCase()
    students = students.filter(
      s =>
        s.student_nom.toLowerCase().includes(query) ||
        s.student_prenom?.toLowerCase().includes(query) ||
        s.student_matricule.toLowerCase().includes(query) ||
        s.filiere?.toLowerCase().includes(query)
    )
  }

  return students
})

// Recalcul
const recalculating = ref(false)

// Override éligibilité
const overrideDialog = ref(false)
const overrideStudent = ref<StudentAttendanceStats | null>(null)
const overrideEligible = ref(false)
const overrideReason = ref('')
const savingOverride = ref(false)

// QR Session (copie de l'ancien système)
const qrSelectedCourse = ref<number | ''>('')
const qrSalle = ref('')
const currentSession = ref<any>(null)
const qrCodeSVG = ref('')
const qrPresences = ref<AttendanceRecord[]>([])
const generatingQR = ref(false)
const loadingQRPresences = ref(false)
const timeLeft = ref(0)
const timer = ref<NodeJS.Timeout>()

const qrSelectedCourseName = computed(() => {
  const course = dashboardData.value?.courses.find((c: any) => c.cours_id === qrSelectedCourse.value)
  return course?.cours_titre || ''
})

const timeRemaining = computed(() => {
  const minutes = Math.floor(timeLeft.value / 60)
  const seconds = timeLeft.value % 60
  return `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`
})

// Snackbar
const snackbar = ref({
  show: false,
  text: '',
  color: 'success',
})

// Headers pour tableaux
const courseHeaders = [
  { title: 'Cours', key: 'cours_titre', sortable: true },
  { title: 'Séances Prévues', key: 'total_sessions_planned', sortable: true },
  { title: 'Sessions QR', key: 'total_sessions_with_qr', sortable: true },
  { title: 'Étudiants', key: 'total_enrolled_students', sortable: true },
  { title: 'Assiduité Moyenne', key: 'average_attendance_rate', sortable: true },
  { title: 'Éligibles', key: 'eligible_students_count', sortable: true },
  { title: 'Actions', key: 'actions', sortable: false },
]

const studentHeaders = [
  { title: 'Étudiant', key: 'student_nom', sortable: true },
  { title: 'Filière / Orientation', key: 'filiere', sortable: true },
  { title: 'Présences', key: 'attendance', sortable: false },
  { title: 'Taux', key: 'attendance_rate', sortable: true },
  { title: 'Éligible', key: 'is_eligible', sortable: true },
  { title: 'Actions', key: 'actions', sortable: false },
]

// Méthodes
const toggleThemeMode = () => {
  const newTheme = isDark.value ? 'light' : 'dark'
  theme.global.name.value = newTheme
  localStorage.setItem('ucb-theme', newTheme)
  showSnackbar(`Mode ${newTheme === 'dark' ? 'sombre' : 'clair'} activé`, 'info')
}

const refreshDashboard = async () => {
  if (!user.value) return
  loadingDashboard.value = true
  try {
    dashboardData.value = await StatisticsService.getTeacherDashboard(user.value.id)
    showSnackbar('Dashboard actualisé', 'success')
  } catch (error: any) {
    showSnackbar('Erreur lors du chargement: ' + error.message, 'error')
  } finally {
    loadingDashboard.value = false
  }
}

const selectCourseRow = (_event: any, row: any) => {
  viewCourseDetails(row.item)
}

const viewCourseDetails = async (course: TeacherCourseSummary) => {
  selectedCourse.value = course
  activeTab.value = 'course-detail'

  loadingCourseStats.value = true
  try {
    courseStats.value = await StatisticsService.getCourseStudentStats(course.cours_id, user.value.id)
  } catch (error: any) {
    showSnackbar('Erreur lors du chargement des statistiques: ' + error.message, 'error')
  } finally {
    loadingCourseStats.value = false
  }
}

const backToOverview = () => {
  activeTab.value = 'overview'
  selectedCourse.value = null
  courseStats.value = null
}

const applyFilters = () => {
  // Les filtres sont réactifs via computed
}

const debouncedSearch = (() => {
  let timeout: NodeJS.Timeout
  return () => {
    clearTimeout(timeout)
    timeout = setTimeout(() => {
      // La recherche est déjà gérée par le computed filteredStudents
    }, 300)
  }
})()

const recalculateAll = async () => {
  if (!selectedCourse.value) return
  recalculating.value = true
  try {
    await StatisticsService.recalculateEligibility(selectedCourse.value.cours_id)
    showSnackbar('Éligibilité recalculée pour tous les étudiants', 'success')
    await viewCourseDetails(selectedCourse.value)
  } catch (error: any) {
    showSnackbar('Erreur: ' + error.message, 'error')
  } finally {
    recalculating.value = false
  }
}

const recalculateOne = async (student: StudentAttendanceStats) => {
  try {
    await StatisticsService.recalculateEligibility(student.cours_id, student.student_id)
    showSnackbar('Éligibilité recalculée pour ' + student.student_nom, 'success')
    if (selectedCourse.value) {
      await viewCourseDetails(selectedCourse.value)
    }
  } catch (error: any) {
    showSnackbar('Erreur: ' + error.message, 'error')
  }
}

const openOverrideDialog = (student: StudentAttendanceStats) => {
  overrideStudent.value = student
  overrideEligible.value = student.is_eligible
  overrideReason.value = student.override_reason || ''
  overrideDialog.value = true
}

const saveOverride = async () => {
  if (!overrideStudent.value || !overrideReason.value) return

  savingOverride.value = true
  try {
    await StatisticsService.overrideEligibility(
      overrideStudent.value.student_id,
      overrideStudent.value.cours_id,
      overrideEligible.value,
      overrideReason.value,
      user.value.id
    )
    showSnackbar('Éligibilité modifiée avec succès', 'success')
    overrideDialog.value = false

    if (selectedCourse.value) {
      await viewCourseDetails(selectedCourse.value)
    }
  } catch (error: any) {
    showSnackbar('Erreur: ' + error.message, 'error')
  } finally {
    savingOverride.value = false
  }
}

const downloadCSVForCourse = () => {
  if (!selectedCourse.value) return
  StatisticsService.downloadCSV(selectedCourse.value.cours_id)
  showSnackbar('Export CSV lancé', 'info')
}

const getAttendanceChipColor = (rate: number): string => {
  if (rate >= 70) return 'success'
  if (rate >= 50) return 'warning'
  return 'error'
}

const getAttendanceClass = (rate: number): string => {
  if (rate >= 70) return 'text-success'
  if (rate >= 50) return 'text-warning'
  return 'text-error'
}

// QR Code Functions (repris de l'ancien TeacherDashboard)
const generateQR = async () => {
  if (!user.value || !qrSelectedCourse.value) return
  generatingQR.value = true
  try {
    const { session, qr_url } = await AttendanceService.createSession({
      enseignant_id: user.value.id,
      cours_id: qrSelectedCourse.value,
      salle: qrSalle.value || undefined,
      duration_minutes: 5,
    })
    currentSession.value = session
    qrCodeSVG.value = await QRCode.toString(qr_url, {
      type: 'svg',
      width: 200,
      margin: 2,
      color: { dark: '#003366', light: '#FFFFFF' },
    })
    timeLeft.value = 5 * 60
    startTimer()
    qrPresences.value = []
    showSnackbar('QR Code généré avec succès!', 'success')
  } catch (error: any) {
    showSnackbar('Erreur lors de la génération du QR', 'error')
  } finally {
    generatingQR.value = false
  }
}

const refreshQRPresences = async () => {
  if (!currentSession.value?.id) return
  loadingQRPresences.value = true
  try {
    qrPresences.value = await AttendanceService.getSessionAttendance(currentSession.value.id)
  } catch (error: any) {
    showSnackbar('Erreur lors du chargement des présences', 'error')
  } finally {
    loadingQRPresences.value = false
  }
}

const startTimer = () => {
  if (timer.value) clearInterval(timer.value)
  timer.value = setInterval(() => {
    if (timeLeft.value > 0) {
      timeLeft.value--
      if (timeLeft.value % 10 === 0) refreshQRPresences()
    } else {
      clearInterval(timer.value!)
      currentSession.value = null
      qrCodeSVG.value = ''
      showSnackbar('Session expirée', 'warning')
    }
  }, 1000)
}

const showSnackbar = (text: string, color: string) => {
  snackbar.value = { show: true, text, color }
}

const logout = () => {
  AuthService.logout()
  router.push('/login')
}

onMounted(async () => {
  try {
    user.value = await AuthService.getCurrentUser()
    if (!user.value || user.value.type !== 'teacher') {
      router.push('/login')
      return
    }
    await refreshDashboard()
  } catch (error) {
    showSnackbar('Erreur lors de l\'initialisation', 'error')
  }
})

onUnmounted(() => {
  if (timer.value) clearInterval(timer.value)
})
</script>

<style scoped>
/* Styles additionnels si nécessaire */
</style>
