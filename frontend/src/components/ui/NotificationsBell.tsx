import { useId } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Bell, Check } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useAuth } from '@/lib/auth';

interface NotificationItem {
  uuid: string;
  category: string;
  title: string;
  body: string;
  read_at: string | null;
  created_at: string;
}

export function NotificationsBell() {
  const { user } = useAuth();
  const popoverId = useId();
  const qc = useQueryClient();

  const { data: items = [] } = useQuery({
    queryKey: ['notifications'],
    queryFn: () => apiRequest<NotificationItem[]>('/notifications'),
    enabled: Boolean(user),
    refetchInterval: 20000,
  });

  const markRead = useMutation({
    mutationFn: (uuid: string) => apiRequest(`/notifications/${uuid}/read`, { method: 'POST' }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['notifications'] }),
  });

  if (!user) return null;

  const unread = items.filter((n) => !n.read_at).length;

  return (
    <div className="relative">
      <button
        type="button"
        {...({ popovertarget: popoverId } as Record<string, string>)}
        aria-label={`Notifications (${unread} unread)`}
        className="relative inline-flex h-9 w-9 items-center justify-center rounded-control border border-border bg-surface-elevated text-ink-secondary hover:text-ink"
      >
        <Bell className="h-4 w-4" strokeWidth={1.6} aria-hidden="true" />
        {unread > 0 && (
          <span className="absolute -right-1 -top-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-champagne px-1 text-[10px] font-bold text-stone-900">
            {unread}
          </span>
        )}
      </button>

      <div
        id={popoverId}
        {...({ popover: 'auto' } as Record<string, string>)}
        className="w-80 rounded-card border border-border bg-surface-elevated p-0 text-ink shadow-xl"
      >
        <div className="flex items-center justify-between border-b border-border px-4 py-2.5">
          <span className="text-xs font-semibold uppercase tracking-label">Notifications</span>
          <span className="text-xs text-ink-muted tabular-nums">{unread} unread</span>
        </div>
        <div className="max-h-80 divide-y divide-border overflow-y-auto">
          {items.length === 0 ? (
            <p className="p-4 text-xs text-ink-muted">No notifications recorded yet.</p>
          ) : (
            items.map((n) => (
              <div key={n.uuid} className="flex items-start justify-between gap-2 px-4 py-3 text-xs">
                <div>
                  <div className="font-semibold text-ink">{n.title}</div>
                  <p className="mt-0.5 text-ink-secondary">{n.body}</p>
                </div>
                {!n.read_at && (
                  <button
                    type="button"
                    aria-label="Mark notification read"
                    onClick={() => markRead.mutate(n.uuid)}
                    className="shrink-0 rounded p-1 text-champagne hover:bg-surface-subtle"
                  >
                    <Check className="h-3.5 w-3.5" strokeWidth={1.8} />
                  </button>
                )}
              </div>
            ))
          )}
        </div>
      </div>
    </div>
  );
}
