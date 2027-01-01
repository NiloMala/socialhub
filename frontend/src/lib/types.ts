export type Ulid = string
export type IsoDate = string
export type Locale = 'pt_BR' | 'en' | 'es'
export type Role = 'owner' | 'admin' | 'marketing_manager' | 'social_media' | 'designer' | 'editor' | 'analyst' | 'approver' | 'creator' | 'client' | 'ai_agent'
export type Permission = 'organization.view' | 'organization.update' | 'members.view' | 'members.manage' | 'workspaces.view' | 'workspaces.manage' | 'brands.view' | 'brands.manage' | 'accounts.view' | 'accounts.manage' | 'media.view' | 'media.manage' | 'posts.view' | 'posts.create' | 'posts.approve' | 'posts.schedule' | 'posts.publish' | 'campaigns.view' | 'campaigns.manage' | 'automations.manage' | 'analytics.view' | 'billing.manage' | 'developers.manage' | 'audit.view'

export interface User {
  id: Ulid
  name: string
  email: string
  email_verified: boolean
  locale: Locale
  timezone: string
  is_platform_admin: boolean
  created_at: IsoDate
}
export interface WorkspaceSummary { id: Ulid; name: string; slug: string }
export interface OrganizationMembership {
  id: Ulid
  name: string
  slug: string
  role: Role
  role_label: string
  permissions: Permission[]
  all_workspaces: boolean
  workspaces: WorkspaceSummary[]
}
export interface Me { user: User; organizations: OrganizationMembership[] }
export interface Organization {
  id: Ulid
  name: string
  slug: string
  timezone: string
  created_at: IsoDate
}
export interface ApiData<T> { data: T }
export interface ApiList<T> { data: T[]; meta: { page: number; per_page: number; total: number; last_page: number } }
export interface ApiErrorBody { error: { code: string; message: string; fields?: Record<string, string[]>; request_id: string } }

export interface Workspace { id: Ulid; name: string; slug: string; brands_count: number; created_at: IsoDate }
export interface Brand { id: Ulid; workspace_id: Ulid; name: string; description: string | null; website: string | null; created_at: IsoDate; updated_at: IsoDate }
export interface BrandKit {
  whatsapp_number?: string | null
  brand_id: Ulid
  institutional_description: string | null
  target_audience: string | null
  tone_of_voice: string | null
  differentials: string[]
  products: { name: string; description: string | null; price?: string | null }[]
  colors: { name: string | null; hex: string }[]
  fonts: { name: string; usage: 'heading' | 'body' | 'accent' | null }[]
  recommended_words: string[]
  forbidden_words: string[]
  approved_examples: { title: string | null; content: string }[]
  logo: MediaAsset | null
  references: MediaAsset[]
  updated_at: IsoDate | null
}
export type BrandKitInput = Omit<BrandKit, 'brand_id' | 'logo' | 'references' | 'updated_at'> & { logo_media_id?: Ulid | null; reference_media_ids?: Ulid[] }

export interface RoleInfo { value: Role; label: string; permissions: Permission[]; assignable: boolean }
export interface Member { id: Ulid; user: { id: Ulid; name: string; email: string }; role: Role; role_label: string; all_workspaces: boolean; workspace_ids: Ulid[]; is_you: boolean; joined_at: IsoDate }
export interface Invitation { id: Ulid; email: string; role: Role; role_label: string; all_workspaces: boolean; workspace_ids: Ulid[]; expired: boolean; expires_at: IsoDate; created_at: IsoDate }
export interface UserSession { id: string; ip_address: string | null; user_agent: string | null; last_active_at: IsoDate; current: boolean }
export interface InvitationLookup { organization_name: string; email: string; role_label: string; account_exists: boolean }

