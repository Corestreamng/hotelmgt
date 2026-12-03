import type { Config } from 'tailwindcss';

export default {
  content: ['./index.html', './src/**/*.{ts,tsx}'],
  darkMode: ['selector', '[data-theme="dark"]'],
  theme: {
    extend: {
      colors: {
        ivory: 'var(--color-ivory)',
        stone: {
          50: 'var(--color-stone-50)',
          100: 'var(--color-stone-100)',
          200: 'var(--color-stone-200)',
          300: 'var(--color-stone-300)',
          500: 'var(--color-stone-500)',
          700: 'var(--color-stone-700)',
          800: 'var(--color-stone-800)',
          900: 'var(--color-stone-900)',
        },
        forest: {
          DEFAULT: 'var(--color-forest)',
          deep: 'var(--color-forest-deep)',
          muted: 'var(--color-forest-muted)',
        },
        champagne: {
          DEFAULT: 'var(--color-champagne)',
          soft: 'var(--color-champagne-soft)',
          deep: 'var(--color-champagne-deep)',
        },
        surface: {
          DEFAULT: 'var(--surface-primary)',
          elevated: 'var(--surface-elevated)',
          subtle: 'var(--surface-subtle)',
          inset: 'var(--surface-inset)',
        },
        ink: {
          DEFAULT: 'var(--ink-primary)',
          secondary: 'var(--ink-secondary)',
          muted: 'var(--ink-muted)',
          inverse: 'var(--ink-inverse)',
        },
        border: {
          DEFAULT: 'var(--border-subtle)',
          strong: 'var(--border-strong)',
        },
        status: {
          success: 'var(--status-success)',
          warning: 'var(--status-warning)',
          danger: 'var(--status-danger)',
          info: 'var(--status-info)',
        },
      },
      fontFamily: {
        serif: ['"Cormorant Garamond"', 'Georgia', 'serif'],
        sans: ['"Manrope"', 'system-ui', '-apple-system', 'sans-serif'],
        mono: ['"JetBrains Mono"', 'ui-monospace', 'monospace'],
      },
      letterSpacing: {
        editorial: '0.18em',
        label: '0.12em',
      },
      borderRadius: {
        card: 'var(--radius-card)',
        control: 'var(--radius-control)',
        pill: '9999px',
      },
    },
  },
  plugins: [],
} satisfies Config;
