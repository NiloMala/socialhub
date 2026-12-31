import { useEffect, useRef, useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { ArrowRight, BarChart3, Bot, CalendarDays, Check, ChevronDown, ClipboardCheck, Image as ImageIcon, Layers3, Menu, ShieldCheck, X } from 'lucide-react'
import { ProviderIcon } from '../components/brand-icons'
import { CyclePicker, PlanCard, type BillingCycle } from '../components/plan-card'
import { t } from '../i18n/pt-BR'
import { operations } from '../lib/operations'
import type { Plan } from '../lib/types'
import demoVideo from '../assets/demo-celular.mp4'
import demoPoster from '../assets/telas/painel.jpg'
import './landing-premium.css'

import chatGPT from '../assets/assistants/openai.svg'
import claude from '../assets/assistants/claude-color.svg'
import muse from '../assets/assistants/muse-color.svg'
import gemini from '../assets/assistants/gemini-color.svg'

const assistantLogos = { ChatGPT: chatGPT, Claude: claude, Muse: muse, Gemini: gemini }
const copy = t.landingPremium
const resources = [
  { icon: CalendarDays, title: t.landing.featureCalendar, text: t.landing.featureCalendarText },
  { icon: ClipboardCheck, title: t.landing.featureApproval, text: t.landing.featureApprovalText },
  { icon: Layers3, title: t.landing.featureBrands, text: t.landing.featureBrandsText },
  { icon: ImageIcon, title: t.landing.featureMedia, text: t.landing.featureMediaText },
  { icon: BarChart3, title: copy.featureAnalytics, text: copy.featureAnalyticsText },
  { icon: Bot, title: copy.featureAgents, text: copy.featureAgentsText },
]

function HeroVideo() {
  const videoRef = useRef<HTMLVideoElement>(null)
  const [reducedMotion, setReducedMotion] = useState(() => window.matchMedia('(prefers-reduced-motion: reduce)').matches)
  useEffect(() => {
    const preference = window.matchMedia('(prefers-reduced-motion: reduce)')
    const update = () => setReducedMotion(preference.matches)
    preference.addEventListener('change', update)
    return () => preference.removeEventListener('change', update)
  }, [])
  useEffect(() => {
    const video = videoRef.current
    if (!video) return
    if (reducedMotion) { video.pause(); video.currentTime = 0 }
    else void video.play().catch(() => {})
  }, [reducedMotion])
  return <div className="hero-video"><video ref={videoRef} src={demoVideo} poster={demoPoster} autoPlay={!reducedMotion} muted loop playsInline controls={reducedMotion} preload="metadata" aria-label={copy.demoDescription} onLoadedData={(event) => { if (reducedMotion) { event.currentTarget.pause(); event.currentTarget.currentTime = 0 } }} /></div>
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
    <header className="premium-header"><div className="premium-header-inner"><Link className="premium-brand" to="/" onClick={closeMenu}><span className="brand-mark" aria-hidden="true" /><span>SocialHub <strong>AI</strong></span></Link><button ref={menuButtonRef} className="premium-menu-toggle" type="button" aria-label={menuOpen ? copy.closeMenu : copy.menu} aria-expanded={menuOpen} aria-controls="premium-navigation" onClick={() => setMenuOpen(!menuOpen)}>{menuOpen ? <X size={22} /> : <Menu size={22} />}</button><nav id="premium-navigation" className={`premium-nav ${menuOpen ? 'is-open' : ''}`} aria-label={t.landing.nav} onKeyDown={(event) => { if (event.key === 'Escape' && menuOpen) { closeMenu(); menuButtonRef.current?.focus() } }}><div className="premium-nav-anchors"><a href="#recursos" onClick={closeMenu}>{copy.resources}</a><a href="#redes" onClick={closeMenu}>{copy.networks}</a>{visiblePlans.length > 0 && <a href="#planos" onClick={closeMenu}>{copy.plans}</a>}<a href="#duvidas" onClick={closeMenu}>{copy.questions}</a></div><div className="premium-nav-actions"><Link to="/login" onClick={closeMenu}>{t.landing.enter}</Link><Link className="button button-primary" to="/cadastro" onClick={closeMenu}>{t.landing.signup}</Link></div></nav></div></header>
    <main>
      <section className="premium-hero"><div className="premium-container premium-hero-grid"><div className="premium-hero-copy"><h1>{t.landing.title}</h1><p>{t.landing.subtitle}</p><div className="premium-hero-actions"><Link to="/cadastro" className="button button-primary">{t.landing.signup}<ArrowRight size={17} /></Link>{visiblePlans.length > 0 && <a href="#planos" className="premium-hero-secondary">{t.landing.seePlans}<ArrowRight size={16} /></a>}</div></div><HeroVideo /></div></section>
      <section className="premium-problem premium-reveal"><div className="premium-container"><div className="premium-section-heading"><h2>{copy.problemTitle}</h2><p>{copy.problemText}</p></div><div className="premium-comparison"><div className="premium-comparison-before"><span>{copy.before}</span><p>{copy.beforeText}</p></div><div className="premium-comparison-after"><span><Check size={16} />{copy.after}</span><p>{copy.afterText}</p></div></div></div></section>
      <section className="premium-kit premium-reveal"><div className="premium-container premium-kit-grid"><div className="premium-section-heading"><h2>{t.landing.kitTitle}</h2><p>{t.landing.kitText}</p><span className="premium-kit-scope">{t.landing.kitScope}</span></div><div className="premium-kit-panel"><div className="premium-kit-panel-head"><ShieldCheck size={23} /><strong>{t.landing.kitEyebrow}</strong></div><ul>{t.landing.kitChecks.map((item, index) => <li key={item}><span className={index < 3 ? 'is-blocked' : 'is-warning'}>{index < 3 ? <X size={14} /> : <Check size={14} />}</span>{item}</li>)}</ul></div></div></section>
      <section className="premium-steps premium-reveal"><div className="premium-container"><div className="premium-section-heading"><h2>{copy.howTitle}</h2><p>{copy.howText}</p></div><ol>{copy.steps.map((step, index) => <li key={step.title}><span className="premium-step-number">0{index + 1}</span><h3>{step.title}</h3><p>{step.text}</p></li>)}</ol></div></section>
      <section id="recursos" className="premium-resources premium-reveal"><div className="premium-container"><div className="premium-section-heading"><h2>{copy.resourcesTitle}</h2><p>{copy.resourcesText}</p></div><div className="premium-feature-grid">{resources.map((feature) => <article key={feature.title}><span className="premium-feature-icon"><feature.icon size={21} /></span><h3>{feature.title}</h3><p>{feature.text}</p></article>)}</div></div></section>
      <section className="premium-agents premium-reveal">
        <div className="premium-container">
          <div className="premium-section-heading">
            <h2>{copy.agentsTitle}</h2>
            <p>{copy.agentsSubtitle}</p>
          </div>
          <ul className="assistant-list">
            {copy.assistants.map(({ name, testing }) => (
              <li key={name}>
                <img src={assistantLogos[name]} alt="" width={26} height={26} />
                <strong>{name}</strong>
                <small className={testing ? 'is-testing' : undefined}>
                  {testing ? copy.testing : copy.ready}
                </small>
              </li>
            ))}
          </ul>
          <ol className="assistant-steps">
            {copy.agentsSteps.map((step) => <li key={step}>{step}</li>)}
          </ol>
          <p className="assistant-note">{copy.agentsNote}</p>
        </div>
      </section>
      <section id="redes" className="premium-networks premium-reveal"><div className="premium-container"><div className="premium-section-heading"><h2>{t.landing.networks}</h2></div><div className="premium-network-groups"><NetworkGroup title={copy.available} networks={copy.availableNetworks} tone="is-available" /><NetworkGroup title={copy.approval} text={copy.approvalText} networks={copy.approvalNetworks} tone="is-approval" /><NetworkGroup title={copy.soon} networks={copy.soonNetworks} tone="is-soon" /></div></div></section>
      {visiblePlans.length > 0 && <LandingPlans plans={visiblePlans} />}
      <section id="duvidas" className="premium-faq premium-reveal"><div className="premium-container premium-faq-grid"><div className="premium-section-heading"><h2>{copy.faqTitle}</h2></div><div className="premium-faq-list">{copy.faq.filter((_, index) => visiblePlans.length > 0 || index >= 3).map((item) => <details key={item.question}><summary>{item.question}<ChevronDown size={18} aria-hidden="true" /></summary><p>{item.answer}</p></details>)}</div></div></section>
      <section className="premium-final premium-reveal"><div className="premium-container"><h2>{copy.finalTitle}</h2><p>{copy.finalText}</p><Link className="button button-primary" to="/cadastro">{t.landing.signup}<ArrowRight size={17} /></Link></div></section>
    </main>
    <footer className="premium-footer"><div className="premium-container premium-footer-inner"><div><Link className="premium-brand" to="/"><span className="brand-mark" aria-hidden="true" /><span>SocialHub <strong>AI</strong></span></Link><p>{t.landing.footerText}</p></div><nav aria-label={t.landing.nav}><a href="/ajuda">{t.nav.help}</a><a href="/termos">{t.landing.terms}</a><a href="/privacidade">{t.landing.privacy}</a><a href={`mailto:${t.landing.email}`}>{t.landing.email}</a></nav></div></footer>
  </div>
}