export type ProviderKey = 'bluesky' | 'instagram' | 'facebook' | 'tiktok' | 'youtube' | 'linkedin' | 'threads' | 'pinterest' | 'google_business' | 'telegram'
export type Capability = 'text' | 'images' | 'video' | 'carousel' | 'stories' | 'reels' | 'shorts' | 'scheduling' | 'metrics' | 'comments' | 'direct_messages' | 'webhooks'
export type CapabilityStatus = 'supported' | 'planned' | 'unsupported' | 'unknown'
export interface SocialProvider { key: ProviderKey; name: string; available: boolean; auth_method: 'app_password' | 'bot_token' | 'oauth' | null; capabilities: Record<Capability, CapabilityStatus>; limits: { text_max_graphemes: number; text_max_bytes: number; images_max: number; image_max_bytes: number } | null }
export type AccountStatus = 'connected' | 'expired' | 'disconnected'
export interface SocialAccount { id: Ulid; workspace_id: Ulid; brand_id: Ulid | null; board_id: string | null; provider: ProviderKey; external_id: string; username: string; display_name: string | null; avatar_url: string | null; profile_url: string; auth_method: 'app_password' | 'bot_token' | 'oauth'; status: AccountStatus; responsible_user_id: Ulid | null; connected_at: IsoDate; last_verified_at: IsoDate | null }
export interface PinterestBoard { id: string; name: string }

export interface MediaAsset { id: Ulid; name: string; kind: 'image' | 'video'; mime: string; size: number; width: number | null; height: number | null; alt_text: string | null; tags: string[]; is_favorite: boolean; folder_id: Ulid | null; brand_id: Ulid | null; duplicate_of: Ulid | null; url: string; thumbnail_url: string | null; created_at: IsoDate }
export interface MediaFolder { id: Ulid; name: string; assets_count: number }
export interface MediaUsage { used_bytes: number; quota_bytes: number; count: number }

export type PostStatus = 'draft' | 'pending_approval' | 'approved' | 'scheduled' | 'queued' | 'processing' | 'published' | 'partially_published' | 'failed' | 'cancelled'
export interface PostTarget { tracking?: { url: string; clicks: number } | null; id: Ulid; account_id: Ulid; account: { provider: ProviderKey; username: string; display_name?: string | null; avatar_url: string | null }; text: string | null; status: PostStatus; external_url: string | null; error_code: string | null; error_message: string | null; attempts: number; published_at: IsoDate | null }
export interface Post { whatsapp?: { message: string } | null; format: 'feed' | 'story'; id: Ulid; brand_id: Ulid | null; title: string | null; text: string; link: string | null; utm: { source?: string; medium?: string; campaign?: string } | null; status: PostStatus; scheduled_at: IsoDate | null; published_at: IsoDate | null; created_by: Ulid | null; agent_name: string | null; created_at: IsoDate; updated_at: IsoDate; media: MediaAsset[]; targets: PostTarget[] }
export interface PostInput { whatsapp?: { message: string } | null; format: 'feed' | 'story'; brand_id: Ulid | null; title: string | null; text: string; link: string | null; utm: { source?: string; medium?: string; campaign?: string } | null; media_ids: Ulid[]; targets: { account_id: Ulid; text: string | null }[] }
export interface TargetValidation { target_id: Ulid; account_id: Ulid; errors: string[]; warnings: string[] }
export interface PostEvent { id: Ulid; type: string; message: string | null; target_id: Ulid | null; user_id: Ulid | null; created_at: IsoDate }
export interface ContentTemplate { id: Ulid; name: string; text: string }

export interface Dashboard {
  period: { from: IsoDate; to: IsoDate }
  accounts: { connected: number; expired: number }
  posts: { published: number; scheduled: number; pending_approval: number; failed: number; drafts: number }
  by_provider: { provider: ProviderKey; published: number; failed: number }[]
  upcoming: { id: Ulid; title: string | null; text: string; scheduled_at: IsoDate }[]
  activity: { post_id: Ulid; type: string; message: string | null; created_at: IsoDate }[]
  alerts: { type: 'account_expired'; account_id: Ulid; message: string }[]
  storage_used_bytes: number | null
  metrics: Record<'reach' | 'impressions' | 'engagement' | 'followers_growth' | 'clicks' | 'conversions' | 'revenue', number | null>
}
export interface Notification { id: Ulid; type: string; title: string; body: string | null; link: string | null; workspace_id: Ulid | null; read: boolean; created_at: IsoDate }

