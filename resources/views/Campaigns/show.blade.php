<!DOCTYPE html>
<html lang="en" style="background:var(--color-bg-base);">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $campaign['name'] }} — FestiFondo</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0;}
        body{font-family:'Instrument Sans',ui-sans-serif,system-ui,sans-serif;}
        :root{
            --color-bg-base:#0A0F1E;--color-bg-surface:#0F172A;--color-bg-elevated:#1E293B;
            --color-bg-overlay:#263347;--color-primary:#2563EB;--color-primary-hover:#1D4ED8;
            --color-primary-light:#3B82F6;--color-primary-subtle:#1E3A5F;
            --color-secondary:#0EA5E9;--color-accent:#06B6D4;
            --color-text-primary:#F8FAFC;--color-text-secondary:#94A3B8;
            --color-text-muted:#64748B;--color-text-disabled:#475569;
            --color-border:#1E293B;--color-border-subtle:#334155;
            --color-success:#10B981;--color-success-bg:#064E3B;
            --color-warning:#F59E0B;--color-warning-bg:#451A03;
            --color-error:#EF4444;--color-error-bg:#450A0A;
            --color-info:#3B82F6;--color-info-bg:#1E3A5F;
            --shadow-sm:0 1px 3px rgba(0,0,0,.4);--shadow-md:0 4px 12px rgba(0,0,0,.5);
            --shadow-lg:0 8px 24px rgba(0,0,0,.6);
            --radius-sm:4px;--radius-md:8px;--radius-lg:12px;--radius-xl:16px;--radius-full:9999px;
        }
        body{background:var(--color-bg-base);color:var(--color-text-primary);min-height:100vh;display:flex;flex-direction:column;}
        .badge{display:inline-flex;align-items:center;padding:.2rem .7rem;border-radius:var(--radius-full);font-size:.75rem;font-weight:600;text-transform:capitalize;}
        .badge-draft{background:#1e293b;color:#94a3b8;} .badge-active{background:var(--color-success-bg);color:var(--color-success);}
        .badge-completed{background:var(--color-info-bg);color:var(--color-info);} .badge-cancelled{background:var(--color-error-bg);color:var(--color-error);}
        .cards-row{display:grid;grid-template-columns:repeat(5,1fr);gap:1rem;margin-bottom:1.5rem;}
        @media(max-width:1100px){.cards-row{grid-template-columns:repeat(3,1fr);}}
        @media(max-width:700px){.cards-row{grid-template-columns:1fr 1fr;}}
        .stat-card{background:var(--color-bg-surface);border:1px solid var(--color-border);border-radius:var(--radius-xl);padding:1.1rem 1.25rem;}
        .stat-card .lbl{font-size:.72rem;color:var(--color-text-muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:.35rem;}
        .stat-card .val{font-size:1.3rem;font-weight:700;}
        .progress-bar-bg{background:var(--color-bg-overlay);border-radius:var(--radius-full);height:6px;overflow:hidden;}
        .progress-bar-fill{height:100%;border-radius:var(--radius-full);background:linear-gradient(90deg,var(--color-primary),var(--color-accent));}
        .card{background:var(--color-bg-elevated);border:1px solid var(--color-border);border-radius:var(--radius-lg);padding:1.25rem 1.5rem;margin-bottom:1.5rem;}
        .card-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:1.1rem;flex-wrap:wrap;gap:.75rem;}
        .card-title{font-size:.875rem;font-weight:700;color:var(--color-text-secondary);text-transform:uppercase;letter-spacing:.06em;}
        .data-table{width:100%;border-collapse:collapse;}
        .data-table th{text-align:left;padding:.55rem 1rem;font-size:.72rem;font-weight:600;letter-spacing:.07em;color:var(--color-text-muted);text-transform:uppercase;border-bottom:1px solid var(--color-border);}
        .data-table td{padding:.75rem 1rem;font-size:.875rem;border-bottom:1px solid var(--color-border);color:var(--color-text-secondary);vertical-align:middle;}
        .data-table tr:last-child td{border-bottom:none;} .data-table tr:hover td{background:rgba(255,255,255,.02);}
        .btn{display:inline-flex;align-items:center;gap:.3rem;padding:.4rem .85rem;border-radius:var(--radius-md);font-size:.84rem;font-weight:500;cursor:pointer;border:none;transition:all .15s;text-decoration:none;}
        .btn-primary{background:var(--color-primary);color:#fff;} .btn-primary:hover{background:var(--color-primary-hover);}
        .btn-ghost{background:transparent;color:var(--color-text-secondary);border:1px solid var(--color-border-subtle);} .btn-ghost:hover{background:var(--color-bg-elevated);}
        .btn-danger{background:transparent;color:var(--color-error);border:1px solid var(--color-error);} .btn-danger:hover{background:var(--color-error-bg);}
        .btn:disabled{opacity:.5;cursor:not-allowed;}
        .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:50;align-items:center;justify-content:center;padding:1rem;}
        .modal-overlay.open{display:flex;}
        .modal{background:var(--color-bg-elevated);border:1px solid var(--color-border-subtle);border-radius:var(--radius-xl);padding:1.75rem;width:100%;max-width:500px;box-shadow:var(--shadow-md);}
        .modal h3{font-size:1.05rem;font-weight:600;margin-bottom:1.2rem;}
        .form-group{margin-bottom:.9rem;}
        .form-group label{display:block;font-size:.8rem;font-weight:500;color:var(--color-text-secondary);margin-bottom:.3rem;}
        .form-control{width:100%;padding:.5rem .7rem;background:var(--color-bg-overlay);border:1px solid var(--color-border-subtle);border-radius:var(--radius-md);color:var(--color-text-primary);font-size:.875rem;outline:none;}
        .form-control:focus{border-color:var(--color-primary);}
        .field-error{font-size:.78rem;color:var(--color-error);margin-top:.2rem;display:none;}
        .field-error.show{display:block;}
        .alert{padding:.7rem 1rem;border-radius:var(--radius-md);font-size:.875rem;margin-bottom:.9rem;}
        .alert-error{background:var(--color-error-bg);color:var(--color-error);}
        .alert-success{background:var(--color-success-bg);color:var(--color-success);}
        .chk-list{max-height:220px;overflow-y:auto;border:1px solid var(--color-border-subtle);border-radius:var(--radius-md);padding:.4rem;}
        .chk-item{display:flex;align-items:center;gap:.6rem;padding:.35rem .5rem;border-radius:var(--radius-md);cursor:pointer;}
        .chk-item:hover{background:var(--color-bg-overlay);}
        .chk-item input[type=checkbox]{accent-color:var(--color-primary);width:14px;height:14px;}
        .chk-item label{cursor:pointer;font-size:.86rem;color:var(--color-text-secondary);}
        #toast{position:fixed;top:1.25rem;right:1.25rem;z-index:9999;padding:.75rem 1.25rem;border-radius:var(--radius-md);font-size:.875rem;font-weight:500;box-shadow:var(--shadow-lg);display:none;}
    </style>
</head>
<body>

<x-layout.app-header />

<div style="display:flex;flex:1;">
<x-layout.app-sidebar />
<x-layout.main>

    <x-ui.breadcrumb :items="[
        ['label'=>'Home',      'url'=>'/'],
        ['label'=>'Financial', 'url'=>'#'],
        ['label'=>'Campaigns', 'url'=>'/v1/financial/campaigns'],
        ['label'=>$campaign['name']],
    ]" />

    {{-- Page title --}}
    <div style="display:flex;align-items:center;gap:1rem;margin:1.5rem 0;flex-wrap:wrap;">
        <h1 style="font-size:1.5rem;font-weight:700;flex:1;">{{ $campaign['name'] }}</h1>
        <span class="badge badge-{{ $campaign['campaign_status'] }}">{{ ucfirst($campaign['campaign_status']) }}</span>
        @if($campaign['campaign_status'] === 'draft')
            <button class="btn btn-primary" id="btn-activate" onclick="activateCampaign()"
                    style="background:var(--color-success);">
                ▶ Activar campaña
            </button>
        @endif
        <a href="{{ route('campaigns.edit', $campaign['uuid']) }}" class="btn btn-ghost">Editar</a>
        @foreach([[true, 'Con mora', 'deuda y pagos separando la mora'], [false, 'Sin mora', 'solo cuotas, sin contar la mora']] as [$withPenalty, $shareLabel, $shareHint])
        <button class="btn"
            onclick="copyWhatsApp({{ $withPenalty ? 'true' : 'false' }}, this)"
            style="background:#25D366;color:#fff;gap:.4rem;"
            title="Copiar resumen para WhatsApp: {{ $shareHint }}">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
            </svg>
            {{ $shareLabel }}
        </button>
        @endforeach
        <button class="btn" onclick="copyCashSummary(this)"
            style="background:#25D366;color:#fff;gap:.4rem;"
            title="Copiar para WhatsApp: recaudado, gastos, devoluciones, apartados y lo que queda">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
            </svg>
            Resumen de caja
        </button>
    </div>

    @php
        $pct       = $campaign['target_amount'] > 0
            ? min(100, round(($campaign['collected_amount'] / $campaign['target_amount']) * 100, 1))
            : 0;
        $remaining = max(0, $campaign['target_amount'] - $campaign['collected_amount']);
        $hasTarget = $campaign['target_amount'] > 0;
    @endphp

    {{-- Stats --}}
    <div class="cards-row">
        <div class="stat-card">
            <div class="lbl">Meta</div>
            @if($hasTarget)
                <div class="val" style="color:var(--color-accent);">${{ number_format($campaign['target_amount'], 2) }}</div>
            @else
                <div class="val" style="color:var(--color-text-muted);">Sin meta</div>
            @endif
        </div>
        <div class="stat-card">
            <div class="lbl">Recaudado</div>
            <div class="val" style="color:var(--color-success);">${{ number_format($campaign['collected_amount'], 2) }}</div>
            @if($hasTarget)
                <div class="progress-bar-bg" style="margin-top:.5rem;"><div class="progress-bar-fill" style="width:{{ $pct }}%;"></div></div>
                <small style="color:var(--color-text-muted);font-size:.72rem;">{{ $pct }}%</small>
            @endif
        </div>
        <div class="stat-card">
            <div class="lbl">Devuelto</div>
            <div class="val" style="color:{{ ($refunded ?? 0) > 0 ? 'var(--color-warning)' : 'var(--color-text-muted)' }};">${{ number_format($refunded ?? 0, 2) }}</div>
            @if(($refunded ?? 0) > 0)
                <small style="color:var(--color-text-muted);font-size:.72rem;">Dinero regresado a miembros</small>
            @endif
        </div>
        <div class="stat-card">
            <div class="lbl">Falta</div>
            <div class="val" style="color:{{ $hasTarget ? 'var(--color-warning)' : 'var(--color-text-muted)' }};">{{ $hasTarget ? '$'.number_format($remaining, 2) : '—' }}</div>
        </div>
        <div class="stat-card">
            <div class="lbl">Miembros</div>
            <div class="val" style="color:var(--color-primary-light);">{{ count($members) }}</div>
        </div>
    </div>

    {{-- ── Billing & Penalty Update ──────────────────────────────────────── --}}
    @php
        $lastExec = $lastExecution ?? null;
        $ranToday = $lastExec
            && \Carbon\Carbon::parse($lastExec->execution_date)->isToday()
            && $lastExec->execution_status === 'completed';
        $isReverted = $lastExec && $lastExec->execution_status === 'reverted';
        // Se puede restablecer la última ejecución completada que creó algo
        $canRevert  = $lastExec
            && $lastExec->execution_status === 'completed'
            && ($lastExec->fees_generated + $lastExec->penalties_generated) > 0;
    @endphp
    <div style="margin-bottom:1.5rem;padding:1.25rem 1.5rem;
        background:linear-gradient(135deg,var(--color-primary-subtle),var(--color-bg-elevated));
        border:1px solid var(--color-primary);border-radius:var(--radius-lg);
        display:flex;align-items:center;justify-content:space-between;gap:1.5rem;flex-wrap:wrap;">
        <div>
            <h2 style="font-size:1rem;font-weight:700;margin-bottom:.4rem;">
                Billing &amp; Penalty Update
            </h2>
            @if($lastExec)
                <p style="font-size:.85rem;color:var(--color-text-secondary);">
                    Last run:
                    <strong style="color:var(--color-text-primary);">
                        {{ \Carbon\Carbon::parse($lastExec->execution_date)->format('M d, Y') }}
                    </strong>
                    — {{ $lastExec->fees_generated }} fees,
                    {{ $lastExec->penalties_generated }} penalties,
                    {{ $lastExec->members_processed }} members
                    @if($ranToday)
                        <span style="color:var(--color-success);font-weight:600;margin-left:.5rem;">
                            ✓ Already ran today
                        </span>
                    @endif
                    @if($isReverted)
                        <span style="color:var(--color-warning);font-weight:600;margin-left:.5rem;">
                            ↺ Restablecida (se deshicieron sus cuotas y moras)
                        </span>
                    @endif
                </p>
            @else
                <p style="font-size:.85rem;color:var(--color-text-muted);">
                    No executions recorded yet.
                </p>
            @endif
        </div>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
            @if($canRevert)
                <button class="btn btn-ghost" id="btn-revert" style="white-space:nowrap;"
                    onclick="openModal('modal-revert')"
                    title="Deshace la última actualización: borra las cuotas y moras que creó">
                    ↺ Restablecer última actualización
                </button>
            @endif
            <button class="btn btn-primary" id="btn-process" style="white-space:nowrap;" onclick="previewProcess()">
                ⟳ Actualizar Cobros y Moras
            </button>
        </div>
    </div>

    {{-- ── Members table ───────────────────────────────────────────────────── --}}
    <div class="card">
        <div class="card-header">
            <span class="card-title">Enrolled Members</span>
            <button class="btn btn-primary" onclick="openAddModal()">+ Add Member</button>
        </div>

        <div id="members-alert" style="display:none;" class="alert alert-success"></div>

        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>CI / ID</th>
                        <th>Full Name</th>
                        <th>Fees Pending</th>
                        <th>Penalties</th>
                        <th>Total Balance</th>
                        <th>Paid in Campaign</th>
                        <th>Devuelto</th>
                        <th>Penalties Paid</th>
                        <th>Last Payment</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($members as $m)
                @php
                    $hasDebt = ($m['total_balance'] ?? 0) > 0;
                    $fb = (float)($m['fees_balance'] ?? 0);
                    $pb = (float)($m['penalties_balance'] ?? 0);
                    $tb = (float)($m['total_balance'] ?? 0);
                    $tp = (float)($m['total_paid_in_campaign'] ?? 0);
                    $rf = (float)($m['refunded_in_campaign'] ?? 0);
                    $refundable = round($tp - $rf, 2);
                    $pp = (float)($m['penalties_paid'] ?? 0);
                @endphp
                <tr>
                    <td style="font-weight:600;color:var(--color-accent);">{{ $m['identification'] ?? '—' }}</td>
                    <td style="font-weight:500;color:var(--color-text-primary);">
                        {{ ($m['first_name'] ?? '') . ' ' . ($m['last_name'] ?? '') }}
                    </td>
                    <td>
                        <span style="color:{{ $fb > 0 ? 'var(--color-warning)' : 'var(--color-success)' }};font-weight:600;">
                            ${{ number_format($fb, 2) }}
                        </span>
                    </td>
                    <td>
                        <span style="color:{{ $pb > 0 ? 'var(--color-error)' : 'var(--color-text-muted)' }};">
                            ${{ number_format($pb, 2) }}
                        </span>
                    </td>
                    <td>
                        <span style="font-weight:700;color:{{ $tb > 0 ? 'var(--color-error)' : 'var(--color-success)' }};">
                            ${{ number_format($tb, 2) }}
                        </span>
                    </td>
                    <td>
                        <span style="font-weight:600;color:{{ $tp > 0 ? 'var(--color-success)' : 'var(--color-text-muted)' }};">
                            ${{ number_format($tp, 2) }}
                        </span>
                    </td>
                    <td>
                        <span style="color:{{ $rf > 0 ? 'var(--color-warning)' : 'var(--color-text-muted)' }};">
                            ${{ number_format($rf, 2) }}
                        </span>
                    </td>
                    <td>
                        <span style="color:{{ $pp > 0 ? 'var(--color-error)' : 'var(--color-text-muted)' }};">
                            ${{ number_format($pp, 2) }}
                        </span>
                    </td>
                    <td style="font-size:.82rem;color:var(--color-text-muted);">{{ $m['last_payment_date'] ?? '—' }}</td>
                    <td>
                        <div style="display:flex;gap:.35rem;">
                            <button class="btn btn-ghost" onclick="openHistory(
                                {{ $m['member_oid'] }},
                                '{{ addslashes(($m['first_name'] ?? '').' '.($m['last_name'] ?? '')) }}'
                            )">History</button>
                            @if($hasDebt)
                            <button class="btn btn-primary" onclick="openPayModal(
                                {{ $m['member_oid'] }},
                                '{{ addslashes(($m['first_name'] ?? '').' '.($m['last_name'] ?? '')) }}',
                                {{ $tb }}, {{ $fb }}, {{ $pb }},
                                {{ $campaign['oid'] }}
                            )">Pay</button>
                            @endif
                            @if($refundable > 0)
                            <button class="btn btn-ghost" style="color:var(--color-warning);border-color:var(--color-warning);"
                                onclick="openRefundModal(
                                {{ $m['member_oid'] }},
                                '{{ addslashes(($m['first_name'] ?? '').' '.($m['last_name'] ?? '')) }}',
                                {{ $tp }}, {{ $rf }}
                            )">Devolver</button>
                            @endif
                            <button class="btn btn-danger" onclick="confirmRemove('{{ $m['cm_uuid'] }}','{{ addslashes(($m['first_name'] ?? '').' '.($m['last_name'] ?? '')) }}')">Remove</button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" style="padding:2.5rem 1rem;text-align:center;color:var(--color-text-muted);">
                        No members enrolled yet. Click "+ Add Member" to start.
                    </td>
                </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @php
        $expenses      = $expenses ?? [];
        $budgets       = $budgets ?? [];
        $totalSpent    = array_sum(array_column($expenses, 'amount'));
        $collectedCash = (float) $campaign['collected_amount'];
        $totalRefunded = (float) ($refunded ?? 0);
        // En caja: lo que entró, menos lo gastado, menos lo devuelto a miembros
        $available     = round($collectedCash - $totalSpent - $totalRefunded, 2);
        // Libre: lo que queda en caja si se hacen todas las compras apartadas
        $totalReserved = round(array_sum(array_column($budgets, 'amount')), 2);
        $free          = round($available - $totalReserved, 2);
        $today         = now()->toDateString();
    @endphp

    {{-- ── Apartados (dinero reservado para compras futuras) ────────────────── --}}
    <div class="card">
        <div class="card-header">
            <span class="card-title">📌 Apartados</span>
            <button class="btn btn-primary" onclick="openBudgetModal()">+ Apartar dinero</button>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.75rem;margin-bottom:1.1rem;">
            <div class="stat-card">
                <div class="lbl">En caja</div>
                <div class="val" style="color:{{ $available < 0 ? 'var(--color-error)' : 'var(--color-accent)' }};">
                    {{ $available < 0 ? '-' : '' }}${{ number_format(abs($available), 2) }}
                </div>
            </div>
            <div class="stat-card">
                <div class="lbl">Apartado</div>
                <div class="val" style="color:{{ $totalReserved > 0 ? 'var(--color-warning)' : 'var(--color-text-muted)' }};">${{ number_format($totalReserved, 2) }}</div>
            </div>
            <div class="stat-card">
                <div class="lbl">Libre</div>
                <div class="val" style="color:{{ $free < 0 ? 'var(--color-error)' : 'var(--color-success)' }};">
                    {{ $free < 0 ? '-' : '' }}${{ number_format(abs($free), 2) }}
                </div>
                @if($free < 0)
                    <small style="color:var(--color-error);font-size:.72rem;">Falta dinero para todo lo apartado</small>
                @else
                    <small style="color:var(--color-text-muted);font-size:.72rem;">Si se hacen todas las compras</small>
                @endif
            </div>
        </div>

        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Para</th>
                        <th>Fecha planeada</th>
                        <th style="text-align:right;">Apartado</th>
                        <th>Notas</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($budgets as $b)
                @php $overdue = $b['planned_date'] && $b['planned_date'] < $today; @endphp
                <tr>
                    <td style="font-weight:500;color:var(--color-text-primary);">{{ $b['description'] }}</td>
                    <td style="white-space:nowrap;font-size:.82rem;">
                        {{ $b['planned_date'] ? \Carbon\Carbon::parse($b['planned_date'])->format('d/m/Y') : 'Sin fecha' }}
                        @if($overdue)
                            <br><span style="color:var(--color-warning);font-size:.75rem;font-weight:600;">⚠ Fecha pasada: ¿se compró?</span>
                        @endif
                    </td>
                    <td style="text-align:right;font-weight:700;color:var(--color-warning);white-space:nowrap;">${{ number_format($b['amount'], 2) }}</td>
                    <td style="font-size:.82rem;color:var(--color-text-muted);">{{ $b['notes'] ?? '—' }}</td>
                    <td style="text-align:right;">
                        <div style="display:flex;gap:.35rem;justify-content:flex-end;">
                            <button class="btn btn-primary" style="background:var(--color-success);"
                                data-budget='@json($b)' onclick="openBuyModal(JSON.parse(this.dataset.budget))">✓ Se compró</button>
                            <button class="btn btn-ghost"
                                data-budget='@json($b)' onclick="openBudgetModal(JSON.parse(this.dataset.budget))">Editar</button>
                            <button class="btn btn-danger"
                                data-uuid="{{ $b['uuid'] }}" data-label="{{ $b['description'] }} (${{ number_format($b['amount'], 2) }})"
                                onclick="confirmCancelBudget(this.dataset.uuid, this.dataset.label)">Cancelar</button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="padding:2rem 1rem;text-align:center;color:var(--color-text-muted);">
                        No hay dinero apartado. Usa "+ Apartar dinero" para reservar para una compra futura (ej. una parrillada).
                    </td>
                </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ── Egresos (gastos del dinero recaudado) ───────────────────────────── --}}
    <div class="card">
        <div class="card-header">
            <span class="card-title">🧾 Egresos</span>
            <button class="btn btn-primary" onclick="openExpenseModal()">+ Registrar egreso</button>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.75rem;margin-bottom:1.1rem;">
            <div class="stat-card">
                <div class="lbl">Recaudado</div>
                <div class="val" style="color:var(--color-success);">${{ number_format($collectedCash, 2) }}</div>
            </div>
            <div class="stat-card">
                <div class="lbl">Gastado</div>
                <div class="val" style="color:var(--color-error);">${{ number_format($totalSpent, 2) }}</div>
            </div>
            <div class="stat-card">
                <div class="lbl">Devuelto</div>
                <div class="val" style="color:{{ $totalRefunded > 0 ? 'var(--color-warning)' : 'var(--color-text-muted)' }};">${{ number_format($totalRefunded, 2) }}</div>
            </div>
            <div class="stat-card">
                <div class="lbl">En caja</div>
                <div class="val" style="color:{{ $available < 0 ? 'var(--color-error)' : 'var(--color-accent)' }};">
                    {{ $available < 0 ? '-' : '' }}${{ number_format(abs($available), 2) }}
                </div>
                @if($available < 0)
                    <small style="color:var(--color-error);font-size:.72rem;">Salió más dinero del que entró</small>
                @endif
            </div>
        </div>

        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Descripción</th>
                        <th style="text-align:right;">Monto</th>
                        <th>Notas</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($expenses as $e)
                <tr>
                    <td style="white-space:nowrap;font-size:.82rem;">{{ \Carbon\Carbon::parse($e['expense_date'])->format('d/m/Y') }}</td>
                    <td style="font-weight:500;color:var(--color-text-primary);">{{ $e['description'] }}</td>
                    <td style="text-align:right;font-weight:700;color:var(--color-error);white-space:nowrap;">-${{ number_format($e['amount'], 2) }}</td>
                    <td style="font-size:.82rem;color:var(--color-text-muted);">{{ $e['notes'] ?? '—' }}</td>
                    <td style="text-align:right;">
                        <button class="btn btn-danger"
                            data-uuid="{{ $e['uuid'] }}"
                            data-label="{{ $e['description'] }} (${{ number_format($e['amount'], 2) }})"
                            onclick="confirmCancelExpense(this.dataset.uuid, this.dataset.label)">Anular</button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="padding:2rem 1rem;text-align:center;color:var(--color-text-muted);">
                        Todavía no hay egresos. Usa "+ Registrar egreso" para anotar en qué se gasta el dinero.
                    </td>
                </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

