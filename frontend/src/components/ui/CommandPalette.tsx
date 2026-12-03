import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { BedDouble, CalendarCheck2, Search, UserCheck } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { ModalDialog } from './ModalDialog';

interface SearchResults {
  bookings: Array<{ id: number; uuid: string; reference: string; status: string; guest?: { first_name: string; last_name: string } }>;
  guests: Array<{ id: number; uuid: string; first_name: string; last_name: string; email: string }>;
  rooms: Array<{ id: number; uuid: string; number: string; floor: number; status: string; room_type?: { name: string } }>;
}

export function CommandPalette() {
  const [open, setOpen] = useState(false);
  const [query, setQuery] = useState('');
  const navigate = useNavigate();

  useEffect(() => {
    const handler = (e: KeyboardEvent) => {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        setOpen((prev) => !prev);
      }
    };
    window.addEventListener('keydown', handler);
    return () => window.removeEventListener('keydown', handler);
  }, []);

  const { data } = useQuery({
    queryKey: ['staff-command-search', query],
    queryFn: () => apiRequest<SearchResults>('/staff/search', { query: { q: query } }),
    enabled: open && query.trim().length >= 1,
  });

  const jump = (path: string) => {
    setOpen(false);
    setQuery('');
    navigate(path);
  };

  return (
    <>
      <button
        type="button"
        onClick={() => setOpen(true)}
        className="inline-flex items-center gap-2 rounded-control border border-border bg-surface-subtle px-3 py-1.5 text-xs text-ink-secondary hover:border-border-strong hover:text-ink"
      >
        <Search className="h-3.5 w-3.5" strokeWidth={1.6} aria-hidden="true" />
        <span>Jump to guest, room or booking</span>
        <kbd className="rounded border border-border-strong px-1.5 py-0.5 font-mono text-[10px]">Ctrl+K</kbd>
      </button>

      <ModalDialog open={open} onClose={() => setOpen(false)} title="Global Operations Search" subtitle="Find any reservation, guest profile, or room">
        <div className="space-y-4">
          <div>
            <label htmlFor="cmd-search-input" className="visually-hidden">
              Search guests, rooms, or booking reference
            </label>
            <input
              id="cmd-search-input"
              type="search"
              autoFocus
              value={query}
              onChange={(e) => setQuery(e.target.value)}
              placeholder="Type booking ref (AUR-...), guest name, or room number (301)..."
              className="w-full rounded-control border border-border-strong bg-surface px-3.5 py-2.5 text-sm text-ink"
            />
          </div>

          {data && (
            <div className="space-y-4 text-sm">
              {data.bookings.length > 0 && (
                <div>
                  <div className="mb-1.5 text-[11px] font-semibold uppercase tracking-label text-ink-muted">Bookings</div>
                  <ul className="divide-y divide-border rounded-control border border-border">
                    {data.bookings.map((b) => (
                      <li key={b.uuid}>
                        <button
                          type="button"
                          onClick={() => jump(`/staff/front-desk?booking=${b.uuid}`)}
                          className="flex w-full items-center justify-between px-3 py-2 text-left hover:bg-surface-subtle"
                        >
                          <span className="flex items-center gap-2">
                            <CalendarCheck2 className="h-4 w-4 text-champagne" strokeWidth={1.6} aria-hidden="true" />
                            <span className="font-mono text-xs">{b.reference}</span>
                            <span>
                              {b.guest?.first_name} {b.guest?.last_name}
                            </span>
                          </span>
                          <span className="text-xs uppercase text-ink-muted">{b.status}</span>
                        </button>
                      </li>
                    ))}
                  </ul>
                </div>
              )}

              {data.rooms.length > 0 && (
                <div>
                  <div className="mb-1.5 text-[11px] font-semibold uppercase tracking-label text-ink-muted">Rooms</div>
                  <ul className="divide-y divide-border rounded-control border border-border">
                    {data.rooms.map((r) => (
                      <li key={r.uuid}>
                        <button
                          type="button"
                          onClick={() => jump(`/staff/front-desk?tab=rack&room=${r.number}`)}
                          className="flex w-full items-center justify-between px-3 py-2 text-left hover:bg-surface-subtle"
                        >
                          <span className="flex items-center gap-2">
                            <BedDouble className="h-4 w-4 text-champagne" strokeWidth={1.6} aria-hidden="true" />
                            <span className="font-mono font-semibold">Room {r.number}</span>
                            <span className="text-ink-muted">{r.room_type?.name}</span>
                          </span>
                          <span className="text-xs uppercase text-ink-muted">{r.status}</span>
                        </button>
                      </li>
                    ))}
                  </ul>
                </div>
              )}

              {data.guests.length > 0 && (
                <div>
                  <div className="mb-1.5 text-[11px] font-semibold uppercase tracking-label text-ink-muted">Guests</div>
                  <ul className="divide-y divide-border rounded-control border border-border">
                    {data.guests.map((g) => (
                      <li key={g.uuid}>
                        <button
                          type="button"
                          onClick={() => jump(`/staff/front-desk?tab=guests&q=${encodeURIComponent(g.email)}`)}
                          className="flex w-full items-center justify-between px-3 py-2 text-left hover:bg-surface-subtle"
                        >
                          <span className="flex items-center gap-2">
                            <UserCheck className="h-4 w-4 text-champagne" strokeWidth={1.6} aria-hidden="true" />
                            <span>
                              {g.first_name} {g.last_name}
                            </span>
                          </span>
                          <span className="text-xs text-ink-muted">{g.email}</span>
                        </button>
                      </li>
                    ))}
                  </ul>
                </div>
              )}
            </div>
          )}

          <div className="border-t border-border pt-3 text-xs text-ink-muted">
            Quick routes:
            <div className="mt-2 flex flex-wrap gap-2">
              {[
                ['Front Desk', '/staff/front-desk'],
                ['Housekeeping', '/staff/housekeeping'],
                ['Restaurant & Kitchen', '/staff/restaurant'],
                ['Maintenance', '/staff/maintenance'],
                ['Management KPIs', '/management'],
                ['Admin Console', '/admin'],
              ].map(([label, path]) => (
                <button
                  key={path}
                  type="button"
                  onClick={() => jump(path)}
                  className="rounded-control border border-border px-2.5 py-1 hover:bg-surface-subtle"
                >
                  {label}
                </button>
              ))}
            </div>
          </div>
        </div>
      </ModalDialog>
    </>
  );
}
