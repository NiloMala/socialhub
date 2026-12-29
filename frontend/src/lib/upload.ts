import { ApiError, ensureCsrf, renewCsrf, xsrfToken } from './api'
import type { Scope } from './modules'
import type { ApiData, ApiErrorBody, MediaAsset } from './types'

export type UploadOptions = { file: File; scope: Scope; folderId?: string | null; brandId?: string | null; altText?: string; tags?: string[]; onProgress?: (percent: number) => void }

export async function uploadMedia(options: UploadOptions, retried = false): Promise<MediaAsset> {
  await ensureCsrf()
  const body = new FormData()
  body.append('file', options.file)
  if (options.folderId) body.append('folder_id', options.folderId)
  if (options.brandId) body.append('brand_id', options.brandId)
  if (options.altText) body.append('alt_text', options.altText)
  options.tags?.forEach((tag) => body.append('tags[]', tag))
  return new Promise<MediaAsset>((resolve, reject) => {
    const xhr = new XMLHttpRequest()
    xhr.open('POST', '/api/v1/media')
    xhr.withCredentials = true
    xhr.setRequestHeader('Accept', 'application/json')
    xhr.setRequestHeader('X-XSRF-TOKEN', xsrfToken())
    xhr.setRequestHeader('X-Organization-Id', options.scope.organizationId)
    xhr.setRequestHeader('X-Workspace-Id', options.scope.workspaceId ?? '')
    xhr.upload.onprogress = (event) => { if (event.lengthComputable) options.onProgress?.(Math.round(event.loaded / event.total * 100)) }
    xhr.onerror = () => reject(new ApiError(0, '', 'Não foi possível enviar o arquivo. Confira sua conexão.'))
    xhr.onload = async () => {
      if (xhr.status === 419 && !retried) { try { await renewCsrf(); resolve(await uploadMedia(options, true)) } catch (error) { reject(error) }; return }
      if (xhr.status >= 200 && xhr.status < 300) { try { resolve((JSON.parse(xhr.responseText) as ApiData<MediaAsset>).data) } catch { reject(new ApiError(xhr.status, '', 'Resposta inválida do servidor.')) }; return }
      let detail: ApiErrorBody['error'] | undefined
      try { detail = (JSON.parse(xhr.responseText) as ApiErrorBody).error } catch {
        const jsonStart = xhr.responseText.lastIndexOf('{"error":')
        if (jsonStart >= 0) { try { detail = (JSON.parse(xhr.responseText.slice(jsonStart)) as ApiErrorBody).error } catch { /* sem corpo JSON válido */ } }
      }
      reject(new ApiError(xhr.status, detail?.code ?? '', detail?.message ?? 'Não foi possível enviar o arquivo.', detail?.fields, detail?.request_id ?? xhr.getResponseHeader('X-Request-Id') ?? '', Number(xhr.getResponseHeader('Retry-After') ?? 0)))
    }
    xhr.send(body)
  })
}