</x-layout.main>
</div>

<x-layout.footer />

{{-- ── Modals ──────────────────────────────────────────────────────────────── --}}

{{-- Add Member --}}
<div class="modal-overlay" id="modal-add">
    <div class="modal">
        <h3>Add Members</h3>
        <div id="add-err" class="alert alert-error" style="display:none;"></div>
        <div class="form-group">
            <label>Search</label>
            <input class="form-control" id="add-search" placeholder="Name or CI…" oninput="filterAvail()">
        </div>
        <div class="form-group">
            <label>Available members</label>
            <div class="chk-list" id="avail-list">
                <p style="color:var(--color-text-muted);padding:.5rem;">Loading…</p>
            </div>
        </div>
        <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1rem;">
            <button class="btn btn-ghost" onclick="closeModal('modal-add')">Cancel</button>
            <button class="btn btn-primary" id="btn-enroll" onclick="submitEnroll()">Enroll Selected</button>
        </div>
    </div>
</div>

{{-- Remove confirm --}}
<div class="modal-overlay" id="modal-remove">
    <div class="modal" style="max-width:380px;">
        <h3>Remove Member</h3>
        <p style="color:var(--color-text-secondary);margin-bottom:1.5rem;">
            Remove <strong id="remove-name"></strong> from this campaign? Their payment history is preserved.
        </p>
        <div style="display:flex;gap:.6rem;justify-content:flex-end;">
            <button class="btn btn-ghost" onclick="closeModal('modal-remove')">Cancel</button>
            <button class="btn btn-danger" id="btn-remove" onclick="submitRemove()">Remove</button>
        </div>
    </div>
