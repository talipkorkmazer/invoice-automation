@once
    <style>
        .invoice-page {
            display: grid;
            gap: 1.5rem;
        }

        .invoice-hero {
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(148, 163, 184, 0.24);
            border-radius: 1rem;
            background:
                linear-gradient(135deg, rgba(251, 191, 36, 0.16), transparent 34%),
                linear-gradient(120deg, rgba(20, 184, 166, 0.12), transparent 44%),
                var(--hero-bg, #ffffff);
            padding: 1.25rem;
            box-shadow: 0 18px 50px rgba(15, 23, 42, 0.08);
        }

        .invoice-hero__grid {
            display: grid;
            gap: 1rem;
        }

        @media (min-width: 768px) {
            .invoice-hero {
                padding: 1.5rem;
            }

            .invoice-hero__grid {
                grid-template-columns: minmax(0, 1.25fr) minmax(18rem, 0.75fr);
                align-items: center;
            }
        }

        .invoice-eyebrow {
            color: rgb(180, 83, 9);
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .invoice-title {
            margin-top: 0.35rem;
            color: rgb(15, 23, 42);
            font-size: clamp(1.35rem, 2vw, 1.85rem);
            font-weight: 720;
            letter-spacing: 0;
            line-height: 1.15;
        }

        .invoice-subtitle {
            margin-top: 0.55rem;
            max-width: 46rem;
            color: rgb(71, 85, 105);
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .invoice-stat-grid {
            display: grid;
            gap: 0.75rem;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        @media (min-width: 1024px) {
            .invoice-stat-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        .invoice-stat {
            border: 1px solid rgba(148, 163, 184, 0.22);
            border-radius: 0.8rem;
            background: rgba(255, 255, 255, 0.76);
            padding: 0.85rem;
        }

        .invoice-stat__label {
            color: rgb(100, 116, 139);
            font-size: 0.72rem;
            font-weight: 650;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .invoice-stat__value {
            margin-top: 0.25rem;
            color: rgb(15, 23, 42);
            font-size: 1.35rem;
            font-weight: 760;
            line-height: 1;
        }

        .invoice-card-grid {
            display: grid;
            gap: 1rem;
        }

        @media (min-width: 1024px) {
            .invoice-card-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        .invoice-card {
            border: 1px solid rgba(148, 163, 184, 0.22);
            border-radius: 0.85rem;
            background: #ffffff;
            box-shadow: 0 12px 34px rgba(15, 23, 42, 0.055);
        }

        .invoice-card__header {
            display: flex;
            gap: 0.9rem;
            align-items: flex-start;
            justify-content: space-between;
            border-bottom: 1px solid rgba(226, 232, 240, 0.9);
            padding: 1rem;
        }

        .invoice-card__title-row {
            display: flex;
            min-width: 0;
            gap: 0.75rem;
            align-items: flex-start;
        }

        .invoice-card__icon {
            display: grid;
            width: 2.35rem;
            height: 2.35rem;
            flex: 0 0 auto;
            place-items: center;
            border: 1px solid rgba(217, 119, 6, 0.2);
            border-radius: 0.75rem;
            background: rgb(255, 251, 235);
            color: rgb(180, 83, 9);
        }

        .invoice-card__title {
            color: rgb(15, 23, 42);
            font-size: 1rem;
            font-weight: 720;
            letter-spacing: 0;
            line-height: 1.25;
        }

        .invoice-card__description {
            margin-top: 0.25rem;
            color: rgb(100, 116, 139);
            font-size: 0.83rem;
            line-height: 1.45;
        }

        .invoice-card__body {
            display: grid;
            gap: 0.85rem;
            padding: 1rem;
        }

        .invoice-meta {
            display: grid;
            gap: 0.65rem;
        }

        .invoice-meta__row {
            display: grid;
            gap: 0.25rem;
        }

        @media (min-width: 640px) {
            .invoice-meta__row {
                grid-template-columns: 9.5rem minmax(0, 1fr);
                gap: 1rem;
            }
        }

        .invoice-meta__label {
            color: rgb(100, 116, 139);
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .invoice-meta__value {
            min-width: 0;
            color: rgb(30, 41, 59);
            font-size: 0.88rem;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }

        .invoice-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.78rem;
        }

        .invoice-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.6rem;
            padding-top: 0.25rem;
        }

        .invoice-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            width: max-content;
            max-width: 100%;
            border-radius: 999px;
            padding: 0.28rem 0.6rem;
            font-size: 0.72rem;
            font-weight: 720;
            line-height: 1.1;
            white-space: nowrap;
        }

        .invoice-badge::before {
            width: 0.42rem;
            height: 0.42rem;
            border-radius: 999px;
            content: "";
        }

        .invoice-badge--success {
            background: rgb(236, 253, 245);
            color: rgb(4, 120, 87);
        }

        .invoice-badge--success::before {
            background: rgb(16, 185, 129);
        }

        .invoice-badge--warning {
            background: rgb(255, 251, 235);
            color: rgb(180, 83, 9);
        }

        .invoice-badge--warning::before {
            background: rgb(245, 158, 11);
        }

        .invoice-badge--danger {
            background: rgb(254, 242, 242);
            color: rgb(185, 28, 28);
        }

        .invoice-badge--danger::before {
            background: rgb(239, 68, 68);
        }

        .invoice-badge--neutral {
            background: rgb(241, 245, 249);
            color: rgb(71, 85, 105);
        }

        .invoice-badge--neutral::before {
            background: rgb(148, 163, 184);
        }

        .invoice-alert {
            border: 1px solid rgba(148, 163, 184, 0.24);
            border-radius: 0.85rem;
            background: #ffffff;
            padding: 1rem;
            color: rgb(51, 65, 85);
            font-size: 0.88rem;
            box-shadow: 0 12px 34px rgba(15, 23, 42, 0.05);
        }

        .invoice-alert--success {
            border-color: rgba(16, 185, 129, 0.28);
            background: rgb(236, 253, 245);
            color: rgb(6, 95, 70);
        }

        .invoice-alert--danger {
            border-color: rgba(239, 68, 68, 0.3);
            background: rgb(254, 242, 242);
            color: rgb(153, 27, 27);
        }

        .invoice-chip-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
        }

        .invoice-chip {
            border: 1px solid rgba(148, 163, 184, 0.28);
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.78);
            padding: 0.35rem 0.65rem;
            color: rgb(51, 65, 85);
            font-size: 0.78rem;
            font-weight: 650;
        }

        .invoice-list {
            display: grid;
            gap: 0.65rem;
        }

        .invoice-list__item {
            display: grid;
            gap: 0.7rem;
            align-items: center;
            border: 1px solid rgba(226, 232, 240, 0.95);
            border-radius: 0.75rem;
            padding: 0.8rem;
        }

        @media (min-width: 720px) {
            .invoice-list__item {
                grid-template-columns: minmax(0, 1fr) auto;
            }
        }

        .invoice-list__title {
            color: rgb(15, 23, 42);
            font-size: 0.88rem;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .invoice-list__meta {
            margin-top: 0.2rem;
            color: rgb(100, 116, 139);
            font-size: 0.78rem;
        }

        .invoice-progress {
            overflow: hidden;
            width: 100%;
            height: 0.55rem;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.22);
        }

        .invoice-progress__bar {
            height: 100%;
            border-radius: inherit;
            background: linear-gradient(90deg, rgb(20, 184, 166), rgb(245, 158, 11));
        }

        .invoice-check-list {
            display: grid;
            gap: 0.85rem;
        }

        .invoice-check {
            display: grid;
            gap: 0.8rem;
            align-items: center;
            border: 1px solid rgba(226, 232, 240, 0.95);
            border-radius: 0.78rem;
            background: #ffffff;
            padding: 0.9rem;
        }

        @media (min-width: 760px) {
            .invoice-check {
                grid-template-columns: 1fr auto;
            }
        }

        .invoice-check__title {
            color: rgb(15, 23, 42);
            font-size: 0.92rem;
            font-weight: 720;
        }

        .invoice-check__description {
            margin-top: 0.25rem;
            color: rgb(100, 116, 139);
            font-size: 0.82rem;
            line-height: 1.45;
        }

        .invoice-empty {
            border: 1px dashed rgba(148, 163, 184, 0.5);
            border-radius: 0.8rem;
            background: rgba(248, 250, 252, 0.72);
            padding: 1rem;
            color: rgb(100, 116, 139);
            font-size: 0.88rem;
            text-align: center;
        }

        .dark .invoice-hero {
            --hero-bg: rgb(17, 24, 39);
            border-color: rgba(148, 163, 184, 0.22);
            box-shadow: 0 18px 50px rgba(0, 0, 0, 0.24);
        }

        .dark .invoice-eyebrow {
            color: rgb(252, 211, 77);
        }

        .dark .invoice-title,
        .dark .invoice-stat__value,
        .dark .invoice-card__title,
        .dark .invoice-list__title,
        .dark .invoice-check__title {
            color: rgb(248, 250, 252);
        }

        .dark .invoice-subtitle,
        .dark .invoice-stat__label,
        .dark .invoice-card__description,
        .dark .invoice-meta__label,
        .dark .invoice-list__meta,
        .dark .invoice-check__description {
            color: rgb(148, 163, 184);
        }

        .dark .invoice-stat,
        .dark .invoice-card,
        .dark .invoice-alert,
        .dark .invoice-check {
            border-color: rgba(148, 163, 184, 0.22);
            background: rgb(17, 24, 39);
            box-shadow: none;
        }

        .dark .invoice-card__header {
            border-bottom-color: rgba(55, 65, 81, 0.9);
        }

        .dark .invoice-card__icon {
            border-color: rgba(245, 158, 11, 0.28);
            background: rgba(245, 158, 11, 0.12);
            color: rgb(252, 211, 77);
        }

        .dark .invoice-meta__value,
        .dark .invoice-chip {
            color: rgb(226, 232, 240);
        }

        .dark .invoice-chip {
            border-color: rgba(148, 163, 184, 0.22);
            background: rgba(30, 41, 59, 0.72);
        }

        .dark .invoice-list__item {
            border-color: rgba(55, 65, 81, 0.9);
        }

        .dark .invoice-empty {
            border-color: rgba(148, 163, 184, 0.32);
            background: rgba(15, 23, 42, 0.72);
            color: rgb(148, 163, 184);
        }
    </style>
@endonce
