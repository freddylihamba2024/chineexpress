/** Enveloppes de réponse communes à toute l'API. */
export interface ApiSuccess<T> {
  data: T
  meta?: Record<string, unknown>
}

export interface ApiErrorBody {
  error: {
    code: string
    message: string
    fields: Record<string, string>
    request_id: string
  }
}

export interface Page<T> {
  rows: T[]
  total: number
  perPage: number
}

/** Fichier privé, à lire avec `readFile`. */
export interface PrivateFile {
  id: number
  name: string
}
