import type { ApiSuccess, Page } from '@/types/api'
import { http } from './http'

/** Un envoi de 8 Mo dépasse le délai habituel sur une connexion mobile. */
export const FILE_TIMEOUT = 120_000

export const get = async <T>(url: string, params?: object): Promise<T> => (await http.get<ApiSuccess<T>>(url, { params })).data.data

export async function getPage<T>(url: string, params?: object): Promise<Page<T>> {
  const { data, meta } = (await http.get<ApiSuccess<T[]>>(url, { params })).data
  return { rows: data, total: Number(meta?.total), perPage: Number(meta?.per_page) }
}

export const post = async <T>(url: string, body?: object, timeout?: number): Promise<T> =>
  (await http.post<ApiSuccess<T>>(url, body, timeout === undefined ? {} : { timeout })).data.data

export const put = async <T>(url: string, body: object): Promise<T> => (await http.put<ApiSuccess<T>>(url, body)).data.data

export async function remove(url: string): Promise<void> {
  await http.delete(url)
}

/** Formulaire accompagné, ou non, d'un fichier. */
export async function postForm<T>(url: string, fields: Record<string, string>, file: File | null): Promise<T> {
  const body = new FormData()
  Object.entries(fields).forEach(([name, value]) => body.append(name, value))
  if (file) body.append('file', file)
  return (await http.post<ApiSuccess<T>>(url, body, { timeout: FILE_TIMEOUT })).data.data
}

/** Fichier privé ou PDF : il faut le jeton d'accès, un simple lien ne suffit pas. */
export const readBlob = async (url: string): Promise<Blob> => (await http.get<Blob>(url, { responseType: 'blob', timeout: FILE_TIMEOUT })).data

export const readFile = (id: number): Promise<Blob> => readBlob(`/files/${id}`)
