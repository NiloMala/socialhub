import { lazy, Suspense, useEffect } from 'react'
import { Navigate, Route, Routes, useLocation, useNavigate } from 'react-router-dom'
import { Alert, Button } from './components/ui'
import { ApiError } from './lib/api'
import { errorMessage } from './lib/form'
import { Shell } from './components/shell'
import { isUnauthenticated, useSession } from './lib/session'
import { t } from './i18n/pt-BR'
const Login = lazy(() => import('./pages/auth').then(({ Login }) => ({ default: Login })))
const Register = lazy(() => import('./pages/auth').then(({ Register }) => ({ default: Register })))
const ForgotPassword = lazy(() => import('./pages/auth').then(({ ForgotPassword }) => ({ default: ForgotPassword })))
const ResetPassword = lazy(() => import('./pages/auth').then(({ ResetPassword }) => ({ default: ResetPassword })))
const EmailVerified = lazy(() => import('./pages/auth').then(({ EmailVerified }) => ({ default: EmailVerified })))
const LegalPage = lazy(() => import('./pages/auth').then(({ LegalPage }) => ({ default: LegalPage })))
const Profile = lazy(() => import('./pages/private').then(({ Profile }) => ({ default: Profile })))
const OrganizationPage = lazy(() => import('./pages/private').then(({ OrganizationPage }) => ({ default: OrganizationPage })))
const CreateOrganization = lazy(() => import('./pages/private').then(({ CreateOrganization }) => ({ default: CreateOrganization })))
const DashboardPage = lazy(() => import('./pages/dashboard').then(({ DashboardPage }) => ({ default: DashboardPage })))
const WorkspacesPage = lazy(() => import('./pages/workspaces').then(({ WorkspacesPage }) => ({ default: WorkspacesPage })))
const BrandsPage = lazy(() => import('./pages/workspaces').then(({ BrandsPage }) => ({ default: BrandsPage })))
const BrandDetailPage = lazy(() => import('./pages/workspaces').then(({ BrandDetailPage }) => ({ default: BrandDetailPage })))
const TeamPage = lazy(() => import('./pages/team').then(({ TeamPage }) => ({ default: TeamPage })))
const PermissionsPage = lazy(() => import('./pages/team').then(({ PermissionsPage }) => ({ default: PermissionsPage })))
const InvitationPage = lazy(() => import('./pages/team').then(({ InvitationPage }) => ({ default: InvitationPage })))
const AccountsPage = lazy(() => import('./pages/accounts').then(({ AccountsPage }) => ({ default: AccountsPage })))
const AccountDetailPage = lazy(() => import('./pages/accounts').then(({ AccountDetailPage }) => ({ default: AccountDetailPage })))
const MediaPage = lazy(() => import('./pages/media').then(({ MediaPage }) => ({ default: MediaPage })))
const PostsPage = lazy(() => import('./pages/posts').then(({ PostsPage }) => ({ default: PostsPage })))
const TemplatesPage = lazy(() => import('./pages/posts').then(({ TemplatesPage }) => ({ default: TemplatesPage })))
const ComposerPage = lazy(() => import('./pages/composer').then(({ ComposerPage }) => ({ default: ComposerPage })))
const CalendarPage = lazy(() => import('./pages/calendar').then(({ CalendarPage }) => ({ default: CalendarPage })))
const IntegrationsPage = lazy(() => import('./pages/integrations').then(({ IntegrationsPage }) => ({ default: IntegrationsPage })))
const AiPage = lazy(() => import('./pages/ai').then(({ AiPage }) => ({ default: AiPage })))
const ApiKeysPage = lazy(() => import('./pages/developers').then(({ ApiKeysPage }) => ({ default: ApiKeysPage })))
const McpPage = lazy(() => import('./pages/developers').then(({ McpPage }) => ({ default: McpPage })))
const WebhooksPage = lazy(() => import('./pages/developers').then(({ WebhooksPage }) => ({ default: WebhooksPage })))
const BillingPage = lazy(() => import('./pages/billing').then(({ BillingPage }) => ({ default: BillingPage })))
const PlansPage = lazy(() => import('./pages/billing').then(({ PlansPage }) => ({ default: PlansPage })))
const AdminOverviewPage = lazy(() => import('./pages/admin').then(({ AdminOverviewPage }) => ({ default: AdminOverviewPage })))
const AdminOrganizationsPage = lazy(() => import('./pages/admin').then(({ AdminOrganizationsPage }) => ({ default: AdminOrganizationsPage })))
const AdminPlansPage = lazy(() => import('./pages/admin').then(({ AdminPlansPage }) => ({ default: AdminPlansPage })))
const AdminAuditPage = lazy(() => import('./pages/admin').then(({ AdminAuditPage }) => ({ default: AdminAuditPage })))
const AnalyticsPage = lazy(() => import('./pages/analytics').then(({ AnalyticsPage }) => ({ default: AnalyticsPage })))
const AutomationsPage = lazy(() => import('./pages/automations').then(({ AutomationsPage }) => ({ default: AutomationsPage })))
const CampaignsPage = lazy(() => import('./pages/campaigns').then(({ CampaignsPage }) => ({ default: CampaignsPage })))
const CampaignDetailPage = lazy(() => import('./pages/campaigns').then(({ CampaignDetailPage }) => ({ default: CampaignDetailPage })))
const CreatorsPage = lazy(() => import('./pages/creators').then(({ CreatorsPage }) => ({ default: CreatorsPage })))
const CreatorDetailPage = lazy(() => import('./pages/creators').then(({ CreatorDetailPage }) => ({ default: CreatorDetailPage })))
const LandingPage = lazy(() => import('./pages/landing').then(({ LandingPage }) => ({ default: LandingPage })))