</div>

{{-- Pay --}}
<div class="modal-overlay" id="modal-pay">
    <div class="modal">
        <h3>Pay — <span id="pay-name" style="color:var(--color-accent);"></span></h3>
        <div id="pay-err" class="alert alert-error" style="display:none;"></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;background:var(--color-bg-overlay);border-radius:var(--radius-md);padding:.8rem;margin-bottom:.9rem;font-size:.84rem;">
            <div><span style="color:var(--color-text-muted);">Fees:</span> <strong id="pi-fees" style="color:var(--color-warning);"></strong></div>
            <div><span style="color:var(--color-text-muted);">Penalties:</span> <strong id="pi-pen" style="color:var(--color-error);"></strong></div>
            <div style="grid-column:1/-1;border-top:1px solid var(--color-border);padding-top:.4rem;margin-top:.2rem;">
                <span style="color:var(--color-text-muted);">Total due:</span>
                <strong id="pi-total" style="color:var(--color-error);"></strong>
            </div>
        </div>
        <div class="form-group">
            <label>Amount</label>
            <input type="number" class="form-control" id="pay-amount" step="0.01" min="0.01" oninput="updateHint()">
            <span class="field-error" id="err-amount"></span>
            <small id="pay-hint" style="color:var(--color-text-muted);font-size:.78rem;margin-top:.2rem;display:block;"></small>
        </div>
        <div class="form-group">
            <label>Date</label>
            <input type="date" class="form-control" id="pay-date">
        </div>
        <div class="form-group">
            <label>Notes</label>
            <input class="form-control" id="pay-notes" placeholder="Optional note…">
        </div>
        <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:.5rem;">
            <button class="btn btn-ghost" onclick="closeModal('modal-pay')">Cancel</button>
            <button class="btn btn-primary" id="btn-pay" onclick="submitPayment()">Apply Payment</button>
        </div>
    </div>
</div>

{{-- Devolver --}}
<div class="modal-overlay" id="modal-refund">
    <div class="modal">
        <h3>Devolver — <span id="refund-name" style="color:var(--color-warning);"></span></h3>
        <div id="refund-err" class="alert alert-error" style="display:none;"></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;background:var(--color-bg-overlay);border-radius:var(--radius-md);padding:.8rem;margin-bottom:.9rem;font-size:.84rem;">
            <div><span style="color:var(--color-text-muted);">Pagó:</span> <strong id="refund-paid" style="color:var(--color-success);"></strong></div>
            <div><span style="color:var(--color-text-muted);">Ya devuelto:</span> <strong id="refund-done" style="color:var(--color-warning);"></strong></div>
            <div style="grid-column:1/-1;border-top:1px solid var(--color-border);padding-top:.4rem;margin-top:.2rem;">
                <span style="color:var(--color-text-muted);">Máximo a devolver:</span>
                <strong id="refund-max" style="color:var(--color-text-primary);"></strong>
            </div>
        </div>
        <div class="form-group">
            <label>Monto a devolver</label>
            <div style="display:flex;gap:.5rem;">
                <input type="number" class="form-control" id="refund-amount" step="0.01" min="0.01" oninput="updateRefundHint()">
                <button class="btn btn-ghost" type="button" onclick="setRefundTotal()" style="white-space:nowrap;">Todo</button>
            </div>
            <small id="refund-hint" style="font-size:.78rem;margin-top:.2rem;display:block;"></small>
        </div>
        <div class="form-group">
            <label>Fecha</label>
            <input type="date" class="form-control" id="refund-date">
        </div>
        <div class="form-group">
            <label>Notas</label>
            <input class="form-control" id="refund-notes" maxlength="1000" placeholder="Opcional: motivo de la devolución…">
        </div>
        <p style="color:var(--color-text-muted);font-size:.78rem;margin-bottom:.9rem;line-height:1.5;">
            Es dinero que sale de la caja y se le regresa al miembro: baja lo que hay <strong>En caja</strong>.
            Sus pagos, cuotas y moras no cambian.
        </p>
        <div style="display:flex;gap:.6rem;justify-content:flex-end;">
            <button class="btn btn-ghost" onclick="closeModal('modal-refund')">Cancelar</button>
            <button class="btn btn-danger" id="btn-refund" onclick="submitRefund()">Devolver</button>
        </div>
    </div>
