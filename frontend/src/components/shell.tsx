import { useState } from 'react'
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom'
import { useMutation } from '@tanstack/react-query'
import { BarChart3, Bot, Building2, CalendarDays, ChevronDown, ChevronLeft, ChevronRight, CircleHelp, Code2, CreditCard, FileText, Globe2, Home, Image, Layers3, LayoutTemplate, LogOut, Megaphone, Menu, MessagesSquare, Moon, PlugZap, Settings2, ShieldCheck, Sparkles, Sun, Users, WandSparkles, X, type LucideIcon } from 'lucide-react'
import { api } from '../lib/api'
import { errorMessage, useRetryCooldown } from '../lib/form'
import { useSession } from '../lib/session'
import { t } from '../i18n/pt-BR'
import { Alert, Button } from './ui'
import { NotificationsBell } from './notifications'
import { BillingBanner } from './billing-banner'

type NavItem = { label: string; icon: LucideIcon; to: string }
type NavGroup = { id: string; label: string; icon: LucideIcon; items: NavItem[] }
type NavSection = { title: string; entries: (NavItem | NavGroup)[] }

function sections(canDevelop: boolean, isAdmin: boolean): NavSection[] {
  const developers: NavGroup = { id: 'developers', label: t.nav.developers, icon: Code2, items: [{ label: t.nav.integrations, icon: Globe2, to: '/integracoes' }, { label: t.nav.rest, icon: Code2, to: '/desenvolvedores/api' }, { label: t.nav.mcp, icon: Bot, to: '/desenvolvedores/mcp' }, { label: t.nav.webhooks, icon: PlugZap, to: '/desenvolvedores/webhooks' }] }
  const settings: NavGroup = { id: 'settings', label: t.nav.settings, icon: Settings2, items: [{ label: t.nav.organization, icon: Building2, to: '/configuracoes/organizacao' }, { label: t.workspaces.title, icon: Layers3, to: '/configuracoes/workspaces' }, { label: t.nav.team, icon: Users, to: '/configuracoes/equipe' }, { label: t.nav.permissions, icon: ShieldCheck, to: '/configuracoes/permissoes' }, { label: t.nav.billing, icon: CreditCard, to: '/configuracoes/assinatura' }] }
  const admin: NavGroup = { id: 'admin', label: t.admin.title, icon: ShieldCheck, items: [{ label: t.admin.overview, icon: BarChart3, to: '/admin' }, { label: t.admin.organizations, icon: Building2, to: '/admin/organizacoes' }, { label: t.admin.plans, icon: CreditCard, to: '/admin/planos' }] }
  return [
    { title: t.nav.main, entries: [{ label: t.nav.overview, icon: Home, to: '/painel' }, { label: t.nav.analytics, icon: BarChart3, to: '/analytics' }] },
    { title: t.nav.manage, entries: [
      { id: 'content', label: t.nav.content, icon: FileText, items: [{ label: t.nav.posts, icon: FileText, to: '/publicacoes' }, { label: t.nav.calendar, icon: CalendarDays, to: '/calendario' }, { label: t.nav.studio, icon: WandSparkles, to: '/estudio-ia' }, { label: t.nav.media, icon: Image, to: '/midia' }, { label: t.nav.templates, icon: LayoutTemplate, to: '/templates' }] },
      { id: 'operation', label: t.nav.operation, icon: Sparkles, items: [{ label: t.nav.accounts, icon: Globe2, to: '/contas' }, { label: t.nav.brands, icon: Sparkles, to: '/marcas' }, { label: t.nav.campaigns, icon: Megaphone, to: '/campanhas' }, { label: t.nav.creators, icon: Users, to: '/creators' }] },
      { label: t.nav.board, icon: MessagesSquare, to: '/mural' },
      { label: t.automations.title, icon: Bot, to: '/automacoes' },
      ...(canDevelop ? [developers] : []),
    ] },
    { title: t.nav.system, entries: [settings, ...(isAdmin ? [admin] : [])] },
  ]
}

function isInside(path: string, to: string) { return path === to || path.startsWith(`${to}/`) }

function NavRow({ item, collapsed, onClick }: { item: NavItem; collapsed: boolean; onClick: () => void }) {
  const Icon = item.icon
  return <NavLink to={item.to} end={item.to === '/admin'} onClick={onClick} title={collapsed ? item.label : undefined} className={({ isActive }) => `nav-row ${isActive ? 'nav-active' : ''}`}><Icon size={18} aria-hidden="true" /><span className="nav-label">{item.label}</span></NavLink>
}

