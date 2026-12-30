import { useEffect, useRef, useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { ArrowRight, BarChart3, Bot, CalendarDays, Check, ChevronDown, ClipboardCheck, Image as ImageIcon, Layers3, Menu, ShieldCheck, X } from 'lucide-react'
import { ProviderIcon } from '../components/brand-icons'
import { CyclePicker, PlanCard, type BillingCycle } from '../components/plan-card'
import { t } from '../i18n/pt-BR'
import { operations } from '../lib/operations'
import type { Plan } from '../lib/types'
import './landing-premium.css'

const copy = t.landingPremium
const resources = [
  { icon: CalendarDays, title: t.landing.featureCalendar, text: t.landing.featureCalendarText },
  { icon: ClipboardCheck, title: t.landing.featureApproval, text: t.landing.featureApprovalText },
  { icon: Layers3, title: t.landing.featureBrands, text: t.landing.featureBrandsText },
  { icon: ImageIcon, title: t.landing.featureMedia, text: t.landing.featureMediaText },
  { icon: BarChart3, title: copy.featureAnalytics, text: copy.featureAnalyticsText },
  { icon: Bot, title: copy.featureAgents, text: copy.featureAgentsText },
]

function ProductIllustration() {
  return <figure className="premium-illustration" aria-label={copy.illustrationLabel}>
    <div className="premium-product">
      <div className="premium-product-top"><span className="premium-product-mark">S</span><strong>SocialHub AI</strong><span className="premium-product-workspace">{copy.mockWorkspace}</span></div>
      <div className="premium-product-main">
        <div className="premium-product-rail" aria-hidden="true"><span className="is-active"><ClipboardCheck size={17} /></span><span><CalendarDays size={17} /></span><span><ImageIcon size={17} /></span></div>
        <div className="premium-product-content">
          <div className="premium-product-heading"><div><span className="premium-product-label">{copy.mockWorkspace}</span><strong>{copy.mockComposer}</strong></div><span className="premium-product-status">{copy.mockDraft}</span></div>
          <div className="premium-product-networks" aria-label={copy.available}><span><ProviderIcon provider="youtube" size={17} /> YouTube</span><span><ProviderIcon provider="bluesky" size={17} /> Bluesky</span><span><ProviderIcon provider="telegram" size={17} /> Telegram</span></div>
          <div className="premium-product-editor"><span>{copy.mockText}</span><strong>{copy.mockWrongPhone}</strong></div>
          <div className="premium-product-kit"><span className="premium-product-shield"><ShieldCheck size={19} /></span><div><strong>{copy.mockKitTitle}</strong><p>{copy.mockKitAlert}</p></div><span className="premium-product-fix">{copy.mockKitAction}</span></div>
          <div className="premium-product-calendar"><div><CalendarDays size={16} /><strong>{copy.mockCalendar}</strong></div><span>{copy.mockCalendarItem}</span></div>
        </div>
      </div>
    </div>
    <figcaption>{copy.illustration}</figcaption>
  </figure>
}

function NetworkGroup({ title, text, networks, tone }: { title: string; text?: string; networks: readonly { key: string; name: string }[]; tone: string }) {
  return <div className={`premium-network-group ${tone}`}><div className="premium-network-heading"><h3>{title}</h3>{text && <p>{text}</p>}</div><div className="premium-network-list">{networks.map((item) => <div className="premium-network" key={item.key}><ProviderIcon provider={item.key} size={21} /><span>{item.name}</span></div>)}</div></div>
}

function LandingPlans({ plans }: { plans: Plan[] }) {
  const [cycle, setCycle] = useState<BillingCycle>('annual')
  return <section id="planos" className="premium-plans premium-reveal"><div className="premium-container"><div className="premium-section-heading"><h2>{t.landing.plans}</h2><p>{t.plansNew.pricePerBrand}</p></div><div className="premium-plan-controls"><CyclePicker cycle={cycle} onChange={setCycle} />{cycle === 'annual' && <p className="plan-discount-note">{t.plansNew.annualDiscount}</p>}</div><div className="landing-plan-grid">{plans.map((plan) => <PlanCard key={plan.id} plan={plan} cycle={cycle} actionTo="/cadastro" />)}</div></div></section>
}

export function LandingPage() {
  const [menuOpen, setMenuOpen] = useState(false)
  const pageRef = useRef<HTMLDivElement>(null)
  const menuButtonRef = useRef<HTMLButtonElement>(null)
  const plans = useQuery({ queryKey: ['public-plans'], queryFn: operations.plans, staleTime: 60_000 })
  const visiblePlans = plans.data?.data ?? []
  useEffect(() => {
    const sections = pageRef.current?.querySelectorAll<HTMLElement>('.premium-reveal')
    if (!sections) return
    if (!('IntersectionObserver' in window)) { sections.forEach((section) => section.classList.add('is-visible')); return }
    const observer = new IntersectionObserver((entries) => { entries.forEach((entry) => { if (entry.isIntersecting) { entry.target.classList.add('is-visible'); observer.unobserve(entry.target) } }) }, { threshold: 0.08 })
    sections.forEach((section) => observer.observe(section))
    return () => observer.disconnect()
  }, [visiblePlans.length])
  const closeMenu = () => setMenuOpen(false)
  return <div className="premium-page" ref={pageRef}>
    <header className="premium-header"><div className="premium-header-inner"><Link className="premium-brand" to="/" onClick={closeMenu}><span className="brand-mark">S</span><span>SocialHub <strong>AI</strong></span></Link><button ref={menuButtonRef} className="premium-menu-toggle" type="button" aria-label={menuOpen ? copy.closeMenu : copy.menu} aria-expanded={menuOpen} aria-controls="premium-navigation" onClick={() => setMenuOpen(!menuOpen)}>{menuOpen ? <X size={22} /> : <Menu size={22} />}</button><nav id="premium-navigation" className={`premium-nav ${menuOpen ? 'is-open' : ''}`} aria-label={t.landing.nav} onKeyDown={(event) => { if (event.key === 'Escape' && menuOpen) { closeMenu(); menuButtonRef.current?.focus() } }}><div className="premium-nav-anchors"><a href="#recursos" onClick={closeMenu}>{copy.resources}</a><a href="#redes" onClick={closeMenu}>{copy.networks}</a>{visiblePlans.length > 0 && <a href="#planos" onClick={closeMenu}>{copy.plans}</a>}<a href="#duvidas" onClick={closeMenu}>{copy.questions}</a></div><div className="premium-nav-actions"><Link to="/login" onClick={closeMenu}>{t.landing.enter}</Link><Link className="button button-primary" to="/cadastro" onClick={closeMenu}>{t.landing.signup}</Link></div></nav></div></header>
    <main>
      <section className="premium-hero"><div className="premium-container premium-hero-grid"><div className="premium-hero-copy"><h1>{t.landing.title}</h1><p>{t.landing.subtitle}</p><div className="premium-hero-actions"><Link to="/cadastro" className="button button-primary">{t.landing.signup}<ArrowRight size={17} /></Link>{visiblePlans.length > 0 && <a href="#planos" className="premium-hero-secondary">{t.landing.seePlans}<ArrowRight size={16} /></a>}</div></div><ProductIllustration /></div></section>
      <section className="premium-problem premium-reveal"><div className="premium-container"><div className="premium-section-heading"><h2>{copy.problemTitle}</h2><p>{copy.problemText}</p></div><div className="premium-comparison"><div className="premium-comparison-before"><span>{copy.before}</span><p>{copy.beforeText}</p></div><div className="premium-comparison-after"><span><Check size={16} />{copy.after}</span><p>{copy.afterText}</p></div></div></div></section>
      <section className="premium-kit premium-reveal"><div className="premium-container premium-kit-grid"><div className="premium-section-heading"><h2>{t.landing.kitTitle}</h2><p>{t.landing.kitText}</p><span className="premium-kit-scope">{t.landing.kitScope}</span></div><div className="premium-kit-panel"><div className="premium-kit-panel-head"><ShieldCheck size={23} /><strong>{t.landing.kitEyebrow}</strong></div><ul>{t.landing.kitChecks.map((item, index) => <li key={item}><span className={index < 3 ? 'is-blocked' : 'is-warning'}>{index < 3 ? <X size={14} /> : <Check size={14} />}</span>{item}</li>)}</ul></div></div></section>
      <section className="premium-steps premium-reveal"><div className="premium-container"><div className="premium-section-heading"><h2>{copy.howTitle}</h2><p>{copy.howText}</p></div><ol>{copy.steps.map((step, index) => <li key={step.title}><span className="premium-step-number">0{index + 1}</span><h3>{step.title}</h3><p>{step.text}</p></li>)}</ol></div></section>
      <section id="recursos" className="premium-resources premium-reveal"><div className="premium-container"><div className="premium-section-heading"><h2>{copy.resourcesTitle}</h2><p>{copy.resourcesText}</p></div><div className="premium-feature-grid">{resources.map((feature) => <article key={feature.title}><span className="premium-feature-icon"><feature.icon size={21} /></span><h3>{feature.title}</h3><p>{feature.text}</p></article>)}</div></div></section>
      <section id="redes" className="premium-networks premium-reveal"><div className="premium-container"><div className="premium-section-heading"><h2>{t.landing.networks}</h2></div><div className="premium-network-groups"><NetworkGroup title={copy.available} networks={copy.availableNetworks} tone="is-available" /><NetworkGroup title={copy.approval} text={copy.approvalText} networks={copy.approvalNetworks} tone="is-approval" /><NetworkGroup title={copy.soon} networks={copy.soonNetworks} tone="is-soon" /></div></div></section>
      {visiblePlans.length > 0 && <LandingPlans plans={visiblePlans} />}
      <section id="duvidas" className="premium-faq premium-reveal"><div className="premium-container premium-faq-grid"><div className="premium-section-heading"><h2>{copy.faqTitle}</h2></div><div className="premium-faq-list">{copy.faq.filter((_, index) => visiblePlans.length > 0 || index >= 3).map((item) => <details key={item.question}><summary>{item.question}<ChevronDown size={18} aria-hidden="true" /></summary><p>{item.answer}</p></details>)}</div></div></section>
      <section className="premium-final premium-reveal"><div className="premium-container"><h2>{copy.finalTitle}</h2><p>{copy.finalText}</p><Link className="button button-primary" to="/cadastro">{t.landing.signup}<ArrowRight size={17} /></Link></div></section>
    </main>
    <footer className="premium-footer"><div className="premium-container premium-footer-inner"><div><Link className="premium-brand" to="/"><span className="brand-mark">S</span><span>SocialHub <strong>AI</strong></span></Link><p>{t.landing.footerText}</p></div><nav aria-label={t.landing.nav}><Link to="/termos">{t.landing.terms}</Link><Link to="/privacidade">{t.landing.privacy}</Link><a href={`mailto:${t.landing.email}`}>{t.landing.email}</a></nav></div></footer>
  </div>
}