</div>

{{-- Pay Result --}}
<div class="modal-overlay" id="modal-pay-result">
    <div class="modal" style="max-width:400px;">
        <h3>Payment Registered</h3>
        <div id="pay-result" style="line-height:1.8;margin-bottom:1.2rem;font-size:.9rem;"></div>
        <div style="text-align:right;">
            <button class="btn btn-primary" onclick="closeModal('modal-pay-result');location.reload();">Close & Refresh</button>
        </div>
    </div>
</div>

{{-- Payment History --}}
<div class="modal-overlay" id="modal-history" onclick="if(event.target===this)closeModal('modal-history')">
    <div class="modal" style="max-width:700px;width:100%;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.2rem;">
            <h3 style="margin-bottom:0;">Payment History — <span id="history-name" style="color:var(--color-accent);"></span></h3>
            <button onclick="closeModal('modal-history')" style="background:none;border:none;color:var(--color-text-muted);cursor:pointer;font-size:1.3rem;line-height:1;">&times;</button>
        </div>
        <div id="history-body" style="overflow-x:auto;">
            <p style="color:var(--color-text-muted);padding:1rem 0;text-align:center;">Loading…</p>
        </div>
        <div style="display:flex;justify-content:flex-end;margin-top:1rem;">
            <button class="btn btn-ghost" onclick="closeModal('modal-history')">Close</button>
        </div>
    </div>
</div>

{{-- Vista previa de cobros y moras (no guarda nada hasta presionar "Guardar") --}}
<div class="modal-overlay" id="modal-preview">
    <div class="modal" style="max-width:640px;">
        <h3>Vista previa: Actualizar Cobros y Moras</h3>
        <p style="color:var(--color-text-secondary);font-size:.85rem;margin:-.6rem 0 1rem;">
            Esto es lo que se va a crear. <strong>Todavía no se guardó nada.</strong>
        </p>
        <div id="preview-body"></div>
        <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.25rem;">
            <button class="btn btn-ghost" onclick="closeModal('modal-preview')">Cancelar</button>
            <button class="btn btn-primary" id="btn-save-process" onclick="runProcess()">💾 Guardar</button>
        </div>
    </div>
</div>

{{-- Restablecer última actualización --}}
@if($canRevert ?? false)
<div class="modal-overlay" id="modal-revert">
    <div class="modal" style="max-width:420px;">
        <h3>↺ Restablecer última actualización</h3>
        <p style="color:var(--color-text-secondary);margin-bottom:1rem;font-size:.9rem;line-height:1.6;">
            Se borrarán las <strong>{{ $lastExec->fees_generated }} cuota(s)</strong> y
            <strong>{{ $lastExec->penalties_generated }} mora(s)</strong> que creó la actualización del
            <strong>{{ \Carbon\Carbon::parse($lastExec->execution_date)->format('d/m/Y') }}</strong>,
            y todo quedará como estaba antes.
        </p>
        <p style="color:var(--color-text-muted);margin-bottom:1.5rem;font-size:.8rem;">
            Si alguna de esas cuotas o moras ya recibió un pago, no se podrá restablecer.
        </p>
        <div style="display:flex;gap:.6rem;justify-content:flex-end;">
            <button class="btn btn-ghost" onclick="closeModal('modal-revert')">Cancelar</button>
            <button class="btn btn-danger" id="btn-confirm-revert" onclick="revertProcess({{ $lastExec->id }})">Sí, restablecer</button>
        </div>
    </div>
</div>
@endif

{{-- Registrar egreso --}}
<div class="modal-overlay" id="modal-expense">
    <div class="modal">
        <h3>🧾 Registrar egreso</h3>
        <div id="expense-err" class="alert alert-error" style="display:none;"></div>
        <div class="form-group">
            <label>¿En qué se gastó?</label>
            <input class="form-control" id="exp-description" maxlength="255" placeholder="Ej: 5 latas de pintura para guirnaldas">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">
            <div class="form-group">
                <label>Monto</label>
                <input type="number" class="form-control" id="exp-amount" step="0.01" min="0.01" placeholder="0.00">
            </div>
            <div class="form-group">
                <label>Fecha</label>
                <input type="date" class="form-control" id="exp-date">
            </div>
        </div>
        <div class="form-group">
            <label>Notas</label>
            <input class="form-control" id="exp-notes" maxlength="1000" placeholder="Opcional: tienda, quién compró…">
        </div>
        <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:.5rem;">
            <button class="btn btn-ghost" onclick="closeModal('modal-expense')">Cancelar</button>
            <button class="btn btn-primary" id="btn-save-expense" onclick="submitExpense()">Guardar egreso</button>
        </div>
    </div>
</div>

{{-- Apartar / editar apartado --}}
<div class="modal-overlay" id="modal-budget">
    <div class="modal">
        <h3 id="budget-title">📌 Apartar dinero</h3>
        <div id="budget-err" class="alert alert-error" style="display:none;"></div>
        <div class="form-group">
            <label>¿Para qué es?</label>
            <input class="form-control" id="bud-description" maxlength="255" placeholder="Ej: Parrillada de fin de año">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">
            <div class="form-group">
                <label>Monto a apartar</label>
                <input type="number" class="form-control" id="bud-amount" step="0.01" min="0.01" placeholder="0.00" oninput="updateBudgetHint()">
            </div>
            <div class="form-group">
                <label>Fecha planeada <span style="color:var(--color-text-muted);font-weight:400;">— opcional</span></label>
                <input type="date" class="form-control" id="bud-date">
            </div>
        </div>
        <small id="budget-hint" style="font-size:.78rem;display:block;margin:-.4rem 0 .8rem;"></small>
        <div class="form-group">
            <label>Notas</label>
            <input class="form-control" id="bud-notes" maxlength="1000" placeholder="Opcional: qué incluye, quién compra…">
        </div>
        <p style="color:var(--color-text-muted);font-size:.78rem;margin-bottom:.9rem;line-height:1.5;">
            El dinero no sale de la caja: solo se separa. Puedes editar el monto cuando sepas el precio real.
        </p>
        <div style="display:flex;gap:.6rem;justify-content:flex-end;">
            <button class="btn btn-ghost" onclick="closeModal('modal-budget')">Cancelar</button>
            <button class="btn btn-primary" id="btn-save-budget" onclick="submitBudget()">Apartar</button>
        </div>
    </div>
</div>

{{-- Se compró → egreso --}}
<div class="modal-overlay" id="modal-buy">
    <div class="modal">
        <h3>✓ Se compró — <span id="buy-name" style="color:var(--color-success);"></span></h3>
        <div id="buy-err" class="alert alert-error" style="display:none;"></div>
        <div style="background:var(--color-bg-overlay);border-radius:var(--radius-md);padding:.8rem;margin-bottom:.9rem;font-size:.84rem;">
            <span style="color:var(--color-text-muted);">Apartado:</span> <strong id="buy-reserved" style="color:var(--color-warning);"></strong>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">
            <div class="form-group">
                <label>¿Cuánto costó?</label>
                <input type="number" class="form-control" id="buy-amount" step="0.01" min="0.01" oninput="updateBuyHint()">
            </div>
            <div class="form-group">
                <label>Fecha de compra</label>
                <input type="date" class="form-control" id="buy-date">
            </div>
        </div>
        <small id="buy-hint" style="font-size:.78rem;display:block;margin:-.4rem 0 .8rem;"></small>
        <div class="form-group">
            <label>Notas</label>
            <input class="form-control" id="buy-notes" maxlength="1000" placeholder="Opcional: tienda, quién compró…">
        </div>
        <p style="color:var(--color-text-muted);font-size:.78rem;margin-bottom:.9rem;line-height:1.5;">
            Se registrará como <strong>egreso</strong> con el monto real y el apartado se cierra.
        </p>
        <div style="display:flex;gap:.6rem;justify-content:flex-end;">
            <button class="btn btn-ghost" onclick="closeModal('modal-buy')">Cancelar</button>
            <button class="btn btn-primary" id="btn-buy" style="background:var(--color-success);" onclick="submitBuy()">Registrar compra</button>
        </div>
    </div>
</div>

{{-- Cancelar apartado --}}
<div class="modal-overlay" id="modal-cancel-budget">
    <div class="modal" style="max-width:400px;">
        <h3>Cancelar apartado</h3>
        <p style="color:var(--color-text-secondary);margin-bottom:1.5rem;font-size:.9rem;line-height:1.6;">
            ¿Al final no se compra <strong id="cancel-budget-label"></strong>? El dinero vuelve a quedar libre.
        </p>
        <div style="display:flex;gap:.6rem;justify-content:flex-end;">
            <button class="btn btn-ghost" onclick="closeModal('modal-cancel-budget')">No</button>
            <button class="btn btn-danger" id="btn-confirm-cancel-budget" onclick="submitCancelBudget()">Sí, cancelar</button>
        </div>
    </div>
</div>

{{-- Anular egreso --}}
<div class="modal-overlay" id="modal-cancel-expense">
    <div class="modal" style="max-width:400px;">
        <h3>Anular egreso</h3>
        <p style="color:var(--color-text-secondary);margin-bottom:1.5rem;font-size:.9rem;line-height:1.6;">
            ¿Anular <strong id="cancel-expense-label"></strong>? Dejará de contarse en lo gastado.
        </p>
        <div style="display:flex;gap:.6rem;justify-content:flex-end;">
            <button class="btn btn-ghost" onclick="closeModal('modal-cancel-expense')">Cancelar</button>
            <button class="btn btn-danger" id="btn-confirm-cancel-expense" onclick="submitCancelExpense()">Sí, anular</button>
        </div>
    </div>
</div>

{{-- Process Result --}}
<div class="modal-overlay" id="modal-process-result">
    <div class="modal" style="max-width:380px;">
        <h3>Process Result</h3>
        <div id="process-result-body" style="color:var(--color-text-secondary);font-size:.9rem;line-height:1.8;margin-bottom:1.2rem;"></div>
        <div style="text-align:right;">
            <button class="btn btn-primary" onclick="closeModal('modal-process-result');location.reload();">OK — Refresh</button>
        </div>
    </div>
