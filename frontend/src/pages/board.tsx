import { useState, type CSSProperties, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { AlignLeft, ChartColumnIncreasing, Check, Clock3, Copy, ImagePlay, MessageSquareMore, MonitorPlay } from 'lucide-react'
import { Link } from 'react-router-dom'
import { AgentIcon } from '../components/agent-icon'
import { AgentCharacter, DeskLegs, kindOf } from '../components/agent-character'
import { DataState, MutationNotice } from '../components/data'
import { Button, Card, Field, SelectField } from '../components/ui'
import { board, type AgentTask, type ConnectedAgent } from '../lib/board'
import type { Scope } from '../lib/modules'
import { useSession } from '../lib/session'
import './board.css'

const ROUTINE = 'Use a conexão SocialHub: veja os recados do mural que são seus (list_tasks), faça cada um dentro do que a sua permissão permite e encerre com complete_task, dizendo o que foi feito. Se tiver dúvida, responda no recado com reply_task. Não publique nem agende sem eu pedir.'
const STATUS = { open: 'Em aberto', done: 'Concluído', cancelled: 'Cancelado' }

function when(value: string) { return new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' }).format(new Date(value)) }

const profiles = {
  muse: { role: 'Criativo de Conteúdo', icon: ImagePlay },
  claude: { role: 'Analista e Estratégico', icon: AlignLeft },
  chatgpt: { role: 'Assistente Geral', icon: ChartColumnIncreasing },
  gemini: { role: 'Multimodal e Inovador', icon: MonitorPlay },
  other: { role: 'Assistente de IA', icon: MessageSquareMore },
  person: { role: 'Sua equipe', icon: MessageSquareMore },
}

function Office({ team, openFor, loading }: {
  team: ConnectedAgent[]
  openFor: (name: string) => number
  loading: boolean
}) {
  return <section className="board-office" aria-labelledby="board-title">
    <header className="page-header">
      <MessageSquareMore className="board-symbol" aria-hidden="true" />
      <div>
        <h1 id="board-title">Mural das IAs</h1>
        <p>Deixe um recado para um assistente. Ele lê quando você pedir ou na rotina dele, e responde aqui.</p>
      </div>
    </header>
    <div className="office" style={{
      '--rows': Math.max(1, Math.ceil(team.length / 4)),
      '--mobile-rows': Math.max(1, Math.ceil(team.length / 2)),
    } as CSSProperties}>
      {team.map((agent) => {
        const count = openFor(agent.name)
        const kind = kindOf(agent.name)
        const { role, icon: Hologram } = profiles[kind]
        return <div className={`desk desk-${kind}`} key={agent.name}>
          <div className="desk-person">
            <div className="desk-hologram" aria-hidden="true"><Hologram strokeWidth={1.4} /></div>
            <AgentCharacter name={agent.name} />
          </div>
          <div className="desk-front">
            <DeskLegs kind={kind} />
            <div className="desk-info">
              <h2><AgentIcon name={agent.name} prefix="" /><span>{agent.name}</span></h2>
              <span className="desk-role">{role}</span>
              <span className={`desk-status${count ? ' desk-pending' : ''}`}>
                {count ? `${count} ${count === 1 ? 'recado' : 'recados'} em aberto` : 'Mesa livre'}
              </span>
              <small className="desk-seen">
                <Clock3 aria-hidden="true" />
                {agent.last_used_at ? `Passou aqui em ${when(agent.last_used_at)}` : 'Ainda não passou aqui'}
              </small>
            </div>
          </div>
        </div>
      })}
      {!team.length && <p className="office-empty">{loading ? 'Carregando assistentes…' :
        <>Nenhum assistente conectado ainda. <Link to="/integracoes">Conectar um assistente</Link></>}
      </p>}
    </div>
  </section>
}

function Bubble({ author, text, at }: { author: string | null; text: string; at: string }) {
  return <div className={`bubble ${author ? '' : 'bubble-person'}`}><AgentCharacter name={author} size={40} /><div className="bubble-text"><strong>{author ?? 'Sua equipe'}</strong><p>{text}</p><small>{when(at)}</small></div></div>
}

function TaskCard({ task, scope, canWrite, onChange }: { task: AgentTask; scope: Scope; canWrite: boolean; onChange: () => void }) {
  const [reply, setReply] = useState('')
  const action = useMutation({
    mutationFn: (kind: 'reply' | 'complete' | 'cancel') => kind === 'reply' ? board.reply(scope, task.id, reply) : board[kind](scope, task.id),
    onSuccess: (_, kind) => { if (kind === 'reply') setReply(''); onChange() },
  })
  const send = (event: FormEvent) => { event.preventDefault(); if (reply.trim()) action.mutate('reply') }
  return <Card className={`task task-${task.status}`}>
    <header className="task-head"><h3>{task.title}</h3><span className={`task-status task-status-${task.status}`}>{STATUS[task.status]}</span></header>
    <p className="task-meta">Para {task.assignee ?? 'quem puder'}{task.due_at ? ` · até ${when(task.due_at)}` : ''}</p>
    <div className="bubbles">
      <Bubble author={task.created_by_agent} text={task.instructions || task.title} at={task.created_at} />
      {task.messages.map((message) => <Bubble key={message.id} author={message.agent_name} text={message.body} at={message.created_at} />)}
    </div>
    <MutationNotice error={action.error} />
    {canWrite && task.status !== 'cancelled' && <form className="task-reply" onSubmit={send}>
      <input aria-label={`Responder em ${task.title}`} placeholder={task.status === 'done' ? 'Responder reabre o recado' : 'Escreva uma resposta'} value={reply} maxLength={2000} onChange={(event) => setReply(event.target.value)} />
      <Button type="submit" variant="secondary" busy={action.isPending} disabled={!reply.trim()}>Responder</Button>
      {task.status === 'open' && <><Button type="button" variant="ghost" disabled={action.isPending} onClick={() => action.mutate('complete')}>Concluir</Button><Button type="button" variant="ghost" disabled={action.isPending} onClick={() => action.mutate('cancel')}>Cancelar</Button></>}
    </form>}
  </Card>
}

const empty = { title: '', instructions: '', assignee: '', due: '' }

export function BoardPage() {
  const session = useSession()
  const client = useQueryClient()
  const scope: Scope = { organizationId: session.organization?.id ?? '', workspaceId: session.workspace?.id }
  const ready = Boolean(scope.workspaceId) && session.can('posts.view')
  const canWrite = session.can('posts.create')
  const [form, setForm] = useState(empty)
  const [copied, setCopied] = useState(false)
  const key = ['board', scope.organizationId, scope.workspaceId]
  // Os assistentes respondem de fora, então a tela se atualiza sozinha.
  const tasks = useQuery({ queryKey: [...key, 'tasks'], queryFn: () => board.tasks(scope), enabled: ready, refetchInterval: 20000 })
  const agents = useQuery({ queryKey: [...key, 'agents'], queryFn: () => board.agents(scope), enabled: ready, refetchInterval: 60000 })
  const refresh = () => { void client.invalidateQueries({ queryKey: key }) }
  const create = useMutation({
    mutationFn: () => board.create(scope, { title: form.title, instructions: form.instructions || null, assignee: form.assignee || null, due_at: form.due ? new Date(form.due).toISOString() : null }),
    onSuccess: () => { setForm(empty); refresh() },
  })
  const list = tasks.data?.data ?? []
  const team = agents.data?.data ?? []
  const openFor = (name: string) => list.filter((task) => task.status === 'open' && task.assignee === name).length
  async function copy() { await navigator.clipboard.writeText(ROUTINE); setCopied(true); setTimeout(() => setCopied(false), 2500) }

  return <div className="board">
    <Office team={team} openFor={openFor} loading={agents.isLoading} />
    {canWrite && <Card className="task-form"><form onSubmit={(event) => { event.preventDefault(); create.mutate() }}>
      <h2>Novo recado</h2>
      <Field label="O que precisa ser feito" name="title" required maxLength={120} placeholder="Revisar as legendas de segunda" value={form.title} onChange={(event) => setForm({ ...form, title: event.target.value })} />
      <div className="field"><label htmlFor="instructions">Detalhes (opcional)</label><textarea id="instructions" rows={3} maxLength={2000} value={form.instructions} onChange={(event) => setForm({ ...form, instructions: event.target.value })} /></div>
      <div className="task-form-row">
        <SelectField label="Para quem" name="assignee" value={form.assignee} onChange={(event) => setForm({ ...form, assignee: event.target.value })}><option value="">Quem puder</option>{team.map((agent) => <option key={agent.name} value={agent.name}>{agent.name}</option>)}</SelectField>
        <Field label="Prazo (opcional)" name="due" type="datetime-local" value={form.due} onChange={(event) => setForm({ ...form, due: event.target.value })} />
        <Button type="submit" busy={create.isPending} disabled={!form.title.trim()}>Deixar recado</Button>
      </div>
      <MutationNotice error={create.error} />
    </form></Card>}

    <DataState loading={tasks.isLoading} error={tasks.error} empty={list.length === 0} emptyTitle="Nenhum recado ainda" emptyText="O primeiro recado aparece aqui, como uma conversa da equipe." onRetry={() => { void tasks.refetch() }}>
      <div className="task-list">{list.map((task) => <TaskCard key={task.id} task={task} scope={scope} canWrite={canWrite} onChange={refresh} />)}</div>
    </DataState>

    <Card className="routine">
      <h2>Para o assistente ler sozinho</h2>
      <p>Crie no Claude (ou em outro assistente que tenha rotinas) uma tarefa agendada com este pedido. Nem todos têm essa função: nesses, peça na conversa.</p>
      <pre>{ROUTINE}</pre>
      <Button type="button" variant="secondary" onClick={() => { void copy() }}>{copied ? <Check size={16} /> : <Copy size={16} />}{copied ? 'Copiado' : 'Copiar pedido'}</Button>
    </Card>
  </div>
}