function SideMenu({ collapsed, onNavigate, canDevelop, isAdmin }: { collapsed: boolean; onNavigate: () => void; canDevelop: boolean; isAdmin: boolean }) {
  const { pathname } = useLocation()
  const menu = sections(canDevelop, isAdmin)
  const current = menu.flatMap((section) => section.entries).find((entry) => 'items' in entry && entry.items.some((item) => isInside(pathname, item.to)))
  // Um grupo aberto por vez; ao trocar de página volta a abrir o grupo dela.
  const [choice, setChoice] = useState<{ path: string; id: string }>()
  const openId = choice?.path === pathname ? choice.id : current && 'id' in current ? current.id : ''
  return <nav className="side-menu">{menu.map((section) => <div className="nav-group" key={section.title}><p className="nav-heading">{section.title}</p>{section.entries.map((entry) => {
    if (!('items' in entry)) return <NavRow key={entry.to} item={entry} collapsed={collapsed} onClick={onNavigate} />
    const open = openId === entry.id, Icon = entry.icon
    return <div className="nav-section" key={entry.id}>
      <button type="button" className={`nav-row nav-toggle ${entry === current ? 'nav-current' : ''}`} aria-expanded={open} aria-controls={`menu-${entry.id}`} onClick={() => setChoice({ path: pathname, id: open ? '' : entry.id })}><Icon size={18} aria-hidden="true" /><span className="nav-label">{entry.label}</span><ChevronDown size={15} className="nav-chevron" aria-hidden="true" /></button>
      <div id={`menu-${entry.id}`} className={`nav-sub ${open ? 'open' : ''}`}>{entry.items.map((item) => <NavRow key={item.to} item={item} collapsed={collapsed} onClick={onNavigate} />)}</div>
    </div>
  })}</div>)}</nav>
}