</div>

<div id="toast" class="toast"></div>

<script>
const CSRF       = document.querySelector('meta[name="csrf-token"]').content;
const CAMP_NAME  = '{{ addslashes($campaign["name"]) }}';
@php
$membersForJs = array_map(fn($m) => [
    'name'          => trim(($m['first_name'] ?? '') . ' ' . ($m['last_name'] ?? '')),
    'total_balance'     => (float)($m['total_balance'] ?? 0),
    'fees_balance'      => (float)($m['fees_balance'] ?? 0),
    'penalties_balance' => (float)($m['penalties_balance'] ?? 0),
    'total_paid'        => (float)($m['total_paid_in_campaign'] ?? 0),
    'penalties_paid'    => (float)($m['penalties_paid'] ?? 0),
], $members);
@endphp
const MEMBERS_DATA = @json($membersForJs);

function copyWhatsApp(withPenalty, btn) {
    const fmt    = n => '$' + n.toFixed(2);
    // Con mora: siempre "cuota + mora X = total" (aunque la mora sea $0).
    // Sin mora: la mora se excluye de todos los cálculos (solo cuotas).
    const line   = (base, penalty) =>
        withPenalty
            ? `${fmt(base)} + mora ${fmt(penalty)} = ${fmt(base + penalty)}`
            : fmt(base);
    const rows = MEMBERS_DATA.map(m => ({
        name:       m.name,
        paidBase:   m.total_paid - m.penalties_paid,
        paidPen:    withPenalty ? m.penalties_paid : 0,
        owedBase:   m.fees_balance,
        owedPen:    withPenalty ? m.penalties_balance : 0,
    })).map(r => ({ ...r, owed: r.owedBase + r.owedPen, paid: r.paidBase + r.paidPen }));

    const paid   = rows.filter(r => r.owed <= 0.005).sort((a,b) => a.name.localeCompare(b.name));
    const debted = rows.filter(r => r.owed >  0.005).sort((a,b) => b.owed - a.owed);

    const totalCollected = rows.reduce((s, r) => s + r.paid, 0);
    const totalOwed      = rows.reduce((s, r) => s + r.owed, 0);

    let text = '📊 *Transparencia Financiera*\n';
    text += '📣 ' + CAMP_NAME + '\n';
    text += '💰 Recaudado: ' + fmt(totalCollected) + '   |   ⚠️ Deuda total: ' + fmt(totalOwed) + '\n\n';

    if (paid.length) {
        text += '✅ *Al día:*\n';
        paid.forEach(m => {
            text += `• ${m.name} — Pagado: ${line(m.paidBase, m.paidPen)}\n`;
        });
    }

    if (debted.length) {
        text += '\n⚠️ *Con deuda:*\n';
        debted.forEach(m => {
            text += `• ${m.name} — Debe: ${line(m.owedBase, m.owedPen)}\n`;
        });
    }

    navigator.clipboard.writeText(text.trim()).then(() => {
        btn.dataset.orig ??= btn.innerHTML;
        clearTimeout(btn._copyTimer);
        btn.innerHTML = '✓ ¡Copiado!';
        btn.style.background = 'var(--color-success)';
        btn._copyTimer = setTimeout(() => {
            btn.innerHTML = btn.dataset.orig;
            btn.style.background = '#25D366';
        }, 2500);
    }).catch(() => {
        showToast('No se pudo copiar al portapapeles.', 'error');
    });
}
// ── Resumen de caja para WhatsApp ──────────────────────────────────────────────
@php
$cashForJs = [
    'collected' => (float) $campaign['collected_amount'],
    'expenses'  => array_map(fn ($e) => ['label' => $e['description'], 'amount' => (float) $e['amount'], 'date' => $e['expense_date']], $expenses ?? []),
    'refunds'   => array_map(fn ($r) => ['label' => $r['member_name'], 'amount' => (float) $r['amount'], 'date' => $r['refund_date']], $refunds ?? []),
    'budgets'   => array_map(fn ($b) => ['label' => $b['description'], 'amount' => (float) $b['amount'], 'date' => $b['planned_date']], $budgets ?? []),
];
@endphp
const CASH_DATA = @json($cashForJs);

function copyCashSummary(btn) {
    const fmt   = n => '$' + n.toFixed(2);
    const fdate = s => s ? ' (' + s.slice(0, 10).split('-').reverse().join('/') + ')' : '';
    const sum   = list => list.reduce((s, x) => s + x.amount, 0);
    const lines = list => list.map(x => `   • ${x.label} — ${fmt(x.amount)}${fdate(x.date)}\n`).join('');

    const spent    = sum(CASH_DATA.expenses);
    const refunded = sum(CASH_DATA.refunds);
    const reserved = sum(CASH_DATA.budgets);
    const inCash   = CASH_DATA.collected - spent - refunded;
    const free     = inCash - reserved;

    let text = '💼 *Resumen de caja*\n';
    text += '📣 ' + CAMP_NAME + '\n\n';
    text += `💰 *Total recaudado:* ${fmt(CASH_DATA.collected)}\n\n`;

    text += `🧾 *Total gastado:* ${fmt(spent)}\n`;
    text += CASH_DATA.expenses.length ? lines(CASH_DATA.expenses) : '   (sin gastos)\n';

    text += `\n↩️ *Total devuelto:* ${fmt(refunded)}\n`;
    text += CASH_DATA.refunds.length ? lines(CASH_DATA.refunds) : '   (sin devoluciones)\n';

    text += `\n💵 *En caja:* ${fmt(inCash)}\n`;

    text += `\n📌 *Total apartado:* ${fmt(reserved)}\n`;
    text += CASH_DATA.budgets.length ? lines(CASH_DATA.budgets) : '   (nada apartado)\n';

    text += free < 0
        ? `\n⚠️ *Faltan:* ${fmt(-free)} para cubrir todo lo apartado`
        : `\n✅ *Queda libre:* ${fmt(free)}`;

    navigator.clipboard.writeText(text).then(() => {
        btn.dataset.orig ??= btn.innerHTML;
        clearTimeout(btn._copyTimer);
        btn.innerHTML = '✓ ¡Copiado!';
        btn.style.background = 'var(--color-success)';
        btn._copyTimer = setTimeout(() => {
            btn.innerHTML = btn.dataset.orig;
            btn.style.background = '#25D366';
        }, 2500);
    }).catch(() => {
        showToast('No se pudo copiar al portapapeles.', 'error');
    });
}

const ENROLL_URL = '{{ route("campaigns.members.enroll",  $campaign["uuid"]) }}';
const AVAIL_URL  = '{{ route("campaigns.members.available",$campaign["uuid"]) }}';
const REMOVE_BASE= '{{ url("v1/financial/campaigns/".$campaign["uuid"]."/members") }}';
const PAY_URL    = '{{ route("transactions.apply-payment") }}';
const PROCESS_URL= '{{ route("fund-raising.process-charges") }}';
const PREVIEW_URL= '{{ route("fund-raising.process-charges.preview") }}';
const REVERT_BASE= '{{ url("v1/financial/fund-raising/executions") }}';

let _avail = [], _rmUuid = null;
let _payMbr = null, _payTotal = 0, _payFees = 0, _payPen = 0, _payCmp = null;

function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

function showToast(msg, type = 'success') {
    const t = document.getElementById('toast');
    t.style.background = type === 'success' ? 'var(--color-success-bg)' : 'var(--color-error-bg)';
    t.style.color      = type === 'success' ? 'var(--color-success)'    : 'var(--color-error)';
    t.style.display    = 'block';
    t.textContent      = msg;
    setTimeout(() => { t.style.display = 'none'; }, 3500);
}

// ── Egresos ───────────────────────────────────────────────────────────────────
const EXPENSES_URL = '{{ route("campaigns.expenses.store", $campaign["uuid"]) }}';
let _cancelExpenseUuid = null;

