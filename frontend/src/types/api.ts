export interface CaslRule {
  action: string
  subject: string
}

export interface PaginationMeta {
  current_page: number
  per_page: number
  total: number
  last_page: number
  from: number | null
  to: number | null
}

export interface ApiMeta {
  source?: 'database' | 'cache' | 'upstream' | 'database_fallback' | string
  cached_at?: string | null
  upstream_warning?: string | null
  refresh_queued?: boolean
  retry_after?: number
  pagination?: PaginationMeta
  filters?: Record<string, unknown>
  [key: string]: unknown
}

export interface ApiSuccessResponse<T> {
  success: true
  message: string
  data: T
  meta: ApiMeta
}

export interface ApiErrorPayload {
  code: string
  message: string
  details: Record<string, string[]> | null
  meta: Record<string, unknown>
}

export interface ApiErrorResponse {
  success: false
  error: ApiErrorPayload
}

export interface NormalizedApiError {
  status: number
  code: string
  message: string
  details: Record<string, string[]> | null
  meta: Record<string, unknown>
  retryAfter: number
  queued: boolean
  competitionCode?: string
}

export interface Permission {
  id: number
  action: string
  subject: string
  description: string | null
}

export interface Role {
  id: number
  name: string
  slug: string
  description?: string | null
  is_system?: boolean
  users_count?: number
  permissions?: Permission[]
  created_at?: string | null
  updated_at?: string | null
}

export interface User {
  id: number
  name: string
  email: string
  is_active: boolean
  role_id: number
  role?: Role
  created_at?: string | null
  updated_at?: string | null
}

export interface Player {
  id: number
  external_id: number
  name: string
  position: string | null
  shirt_number: number | null
  date_of_birth: string | null
  nationality: string | null
  teams?: Team[]
}

export interface Team {
  id: number
  external_id: number
  name: string
  short_name: string | null
  tla: string | null
  crest_url: string | null
  address: string | null
  website: string | null
  founded: number | null
  club_colors: string | null
  venue: string | null
  players_count?: number
  competitions?: Competition[]
  players?: Player[]
}

export interface Competition {
  id: number
  external_id: number | null
  code: string
  name: string
  type: string | null
  emblem_url: string | null
  area_name: string | null
  area_code: string | null
  current_season_start: string | null
  current_season_end: string | null
  last_synced_at: string | null
  is_imported: boolean
  teams_count?: number
  teams?: Team[]
}

export interface ImportJobStatus {
  id: number
  competition_code: string
  status: 'queued' | 'processing' | 'completed' | 'failed'
  attempts: number
  error_message: string | null
  available_at: string | null
  finished_at: string | null
  created_at: string | null
}