function AppGate() {
  const session = useSession()
  const location = useLocation()
  const isAuthEntry = location.pathname === '/login' || location.pathname === '/cadastro'
  const isPublic = isAuthEntry || ['/', '/esqueci-senha', '/redefinir-senha', '/email-verificado', '/termos', '/privacidade', '/convite', '/planos'].includes(location.pathname)
  if (session.loading) return <div className="full-loading"><span className="brand-mark">S</span><span>{t.common.loading}</span></div>
  if (session.error && !isUnauthenticated(session.error)) return <div className="full-loading"><Alert>{errorMessage(session.error)}{session.error instanceof ApiError && session.error.status >= 500 && session.error.requestId && <small className="request-id">{t.common.request}: {session.error.requestId}</small>}</Alert><Button variant="secondary" onClick={session.refetch}>{t.common.retry}</Button></div>
  if (!session.me && !isPublic) return <Navigate to="/login" state={{ from: location.pathname + location.search }} replace />
  if (session.me && isAuthEntry) return <Navigate to="/painel" replace />
  if (session.me && session.me.organizations.length === 0 && !isPublic && location.pathname !== '/organizacoes/nova') return <Navigate to="/organizacoes/nova" replace />
  return <Suspense fallback={<div className="full-loading"><span className="brand-mark">S</span><span>{t.common.loading}</span></div>}><Routes>
    <Route path="/" element={session.me ? <Navigate to="/painel" replace /> : <LandingPage />} />
    <Route path="/login" element={<Login />} />
    <Route path="/cadastro" element={<Register />} />
    <Route path="/esqueci-senha" element={<ForgotPassword />} />
    <Route path="/redefinir-senha" element={<ResetPassword />} />
    <Route path="/email-verificado" element={<EmailVerified />} />
    <Route path="/termos" element={<LegalPage kind="terms" />} />
    <Route path="/privacidade" element={<LegalPage kind="privacy" />} />
    <Route path="/convite" element={<InvitationPage />} />
    <Route path="/planos" element={<PlansPage />} />
    <Route element={<Shell />}>
      <Route path="/painel" element={<DashboardPage />} />
      <Route path="/configuracoes/perfil" element={<Profile />} />
      <Route path="/configuracoes/organizacao" element={<OrganizationPage />} />
      <Route path="/configuracoes/workspaces" element={<WorkspacesPage />} />
      <Route path="/configuracoes/equipe" element={<TeamPage />} />
      <Route path="/configuracoes/permissoes" element={<PermissionsPage />} />
      <Route path="/configuracoes/assinatura" element={<BillingPage />} />
      <Route path="/admin" element={<AdminOverviewPage />} />
      <Route path="/admin/organizacoes" element={<AdminOrganizationsPage />} />
      <Route path="/admin/planos" element={<AdminPlansPage />} />
      <Route path="/admin/auditoria" element={<AdminAuditPage />} />
      <Route path="/marcas" element={<BrandsPage />} />
      <Route path="/marcas/:id" element={<BrandDetailPage />} />
      <Route path="/contas" element={<AccountsPage />} />
      <Route path="/contas/:id" element={<AccountDetailPage />} />
      <Route path="/midia" element={<MediaPage />} />
      <Route path="/publicacoes" element={<PostsPage />} />
      <Route path="/publicacoes/nova" element={<ComposerPage />} />
      <Route path="/publicacoes/:id" element={<ComposerPage />} />
      <Route path="/templates" element={<TemplatesPage />} />
      <Route path="/calendario" element={<CalendarPage />} />
      <Route path="/analytics" element={<AnalyticsPage />} />
      <Route path="/automacoes" element={<AutomationsPage />} />
      <Route path="/campanhas" element={<CampaignsPage />} />
      <Route path="/campanhas/:id" element={<CampaignDetailPage />} />
      <Route path="/creators" element={<CreatorsPage />} />
      <Route path="/creators/:id" element={<CreatorDetailPage />} />
      <Route path="/integracoes" element={<IntegrationsPage />} />
      <Route path="/estudio-ia" element={<AiPage />} />
      <Route path="/desenvolvedores/api" element={<ApiKeysPage />} />
      <Route path="/desenvolvedores/mcp" element={<McpPage />} />
      <Route path="/desenvolvedores/webhooks" element={<WebhooksPage />} />
      <Route path="/organizacoes/nova" element={<CreateOrganization />} />
    </Route>
    <Route path="*" element={<div className="not-found"><h1>{t.errors.notFound}</h1><p>{t.errors.notFoundText}</p><Button onClick={() => window.location.assign('/painel')}>{t.auth.goDashboard}</Button></div>} />
  </Routes></Suspense>
}

export function App() {
  const navigate = useNavigate()
  const location = useLocation()
  const session = useSession()
  useEffect(() => {
    const unauthorized = () => {
      session.clear()
      if (location.pathname !== '/login') navigate('/login', { replace: true, state: { from: location.pathname + location.search } })
    }
    window.addEventListener('socialhub:unauthenticated', unauthorized)
    return () => window.removeEventListener('socialhub:unauthenticated', unauthorized)
  }, [navigate, location.pathname, location.search, session])
  return <AppGate />
}
