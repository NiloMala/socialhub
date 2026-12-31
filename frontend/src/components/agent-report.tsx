import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import type { Scope } from '../lib/modules'
import { operations } from '../lib/operations'
import { AgentIcon } from './agent-icon'

const thisMonth = () => new Date().toLocaleDateString('en-CA').slice(0, 7)

/** Quanto os assistentes prepararam e quanto foi aproveitado no mês. */
export function AgentReport({ scope }: { scope: Scope }) {
  const [month, setMonth] = useState(thisMonth)
  const query = useQuery({
    queryKey: ['agent-report', scope.organizationId, scope.workspaceId, month],
    queryFn: () => operations.agentReport(scope, month),
    enabled: Boolean(month),
  })
  const agents = query.data?.data.agents ?? []

  return <section className="card settings-card agent-report">
    <div className="section-heading"><h2>Trabalho dos assistentes de IA</h2></div>
    <div className="field"><label htmlFor="agent-month">Mês</label><input id="agent-month" type="month" value={month} onChange={(event) => setMonth(event.target.value)} /></div>
    {query.isError && <p className="field-help" role="alert">{query.error.message}</p>}
    {query.isSuccess && !agents.length && <p className="field-help">Nenhuma publicação criada por assistente neste mês.</p>}
    {agents.map((agent) => <div className="resource-row" key={agent.name}>
      <div className="resource-icon"><AgentIcon name={agent.name} prefix="" /></div>
      <div className="resource-main">
        <strong>{agent.name} preparou {agent.created} {agent.created === 1 ? 'publicação' : 'publicações'}; {agent.published + agent.approved} {agent.published + agent.approved === 1 ? 'foi aproveitada' : 'foram aproveitadas'}</strong>
        <span>Publicadas: {agent.published} · Aprovadas ou agendadas: {agent.approved} · Aguardando: {agent.waiting} · Devolvidas para ajuste: {agent.returned} · Canceladas ou com falha: {agent.discarded}</span>
      </div>
    </div>)}
    <p className="field-help">Conta as publicações criadas no mês. As excluídas não entram.</p>
  </section>
}
