import { useState, type ButtonHTMLAttributes, type InputHTMLAttributes, type ReactNode, type SelectHTMLAttributes } from 'react'
import { Eye, EyeOff, LoaderCircle } from 'lucide-react'
import { Slot } from '@radix-ui/react-slot'
import { Label } from '@radix-ui/react-label'
import { cva, type VariantProps } from 'class-variance-authority'
import { cn } from '../lib/utils'
import { t } from '../i18n/pt-BR'

export const buttonVariants = cva('button inline-flex items-center justify-center font-semibold', {
  variants: { variant: { primary: 'button-primary', secondary: 'button-secondary', ghost: 'button-ghost', danger: 'button-danger' } },
  defaultVariants: { variant: 'primary' },
})
type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & VariantProps<typeof buttonVariants> & { busy?: boolean; asChild?: boolean; children: ReactNode }
export function Button({ variant = 'primary', busy = false, asChild = false, className, children, disabled, ...props }: ButtonProps) {
  const Component = asChild ? Slot : 'button'
  return <Component className={cn(buttonVariants({ variant }), className)} disabled={disabled || busy} {...props}>{busy && <LoaderCircle size={16} className="spin" aria-hidden="true" />}{children}</Component>
}

type FieldProps = InputHTMLAttributes<HTMLInputElement> & { label: string; error?: string; hint?: string }
export function Field({ label, error, hint, id, className = '', type, ...props }: FieldProps) {
  const fieldId = id ?? props.name
  const [visible, setVisible] = useState(false)
  const secret = type === 'password'
  return <div className={cn('field', className)}><Label htmlFor={fieldId}>{label}</Label>{secret ? <div className="field-secret"><input id={fieldId} type={secret && visible ? 'text' : type} aria-invalid={Boolean(error)} aria-describedby={error ? `${fieldId}-error` : hint ? `${fieldId}-hint` : undefined} {...props} /><button type="button" className="field-reveal" onClick={() => setVisible((current) => !current)} aria-label={visible ? t.common.hidePassword : t.common.showPassword} title={visible ? t.common.hidePassword : t.common.showPassword} aria-controls={fieldId}>{visible ? <EyeOff size={17} aria-hidden="true" /> : <Eye size={17} aria-hidden="true" />}</button></div> : <input id={fieldId} type={secret && visible ? 'text' : type} aria-invalid={Boolean(error)} aria-describedby={error ? `${fieldId}-error` : hint ? `${fieldId}-hint` : undefined} {...props} />}{error && <p className="field-error" id={`${fieldId}-error`}>{error}</p>}{!error && hint && <p className="field-hint" id={`${fieldId}-hint`}>{hint}</p>}</div>
}

type SelectProps = SelectHTMLAttributes<HTMLSelectElement> & { label: string; error?: string; children: ReactNode }
export function SelectField({ label, error, id, children, className = '', ...props }: SelectProps) {
  const fieldId = id ?? props.name
  return <div className={cn('field', className)}><Label htmlFor={fieldId}>{label}</Label><select id={fieldId} aria-invalid={Boolean(error)} aria-describedby={error ? `${fieldId}-error` : undefined} {...props}>{children}</select>{error && <p className="field-error" id={`${fieldId}-error`}>{error}</p>}</div>
}

export function Card({ children, className = '' }: { children: ReactNode; className?: string }) { return <section className={cn('card', className)}>{children}</section> }
export function Alert({ children, tone = 'error' }: { children: ReactNode; tone?: 'error' | 'success' | 'info' }) { return <div className={`alert alert-${tone}`} role={tone === 'error' ? 'alert' : 'status'}>{children}</div> }