function openExpenseModal() {
    ['exp-description', 'exp-amount', 'exp-notes'].forEach(id => document.getElementById(id).value = '');
    const d = new Date();
    document.getElementById('exp-date').value =
        `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    document.getElementById('expense-err').style.display = 'none';
    openModal('modal-expense');
    document.getElementById('exp-description').focus();
}

async function submitExpense() {
    const err = document.getElementById('expense-err');
    const payload = {
        description:  document.getElementById('exp-description').value.trim(),
        amount:       document.getElementById('exp-amount').value,
        expense_date: document.getElementById('exp-date').value,
        notes:        document.getElementById('exp-notes').value.trim(),
    };
    if (!payload.description || !(Number(payload.amount) > 0) || !payload.expense_date) {
        err.textContent = 'Completa la descripción, un monto mayor a $0 y la fecha.';
        err.style.display = 'block';
        return;
    }

    const btn = document.getElementById('btn-save-expense');
    btn.disabled = true; btn.textContent = 'Guardando…';
    try {
        const r = await fetch(EXPENSES_URL, {
            method: 'POST',
            headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
            body: JSON.stringify(payload),
        });
        const j = await r.json();
        if (r.ok && j.status) {
            closeModal('modal-expense');
            showToast('Egreso registrado. ✓', 'success');
            setTimeout(() => location.reload(), 900);
        } else {
            err.textContent = j.message || 'No se pudo registrar el egreso.';
            err.style.display = 'block';
        }
    } catch {
        err.textContent = 'Error de conexión. No se guardó nada.';
        err.style.display = 'block';
    } finally {
        btn.disabled = false; btn.textContent = 'Guardar egreso';
    }
}

function confirmCancelExpense(uuid, label) {
    _cancelExpenseUuid = uuid;
    document.getElementById('cancel-expense-label').textContent = label;
    openModal('modal-cancel-expense');
}

async function submitCancelExpense() {
    const btn = document.getElementById('btn-confirm-cancel-expense');
    btn.disabled = true; btn.textContent = 'Anulando…';
    try {
        const r = await fetch(`${EXPENSES_URL}/${_cancelExpenseUuid}`, {
            method: 'DELETE',
            headers: {'X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
        });
        const j = await r.json();
        closeModal('modal-cancel-expense');
        showToast(j.message || (r.ok ? 'Egreso anulado.' : 'No se pudo anular.'), r.ok && j.status ? 'success' : 'error');
        if (r.ok && j.status) setTimeout(() => location.reload(), 900);
    } catch { showToast('Error de conexión. No se modificó nada.', 'error'); }
    finally { btn.disabled = false; btn.textContent = 'Sí, anular'; }
}

// ── Apartados ─────────────────────────────────────────────────────────────────
const BUDGETS_URL = '{{ route("campaigns.budgets.store", $campaign["uuid"]) }}';
const CASH_FREE   = {{ $free }};   // libre actual (con todos los apartados)
let _budget = null, _cancelBudgetUuid = null;

const todayISO = () => {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

function openBudgetModal(budget = null) {
    _budget = budget;
    document.getElementById('budget-title').textContent   = budget ? '✏️ Editar apartado' : '📌 Apartar dinero';
    document.getElementById('btn-save-budget').textContent = budget ? 'Guardar cambios' : 'Apartar';
    document.getElementById('bud-description').value = budget?.description ?? '';
    document.getElementById('bud-amount').value      = budget ? Number(budget.amount).toFixed(2) : '';
    document.getElementById('bud-date').value        = budget?.planned_date ?? '';
    document.getElementById('bud-notes').value       = budget?.notes ?? '';
    document.getElementById('budget-err').style.display = 'none';
    updateBudgetHint();
    openModal('modal-budget');
    document.getElementById('bud-description').focus();
}

// Cuánto quedaría libre con este monto (al editar, se descuenta el monto anterior)
function updateBudgetHint() {
    const hint = document.getElementById('budget-hint');
    const amt  = parseFloat(document.getElementById('bud-amount').value) || 0;
    if (amt <= 0) { hint.textContent = ''; return; }
    const freeAfter = CASH_FREE + (_budget ? Number(_budget.amount) : 0) - amt;
    if (freeAfter < 0) {
        hint.style.color = 'var(--color-error)';
        hint.textContent = `⚠ No alcanza: faltarían $${Math.abs(freeAfter).toFixed(2)}. Igual puedes guardarlo para planear.`;
    } else {
        hint.style.color = 'var(--color-text-muted)';
        hint.textContent = `Quedarían libres $${freeAfter.toFixed(2)}.`;
    }
}

async function submitBudget() {
    const err = document.getElementById('budget-err');
    const payload = {
        description:  document.getElementById('bud-description').value.trim(),
        amount:       document.getElementById('bud-amount').value,
        planned_date: document.getElementById('bud-date').value || null,
        notes:        document.getElementById('bud-notes').value.trim() || null,
    };
    if (!payload.description || !(Number(payload.amount) > 0)) {
        err.textContent = 'Escribe para qué es y un monto mayor a $0.';
        err.style.display = 'block';
        return;
    }
    const btn = document.getElementById('btn-save-budget'), label = btn.textContent;
    btn.disabled = true; btn.textContent = 'Guardando…';
    try {
        const r = await fetch(_budget ? `${BUDGETS_URL}/${_budget.uuid}` : BUDGETS_URL, {
            method: _budget ? 'PUT' : 'POST',
            headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
            body: JSON.stringify(payload),
        });
        const j = await r.json();
        if (r.ok && j.status) {
            closeModal('modal-budget');
            showToast(j.message || 'Guardado. ✓', 'success');
            setTimeout(() => location.reload(), 900);
        } else {
            err.textContent = j.message || 'No se pudo guardar.';
            err.style.display = 'block';
        }
    } catch {
        err.textContent = 'Error de conexión. No se guardó nada.';
        err.style.display = 'block';
    } finally {
        btn.disabled = false; btn.textContent = label;
    }
}

function openBuyModal(budget) {
    _budget = budget;
    document.getElementById('buy-name').textContent     = budget.description;
    document.getElementById('buy-reserved').textContent = '$' + Number(budget.amount).toFixed(2);
    document.getElementById('buy-amount').value         = Number(budget.amount).toFixed(2);
    document.getElementById('buy-date').value           = todayISO();
    document.getElementById('buy-notes').value          = budget.notes ?? '';
    document.getElementById('buy-err').style.display    = 'none';
    updateBuyHint();
    openModal('modal-buy');
    document.getElementById('buy-amount').select();
}

function updateBuyHint() {
    const hint = document.getElementById('buy-hint');
    const amt  = parseFloat(document.getElementById('buy-amount').value) || 0;
    const diff = Math.round((Number(_budget.amount) - amt) * 100) / 100;
    if (amt <= 0 || diff === 0) { hint.textContent = ''; return; }
    hint.style.color = diff > 0 ? 'var(--color-success)' : 'var(--color-warning)';
    hint.textContent = diff > 0
        ? `Costó menos: $${diff.toFixed(2)} vuelven a quedar libres.`
        : `Costó $${Math.abs(diff).toFixed(2)} más de lo apartado.`;
}

async function submitBuy() {
    const err = document.getElementById('buy-err');
    const payload = {
        amount:       document.getElementById('buy-amount').value,
        expense_date: document.getElementById('buy-date').value,
        notes:        document.getElementById('buy-notes').value.trim() || null,
    };
    if (!(Number(payload.amount) > 0) || !payload.expense_date) {
        err.textContent = 'Ingresa cuánto costó y la fecha de compra.';
        err.style.display = 'block';
        return;
    }
    const btn = document.getElementById('btn-buy');
    btn.disabled = true; btn.textContent = 'Registrando…';
    try {
        const r = await fetch(`${BUDGETS_URL}/${_budget.uuid}/buy`, {
            method: 'POST',
            headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
            body: JSON.stringify(payload),
        });
        const j = await r.json();
        if (r.ok && j.status) {
            closeModal('modal-buy');
            showToast(j.message || 'Compra registrada. ✓', 'success');
            setTimeout(() => location.reload(), 900);
        } else {
            err.textContent = j.message || 'No se pudo registrar la compra.';
            err.style.display = 'block';
        }
    } catch {
        err.textContent = 'Error de conexión. No se guardó nada.';
        err.style.display = 'block';
    } finally {
        btn.disabled = false; btn.textContent = 'Registrar compra';
    }
}

function confirmCancelBudget(uuid, label) {
    _cancelBudgetUuid = uuid;
    document.getElementById('cancel-budget-label').textContent = label;
    openModal('modal-cancel-budget');
}

async function submitCancelBudget() {
    const btn = document.getElementById('btn-confirm-cancel-budget');
    btn.disabled = true; btn.textContent = 'Cancelando…';
    try {
        const r = await fetch(`${BUDGETS_URL}/${_cancelBudgetUuid}`, {
            method: 'DELETE',
            headers: {'X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
        });
        const j = await r.json();
        closeModal('modal-cancel-budget');
        showToast(j.message || (r.ok ? 'Apartado cancelado.' : 'No se pudo cancelar.'), r.ok && j.status ? 'success' : 'error');
        if (r.ok && j.status) setTimeout(() => location.reload(), 900);
    } catch { showToast('Error de conexión. No se modificó nada.', 'error'); }
    finally { btn.disabled = false; btn.textContent = 'Sí, cancelar'; }
}

// ── Activate Campaign ─────────────────────────────────────────────────────────
async function activateCampaign() {
    const btn = document.getElementById('btn-activate');
    btn.disabled = true; btn.textContent = 'Activando…';
    try {
        const r = await fetch(UPDATE_URL, {
            method: 'PUT',
            headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
            body: JSON.stringify({ ...CAMP_PAYLOAD, campaign_status: 'active' }),
        });
        const j = await r.json();
        if (r.ok && j.status) {
            showToast('Campaña activada exitosamente. ✓', 'success');
            setTimeout(() => location.reload(), 1200);
        } else {
            showToast(j.message || 'Error al activar la campaña.', 'error');
            btn.disabled = false; btn.textContent = '▶ Activar campaña';
        }
    } catch {
        showToast('Error de conexión.', 'error');
        btn.disabled = false; btn.textContent = '▶ Activar campaña';
    }
}

// ── Process Charges: 1) vista previa → 2) guardar ───────────────────────────
const money = v => '$' + Number(v || 0).toFixed(2);
const fmtD  = s => s ? s.split('-').reverse().join('/') : '';

async function previewProcess() {
    const btn = document.getElementById('btn-process');
    btn.disabled = true; btn.textContent = 'Calculando…';
    try {
        const r = await fetch(PREVIEW_URL, {
            method: 'POST',
            headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
            body: JSON.stringify({ campaign_uuid: CAMP_UUID }),
        });
        const j = await r.json();
        if (!r.ok || !j.status) { showToast(j.message || 'No se pudo generar la vista previa.', 'error'); return; }

        const d = j.data, rows = d.details || [];
        const nothing = (d.fees_generated + d.penalties_generated) === 0;
        document.getElementById('preview-body').innerHTML = nothing
            ? `<div style="padding:1.25rem;text-align:center;color:var(--color-success);background:var(--color-success-bg);border-radius:var(--radius-md);">
                   ✓ Todo está al día. No hay cuotas ni moras nuevas para crear.
               </div>`
            : `<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.6rem;margin-bottom:1rem;">
                   <div class="stat-card"><div class="lbl">Cuotas nuevas</div><div class="val" style="font-size:1.2rem;">${d.fees_generated} · ${money(d.fees_amount)}</div></div>
                   <div class="stat-card"><div class="lbl">Moras nuevas</div><div class="val" style="font-size:1.2rem;color:var(--color-error);">${d.penalties_generated} · ${money(d.penalties_amount)}</div></div>
                   <div class="stat-card"><div class="lbl">Miembros afectados</div><div class="val" style="font-size:1.2rem;">${rows.length}</div></div>
               </div>
               <div style="max-height:300px;overflow:auto;border:1px solid var(--color-border);border-radius:var(--radius-md);">
                   <table style="width:100%;border-collapse:collapse;font-size:.82rem;">
                       <thead><tr style="text-align:left;color:var(--color-text-muted);">
                           <th style="padding:.55rem .7rem;">Miembro</th><th style="padding:.55rem .7rem;text-align:right;">Cuotas</th>
                           <th style="padding:.55rem .7rem;text-align:right;">Moras</th><th style="padding:.55rem .7rem;">Días de mora</th>
                       </tr></thead>
                       <tbody>${rows.map(x => `
                           <tr style="border-top:1px solid var(--color-border);">
                               <td style="padding:.5rem .7rem;color:var(--color-text-primary);">${x.member_name}</td>
                               <td style="padding:.5rem .7rem;text-align:right;">${x.fees_count ? x.fees_count + ' · ' + money(x.fees_amount) : '—'}</td>
                               <td style="padding:.5rem .7rem;text-align:right;color:var(--color-error);">${x.penalties_count ? x.penalties_count + ' · ' + money(x.penalties_amount) : '—'}</td>
                               <td style="padding:.5rem .7rem;color:var(--color-text-muted);">${x.penalties_count ? fmtD(x.penalties_from) + ' → ' + fmtD(x.penalties_to) : ''}</td>
                           </tr>`).join('')}
                       </tbody>
                   </table>
               </div>`;

        const save = document.getElementById('btn-save-process');
        save.style.display = nothing ? 'none' : '';
        openModal('modal-preview');
    } catch { showToast('Error de conexión.', 'error'); }
    finally { btn.disabled = false; btn.textContent = '⟳ Actualizar Cobros y Moras'; }
}

async function revertProcess(id) {
    const btn = document.getElementById('btn-confirm-revert');
    btn.disabled = true; btn.textContent = 'Restableciendo…';
    try {
        const r = await fetch(`${REVERT_BASE}/${id}/revert`, {
            method: 'POST',
            headers: {'X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
        });
        const j = await r.json();
        closeModal('modal-revert');
        showToast(j.message || (r.ok ? 'Restablecido.' : 'No se pudo restablecer.'), r.ok && j.status ? 'success' : 'error');
        if (r.ok && j.status) setTimeout(() => location.reload(), 1500);
    } catch { showToast('Error de conexión. No se modificó nada.', 'error'); }
    finally { btn.disabled = false; btn.textContent = 'Sí, restablecer'; }
}

async function runProcess() {
    const btn = document.getElementById('btn-save-process');
    btn.disabled = true; btn.textContent = 'Guardando…';
    try {
        const r = await fetch(PROCESS_URL, {
            method: 'POST',
            headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
            body: JSON.stringify({ campaign_uuid: CAMP_UUID }),
        });
        const j = await r.json();
        closeModal('modal-preview');
        if (r.ok && j.status) {
            const d = j.data;
            document.getElementById('process-result-body').innerHTML =
                `<strong style="color:var(--color-success);">Guardado ✓</strong><br>
                Miembros procesados: <strong>${d.members_processed ?? 0}</strong><br>
                Cuotas creadas: <strong>${d.fees_generated ?? 0}</strong> (${money(d.fees_amount)})<br>
                Moras creadas: <strong>${d.penalties_generated ?? 0}</strong> (${money(d.penalties_amount)})<br>
                <span style="font-size:.8rem;color:var(--color-text-muted);">Si algo no está bien, usa "↺ Restablecer última actualización".</span>`;
            openModal('modal-process-result');
        } else if (r.status === 409) {
            showToast(j.message || 'El proceso ya se está ejecutando.', 'error');
        } else {
            showToast((j.message || 'Error al guardar.') + ' No se guardó nada.', 'error');
        }
    } catch { showToast('Error de conexión. No se guardó nada.', 'error'); }
    finally { btn.disabled = false; btn.textContent = '💾 Guardar'; }
}

// ── Add Member ───────────────────────────────────────────────────────────────
async function openAddModal() {
    document.getElementById('add-err').style.display = 'none';
    document.getElementById('add-search').value = '';
    openModal('modal-add');
    const list = document.getElementById('avail-list');
    list.innerHTML = '<p style="color:var(--color-text-muted);padding:.5rem;">Loading…</p>';
    try {
        const r = await fetch(AVAIL_URL, {headers:{'Accept':'application/json','X-CSRF-TOKEN':CSRF}});
        const j = await r.json();
        _avail = j.status ? j.data : [];
        renderAvail(_avail);
    } catch {
        list.innerHTML = '<p style="color:var(--color-error);padding:.5rem;">Error loading members.</p>';
    }
}

function renderAvail(list) {
    const el = document.getElementById('avail-list');
    if (!list.length) {
        el.innerHTML = '<p style="color:var(--color-text-muted);text-align:center;padding:.75rem;">No available members.</p>';
        return;
    }
    el.innerHTML = list.map(m => `
        <div class="chk-item">
            <input type="checkbox" id="c${m.oid}" value="${m.oid}">
            <label for="c${m.oid}">${m.first_name} ${m.last_name} <span style="color:var(--color-text-muted);font-size:.78rem;">${m.identification}</span></label>
        </div>`).join('');
}

function filterAvail() {
    const q = document.getElementById('add-search').value.toLowerCase();
    renderAvail(_avail.filter(m =>
        (m.first_name+' '+m.last_name+' '+m.identification).toLowerCase().includes(q)));
}

async function submitEnroll() {
    const checked = [...document.querySelectorAll('#avail-list input:checked')];
    const err = document.getElementById('add-err');
    if (!checked.length) { err.textContent='Select at least one member.'; err.style.display='block'; return; }
    err.style.display='none';
    const btn = document.getElementById('btn-enroll');
    btn.disabled=true; btn.textContent='Enrolling…';
    try {
        const r = await fetch(ENROLL_URL,{
            method:'POST',
            headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
            body:JSON.stringify({member_oids:checked.map(c=>parseInt(c.value))})
        });
        const j = await r.json();
        if(r.ok && j.status){
            closeModal('modal-add');
            showBanner(j.message||'Members enrolled.');
            setTimeout(()=>location.reload(),1200);
        } else {
            err.textContent=j.message||'Error enrolling.'; err.style.display='block';
        }
    } catch { err.textContent='Connection error.'; err.style.display='block'; }
    finally { btn.disabled=false; btn.textContent='Enroll Selected'; }
}

// ── Remove Member ────────────────────────────────────────────────────────────
function confirmRemove(uuid, name) {
    _rmUuid = uuid;
    document.getElementById('remove-name').textContent = name;
    openModal('modal-remove');
}

async function submitRemove() {
    const btn = document.getElementById('btn-remove');
    btn.disabled=true; btn.textContent='Removing…';
    try {
        const r = await fetch(REMOVE_BASE+'/'+_rmUuid,{
            method:'DELETE',
            headers:{'X-CSRF-TOKEN':CSRF,'Accept':'application/json'}
        });
        const j = await r.json();
        if(r.ok && j.status){
            closeModal('modal-remove');
            showBanner('Member removed from campaign.');
            setTimeout(()=>location.reload(),1000);
        } else { showToast(j.message||'Error removing.','error'); }
    } catch { showToast('Connection error.','error'); }
    finally { btn.disabled=false; btn.textContent='Remove'; }
}

// ── Pay Member ───────────────────────────────────────────────────────────────
function openPayModal(memberOid, name, total, fees, pen, campaignOid) {
    _payMbr=memberOid; _payTotal=total; _payFees=fees; _payPen=pen; _payCmp=campaignOid;
    document.getElementById('pay-name').textContent      = name;
    document.getElementById('pi-fees').textContent       = '$'+fees.toFixed(2);
    document.getElementById('pi-pen').textContent        = '$'+pen.toFixed(2);
    document.getElementById('pi-total').textContent      = '$'+total.toFixed(2);
    document.getElementById('pay-amount').value          = total.toFixed(2);
    document.getElementById('pay-date').value            = new Date().toISOString().slice(0,10);
    document.getElementById('pay-notes').value           = '';
    document.getElementById('pay-err').style.display     = 'none';
    document.getElementById('err-amount').classList.remove('show');
    updateHint();
    openModal('modal-pay');
}

function updateHint() {
    const hint = document.getElementById('pay-hint');
    const amt  = parseFloat(document.getElementById('pay-amount').value)||0;
    if(amt<=0){hint.textContent='';return;}
    if(amt>=_payTotal){hint.style.color='var(--color-success)';hint.textContent='Covers full balance.';}
    else{hint.style.color='var(--color-warning)';hint.textContent=`Partial — $${(_payTotal-amt).toFixed(2)} will remain.`;}
}

async function submitPayment() {
    document.getElementById('pay-err').style.display='none';
    document.getElementById('err-amount').classList.remove('show');
    const amt = parseFloat(document.getElementById('pay-amount').value);
    if(!amt||amt<=0){ const el=document.getElementById('err-amount'); el.textContent='Amount must be > 0.'; el.classList.add('show'); return; }
    const btn=document.getElementById('btn-pay');
    btn.disabled=true; btn.textContent='Applying…';
    try {
        const r = await fetch(PAY_URL,{
            method:'POST',
            headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
            body:JSON.stringify({
                member_oid:_payMbr, campaign_oid:_payCmp,
                amount:amt, transaction_date:document.getElementById('pay-date').value,
                notes:document.getElementById('pay-notes').value.trim()||null
            })
        });
        const j = await r.json();
        if(r.ok && j.status){
            closeModal('modal-pay');
            const d=j.data;
            document.getElementById('pay-result').innerHTML=
                `<strong style="color:var(--color-success);">Payment registered ✓</strong><br>
                Amount: <strong>$${d.amount_paid.toFixed(2)}</strong><br>
                To penalties: <span style="color:var(--color-error);">$${d.applied_to_penalties.toFixed(2)}</span><br>
                To fees: <span style="color:var(--color-warning);">$${d.applied_to_fees.toFixed(2)}</span>
                ${d.overpayment>0?`<br><span style="color:var(--color-info);">Overpayment: $${d.overpayment.toFixed(2)}</span>`:''}`;
            openModal('modal-pay-result');
        } else if(r.status===422 && j.errors){
            Object.entries(j.errors).forEach(([f,m])=>{
                if(f==='amount'){const el=document.getElementById('err-amount');el.textContent=m[0];el.classList.add('show');}
            });
        } else {
            const e=document.getElementById('pay-err');
            e.textContent=j.message||'Unexpected error.'; e.style.display='block';
        }
    } catch { const e=document.getElementById('pay-err'); e.textContent='Connection error.'; e.style.display='block'; }
    finally { btn.disabled=false; btn.textContent='Apply Payment'; }
}

// ── Devolver ─────────────────────────────────────────────────────────────────
// Devolución = dinero que sale de la caja hacia el miembro (no cambia sus pagos ni su deuda)
const REFUND_BASE = '{{ url("v1/financial/campaigns/".$campaign["uuid"]) }}';
let _refundMbr = null, _refundMax = 0;

function openRefundModal(memberOid, name, paid, alreadyRefunded) {
    _refundMbr = memberOid;
    _refundMax = Math.round((paid - alreadyRefunded) * 100) / 100;
    document.getElementById('refund-name').textContent  = name;
    document.getElementById('refund-paid').textContent  = '$' + paid.toFixed(2);
    document.getElementById('refund-done').textContent  = '$' + alreadyRefunded.toFixed(2);
    document.getElementById('refund-max').textContent   = '$' + _refundMax.toFixed(2);
    document.getElementById('refund-amount').value      = '';
    document.getElementById('refund-notes').value       = '';
    const d = new Date();
    document.getElementById('refund-date').value =
        `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    document.getElementById('refund-err').style.display = 'none';
    updateRefundHint();
    openModal('modal-refund');
    document.getElementById('refund-amount').focus();
}

