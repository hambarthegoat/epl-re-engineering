{{-- The blue identity of the pages outside the Filament panels: colour tokens and the form primitives the Blade components (x-button, x-input, ...) render with. Shared by the guest and account layouts. --}}
<style>
        :root {
            --brand-primary: #3b82f6;
            --brand-deep: #1d4ed8;
            --brand-emphasis: #2563eb;
            --brand-on-dark: #93c5fd;
            --canvas: #f8fbff;
            --surface: #ffffff;
            --surface-sunken: #f1f5f9;
            --border: #e2e8f0;
            --ink: #0f172a;
            --ink-muted: #64748b;
            --danger: #d23a2c;
            --success: #1f9d57;
            --font-sans: 'Inter', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
            --r-md: 10px;
            --r-lg: 16px;
            --shadow-md: 0 10px 30px -12px rgba(30, 64, 175, .22);
            --shadow-lg: 0 40px 80px -32px rgba(30, 64, 175, .28);
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --canvas: #0b1220; --surface: #111a2e; --surface-sunken: #16213a;
                --border: #24324d; --ink: #e2e8f0; --ink-muted: #94a3b8;
                --brand-emphasis: #60a5fa; --brand-deep: #93c5fd;
                --shadow-md: 0 10px 30px -12px rgba(0,0,0,.5); --shadow-lg: 0 40px 80px -30px rgba(0,0,0,.6);
            }
        }

        [x-cloak] { display: none !important; }

        /* form primitives */
        .cs-label { display: block; font-weight: 500; font-size: .8125rem; color: var(--ink); margin-bottom: .1rem; }
        .cs-input {
            width: 100%; font: inherit; color: var(--ink);
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--r-md); padding: .6rem .75rem;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        .cs-input::placeholder { color: var(--ink-muted); }
        .cs-input:focus {
            outline: none; border-color: var(--brand-primary);
            box-shadow: 0 0 0 3px color-mix(in oklab, var(--brand-primary) 22%, transparent);
        }

        .cs-check { width: 1.05rem; height: 1.05rem; accent-color: var(--brand-emphasis); border-radius: 4px; }

        .cs-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: .5rem;
            font: inherit; font-weight: 600; line-height: 1; cursor: pointer; white-space: nowrap;
            padding: .65rem 1.1rem; border-radius: var(--r-md); border: 1px solid transparent;
            transition: background-color .16s ease, border-color .16s ease, transform .16s ease, box-shadow .16s ease;
        }
        .cs-btn--primary { background: var(--brand-emphasis); color: #fff; }
        .cs-btn--primary:hover { background: var(--brand-deep); transform: translateY(-1px); box-shadow: var(--shadow-md); }
        @media (prefers-color-scheme: dark) { .cs-btn--primary { color: #0b1736; } }
        .cs-btn--ghost { background: var(--surface); color: var(--ink); border-color: var(--border); }
        .cs-btn--ghost:hover { background: var(--surface-sunken); }
        .cs-btn:focus-visible { outline: 2px solid var(--brand-primary); outline-offset: 2px; }

        /* errors */
        .cs-error { margin: .3rem 0 0; font-size: .8rem; color: var(--danger); }
        .cs-errors { border: 1px solid color-mix(in oklab, var(--danger) 40%, var(--border)); background: color-mix(in oklab, var(--danger) 8%, var(--surface)); border-radius: var(--r-md); padding: .75rem .85rem; }
        .cs-errors__title { font-weight: 600; font-size: .82rem; color: var(--danger); }
        .cs-errors ul { margin: .4rem 0 0; padding-left: 1.1rem; font-size: .8rem; color: var(--danger); }

        .cs-status { border-radius: var(--r-md); background: color-mix(in oklab, var(--success) 12%, var(--surface)); color: color-mix(in oklab, var(--success) 55%, var(--ink)); font-size: .82rem; font-weight: 500; padding: .6rem .8rem; }
        .cs-btn--danger { background: var(--danger); color: #fff; }
        .cs-btn--danger:hover { background: color-mix(in oklab, var(--danger) 85%, #000); }
        .cs-btn:disabled { opacity: .6; cursor: not-allowed; transform: none; box-shadow: none; }

        :focus-visible { outline: 2px solid var(--brand-primary); outline-offset: 2px; border-radius: 6px; }
</style>
