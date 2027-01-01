import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Check, Copy } from 'lucide-react'
import { Link } from 'react-router-dom'
import { AgentCharacter, DeskActivity, kindOf, TypingHands } from '../components/agent-character'
import { DataState, MutationNotice } from '../components/data'
import { Button, Card, Field, SelectField } from '../components/ui'
import { board, type AgentTask } from '../lib/board'
import type { Scope } from '../lib/modules'
import { useSession } from '../lib/session'
import './board.css'

const ROUTINE = 'Use a conexão SocialHub: veja os recados do mural que são seus (list_tasks), faça cada um dentro do que a sua permissão permite e encerre com complete_task, dizendo o que foi feito. Se tiver dúvida, responda no recado com reply_task. Não publique nem agende sem eu pedir.'
const STATUS = { open: 'Em aberto', done: 'Concluído', cancelled: 'Cancelado' }

function when(value: string) { return new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' }).format(new Date(value)) }

function OfficeWindow() {
  return <svg className="office-window" viewBox="0 0 320 100" aria-hidden="true">
    <rect x="4" y="4" width="312" height="90" rx="7" fill="var(--sky)" />
    <circle cx="236" cy="28" r="16" fill="var(--sun)" />
    <path fill="#fff" opacity=".74" d="M25 35a9 9 0 0 1 10-9 15 15 0 0 1 29 0q12-2 13 9zm110 12q2-8 10-7a11 11 0 0 1 21 0q8-1 10 7z" />
    <path fill="#7493c6" opacity=".35" d="M4 94V61h23V47h26v27h22V55h27v15h28V57h24v12h35V51h22v18h42V53h32V37h21v57z" />
    <path fill="#6575ae" opacity=".5" d="M4 94V75h40V62h23v17h52V67h26v14h30V65h20v15h32V58h18v16h36V66h35v28z" />
    <path stroke="var(--trim)" strokeWidth="6" d="M106 3v91M214 3v91M4 46h312" />
    <rect x="4" y="4" width="312" height="90" rx="7" stroke="var(--trim)" strokeWidth="7" fill="none" />
    <rect y="92" width="320" height="7" rx="3" fill="#b58c73" />
  </svg>
}

function Workstation({ name }: { name: string }) {
  const kind = kindOf(name)
  return <svg className="desk-table" viewBox="0 0 160 68" aria-hidden="true">
    <ellipse cx="80" cy="61" rx="76" ry="6" fill="#292547" opacity=".14" />
    <path d="M17 35h8v26h-8zm118 0h8v26h-8z" fill="#805443" />
    <rect x="5" y="28" width="150" height="13" rx="5" fill="#aa7053" />
    <rect x="5" y="27" width="150" height="8" rx="4" fill="#edb887" />
    <TypingHands kind={kind} />
    <path d="M51 6h58q4 0 3 5l-4 18H52l-4-18q-1-5 3-5" fill="#394365" />
    <rect x="47" y="28" width="66" height="4" rx="2" fill="#232c49" />
    <circle cx="80" cy="18" r="4" fill="#c6b9ff" />
    {kind === 'other' || kind === 'person' ? <g>
    <path d="M25 21Q8 17 10 7q12 0 15 14M25 21q-3-12 9-17 4 10-9 17" fill="#43997d" />
    <path d="M25 21Q15 7 22 0q9 6 3 21" fill="#79ca94" />
    <path d="M15 18h20l-3 12H18z" fill="#ce6747" />
    </g> : <DeskActivity kind={kind} />}
    <path d="M138 18q12-2 7 6l-7 2" fill="none" stroke="#ffd478" strokeWidth="3" />
    <rect x="125" y="15" width="15" height="15" rx="4" fill="#ffd478" />
  </svg>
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
    <div className="page-header"><div><h1>Mural das IAs</h1><p>Deixe um recado para um assistente. Ele lê quando você pedir ou na rotina dele, e responde aqui.</p></div></div>
    <Card className="office">
      <div className="office-wall" aria-hidden="true">
        <span className="office-lamp" />
        <OfficeWindow />
        <span className="office-lamp" />
      </div>
      {team.map((agent) => { const count = openFor(agent.name); return <div className="desk" key={agent.name}>
        <div className={`desk-person ${count ? 'desk-busy' : ''}`}><AgentCharacter name={agent.name} />{count > 0 && <span className="desk-badge">{count}</span>}</div>
        <Workstation name={agent.name} />
        <strong>{agent.name}</strong><small>{count ? `${count} ${count === 1 ? 'recado' : 'recados'} em aberto` : 'Mesa livre'}</small>
        <small className="desk-seen">{agent.last_used_at ? `Passou aqui em ${when(agent.last_used_at)}` : 'Ainda não passou aqui'}</small>
      </div> })}
      {!agents.isLoading && team.length === 0 && <p className="office-empty">Nenhum assistente conectado ainda. <Link to="/integracoes">Conectar um assistente</Link></p>}
    </Card>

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