function setRefundTotal() {
    document.getElementById('refund-amount').value = _refundMax.toFixed(2);
    updateRefundHint();
}

function updateRefundHint() {
    const hint = document.getElementById('refund-hint');
    const amt  = parseFloat(document.getElementById('refund-amount').value) || 0;
    if (amt <= 0) { hint.textContent = ''; return; }
    if (amt > _refundMax + 0.001) {
        hint.style.color = 'var(--color-error)';
        hint.textContent = `No puede superar $${_refundMax.toFixed(2)}.`;
    } else if (Math.abs(amt - _refundMax) < 0.005) {
        hint.style.color = 'var(--color-warning)';
        hint.textContent = 'Se le devuelve todo lo que queda.';
    } else {
        hint.style.color = 'var(--color-text-muted)';
        hint.textContent = `Devolución parcial — quedarán $${(_refundMax - amt).toFixed(2)} por devolver.`;
    }
}

async function submitRefund() {
    const err = document.getElementById('refund-err');
    err.style.display = 'none';
    const amt = parseFloat(document.getElementById('refund-amount').value);
    if (!amt || amt <= 0 || amt > _refundMax + 0.001) {
        err.textContent = `Ingresa un monto entre $0.01 y $${_refundMax.toFixed(2)}.`;
        err.style.display = 'block';
        return;
    }
    const btn = document.getElementById('btn-refund');
    btn.disabled = true; btn.textContent = 'Devolviendo…';
    try {
        const r = await fetch(`${REFUND_BASE}/members/${_refundMbr}/refunds`, {
            method: 'POST',
            headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
            body: JSON.stringify({
                amount: amt, refund_date: document.getElementById('refund-date').value,
                notes: document.getElementById('refund-notes').value.trim() || null,
            }),
        });
        const j = await r.json();
        if (r.ok && j.status) {
            closeModal('modal-refund');
            showToast(`Devolución de $${amt.toFixed(2)} registrada. ✓`, 'success');
            setTimeout(() => location.reload(), 1200);
        } else {
            err.textContent = j.message || 'No se pudo registrar la devolución.';
            err.style.display = 'block';
        }
    } catch {
        err.textContent = 'Error de conexión. No se guardó nada.';
        err.style.display = 'block';
    } finally {
        btn.disabled = false; btn.textContent = 'Devolver';
    }
}

