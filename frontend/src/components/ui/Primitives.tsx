import React from 'react';
import clsx from 'clsx';
import { HotelImage } from './HotelImage';

type ButtonVariant = 'primary' | 'secondary' | 'outline' | 'ghost' | 'danger';
type ButtonSize = 'sm' | 'md' | 'lg';

interface ButtonProps extends React.ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: ButtonVariant;
  size?: ButtonSize;
  loading?: boolean;
}

export function Button({
  variant = 'primary',
  size = 'md',
  loading = false,
  className,
  children,
  disabled,
  type = 'button',
  ...rest
}: ButtonProps) {
  const variants: Record<ButtonVariant, string> = {
    primary: 'bg-forest text-ink-inverse hover:bg-forest-deep border border-forest',
    secondary: 'bg-champagne text-stone-900 hover:bg-champagne-deep hover:text-ivory border border-champagne',
    outline: 'bg-transparent text-ink border border-border-strong hover:bg-surface-subtle',
    ghost: 'bg-transparent text-ink-secondary hover:bg-surface-subtle hover:text-ink border border-transparent',
    danger: 'bg-status-danger text-ivory hover:opacity-90 border border-status-danger',
  };

  const sizes: Record<ButtonSize, string> = {
    sm: 'px-3 py-1.5 text-xs min-h-[34px]',
    md: 'px-4 py-2 text-sm min-h-[40px]',
    lg: 'px-6 py-3 text-sm min-h-[48px]',
  };

  return (
    <button
      type={type}
      disabled={disabled || loading}
      className={clsx(
        'inline-flex items-center justify-center gap-2 rounded-control font-medium tracking-wide transition-colors disabled:cursor-not-allowed disabled:opacity-50',
        variants[variant],
        sizes[size],
        className
      )}
      {...rest}
    >
      {loading ? 'Processing...' : children}
    </button>
  );
}

type BadgeTone = 'neutral' | 'success' | 'warning' | 'danger' | 'info' | 'champagne';

export function Badge({ tone = 'neutral', children, className }: { tone?: BadgeTone; children: React.ReactNode; className?: string }) {
  const tones: Record<BadgeTone, string> = {
    neutral: 'bg-surface-subtle text-ink-secondary border-border',
    success: 'bg-status-success/10 text-status-success border-status-success/30',
    warning: 'bg-status-warning/10 text-status-warning border-status-warning/30',
    danger: 'bg-status-danger/10 text-status-danger border-status-danger/30',
    info: 'bg-status-info/10 text-status-info border-status-info/30',
    champagne: 'bg-champagne/15 text-champagne-deep dark:text-champagne border-champagne/40',
  };

  return (
    <span className={clsx('inline-flex items-center gap-1 rounded-pill border px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-label', tones[tone], className)}>
      {children}
    </span>
  );
}

export function Card({ children, className }: { children: React.ReactNode; className?: string }) {
  return <div className={clsx('rounded-card border border-border bg-surface-elevated', className)}>{children}</div>;
}

export function StatTile({
  label,
  value,
  hint,
  accent,
}: {
  label: string;
  value: string | number;
  hint?: string;
  accent?: boolean;
}) {
  return (
    <div className="rounded-card border border-border bg-surface-elevated p-4">
      <div className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">{label}</div>
      <div className={clsx('mt-1.5 font-serif text-2xl xl:text-3xl font-medium tabular-nums break-words', accent ? 'text-champagne-deep dark:text-champagne' : 'text-ink')}>
        {value}
      </div>
      {hint && <div className="mt-1 text-xs text-ink-muted">{hint}</div>}
    </div>
  );
}

export function Skeleton({ className }: { className?: string }) {
  return <div aria-hidden="true" className={clsx('animate-pulse rounded-control bg-surface-inset', className)} />;
}

export function EmptyState({
  imageKey = 'empty_state_1',
  title,
  description,
  action,
}: {
  imageKey?: string;
  title: string;
  description: string;
  action?: React.ReactNode;
}) {
  return (
    <div className="flex flex-col items-center justify-center rounded-card border border-dashed border-border-strong bg-surface-subtle/40 px-6 py-12 text-center">
      <HotelImage imageKey={imageKey} className="mb-4 h-28 w-36 rounded-card opacity-90" />
      <h3 className="font-serif text-xl font-medium text-ink">{title}</h3>
      <p className="mt-1 max-w-md text-sm text-ink-muted">{description}</p>
      {action && <div className="mt-4">{action}</div>}
    </div>
  );
}

export function StatusBanner({ tone = 'info', message }: { tone?: 'info' | 'error' | 'success'; message: string }) {
  const styles = {
    info: 'border-status-info/40 bg-status-info/10 text-status-info',
    error: 'border-status-danger/40 bg-status-danger/10 text-status-danger',
    success: 'border-status-success/40 bg-status-success/10 text-status-success',
  };
  return (
    <div role={tone === 'error' ? 'alert' : 'status'} className={clsx('rounded-control border px-4 py-2.5 text-sm', styles[tone])}>
      {message}
    </div>
  );
}