export type AiKind = 'caption' | 'ideas' | 'script' | 'rewrite' | 'hashtags' | 'translation'
export type AiProvider = 'claude' | 'gpt' | 'muse' | 'gemini'
export type ImageFormat = 'square' | 'portrait' | 'story' | 'landscape'
export interface AiImage { id: Ulid; media: { id: Ulid; name: string; url: string } }
export interface AiStatus { configured: boolean; providers: { id: AiProvider; configured: boolean; own_key: boolean }[]; images: { configured: boolean; formats: ImageFormat[] }; kinds: AiKind[]; usage: { period_start: IsoDate; limit: number; used: number; remaining: number; input_tokens: number; output_tokens: number } }
export interface AiGeneration { id: Ulid; brand_id: Ulid; kind: AiKind; input: Record<string, unknown>; variants: { text: string; hashtags: string[]; characters: number; over_limit: boolean; forbidden_words: string[] }[]; created_at: IsoDate }

export interface ApiKey { id: Ulid; name: string; prefix: string; all_workspaces: boolean; workspaces: { id: Ulid; name: string }[]; scopes: Permission[]; created_at: IsoDate; last_used_at: IsoDate | null; expires_at: IsoDate | null; revoked_at: IsoDate | null }
export interface ApiKeyList { data: ApiKey[]; scopes: Permission[] }
export interface ApiKeyCreated extends ApiKey { token: string }
export interface Webhook { id: Ulid; url: string; events: string[]; active: boolean; created_at: IsoDate }
export interface WebhookList { data: Webhook[]; events: string[] }
export interface WebhookCreated extends Webhook { secret: string }
export interface WebhookDelivery { id: Ulid; event: string; status: 'pending' | 'sending' | 'delivered' | 'failed'; attempts: number; response_code: number | null; error: string | null; created_at: IsoDate; next_attempt_at: IsoDate | null; delivered_at: IsoDate | null }

export type PlanLimits = Record<'workspaces' | 'brands' | 'social_accounts' | 'members' | 'posts_per_month' | 'storage_mb' | 'ai_generations' | 'api_keys', number | null>
export interface Plan { id: Ulid; slug: string; name: string; description: string | null; price_cents: number | null; annual_price_cents: number | null; currency: string; public: boolean; per_brand: boolean; position: number; limits: PlanLimits; features: { kit?: 'words' | 'full'; api_publish?: boolean; webhooks?: boolean } | null }
export interface Billing { plan: Plan | null; subscription: { status: 'trialing' | 'active' | 'past_due' | 'canceled'; blocked: boolean; cycle: 'monthly' | 'annual' | null; brands: number | null; trial_ends_at: IsoDate | null; current_period_end: IsoDate | null; grace_ends_at: IsoDate | null } | null; billing_enabled: boolean; usage: Record<string, { used?: number; limit?: number | null }> }
export interface BillingQuote { cycle: 'monthly' | 'annual'; brands: number; amount_cents: number; discount_percent: number }
export interface AdminOverview { organizations: number; users: number; subscriptions: Record<string, number>; mrr_cents: number | null; social_accounts_connected: number | null; publications_published_month: number | null; publications_failed_month: number | null; success_rate: number | null; ai_cost_usd_month: number | null; storage_bytes: number | null; queue_pending: number | null; queue_failed: number | null; webhooks_failed_month: number | null }
export interface AdminOrganization { id: Ulid; name: string; created_at: IsoDate; plan: { id: Ulid; slug: string; name: string } | null; subscription: Billing['subscription']; members: number; social_accounts: number; storage_mb: number; ai_cost_usd_month: number }
export interface AuditLog { id: Ulid; action: string; organization_id: Ulid | null; user_id: Ulid | null; subject_type: string | null; subject_id: Ulid | null; created_at: IsoDate }