async function cancelRefund(refundUuid, btn) {
    if (!confirm('¿Anular esta devolución? Volverá a contarse como dinero disponible.')) return;
    btn.disabled = true; btn.textContent = 'Anulando…';
    try {
        const r = await fetch(`${REFUND_BASE}/refunds/${refundUuid}`, {
            method: 'DELETE',
            headers: {'X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
        });
        const j = await r.json();
        showToast(j.message || (r.ok ? 'Devolución anulada.' : 'No se pudo anular.'), r.ok && j.status ? 'success' : 'error');
        if (r.ok && j.status) { setTimeout(() => location.reload(), 900); return; }
    } catch { showToast('Error de conexión. No se modificó nada.', 'error'); }
    btn.disabled = false; btn.textContent = 'Anular';
}

function showBanner(msg){
    const el=document.getElementById('members-alert');
    el.textContent=msg; el.style.display='block';
    setTimeout(()=>el.style.display='none',3000);
}

// ── Payment History ───────────────────────────────────────────────────────────
const CAMP_UUID    = '{{ $campaign["uuid"] }}';
const UPDATE_URL   = '{{ route("campaigns.update", $campaign["uuid"]) }}';
const CAMP_PAYLOAD = {
    name:                '{{ addslashes($campaign["name"]) }}',
    description:         '{{ addslashes($campaign["description"] ?? "") }}',
    target_amount:       {{ (float)($campaign["target_amount"] ?? 0) }},
    monthly_fee_amount:  {{ (float)($campaign["monthly_fee_amount"] ?? 1.00) }},
    daily_penalty_rate:  {{ (float)($campaign["daily_penalty_rate"] ?? 0.05) }},
    due_day:             {{ (int)($campaign["due_day"] ?? 15) }},
    start_date:          '{{ $campaign["start_date"] ?? "" }}',
    end_date:            '{{ $campaign["end_date"] ?? "" }}',
};

async function openHistory(memberOid, name) {
    document.getElementById('history-name').textContent = name;
    document.getElementById('history-body').innerHTML =
        '<p style="color:var(--color-text-muted);padding:1rem 0;text-align:center;">Loading…</p>';
    openModal('modal-history');

    try {
        const r = await fetch(
            `/v1/financial/campaigns/${CAMP_UUID}/members/${memberOid}/transactions`,
            { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF } }
        );
        const j = await r.json();
        const rows = j.status ? j.data : [];

        if (!rows.length) {
            document.getElementById('history-body').innerHTML =
                '<p style="color:var(--color-text-muted);padding:1.5rem 0;text-align:center;">No payments recorded for this member in this campaign.</p>';
            return;
        }

        const isRef     = t => t.kind === 'refund';
        const totalPaid = rows.filter(t => !isRef(t)).reduce((s, t) => s + parseFloat(t.amount || 0), 0);
        const refunded  = rows.filter(isRef).reduce((s, t) => s + parseFloat(t.amount || 0), 0);

        document.getElementById('history-body').innerHTML = `
            <div style="margin-bottom:.75rem;display:flex;gap:1.5rem;flex-wrap:wrap;font-size:.84rem;">
                <span style="color:var(--color-text-muted);">Movimientos: <strong style="color:var(--color-text-primary);">${rows.length}</strong></span>
                <span style="color:var(--color-text-muted);">Pagado: <strong style="color:var(--color-success);">$${totalPaid.toFixed(2)}</strong></span>
                ${refunded > 0 ? `
                <span style="color:var(--color-text-muted);">Devuelto: <strong style="color:var(--color-warning);">-$${refunded.toFixed(2)}</strong></span>
                <span style="color:var(--color-text-muted);">Por devolver: <strong style="color:var(--color-text-primary);">$${(totalPaid - refunded).toFixed(2)}</strong></span>` : ''}
            </div>
            <table style="width:100%;border-collapse:collapse;font-size:.84rem;">
                <thead>
                    <tr style="border-bottom:1px solid var(--color-border);">
                        <th style="text-align:left;padding:.4rem .75rem;font-size:.72rem;color:var(--color-text-muted);text-transform:uppercase;letter-spacing:.06em;">#</th>
                        <th style="text-align:left;padding:.4rem .75rem;font-size:.72rem;color:var(--color-text-muted);text-transform:uppercase;letter-spacing:.06em;">Date</th>
                        <th style="text-align:right;padding:.4rem .75rem;font-size:.72rem;color:var(--color-text-muted);text-transform:uppercase;letter-spacing:.06em;">Amount</th>
                        <th style="text-align:left;padding:.4rem .75rem;font-size:.72rem;color:var(--color-text-muted);text-transform:uppercase;letter-spacing:.06em;">Type</th>
                        <th style="text-align:left;padding:.4rem .75rem;font-size:.72rem;color:var(--color-text-muted);text-transform:uppercase;letter-spacing:.06em;">Notes</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    ${rows.map((t, i) => { const amt = parseFloat(t.amount || 0), isRefund = isRef(t); return `
                    <tr style="border-bottom:1px solid var(--color-border);">
                        <td style="padding:.6rem .75rem;color:var(--color-text-muted);font-size:.78rem;">${i + 1}</td>
                        <td style="padding:.6rem .75rem;color:var(--color-text-secondary);">${t.transaction_date ?? '—'}</td>
                        <td style="padding:.6rem .75rem;text-align:right;font-weight:700;color:${isRefund ? 'var(--color-warning)' : 'var(--color-success)'};">${isRefund ? '-' : ''}$${Math.abs(amt).toFixed(2)}</td>
                        <td style="padding:.6rem .75rem;">
                            <span style="font-size:.75rem;padding:.15rem .55rem;border-radius:9999px;background:${isRefund ? 'var(--color-warning-bg)' : 'var(--color-success-bg)'};color:${isRefund ? 'var(--color-warning)' : 'var(--color-success)'};">
                                ${isRefund ? 'devolución' : (t.transaction_type ?? 'income')}
                            </span>
                        </td>
                        <td style="padding:.6rem .75rem;color:var(--color-text-muted);font-size:.8rem;">${t.notes ?? '—'}</td>
                        <td style="padding:.6rem .75rem;text-align:right;">${isRefund
                            ? `<button class="btn btn-danger" style="padding:.2rem .6rem;font-size:.75rem;" onclick="cancelRefund('${t.uuid}', this)">Anular</button>`
                            : ''}</td>
                    </tr>`; }).join('')}
                </tbody>
            </table>`;
    } catch {
        document.getElementById('history-body').innerHTML =
            '<p style="color:var(--color-error);padding:1rem 0;text-align:center;">Error loading history.</p>';
    }
}
</script>
</body>
</html>