export function Shell() {
  const session = useSession()
  const location = useLocation()
  const navigate = useNavigate()
  const [collapsed, setCollapsed] = useState(false)
  const [mobileOpen, setMobileOpen] = useState(false)
  const [userOpen, setUserOpen] = useState(false)
  const [dark, setDark] = useState(false)
  const [notice, setNotice] = useState('')
  const resend = useMutation({ mutationFn: api.resendEmail, onSuccess: () => setNotice(t.shell.resent) })
  const resendCooldown = useRetryCooldown(resend.error)
  const logout = useMutation({ mutationFn: api.logout, onSuccess: () => { session.clear(); navigate('/login', { replace: true }) } })
  const greetingName = session.me?.user.name.split(' ')[0] ?? ''
  const pageTitle = location.pathname === '/painel' ? t.nav.overview : location.pathname === '/integracoes' ? t.nav.integrations : location.pathname.startsWith('/admin') ? t.admin.title : location.pathname.includes('/desenvolvedores') ? t.nav.developers : location.pathname.includes('/assinatura') ? t.billing.title : location.pathname.includes('/analytics') ? t.analytics.title : location.pathname === '/mural' ? t.nav.board : location.pathname.includes('/automacoes') ? t.automations.title : location.pathname.includes('/campanhas') ? t.campaigns.title : location.pathname.includes('/creators') ? t.creators.title : location.pathname.includes('/publicacoes') ? t.posts.title : location.pathname.includes('/calendario') ? t.calendar.title : location.pathname.includes('/estudio-ia') ? t.ai.title : location.pathname.includes('/templates') ? t.templates.title : location.pathname.includes('/perfil') ? t.profile.title : location.pathname.includes('/workspaces') ? t.workspaces.title : location.pathname.includes('/marcas') ? t.brands.title : location.pathname.includes('/contas') ? t.accounts.title : location.pathname.includes('/midia') ? t.media.title : location.pathname.includes('/equipe') ? t.team.title : location.pathname.includes('/permissoes') ? t.team.rolesTitle : location.pathname.includes('/organizacao') ? t.organization.title : t.organization.createTitle
  function switchTheme() { document.documentElement.dataset.theme = dark ? 'light' : 'dark'; setDark(!dark) }
  function changeOrganization(id: string) { if (id === 'new') { navigate('/organizacoes/nova'); return } session.selectOrganization(id); navigate('/painel') }
  return <div className={`app-layout ${collapsed ? 'is-collapsed' : ''}`}>
    {mobileOpen && <button className="mobile-scrim" aria-label={t.common.cancel} onClick={() => setMobileOpen(false)} />}
    <aside className={`sidebar ${mobileOpen ? 'mobile-open' : ''}`}>
      <div className="sidebar-top"><Link to="/painel" className="sidebar-brand" onClick={() => setMobileOpen(false)}><span className="brand-mark" aria-hidden="true" /><span className="brand-name">SocialHub <strong>AI</strong></span></Link><button className="icon-button sidebar-close" aria-label={t.common.cancel} onClick={() => setMobileOpen(false)}><X size={18} /></button></div>
      <div className="sidebar-scroll"><SideMenu collapsed={collapsed} onNavigate={() => setMobileOpen(false)} canDevelop={session.can('developers.manage')} isAdmin={Boolean(session.me?.user.is_platform_admin)} /></div>
      <div className="sidebar-bottom"><button className="nav-row collapse-button" onClick={() => setCollapsed(!collapsed)} title={collapsed ? t.nav.expand : t.nav.collapse}>{collapsed ? <ChevronRight size={18} /> : <ChevronLeft size={18} />}<span className="nav-label">{collapsed ? t.nav.expand : t.nav.collapse}</span></button><a className="sidebar-help" href="/ajuda" target="_blank" rel="noopener"><CircleHelp size={17} /><span className="nav-label">{t.nav.help}</span></a></div>
    </aside>
    <div className="app-main"><header className="topbar"><div className="topbar-start"><button className="icon-button mobile-menu" aria-label={t.nav.menu} onClick={() => setMobileOpen(true)}><Menu size={21} /></button><div className="breadcrumb"><span>{t.brand}</span><ChevronRight size={15} /><strong>{pageTitle}</strong></div></div><div className="topbar-actions"><div className="org-picker"><select aria-label={t.shell.selectOrganization} value={session.organization?.id ?? ''} onChange={(event) => changeOrganization(event.target.value)}><option value="" disabled>{t.shell.selectOrganization}</option>{session.me?.organizations.map((org) => <option key={org.id} value={org.id}>{org.name}</option>)}<option value="new">+ {t.shell.newOrganization}</option></select><ChevronDown size={15} /></div><button className="icon-button theme-button" aria-label={t.nav.theme} onClick={switchTheme}>{dark ? <Sun size={19} /> : <Moon size={19} />}</button><NotificationsBell /><div className="user-menu-wrap"><button className="user-trigger" onClick={() => setUserOpen(!userOpen)} aria-expanded={userOpen}><span className="avatar">{greetingName.charAt(0).toUpperCase()}</span><span className="user-meta"><strong>{session.me?.user.name}</strong><small>{session.organization?.role_label ?? t.nav.profile}</small></span><ChevronDown size={15} /></button>{userOpen && <div className="user-dropdown"><Link to="/configuracoes/perfil" onClick={() => setUserOpen(false)}><Users size={16} />{t.nav.profile}</Link><button onClick={() => { setUserOpen(false); logout.mutate() }} disabled={logout.isPending}><LogOut size={16} />{t.nav.logout}</button></div>}</div></div></header>
      <div className="workspace-bar"><div className="workspace-current"><span className="workspace-dot" /><span>{t.shell.workspace}</span><strong>{session.workspace?.name ?? (session.organization?.all_workspaces ? t.shell.noWorkspace : t.workspaces.noAccess)}</strong></div>{session.organization && session.organization.workspaces.length > 1 && <div className="workspace-picker"><select aria-label={t.shell.selectWorkspace} value={session.workspace?.id} onChange={(event) => { session.selectWorkspace(event.target.value); if (location.pathname.startsWith('/marcas/')) navigate('/marcas'); if (location.pathname.startsWith('/contas/')) navigate('/contas') }}>{session.organization.workspaces.map((workspace) => <option key={workspace.id} value={workspace.id}>{workspace.name}</option>)}</select><ChevronDown size={14} /></div>}</div>
      {!session.me?.user.email_verified && <div className="verification-bar"><div><strong>{t.shell.verifyTitle}</strong><span>{t.shell.verifyText} {session.me?.user.email}.</span></div><Button variant="secondary" busy={resend.isPending} disabled={resendCooldown > 0} onClick={() => resend.mutate()}>{t.shell.resend}</Button></div>}
      <BillingBanner />
      {notice && <div className="shell-notice"><Alert tone="success">{notice}</Alert></div>}{resend.error && <div className="shell-notice"><Alert>{errorMessage(resend.error)}</Alert></div>}{logout.error && <div className="shell-notice"><Alert>{errorMessage(logout.error)}</Alert></div>}
      <main className="page-content"><Outlet /></main>
    </div>
  </div>
}
