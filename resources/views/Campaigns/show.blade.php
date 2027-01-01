@php
    // ── Miembros: datos listos para la vista y para el JS ─────────────────────
    $rows = collect($members ?? [])->map(function ($m) {
        $name = trim(($m['first_name'] ?? '').' '.($m['last_name'] ?? ''));
        $paid = (float) ($m['total_paid_in_campaign'] ?? 0);
        $refd = (float) ($m['refunded_in_campaign'] ?? 0);

        return [
            'oid'        => (int) $m['member_oid'],
            'cm_uuid'    => $m['cm_uuid'] ?? null,
            'name'       => $name,
            'ci'         => (string) ($m['identification'] ?? ''),
            'fees'       => (float) ($m['fees_balance'] ?? 0),
            'pen'        => (float) ($m['penalties_balance'] ?? 0),
            'total'      => (float) ($m['total_balance'] ?? 0),
            'paid'       => $paid,
            'refunded'   => $refd,
            'refundable' => round($paid - $refd, 2),
            'pen_paid'   => (float) ($m['penalties_paid'] ?? 0),
            'last'       => $m['last_payment_date'] ?? null,
            'search'     => \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($name.' '.($m['identification'] ?? ''))),
        ];
    })
    // Primero los que deben (de mayor a menor deuda), después los que están al día por nombre
    ->sortBy([
        fn ($a, $b) => ($b['total'] > 0.005) <=> ($a['total'] > 0.005),
        fn ($a, $b) => $b['total'] <=> $a['total'],
        fn ($a, $b) => strcasecmp($a['name'], $b['name']),
    ])->values();

    $withDebt  = $rows->where('total', '>', 0.005)->count();
    $upToDate  = $rows->count() - $withDebt;
    $totalDue  = round($rows->sum('total'), 2);

    // ── Meta y caja ───────────────────────────────────────────────────────────
    $hasTarget     = $campaign['target_amount'] > 0;
    $pct           = $hasTarget ? min(100, round(($campaign['collected_amount'] / $campaign['target_amount']) * 100, 1)) : 0;
    $remaining     = max(0, $campaign['target_amount'] - $campaign['collected_amount']);

    $expenses      = $expenses ?? [];
    $budgets       = $budgets ?? [];
    $totalSpent    = array_sum(array_column($expenses, 'amount'));
    $collectedCash = (float) $campaign['collected_amount'];
    $totalRefunded = (float) ($refunded ?? 0);
    $available     = round($collectedCash - $totalSpent - $totalRefunded, 2);   // En caja
    $totalReserved = round(array_sum(array_column($budgets, 'amount')), 2);
    $free          = round($available - $totalReserved, 2);                     // Libre si se hacen todas las compras
    $today         = now()->toDateString();

    $money  = fn (float $v) => ($v < 0 ? '-' : '').'$'.number_format(abs($v), 2);
    $fdate  = fn (?string $d) => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : '—';

    // ── Cobros y moras ────────────────────────────────────────────────────────
    $lastExec   = $lastExecution ?? null;
    $ranToday   = $lastExec
        && \Carbon\Carbon::parse($lastExec->execution_date)->isToday()
        && $lastExec->execution_status === 'completed';
    $isReverted = $lastExec && $lastExec->execution_status === 'reverted';
    $canRevert  = $lastExec
        && $lastExec->execution_status === 'completed'
        && ($lastExec->fees_generated + $lastExec->penalties_generated) > 0;

    $statusLabel = ['draft' => 'Borrador', 'active' => 'Activa', 'completed' => 'Finalizada', 'cancelled' => 'Cancelada'][$campaign['campaign_status']] ?? ucfirst($campaign['campaign_status']);
@endphp
<x-layout.app>
    <x-slot:title>{{ $campaign['name'] }} — FestiFondo</x-slot:title>
    <x-slot:head>
    <style>
        [hidden]{display:none!important;}

        /* ── Piezas básicas ─────────────────────────────────────────────── */
        .badge{display:inline-flex;align-items:center;padding:.2rem .7rem;border-radius:var(--radius-full);font-size:.75rem;font-weight:600;white-space:nowrap;}
        .badge-draft{background:var(--color-bg-elevated);color:var(--color-text-secondary);} .badge-active{background:var(--color-success-bg);color:var(--color-success);}
        .badge-completed{background:var(--color-info-bg);color:var(--color-info);} .badge-cancelled{background:var(--color-error-bg);color:var(--color-error);}
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:.35rem;padding:.45rem .85rem;border-radius:var(--radius-md);font-size:.84rem;font-weight:500;border:none;transition:background .15s,color .15s;text-decoration:none;white-space:nowrap;min-height:38px;}
        .btn-primary{background:var(--color-primary);color:var(--color-text-on-color);} .btn-primary:hover{background:var(--color-primary-hover);}
        .btn-success{background:var(--color-success);color:var(--color-text-on-color);}
        .btn-ghost{background:transparent;color:var(--color-text-secondary);border:1px solid var(--color-border-subtle);} .btn-ghost:hover{background:var(--color-bg-overlay);color:var(--color-text-primary);}
        .btn-danger{background:transparent;color:var(--color-error);border:1px solid var(--color-error);} .btn-danger:hover{background:var(--color-error-bg);}
        .btn-wa{background:var(--color-whatsapp);color:var(--color-text-on-color);}
        .btn-sm{min-height:30px;padding:.2rem .6rem;font-size:.75rem;}
        .btn:disabled{opacity:.5;cursor:not-allowed;}
        .c-green{color:var(--color-success);} .c-red{color:var(--color-error);} .c-warn{color:var(--color-warning);}
        .c-accent{color:var(--color-accent);} .c-blue{color:var(--color-primary-light);} .c-muted{color:var(--color-text-muted);}

        .only-desktop{display:none;}
        .back-link{display:inline-flex;align-items:center;gap:.3rem;font-size:.85rem;color:var(--color-text-secondary);text-decoration:none;}

        /* ── Cabecera ───────────────────────────────────────────────────── */
        .camp-head{display:flex;align-items:center;gap:.75rem 1rem;margin:.75rem 0 1.25rem;flex-wrap:wrap;}
        .camp-title{flex:1 1 240px;min-width:0;display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;}
        .camp-title h1{font-size:1.3rem;font-weight:700;word-break:break-word;line-height:1.25;}
        .camp-actions{display:flex;gap:.5rem;flex-wrap:wrap;}

        /* Menú desplegable simple con <details> */
        .menu{position:relative;}
        .menu > summary{list-style:none;} .menu > summary::-webkit-details-marker{display:none;}
        .menu-list{position:absolute;right:0;top:calc(100% + 6px);z-index:40;min-width:230px;padding:.35rem;background:var(--color-bg-elevated);border:1px solid var(--color-border-subtle);border-radius:var(--radius-lg);box-shadow:var(--shadow-lg);}
        .menu-list button{display:flex;flex-direction:column;align-items:flex-start;width:100%;text-align:left;padding:.6rem .75rem;border:0;background:transparent;border-radius:var(--radius-md);color:var(--color-text-primary);font-size:.875rem;}
        .menu-list button:hover{background:var(--color-bg-overlay);}
        .menu-list button small{color:var(--color-text-muted);font-size:.75rem;}
        .menu-list button.danger{color:var(--color-error);}
        .camp-actions .menu-list{left:0;right:auto;}   /* en celular las acciones quedan a la izquierda */
        .desc-box{background:var(--color-bg-elevated);border:1px solid var(--color-border-subtle);border-radius:var(--radius-md);padding:1rem;color:var(--color-text-primary);font-size:.9rem;line-height:1.6;white-space:pre-wrap;overflow-wrap:anywhere;max-height:50vh;overflow-y:auto;}

        /* ── Indicadores ────────────────────────────────────────────────── */
        .stats{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.75rem;margin-bottom:1.25rem;}
        .stat-card{background:var(--color-bg-surface);border:1px solid var(--color-border);border-radius:var(--radius-xl);padding:.9rem 1rem;min-width:0;}
        .stat-card .lbl{font-size:.7rem;color:var(--color-text-muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:.3rem;}
        .stat-card .val{font-size:1.15rem;font-weight:700;}
        .stat-card .sub{font-size:.72rem;color:var(--color-text-muted);margin-top:.3rem;}
        .progress-bar-bg{background:var(--color-bg-overlay);border-radius:var(--radius-full);height:6px;overflow:hidden;margin-top:.45rem;}
        .progress-bar-fill{height:100%;border-radius:var(--radius-full);background:linear-gradient(90deg,var(--color-primary),var(--color-accent));}
        .mini-stats{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.6rem;margin-bottom:1rem;}

        /* ── Cobros y moras ─────────────────────────────────────────────── */
        .billing{margin-bottom:1.25rem;padding:1rem 1.1rem;background:linear-gradient(135deg,var(--color-primary-subtle),var(--color-bg-elevated));border:1px solid var(--color-primary);border-radius:var(--radius-lg);display:flex;align-items:center;justify-content:space-between;gap:.9rem 1.5rem;flex-wrap:wrap;}
        .billing h2{font-size:.95rem;font-weight:700;margin-bottom:.25rem;}
        .billing p{font-size:.82rem;color:var(--color-text-secondary);}
        .billing-actions{display:flex;gap:.5rem;flex-wrap:wrap;flex:1 1 100%;}
        .billing-actions .btn{flex:1;}

        /* ── Secciones ──────────────────────────────────────────────────── */
        .card{background:var(--color-bg-elevated);border:1px solid var(--color-border);border-radius:var(--radius-lg);padding:1rem;margin-bottom:1.25rem;}
        .card-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;flex-wrap:wrap;gap:.6rem;}
        .card-title{font-size:.85rem;font-weight:700;color:var(--color-text-secondary);text-transform:uppercase;letter-spacing:.06em;}
        .card-title .count{color:var(--color-text-muted);font-weight:500;}
        .empty{padding:1.75rem 1rem;text-align:center;color:var(--color-text-muted);font-size:.875rem;}

        /* Buscador y filtros de miembros */
        .mtools{display:flex;flex-direction:column;gap:.6rem;margin-bottom:.9rem;}
        .chips{display:flex;gap:.4rem;flex-wrap:wrap;}
        .chip{display:inline-flex;align-items:center;gap:.35rem;min-height:34px;padding:.3rem .8rem;border-radius:var(--radius-full);border:1px solid var(--color-border-subtle);background:transparent;color:var(--color-text-secondary);font-size:.8rem;font-weight:500;}
        .chip b{color:var(--color-text-muted);font-weight:600;}
        .chip.active{background:var(--color-primary-subtle);border-color:var(--color-primary);color:var(--color-primary-light);}
        .chip.active b{color:inherit;}

        /* ── Lista de miembros: tarjetas en celular, tabla en escritorio ── */
        .mlist-head{display:none;}
        .mrow{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.25rem .75rem;padding:.85rem .9rem;margin-bottom:.6rem;background:var(--color-bg-surface);border:1px solid var(--color-border);border-radius:var(--radius-lg);}
        .mrow.has-debt{border-left:3px solid var(--color-error);}
        .m-who{grid-column:1;grid-row:1;min-width:0;}
        .m-name{display:block;font-weight:600;color:var(--color-text-primary);word-break:break-word;}
        .m-ci{font-size:.75rem;color:var(--color-accent);}
        .m-debt{grid-column:2;grid-row:1;text-align:right;}
        .amt{display:block;font-weight:700;white-space:nowrap;}
        .m-debt .amt{font-size:1.05rem;}
        .m-sub{display:block;font-size:.72rem;color:var(--color-text-muted);white-space:nowrap;}
        .ok-badge{display:inline-block;font-size:.75rem;font-weight:600;padding:.15rem .55rem;border-radius:var(--radius-full);background:var(--color-success-bg);color:var(--color-success);white-space:nowrap;}
        .m-paid,.m-last{font-size:.78rem;color:var(--color-text-muted);}
        .m-paid{grid-column:1;} .m-last{grid-column:2;text-align:right;}
        .m-paid .amt,.m-paid .m-sub{display:inline;font-size:.78rem;}
        .m-paid::before{content:'Pagado ';} .m-last::before{content:'Último pago ';}
        .m-actions{grid-column:1/-1;display:flex;gap:.5rem;margin-top:.55rem;}
        .m-actions .btn{min-height:42px;}
        .m-actions .btn-pay{flex:1;font-size:.95rem;font-weight:600;}
        .m-actions .btn-hist{flex:1;}
        .btn-icon{width:42px;padding:0;font-size:1.1rem;}

        /* ── Listas de apartados y egresos ──────────────────────────────── */
        .rlist-head{display:none;}
        .rrow{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.2rem .75rem;padding:.8rem .9rem;margin-bottom:.6rem;background:var(--color-bg-surface);border:1px solid var(--color-border);border-radius:var(--radius-lg);}
        .r-main{grid-column:1;grid-row:1;min-width:0;font-weight:500;color:var(--color-text-primary);word-break:break-word;}
        .r-amt{grid-column:2;grid-row:1;text-align:right;font-weight:700;white-space:nowrap;}
        .r-meta{grid-column:1/-1;font-size:.78rem;color:var(--color-text-muted);}
        .r-actions{grid-column:1/-1;display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.45rem;}
        .r-actions .btn{flex:1;min-height:40px;}

        /* ── Modales: hoja inferior en celular, ventana centrada en PC ───── */
        .modal-overlay{display:none;position:fixed;inset:0;background:var(--color-backdrop);z-index:80;align-items:flex-end;justify-content:center;}
        .modal-overlay.open{display:flex;}
        .modal{background:var(--color-bg-elevated);border:1px solid var(--color-border-subtle);border-radius:var(--radius-xl) var(--radius-xl) 0 0;padding:1.1rem 1.1rem calc(1.1rem + env(safe-area-inset-bottom));width:100%;max-height:92dvh;overflow-y:auto;box-shadow:var(--shadow-md);}
        .modal-head{display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem;margin-bottom:1rem;}
        .modal-head h3{font-size:1.05rem;font-weight:600;line-height:1.35;}
        .modal-x{flex-shrink:0;width:36px;height:36px;border-radius:var(--radius-md);border:0;background:transparent;color:var(--color-text-muted);font-size:1.5rem;line-height:1;}
        .modal-x:hover{background:var(--color-bg-overlay);color:var(--color-text-primary);}
        .modal-foot{display:flex;gap:.6rem;margin-top:1.1rem;}
        .modal-foot .btn{flex:1;min-height:46px;font-size:.9rem;}
        .modal p.lead{color:var(--color-text-secondary);font-size:.9rem;line-height:1.6;}
        .form-group{margin-bottom:.85rem;}
        .form-group label,.lbl-form{display:block;font-size:.8rem;font-weight:500;color:var(--color-text-secondary);margin-bottom:.3rem;}
        .form-control{width:100%;padding:.6rem .75rem;background:var(--color-bg-overlay);border:1px solid var(--color-border-subtle);border-radius:var(--radius-md);color:var(--color-text-primary);font-size:1rem;outline:none;min-height:42px;}
        .form-control:focus{border-color:var(--color-primary);box-shadow:0 0 0 3px var(--color-focus-ring);}
        .form-2{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:0 .75rem;}
        .field-error{font-size:.78rem;color:var(--color-error);margin-top:.25rem;display:none;}
        .field-error.show{display:block;}
        .hint{font-size:.78rem;display:block;margin-top:.25rem;}
        .note{color:var(--color-text-muted);font-size:.78rem;line-height:1.5;margin-top:.25rem;}
        .alert{padding:.7rem 1rem;border-radius:var(--radius-md);font-size:.875rem;margin-bottom:.9rem;}
        .alert-error{background:var(--color-error-bg);color:var(--color-error);}
        .alert-success{background:var(--color-success-bg);color:var(--color-success);}
        .infobox{display:grid;grid-template-columns:1fr 1fr;gap:.45rem;background:var(--color-bg-overlay);border-radius:var(--radius-md);padding:.75rem .85rem;margin-bottom:.9rem;font-size:.84rem;}
        .infobox .full{grid-column:1/-1;border-top:1px solid var(--color-border);padding-top:.45rem;}
        .chk-list{max-height:260px;overflow-y:auto;border:1px solid var(--color-border-subtle);border-radius:var(--radius-md);padding:.35rem;}
        .chk-item{display:flex;align-items:center;gap:.6rem;padding:.55rem .5rem;border-radius:var(--radius-md);}
        .chk-item:hover{background:var(--color-bg-overlay);}
        .chk-item input[type=checkbox]{accent-color:var(--color-primary);width:18px;height:18px;flex-shrink:0;}
        .chk-item label{font-size:.9rem;color:var(--color-text-secondary);flex:1;}

        /* Pago */
        .pay-due{display:flex;align-items:baseline;justify-content:space-between;gap:.5rem;flex-wrap:wrap;background:var(--color-bg-overlay);border-radius:var(--radius-md);padding:.75rem .85rem;margin-bottom:1rem;}
        .pay-due strong{font-size:1.25rem;color:var(--color-error);}
        .pay-due span{font-size:.8rem;color:var(--color-text-muted);}
        .money-input{display:flex;align-items:center;gap:.4rem;background:var(--color-bg-overlay);border:1px solid var(--color-border-subtle);border-radius:var(--radius-md);padding:0 .85rem;}
        .money-input:focus-within{border-color:var(--color-primary);box-shadow:0 0 0 3px var(--color-focus-ring);}
        .money-input span{font-size:1.5rem;font-weight:700;color:var(--color-text-muted);}
        .money-input input{flex:1;min-width:0;border:0;background:transparent;outline:none;color:var(--color-text-primary);font-size:1.75rem;font-weight:700;padding:.5rem 0;}
        #pay-chips{margin-top:.6rem;}
        .pay-split{font-size:.82rem;color:var(--color-text-secondary);margin-top:.7rem;line-height:1.6;min-height:1.3em;}

        /* Historial */
        .hsum{display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.9rem;}
        .hsum span{font-size:.78rem;padding:.3rem .65rem;border-radius:var(--radius-full);background:var(--color-bg-overlay);color:var(--color-text-muted);}
        .hsum strong{color:var(--color-text-primary);}
        .hrow{padding:.75rem .1rem;border-bottom:1px solid var(--color-border);}
        .hrow:last-child{border-bottom:0;}
        .h-top{display:flex;align-items:center;gap:.6rem;}
        .h-date{font-size:.85rem;color:var(--color-text-secondary);}
        .h-amt{margin-left:auto;font-weight:700;white-space:nowrap;}
        .tag{font-size:.72rem;padding:.12rem .5rem;border-radius:var(--radius-full);background:var(--color-success-bg);color:var(--color-success);}
        .is-refund .tag{background:var(--color-warning-bg);color:var(--color-warning);}
        .h-sub{font-size:.78rem;color:var(--color-text-muted);margin-top:.3rem;display:flex;align-items:center;justify-content:space-between;gap:.5rem;}

        #toast{position:fixed;top:1rem;left:1rem;right:1rem;z-index:9999;padding:.8rem 1.1rem;border-radius:var(--radius-md);font-size:.9rem;font-weight:500;box-shadow:var(--shadow-lg);display:none;}

        /* ── Celular grande ─────────────────────────────────────────────── */
        @media (min-width:640px){
            .modal-overlay{align-items:center;padding:1rem;}
            .modal{border-radius:var(--radius-xl);max-width:500px;padding:1.5rem 1.6rem;max-height:90vh;}
            .modal.modal-sm{max-width:420px;}
            .modal.modal-wide{max-width:680px;}
            .modal-foot{justify-content:flex-end;}
            .modal-foot .btn{flex:none;min-height:40px;}
            .form-control{font-size:.9rem;}
            #toast{left:auto;right:1.25rem;top:1.25rem;}
            .mtools{flex-direction:row;align-items:center;}
            .mtools .form-control{max-width:320px;}
            .billing-actions{flex:none;}
            .billing-actions .btn{flex:none;}
        }

        /* ── Tablet / escritorio: apartados y egresos pasan a ser tabla ─── */
        @media (min-width:768px){
            .only-desktop{display:block;}
            .back-link{display:none;}
            .camp-actions .menu-list{left:auto;right:0;}
            .camp-title h1{font-size:1.5rem;}
            .stats{grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem;}
            .stat-card{padding:1.1rem 1.25rem;}
            .stat-card .val{font-size:1.3rem;}
            .card{padding:1.25rem 1.5rem;}
            .billing{padding:1.2rem 1.5rem;}
            .mini-stats{grid-template-columns:repeat(auto-fit,minmax(170px,1fr));max-width:560px;}

            .rlist-head,.rrow{column-gap:.75rem;align-items:center;}
            .rlist-head{display:grid;padding:.55rem 1rem;border-bottom:1px solid var(--color-border);}
            .rlist-head span{font-size:.7rem;font-weight:600;letter-spacing:.07em;color:var(--color-text-muted);text-transform:uppercase;}
            .rrow{padding:.65rem 1rem;margin:0;background:transparent;border:0;border-bottom:1px solid var(--color-border);border-radius:0;}
            .rrow:hover{background:var(--color-row-hover);}
            .rrow > *{grid-column:auto;grid-row:auto;}
            .r-meta{font-size:.82rem;}
            .r-actions{margin:0;flex-wrap:nowrap;justify-content:flex-end;}
            .r-actions .btn{flex:none;min-height:34px;}
            .rlist-budget .rlist-head,.rlist-budget .rrow{grid-template-columns:minmax(0,1.8fr) minmax(0,1.1fr) 100px minmax(0,1.3fr) auto;}
            .rlist-expense .rlist-head,.rlist-expense .rrow{grid-template-columns:100px minmax(0,2fr) 100px minmax(0,1.5fr) auto;}
            .rlist-head .num,.rrow .r-amt{text-align:right;}
        }

        /* Tarjetas de miembros en grilla (tablet / escritorio chico) */
        @media (min-width:640px) and (max-width:1199.98px){
            .mlist{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:.75rem;}
            .mrow{margin:0;}
        }

        /* ── Escritorio ancho: la lista de miembros pasa a ser tabla ────── */
        @media (min-width:1200px){
            .mlist-head,.mrow{grid-template-columns:minmax(150px,1.6fr) minmax(125px,1.1fr) minmax(105px,1fr) minmax(90px,.75fr) 215px;column-gap:.75rem;align-items:center;}
            .mlist-head{display:grid;padding:.55rem 1rem;border-bottom:1px solid var(--color-border);}
            .mlist-head span,.rlist-head span{font-size:.7rem;font-weight:600;letter-spacing:.07em;color:var(--color-text-muted);text-transform:uppercase;}
            .mrow{padding:.65rem 1rem;margin:0;background:transparent;border:0;border-bottom:1px solid var(--color-border);border-radius:0;}
            .mrow.has-debt{border-left:0;}
            .mrow:hover{background:var(--color-row-hover);}
            .mrow > *{grid-column:auto;grid-row:auto;text-align:left;}
            .m-paid::before,.m-last::before{content:none;}
            .m-paid .amt{display:block;font-size:.875rem;} .m-paid .m-sub{display:block;font-size:.72rem;}
            .m-paid .amt{color:var(--color-success);}
            .m-last{font-size:.82rem;}
            .m-actions{margin:0;justify-content:flex-end;}
            .m-actions .btn{min-height:34px;}
            .m-actions .btn-pay,.m-actions .btn-hist{flex:none;font-size:.84rem;}
            .btn-icon{width:34px;}
        }
    </style>
    </x-slot:head>

    {{-- ── Navegación ──────────────────────────────────────────────────────── --}}
    <div class="only-desktop">
        <x-ui.breadcrumb :items="[
            ['label' => 'Inicio',   'url' => '/'],
            ['label' => 'Campañas', 'url' => '/v1/financial/campaigns'],
            ['label' => $campaign['name']],
        ]" />
    </div>
    <a href="/v1/financial/campaigns" class="back-link">← Campañas</a>

    {{-- ── Título y acciones ───────────────────────────────────────────────── --}}
    <div class="camp-head">
        <div class="camp-title">
            <h1>{{ $campaign['name'] }}</h1>
            <span class="badge badge-{{ $campaign['campaign_status'] }}">{{ $statusLabel }}</span>
        </div>
        <div class="camp-actions">
            @if($campaign['campaign_status'] === 'draft')
                <button class="btn btn-success" id="btn-activate" onclick="activateCampaign()">▶ Activar campaña</button>
            @endif
            <button type="button" class="btn btn-ghost" onclick="openDescriptionModal()">📋 Plan y recaudación</button>
            <a href="{{ route('campaigns.edit', $campaign['uuid']) }}" class="btn btn-ghost">✏️ Editar</a>
            <details class="menu">
                <summary class="btn btn-wa" title="Copiar un resumen para pegarlo en WhatsApp">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                    </svg>
                    Compartir ▾
                </summary>
                <div class="menu-list">
                    <button type="button" onclick="copyWhatsApp(true)">Transparencia con mora<small>Deuda y pagos separando la mora</small></button>
                    <button type="button" onclick="copyWhatsApp(false)">Transparencia sin mora<small>Solo cuotas, sin contar la mora</small></button>
                    <button type="button" onclick="copyCashSummary()">Resumen de caja<small>Recaudado, gastos, devoluciones y lo que queda</small></button>
                </div>
            </details>
        </div>
    </div>

    {{-- ── Indicadores ─────────────────────────────────────────────────────── --}}
    <div class="stats">
        <div class="stat-card">
            <div class="lbl">Recaudado</div>
            <div class="val c-green">{{ $money($collectedCash) }}</div>
            @if($hasTarget)
                <div class="progress-bar-bg"><div class="progress-bar-fill" style="width:{{ $pct }}%;"></div></div>
                <div class="sub">{{ $pct }}% de {{ $money((float) $campaign['target_amount']) }} · faltan {{ $money((float) $remaining) }}</div>
            @else
                <div class="sub">Sin meta</div>
            @endif
        </div>
        <div class="stat-card">
            <div class="lbl">Por cobrar</div>
            <div class="val {{ $totalDue > 0 ? 'c-red' : 'c-muted' }}">{{ $money($totalDue) }}</div>
            <div class="sub">{{ $withDebt }} {{ $withDebt === 1 ? 'miembro con deuda' : 'miembros con deuda' }}</div>
        </div>
        <div class="stat-card">
            <div class="lbl">En caja</div>
            <div class="val {{ $available < 0 ? 'c-red' : 'c-accent' }}">{{ $money($available) }}</div>
            <div class="sub">Recaudado − gastos − devoluciones</div>
        </div>
        <div class="stat-card">
            <div class="lbl">Miembros</div>
            <div class="val c-blue">{{ $rows->count() }}</div>
            <div class="sub">{{ $upToDate }} al día</div>
        </div>
    </div>

    {{-- ── Cobros y moras ──────────────────────────────────────────────────── --}}
    <div class="billing">
        <div>
            <h2>Cobros y moras</h2>
            @if($lastExec)
                <p>
                    Última actualización:
                    <strong style="color:var(--color-text-primary);">{{ \Carbon\Carbon::parse($lastExec->execution_date)->format('d/m/Y') }}</strong>
                    — {{ $lastExec->fees_generated }} cuotas, {{ $lastExec->penalties_generated }} moras, {{ $lastExec->members_processed }} miembros
                    @if($ranToday)
                        <span class="c-green" style="font-weight:600;margin-left:.35rem;">✓ Ya se actualizó hoy</span>
                    @endif
                    @if($isReverted)
                        <span class="c-warn" style="font-weight:600;margin-left:.35rem;">↺ Restablecida (se deshicieron sus cuotas y moras)</span>
                    @endif
                </p>
            @else
                <p class="c-muted">Todavía no se ha actualizado.</p>
            @endif
        </div>
        <div class="billing-actions">
            @if($canRevert)
                <button class="btn btn-ghost" id="btn-revert" onclick="openModal('modal-revert')"
                        title="Deshace la última actualización: borra las cuotas y moras que creó">↺ Restablecer última</button>
            @endif
            <button class="btn btn-primary" id="btn-process" onclick="previewProcess()">⟳ Actualizar cobros y moras</button>
        </div>
    </div>

    {{-- ── Miembros ────────────────────────────────────────────────────────── --}}
    <section class="card" aria-labelledby="members-title">
        <div class="card-header">
            <span class="card-title" id="members-title">Miembros <span class="count">({{ $rows->count() }})</span></span>
            <button class="btn btn-ghost" onclick="openAddModal()">+ Agregar miembros</button>
        </div>

        <div id="members-alert" style="display:none;" class="alert alert-success"></div>

        @if($rows->isNotEmpty())
            <div class="mtools">
                <input type="search" class="form-control" id="m-search" placeholder="Buscar por nombre o CI…" autocomplete="off" aria-label="Buscar miembro">
                <div class="chips" role="group" aria-label="Filtrar miembros">
                    <button type="button" class="chip active" data-filter="all">Todos <b>{{ $rows->count() }}</b></button>
                    <button type="button" class="chip" data-filter="debt">Con deuda <b>{{ $withDebt }}</b></button>
                    <button type="button" class="chip" data-filter="ok">Al día <b>{{ $upToDate }}</b></button>
                </div>
            </div>
        @endif

        <div class="mlist">
            <div class="mlist-head" aria-hidden="true">
                <span>Miembro</span><span>Debe</span><span>Pagado</span><span>Último pago</span><span></span>
            </div>

            @forelse($rows as $m)
                @php $hasDebt = $m['total'] > 0.005; @endphp
                <div class="mrow {{ $hasDebt ? 'has-debt' : '' }}" data-search="{{ $m['search'] }}" data-debt="{{ $hasDebt ? 1 : 0 }}">
                    <div class="m-who">
                        <span class="m-name">{{ $m['name'] }}</span>
                        <span class="m-ci">CI {{ $m['ci'] !== '' ? $m['ci'] : '—' }}</span>
                    </div>
                    <div class="m-debt">
                        @if($hasDebt)
                            <span class="amt c-red">{{ $money($m['total']) }}</span>
                            <span class="m-sub">Cuotas {{ $money($m['fees']) }} · Mora {{ $money($m['pen']) }}</span>
                        @else
                            <span class="ok-badge">✓ Al día</span>
                        @endif
                    </div>
                    <div class="m-paid">
                        <span class="amt">{{ $money($m['paid']) }}</span>
                        @if($m['refunded'] > 0)
                            <span class="m-sub c-warn">· devuelto {{ $money($m['refunded']) }}</span>
                        @endif
                    </div>
                    <div class="m-last">{{ $fdate($m['last']) }}</div>
                    <div class="m-actions">
                        @if($hasDebt)
                            <button class="btn btn-primary btn-pay" onclick="openPayModal({{ $m['oid'] }})">💵 Pagar</button>
                        @endif
                        <button class="btn btn-ghost btn-hist" onclick="openHistory({{ $m['oid'] }})">Historial</button>
                        <details class="menu">
                            <summary class="btn btn-ghost btn-icon" aria-label="Más acciones para {{ $m['name'] }}">⋯</summary>
                            <div class="menu-list">
                                @if($m['refundable'] > 0)
                                    <button type="button" onclick="openRefundModal({{ $m['oid'] }})">↩ Devolver dinero<small>Puede devolver hasta {{ $money($m['refundable']) }}</small></button>
                                @endif
                                <button type="button" class="danger" onclick="confirmRemove({{ $m['oid'] }})">Quitar de la campaña<small>Su historial de pagos se conserva</small></button>
                            </div>
                        </details>
                    </div>
                </div>
            @empty
                <p class="empty">Todavía no hay miembros en esta campaña. Usa "+ Agregar miembros" para empezar.</p>
            @endforelse
        </div>
        <p class="empty" id="m-empty" hidden>Ningún miembro coincide con la búsqueda.</p>
    </section>

    {{-- ── Apartados (dinero reservado para compras futuras) ────────────────── --}}
    <section class="card">
        <div class="card-header">
            <span class="card-title">📌 Apartados</span>
            <button class="btn btn-primary" onclick="openBudgetModal()">+ Apartar dinero</button>
        </div>

        <div class="mini-stats">
            <div class="stat-card">
                <div class="lbl">Apartado</div>
                <div class="val {{ $totalReserved > 0 ? 'c-warn' : 'c-muted' }}">{{ $money($totalReserved) }}</div>
            </div>
            <div class="stat-card">
                <div class="lbl">Libre</div>
                <div class="val {{ $free < 0 ? 'c-red' : 'c-green' }}">{{ $money($free) }}</div>
                @if($free < 0)
                    <div class="sub c-red">Falta dinero para todo lo apartado</div>
                @else
                    <div class="sub">Si se hacen todas las compras</div>
                @endif
            </div>
        </div>

        <div class="rlist rlist-budget">
            <div class="rlist-head" aria-hidden="true">
                <span>Para</span><span>Fecha planeada</span><span class="num">Apartado</span><span>Notas</span><span></span>
            </div>
            @forelse($budgets as $b)
                @php $overdue = $b['planned_date'] && $b['planned_date'] < $today; @endphp
                <div class="rrow">
                    <div class="r-main">{{ $b['description'] }}</div>
                    <div class="r-meta">
                        {{ $b['planned_date'] ? \Carbon\Carbon::parse($b['planned_date'])->format('d/m/Y') : 'Sin fecha' }}
                        @if($overdue)
                            <span class="c-warn" style="font-weight:600;"> · ⚠ Fecha pasada: ¿se compró?</span>
                        @endif
                    </div>
                    <div class="r-amt c-warn">{{ $money((float) $b['amount']) }}</div>
                    <div class="r-meta">{{ $b['notes'] ?? '' }}</div>
                    <div class="r-actions">
                        <button class="btn btn-success" data-budget='@json($b)' onclick="openBuyModal(JSON.parse(this.dataset.budget))">✓ Se compró</button>
                        <button class="btn btn-ghost" data-budget='@json($b)' onclick="openBudgetModal(JSON.parse(this.dataset.budget))">Editar</button>
                        <button class="btn btn-danger" data-uuid="{{ $b['uuid'] }}" data-label="{{ $b['description'] }} ({{ $money((float) $b['amount']) }})"
                                onclick="confirmCancelBudget(this.dataset.uuid, this.dataset.label)">Cancelar</button>
                    </div>
                </div>
            @empty
                <p class="empty">No hay dinero apartado. Usa "+ Apartar dinero" para reservar para una compra futura (ej. una parrillada).</p>
            @endforelse
        </div>
    </section>

    {{-- ── Egresos (gastos del dinero recaudado) ───────────────────────────── --}}
    <section class="card">
        <div class="card-header">
            <span class="card-title">🧾 Egresos</span>
            <button class="btn btn-primary" onclick="openExpenseModal()">+ Registrar egreso</button>
        </div>

        <div class="mini-stats">
            <div class="stat-card">
                <div class="lbl">Gastado</div>
                <div class="val {{ $totalSpent > 0 ? 'c-red' : 'c-muted' }}">{{ $money((float) $totalSpent) }}</div>
            </div>
            <div class="stat-card">
                <div class="lbl">Devuelto</div>
                <div class="val {{ $totalRefunded > 0 ? 'c-warn' : 'c-muted' }}">{{ $money($totalRefunded) }}</div>
                <div class="sub">Dinero regresado a miembros</div>
            </div>
        </div>

        <div class="rlist rlist-expense">
            <div class="rlist-head" aria-hidden="true">
                <span>Fecha</span><span>Descripción</span><span class="num">Monto</span><span>Notas</span><span></span>
            </div>
            @forelse($expenses as $e)
                <div class="rrow">
                    <div class="r-meta">{{ \Carbon\Carbon::parse($e['expense_date'])->format('d/m/Y') }}</div>
                    <div class="r-main">{{ $e['description'] }}</div>
                    <div class="r-amt c-red">-{{ $money((float) $e['amount']) }}</div>
                    <div class="r-meta">{{ $e['notes'] ?? '' }}</div>
                    <div class="r-actions">
                        <button class="btn btn-danger" data-uuid="{{ $e['uuid'] }}" data-label="{{ $e['description'] }} ({{ $money((float) $e['amount']) }})"
                                onclick="confirmCancelExpense(this.dataset.uuid, this.dataset.label)">Anular</button>
                    </div>
                </div>
            @empty
                <p class="empty">Todavía no hay egresos. Usa "+ Registrar egreso" para anotar en qué se gasta el dinero.</p>
            @endforelse
        </div>
    </section>

    <x-slot:after>
{{-- ── Modales ─────────────────────────────────────────────────────────────── --}}

{{-- Registrar pago --}}
<div class="modal-overlay" id="modal-pay">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="pay-title">
        <div class="modal-head">
            <div>
                <h3 id="pay-title">Registrar pago</h3>
                <div id="pay-name" style="color:var(--color-accent);font-size:.9rem;margin-top:.15rem;"></div>
            </div>
            <button class="modal-x" onclick="closeModal('modal-pay')" aria-label="Cerrar">&times;</button>
        </div>
        <div id="pay-err" class="alert alert-error" style="display:none;"></div>
        <div class="pay-due">
            <div><span>Debe</span><br><strong id="pi-total"></strong></div>
            <span id="pi-break"></span>
        </div>
        <label class="lbl-form" for="pay-amount">¿Cuánto paga?</label>
        <div class="money-input">
            <span>$</span>
            <input id="pay-amount" type="text" inputmode="decimal" autocomplete="off" placeholder="0.00" oninput="updatePay()">
        </div>
        <span class="field-error" id="err-amount"></span>
        <div class="chips" id="pay-chips"></div>
        <div class="pay-split" id="pay-split"></div>
        <div class="form-2" style="margin-top:.9rem;">
            <div class="form-group">
                <label for="pay-date">Fecha</label>
                <input type="date" class="form-control" id="pay-date">
            </div>
            <div class="form-group">
                <label for="pay-notes">Nota <span class="c-muted" style="font-weight:400;">— opcional</span></label>
                <input class="form-control" id="pay-notes" maxlength="1000" placeholder="Ej: pagó en efectivo">
            </div>
        </div>
        <div class="modal-foot">
            <button class="btn btn-ghost" onclick="closeModal('modal-pay')">Cancelar</button>
            <button class="btn btn-primary" id="btn-pay" onclick="submitPayment()">Registrar pago</button>
        </div>
    </div>
</div>

{{-- Resultado del pago --}}
<div class="modal-overlay" id="modal-pay-result">
    <div class="modal modal-sm" role="dialog" aria-modal="true" aria-labelledby="pay-result-title">
        <div class="modal-head"><h3 id="pay-result-title">Pago registrado ✓</h3></div>
        <div id="pay-result" style="line-height:1.8;font-size:.95rem;"></div>
        <div class="modal-foot">
            <button class="btn btn-primary" onclick="location.reload()">Listo</button>
        </div>
    </div>
</div>

{{-- Historial --}}
<div class="modal-overlay" id="modal-history">
    <div class="modal modal-wide" role="dialog" aria-modal="true" aria-labelledby="history-title">
        <div class="modal-head">
            <div>
                <h3 id="history-title">Historial de pagos</h3>
                <div id="history-name" style="color:var(--color-accent);font-size:.9rem;margin-top:.15rem;"></div>
            </div>
            <button class="modal-x" onclick="closeModal('modal-history')" aria-label="Cerrar">&times;</button>
        </div>
        <div id="history-body"><p class="empty">Cargando…</p></div>
        <div class="modal-foot">
            <button class="btn btn-ghost" onclick="closeModal('modal-history')">Cerrar</button>
            <button class="btn btn-primary" id="history-pay" hidden>💵 Pagar</button>
        </div>
    </div>
</div>

{{-- Devolver --}}
<div class="modal-overlay" id="modal-refund">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="refund-title">
        <div class="modal-head">
            <div>
                <h3 id="refund-title">Devolver dinero</h3>
                <div id="refund-name" style="color:var(--color-warning);font-size:.9rem;margin-top:.15rem;"></div>
            </div>
            <button class="modal-x" onclick="closeModal('modal-refund')" aria-label="Cerrar">&times;</button>
        </div>
        <div id="refund-err" class="alert alert-error" style="display:none;"></div>
        <div class="infobox">
            <div><span class="c-muted">Pagó:</span> <strong id="refund-paid" class="c-green"></strong></div>
            <div><span class="c-muted">Ya devuelto:</span> <strong id="refund-done" class="c-warn"></strong></div>
            <div class="full"><span class="c-muted">Máximo a devolver:</span> <strong id="refund-max"></strong></div>
        </div>
        <div class="form-group">
            <label for="refund-amount">Monto a devolver</label>
            <div style="display:flex;gap:.5rem;">
                <input type="text" inputmode="decimal" class="form-control" id="refund-amount" autocomplete="off" placeholder="0.00" oninput="updateRefundHint()">
                <button class="btn btn-ghost" type="button" onclick="setRefundTotal()">Todo</button>
            </div>
            <small id="refund-hint" class="hint"></small>
        </div>
        <div class="form-2">
            <div class="form-group">
                <label for="refund-date">Fecha</label>
                <input type="date" class="form-control" id="refund-date">
            </div>
            <div class="form-group">
                <label for="refund-notes">Notas</label>
                <input class="form-control" id="refund-notes" maxlength="1000" placeholder="Opcional: motivo…">
            </div>
        </div>
        <p class="note">Es dinero que sale de la caja y se le regresa al miembro: baja lo que hay <strong>En caja</strong>. Sus pagos, cuotas y moras no cambian.</p>
        <div class="modal-foot">
            <button class="btn btn-ghost" onclick="closeModal('modal-refund')">Cancelar</button>
            <button class="btn btn-danger" id="btn-refund" onclick="submitRefund()">Devolver</button>
        </div>
    </div>
</div>

{{-- Agregar miembros --}}
<div class="modal-overlay" id="modal-add">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="add-title">
        <div class="modal-head">
            <h3 id="add-title">Agregar miembros</h3>
            <button class="modal-x" onclick="closeModal('modal-add')" aria-label="Cerrar">&times;</button>
        </div>
        <div id="add-err" class="alert alert-error" style="display:none;"></div>
        <div class="form-group">
            <label for="add-search">Buscar</label>
            <input type="search" class="form-control" id="add-search" placeholder="Nombre o CI…" autocomplete="off" oninput="filterAvail()">
        </div>
        <div class="form-group">
            <span class="lbl-form">Miembros disponibles</span>
            <div class="chk-list" id="avail-list"><p class="empty">Cargando…</p></div>
        </div>
        <div class="modal-foot">
            <button class="btn btn-ghost" onclick="closeModal('modal-add')">Cancelar</button>
            <button class="btn btn-primary" id="btn-enroll" onclick="submitEnroll()">Agregar seleccionados</button>
        </div>
    </div>
</div>

{{-- Quitar miembro --}}
<div class="modal-overlay" id="modal-remove">
    <div class="modal modal-sm" role="dialog" aria-modal="true" aria-labelledby="remove-title">
        <div class="modal-head">
            <h3 id="remove-title">Quitar de la campaña</h3>
            <button class="modal-x" onclick="closeModal('modal-remove')" aria-label="Cerrar">&times;</button>
        </div>
        <p class="lead">¿Quitar a <strong id="remove-name"></strong> de esta campaña? Su historial de pagos se conserva.</p>
        <div class="modal-foot">
            <button class="btn btn-ghost" onclick="closeModal('modal-remove')">Cancelar</button>
            <button class="btn btn-danger" id="btn-remove" onclick="submitRemove()">Quitar</button>
        </div>
    </div>
</div>

{{-- Vista previa de cobros y moras (no guarda nada hasta presionar "Guardar") --}}
<div class="modal-overlay" id="modal-preview">
    <div class="modal modal-wide" role="dialog" aria-modal="true" aria-labelledby="preview-title">
        <div class="modal-head">
            <div>
                <h3 id="preview-title">Vista previa: actualizar cobros y moras</h3>
                <p class="note" style="margin-top:.2rem;">Esto es lo que se va a crear. <strong>Todavía no se guardó nada.</strong></p>
            </div>
            <button class="modal-x" onclick="closeModal('modal-preview')" aria-label="Cerrar">&times;</button>
        </div>
        <div id="preview-body"></div>
        <div class="modal-foot">
            <button class="btn btn-ghost" onclick="closeModal('modal-preview')">Cancelar</button>
            <button class="btn btn-primary" id="btn-save-process" onclick="runProcess()">💾 Guardar</button>
        </div>
    </div>
</div>

{{-- Resultado del proceso --}}
<div class="modal-overlay" id="modal-process-result">
    <div class="modal modal-sm" role="dialog" aria-modal="true" aria-labelledby="process-title">
        <div class="modal-head"><h3 id="process-title">Cobros y moras actualizados</h3></div>
        <div id="process-result-body" style="color:var(--color-text-secondary);font-size:.9rem;line-height:1.8;"></div>
        <div class="modal-foot">
            <button class="btn btn-primary" onclick="location.reload()">Listo</button>
        </div>
    </div>
</div>

{{-- Restablecer última actualización --}}
@if($canRevert)
<div class="modal-overlay" id="modal-revert">
    <div class="modal modal-sm" role="dialog" aria-modal="true" aria-labelledby="revert-title">
        <div class="modal-head">
            <h3 id="revert-title">↺ Restablecer última actualización</h3>
            <button class="modal-x" onclick="closeModal('modal-revert')" aria-label="Cerrar">&times;</button>
        </div>
        <p class="lead" style="margin-bottom:.75rem;">
            Se borrarán las <strong>{{ $lastExec->fees_generated }} cuota(s)</strong> y
            <strong>{{ $lastExec->penalties_generated }} mora(s)</strong> que creó la actualización del
            <strong>{{ \Carbon\Carbon::parse($lastExec->execution_date)->format('d/m/Y') }}</strong>,
            y todo quedará como estaba antes.
        </p>
        <p class="note">Si alguna de esas cuotas o moras ya recibió un pago, no se podrá restablecer.</p>
        <div class="modal-foot">
            <button class="btn btn-ghost" onclick="closeModal('modal-revert')">Cancelar</button>
            <button class="btn btn-danger" id="btn-confirm-revert" onclick="revertProcess({{ $lastExec->id }})">Sí, restablecer</button>
        </div>
    </div>
</div>
@endif

{{-- Registrar egreso --}}
<div class="modal-overlay" id="modal-expense">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="expense-title">
        <div class="modal-head">
            <h3 id="expense-title">🧾 Registrar egreso</h3>
            <button class="modal-x" onclick="closeModal('modal-expense')" aria-label="Cerrar">&times;</button>
        </div>
        <div id="expense-err" class="alert alert-error" style="display:none;"></div>
        <div class="form-group">
            <label for="exp-description">¿En qué se gastó?</label>
            <input class="form-control" id="exp-description" maxlength="255" placeholder="Ej: 5 latas de pintura para guirnaldas">
        </div>
        <div class="form-2">
            <div class="form-group">
                <label for="exp-amount">Monto</label>
                <input type="text" inputmode="decimal" class="form-control" id="exp-amount" autocomplete="off" placeholder="0.00">
            </div>
            <div class="form-group">
                <label for="exp-date">Fecha</label>
                <input type="date" class="form-control" id="exp-date">
            </div>
        </div>
        <div class="form-group">
            <label for="exp-notes">Notas</label>
            <input class="form-control" id="exp-notes" maxlength="1000" placeholder="Opcional: tienda, quién compró…">
        </div>
        <div class="modal-foot">
            <button class="btn btn-ghost" onclick="closeModal('modal-expense')">Cancelar</button>
            <button class="btn btn-primary" id="btn-save-expense" onclick="submitExpense()">Guardar egreso</button>
        </div>
    </div>
</div>

{{-- Apartar / editar apartado --}}
<div class="modal-overlay" id="modal-budget">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="budget-title">
        <div class="modal-head">
            <h3 id="budget-title">📌 Apartar dinero</h3>
            <button class="modal-x" onclick="closeModal('modal-budget')" aria-label="Cerrar">&times;</button>
        </div>
        <div id="budget-err" class="alert alert-error" style="display:none;"></div>
        <div class="form-group">
            <label for="bud-description">¿Para qué es?</label>
            <input class="form-control" id="bud-description" maxlength="255" placeholder="Ej: Parrillada de fin de año">
        </div>
        <div class="form-2">
            <div class="form-group">
                <label for="bud-amount">Monto a apartar</label>
                <input type="text" inputmode="decimal" class="form-control" id="bud-amount" autocomplete="off" placeholder="0.00" oninput="updateBudgetHint()">
            </div>
            <div class="form-group">
                <label for="bud-date">Fecha planeada <span class="c-muted" style="font-weight:400;">— opcional</span></label>
                <input type="date" class="form-control" id="bud-date">
            </div>
        </div>
        <small id="budget-hint" class="hint" style="margin:-.35rem 0 .8rem;"></small>
        <div class="form-group">
            <label for="bud-notes">Notas</label>
            <input class="form-control" id="bud-notes" maxlength="1000" placeholder="Opcional: qué incluye, quién compra…">
        </div>
        <p class="note">El dinero no sale de la caja: solo se separa. Puedes editar el monto cuando sepas el precio real.</p>
        <div class="modal-foot">
            <button class="btn btn-ghost" onclick="closeModal('modal-budget')">Cancelar</button>
            <button class="btn btn-primary" id="btn-save-budget" onclick="submitBudget()">Apartar</button>
        </div>
    </div>
</div>

{{-- Se compró → egreso --}}
<div class="modal-overlay" id="modal-buy">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="buy-title">
        <div class="modal-head">
            <div>
                <h3 id="buy-title">✓ Se compró</h3>
                <div id="buy-name" style="color:var(--color-success);font-size:.9rem;margin-top:.15rem;"></div>
            </div>
            <button class="modal-x" onclick="closeModal('modal-buy')" aria-label="Cerrar">&times;</button>
        </div>
        <div id="buy-err" class="alert alert-error" style="display:none;"></div>
        <div class="infobox" style="grid-template-columns:1fr;">
            <div><span class="c-muted">Apartado:</span> <strong id="buy-reserved" class="c-warn"></strong></div>
        </div>
        <div class="form-2">
            <div class="form-group">
                <label for="buy-amount">¿Cuánto costó?</label>
                <input type="text" inputmode="decimal" class="form-control" id="buy-amount" autocomplete="off" oninput="updateBuyHint()">
            </div>
            <div class="form-group">
                <label for="buy-date">Fecha de compra</label>
                <input type="date" class="form-control" id="buy-date">
            </div>
        </div>
        <small id="buy-hint" class="hint" style="margin:-.35rem 0 .8rem;"></small>
        <div class="form-group">
            <label for="buy-notes">Notas</label>
            <input class="form-control" id="buy-notes" maxlength="1000" placeholder="Opcional: tienda, quién compró…">
        </div>
        <p class="note">Se registrará como <strong>egreso</strong> con el monto real y el apartado se cierra.</p>
        <div class="modal-foot">
            <button class="btn btn-ghost" onclick="closeModal('modal-buy')">Cancelar</button>
            <button class="btn btn-success" id="btn-buy" onclick="submitBuy()">Registrar compra</button>
        </div>
    </div>
</div>

{{-- Cancelar apartado --}}
<div class="modal-overlay" id="modal-cancel-budget">
    <div class="modal modal-sm" role="dialog" aria-modal="true" aria-labelledby="cancel-budget-title">
        <div class="modal-head">
            <h3 id="cancel-budget-title">Cancelar apartado</h3>
            <button class="modal-x" onclick="closeModal('modal-cancel-budget')" aria-label="Cerrar">&times;</button>
        </div>
        <p class="lead">¿Al final no se compra <strong id="cancel-budget-label"></strong>? El dinero vuelve a quedar libre.</p>
        <div class="modal-foot">
            <button class="btn btn-ghost" onclick="closeModal('modal-cancel-budget')">No</button>
            <button class="btn btn-danger" id="btn-confirm-cancel-budget" onclick="submitCancelBudget()">Sí, cancelar</button>
        </div>
    </div>
</div>

{{-- Anular egreso --}}
<div class="modal-overlay" id="modal-cancel-expense">
    <div class="modal modal-sm" role="dialog" aria-modal="true" aria-labelledby="cancel-expense-title">
        <div class="modal-head">
            <h3 id="cancel-expense-title">Anular egreso</h3>
            <button class="modal-x" onclick="closeModal('modal-cancel-expense')" aria-label="Cerrar">&times;</button>
        </div>
        <p class="lead">¿Anular <strong id="cancel-expense-label"></strong>? Dejará de contarse en lo gastado.</p>
        <div class="modal-foot">
            <button class="btn btn-ghost" onclick="closeModal('modal-cancel-expense')">Cancelar</button>
            <button class="btn btn-danger" id="btn-confirm-cancel-expense" onclick="submitCancelExpense()">Sí, anular</button>
        </div>
    </div>
</div>

{{-- Plan / Descripción de la campaña --}}
@php $campaignDescription = trim((string) ($campaign['description'] ?? '')); @endphp
<div class="modal-overlay" id="modal-description">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="desc-modal-title">
        <div class="modal-head">
            <div>
                <h3 id="desc-modal-title">📋 Plan y recaudación</h3>
                <div class="c-muted" style="font-size:.82rem;margin-top:.15rem;">{{ $campaign['name'] }}</div>
            </div>
            <button class="modal-x" onclick="closeModal('modal-description')" aria-label="Cerrar">&times;</button>
        </div>

        @if($campaignDescription !== '')
            <div class="desc-box" id="campaign-description-text">{{ $campaignDescription }}</div>
            <p class="note" style="margin-top:.75rem;">Se copiará con el título de la campaña listo para pegar en WhatsApp.</p>
        @else
            <div class="empty" style="padding:1.5rem 1rem;">
                Todavía no hay descripción registrada para esta campaña.<br>
                Edita la campaña para detallar qué se va a realizar, en qué se gastará el dinero y cómo se recaudará.
            </div>
        @endif

        <div class="modal-foot">
            <button type="button" class="btn btn-ghost" onclick="closeModal('modal-description')">Cerrar</button>
            <a href="{{ route('campaigns.edit', $campaign['uuid']) }}" class="btn btn-ghost">✏️ Editar</a>
            @if($campaignDescription !== '')
                <button type="button" class="btn btn-wa" onclick="copyDescriptionWhatsApp()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                    </svg>
                    Copiar para WhatsApp
                </button>
            @endif
        </div>
    </div>
</div>

<div id="toast" role="status" aria-live="polite"></div>

<script>
const CSRF        = document.querySelector('meta[name="csrf-token"]').content;
const CAMP_NAME   = @json($campaign['name']);
const CAMP_UUID   = @json($campaign['uuid']);
const CAMP_OID    = {{ (int) $campaign['oid'] }};
const MONTHLY_FEE = {{ (float) ($campaign['monthly_fee_amount'] ?? 0) }};
const MEMBERS     = @json($rows->keyBy('oid'));   // { oid: {name, ci, fees, pen, total, paid, refunded, refundable, pen_paid, cm_uuid, ...} }

const ENROLL_URL  = @json(route('campaigns.members.enroll', $campaign['uuid']));
const AVAIL_URL   = @json(route('campaigns.members.available', $campaign['uuid']));
const REMOVE_BASE = @json(url('v1/financial/campaigns/'.$campaign['uuid'].'/members'));
const PAY_URL     = @json(route('transactions.apply-payment'));
const PROCESS_URL = @json(route('fund-raising.process-charges'));
const PREVIEW_URL = @json(route('fund-raising.process-charges.preview'));
const REVERT_BASE = @json(url('v1/financial/fund-raising/executions'));
const REFUND_BASE = @json(url('v1/financial/campaigns/'.$campaign['uuid']));
const UPDATE_URL  = @json(route('campaigns.update', $campaign['uuid']));
const CAMP_PAYLOAD = {
    name:               @json($campaign['name']),
    description:        @json($campaign['description'] ?? ''),
    target_amount:      {{ (float) ($campaign['target_amount'] ?? 0) }},
    monthly_fee_amount: {{ (float) ($campaign['monthly_fee_amount'] ?? 1.00) }},
    daily_penalty_rate: {{ (float) ($campaign['daily_penalty_rate'] ?? 0.05) }},
    due_day:            {{ (int) ($campaign['due_day'] ?? 15) }},
    start_date:         @json($campaign['start_date'] ?? ''),
    end_date:           @json($campaign['end_date'] ?? ''),
};

// ── Utilidades ────────────────────────────────────────────────────────────────
const money    = v => (Number(v) < 0 ? '-' : '') + '$' + Math.abs(Number(v || 0)).toFixed(2);
const fmtD     = s => s ? String(s).slice(0, 10).split('-').reverse().join('/') : '—';
const esc      = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const norm     = s => String(s ?? '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
const parseAmt = v => { const n = parseFloat(String(v ?? '').replace(/\s|\$/g, '').replace(',', '.')); return isFinite(n) ? Math.round(n * 100) / 100 : 0; };
const todayISO = () => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; };
const finePointer = window.matchMedia('(pointer: fine)').matches;   // PC con mouse: se puede enfocar sin abrir teclado

function openModal(id) {
    document.querySelectorAll('details.menu[open]').forEach(d => d.removeAttribute('open'));
    document.getElementById(id).classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeModal(id) {
    document.getElementById(id).classList.remove('open');
    if (!document.querySelector('.modal-overlay.open')) document.body.style.overflow = '';
}
// Tocar fuera de la ventana o presionar Esc la cierra (salvo resultados, que recargan)
document.querySelectorAll('.modal-overlay').forEach(ov => {
    ov.addEventListener('click', e => { if (e.target === ov && !['modal-pay-result', 'modal-process-result'].includes(ov.id)) closeModal(ov.id); });
});
document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    const open = [...document.querySelectorAll('.modal-overlay.open')].pop();
    if (open && !['modal-pay-result', 'modal-process-result'].includes(open.id)) closeModal(open.id);
    document.querySelectorAll('details.menu[open]').forEach(d => d.removeAttribute('open'));
});
// Menús "⋯" y "Compartir": solo uno abierto y se cierran al tocar afuera
document.addEventListener('click', e => {
    document.querySelectorAll('details.menu[open]').forEach(d => { if (!d.contains(e.target)) d.removeAttribute('open'); });
});
document.querySelectorAll('details.menu .menu-list button').forEach(b =>
    b.addEventListener('click', () => b.closest('details').removeAttribute('open')));

function showToast(msg, type = 'success') {
    const t = document.getElementById('toast');
    t.style.background = type === 'success' ? 'var(--color-success-bg)' : 'var(--color-error-bg)';
    t.style.color      = type === 'success' ? 'var(--color-success)'    : 'var(--color-error)';
    t.textContent      = msg;
    t.style.display    = 'block';
    clearTimeout(t._timer);
    t._timer = setTimeout(() => { t.style.display = 'none'; }, 3500);
}

function showBanner(msg) {
    const el = document.getElementById('members-alert');
    el.textContent = msg; el.style.display = 'block';
    setTimeout(() => el.style.display = 'none', 3000);
}

// ── Buscador y filtros de miembros ────────────────────────────────────────────
let _mFilter = 'all';
function applyMemberFilter() {
    const q = norm(document.getElementById('m-search')?.value);
    let shown = 0;
    document.querySelectorAll('.mrow').forEach(r => {
        const debt = r.dataset.debt === '1';
        const okFilter = _mFilter === 'all' || (_mFilter === 'debt' ? debt : !debt);
        const show = okFilter && (!q || r.dataset.search.includes(q));
        r.hidden = !show;
        if (show) shown++;
    });
    const empty = document.getElementById('m-empty');
    if (empty) empty.hidden = shown > 0 || !document.querySelector('.mrow');
}
document.getElementById('m-search')?.addEventListener('input', applyMemberFilter);
document.querySelectorAll('.chip[data-filter]').forEach(chip => chip.addEventListener('click', () => {
    _mFilter = chip.dataset.filter;
    document.querySelectorAll('.chip[data-filter]').forEach(c => c.classList.toggle('active', c === chip));
    applyMemberFilter();
}));

// ── Pagar ─────────────────────────────────────────────────────────────────────
// El pago cubre primero la mora y después las cuotas (ApplyPaymentUseCase).
let _pay = null;

function openPayModal(oid) {
    const m = MEMBERS[oid];
    if (!m) return;
    _pay = m;
    document.getElementById('pay-name').textContent  = m.name + (m.ci ? ' · CI ' + m.ci : '');
    document.getElementById('pi-total').textContent  = money(m.total);
    document.getElementById('pi-break').textContent  = `Cuotas ${money(m.fees)} · Mora ${money(m.pen)}`;
    document.getElementById('pay-amount').value      = m.total.toFixed(2);
    document.getElementById('pay-date').value        = todayISO();
    document.getElementById('pay-notes').value       = '';
    document.getElementById('pay-err').style.display = 'none';
    document.getElementById('err-amount').classList.remove('show');

    // Montos rápidos: todo, 1 cuota, solo la mora y billetes comunes menores a la deuda
    const opts = [{ label: 'Todo', v: m.total }];
    if (MONTHLY_FEE > 0 && MONTHLY_FEE < m.total - 0.005) opts.push({ label: '1 cuota', v: MONTHLY_FEE });
    if (m.pen > 0.005 && m.fees > 0.005) opts.push({ label: 'Solo la mora', v: m.pen });
    [5, 10, 20].forEach(v => { if (v < m.total - 0.005 && !opts.some(o => Math.abs(o.v - v) < 0.005)) opts.push({ label: '', v }); });
    document.getElementById('pay-chips').innerHTML = opts.map(o =>
        `<button type="button" class="chip" data-v="${o.v.toFixed(2)}">${o.label ? esc(o.label) + ' <b>' + money(o.v) + '</b>' : money(o.v)}</button>`).join('');
    document.querySelectorAll('#pay-chips .chip').forEach(c => c.addEventListener('click', () => {
        document.getElementById('pay-amount').value = c.dataset.v;
        updatePay();
    }));

    updatePay();
    openModal('modal-pay');
    if (finePointer) document.getElementById('pay-amount').select();
}

function updatePay() {
    if (!_pay) return;
    const amt   = parseAmt(document.getElementById('pay-amount').value);
    const toPen = Math.min(amt, _pay.pen);
    const toFee = Math.min(Math.max(amt - toPen, 0), _pay.fees);
    const left  = Math.max(Math.round((_pay.total - amt) * 100) / 100, 0);
    const over  = Math.max(Math.round((amt - _pay.total) * 100) / 100, 0);
    const split = document.getElementById('pay-split');
    const btn   = document.getElementById('btn-pay');

    document.querySelectorAll('#pay-chips .chip').forEach(c => c.classList.toggle('active', Math.abs(parseFloat(c.dataset.v) - amt) < 0.005));
    if (amt <= 0) { split.innerHTML = ''; btn.textContent = 'Registrar pago'; return; }

    let html = `Se aplica: <strong class="c-red">mora ${money(toPen)}</strong> · <strong class="c-warn">cuotas ${money(toFee)}</strong>`;
    html += left > 0
        ? `<br>Queda debiendo <strong class="c-warn">${money(left)}</strong>`
        : `<br><strong class="c-green">✓ Queda al día</strong>`;
    if (over > 0) html += ` · sobran <strong style="color:var(--color-info);">${money(over)}</strong>`;
    split.innerHTML = html;
    btn.textContent = 'Registrar ' + money(amt);
}

document.getElementById('pay-amount').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); submitPayment(); } });

async function submitPayment() {
    document.getElementById('pay-err').style.display = 'none';
    const errAmt = document.getElementById('err-amount');
    errAmt.classList.remove('show');
    const amt = parseAmt(document.getElementById('pay-amount').value);
    if (amt <= 0) { errAmt.textContent = 'Escribe un monto mayor a $0.'; errAmt.classList.add('show'); return; }

    const btn = document.getElementById('btn-pay');
    btn.disabled = true; btn.textContent = 'Registrando…';
    try {
        const r = await fetch(PAY_URL, {
            method: 'POST',
            headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
            body: JSON.stringify({
                member_oid: _pay.oid, campaign_oid: CAMP_OID,
                amount: amt, transaction_date: document.getElementById('pay-date').value,
                notes: document.getElementById('pay-notes').value.trim() || null,
            }),
        });
        const j = await r.json();
        if (r.ok && j.status) {
            closeModal('modal-pay');
            const d = j.data;
            document.getElementById('pay-result').innerHTML =
                `<strong>${esc(_pay.name)}</strong> pagó <strong class="c-green">${money(d.amount_paid)}</strong><br>
                 A mora: <span class="c-red">${money(d.applied_to_penalties)}</span><br>
                 A cuotas: <span class="c-warn">${money(d.applied_to_fees)}</span>
                 ${d.overpayment > 0 ? `<br><span style="color:var(--color-info);">Sobrante: ${money(d.overpayment)}</span>` : ''}`;
            openModal('modal-pay-result');
        } else if (r.status === 422 && j.errors) {
            const m = j.errors.amount?.[0] ?? Object.values(j.errors)[0]?.[0];
            errAmt.textContent = m || 'Revisa los datos.'; errAmt.classList.add('show');
        } else {
            const e = document.getElementById('pay-err');
            e.textContent = j.message || 'No se pudo registrar el pago.'; e.style.display = 'block';
        }
    } catch {
        const e = document.getElementById('pay-err');
        e.textContent = 'Error de conexión. No se guardó nada.'; e.style.display = 'block';
    } finally {
        btn.disabled = false; updatePay();
    }
}

// ── Historial ─────────────────────────────────────────────────────────────────
async function openHistory(oid) {
    const m = MEMBERS[oid];
    const body = document.getElementById('history-body');
    document.getElementById('history-name').textContent = m ? m.name : '';
    const payBtn = document.getElementById('history-pay');
    payBtn.hidden = !(m && m.total > 0.005);
    payBtn.onclick = () => { closeModal('modal-history'); openPayModal(oid); };
    body.innerHTML = '<p class="empty">Cargando…</p>';
    openModal('modal-history');

    try {
        const r = await fetch(`${REFUND_BASE}/members/${oid}/transactions`, { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF } });
        const j = await r.json();
        const rows = j.status ? j.data : [];
        if (!rows.length) { body.innerHTML = '<p class="empty">Todavía no tiene pagos en esta campaña.</p>'; return; }

        const isRef    = t => t.kind === 'refund';
        const paid     = rows.filter(t => !isRef(t)).reduce((s, t) => s + parseFloat(t.amount || 0), 0);
        const refunded = rows.filter(isRef).reduce((s, t) => s + parseFloat(t.amount || 0), 0);

        body.innerHTML = `
            <div class="hsum">
                <span>Movimientos: <strong>${rows.length}</strong></span>
                <span>Pagado: <strong class="c-green">${money(paid)}</strong></span>
                ${refunded > 0 ? `<span>Devuelto: <strong class="c-warn">-${money(refunded)}</strong></span>` : ''}
                ${m && m.total > 0.005 ? `<span>Debe: <strong class="c-red">${money(m.total)}</strong></span>` : ''}
            </div>
            <div>${rows.map(t => {
                const amt = Math.abs(parseFloat(t.amount || 0)), refund = isRef(t);
                const pen = parseFloat(t.applied_to_penalties || 0), fee = parseFloat(t.applied_to_fees || 0);
                const parts = [];
                if (!refund && (pen > 0 || fee > 0)) parts.push(`Mora ${money(pen)} · Cuotas ${money(fee)}`);
                if (t.notes) parts.push(esc(t.notes));
                return `
                <div class="hrow ${refund ? 'is-refund' : ''}">
                    <div class="h-top">
                        <span class="h-date">${fmtD(t.transaction_date)}</span>
                        <span class="tag">${refund ? 'Devolución' : 'Pago'}</span>
                        <span class="h-amt ${refund ? 'c-warn' : 'c-green'}">${refund ? '-' : ''}${money(amt)}</span>
                    </div>
                    ${parts.length || refund ? `<div class="h-sub"><span>${parts.join(' · ')}</span>${refund
                        ? `<button class="btn btn-danger btn-sm" onclick="cancelRefund('${esc(t.uuid)}', this)">Anular</button>` : ''}</div>` : ''}
                </div>`; }).join('')}
            </div>`;
    } catch {
        body.innerHTML = '<p class="empty c-red">No se pudo cargar el historial.</p>';
    }
}

// ── Devolver ──────────────────────────────────────────────────────────────────
// Devolución = dinero que sale de la caja hacia el miembro (no cambia sus pagos ni su deuda)
let _refundMbr = null, _refundMax = 0;

function openRefundModal(oid) {
    const m = MEMBERS[oid];
    if (!m) return;
    _refundMbr = oid;
    _refundMax = Math.round((m.paid - m.refunded) * 100) / 100;
    document.getElementById('refund-name').textContent = m.name;
    document.getElementById('refund-paid').textContent = money(m.paid);
    document.getElementById('refund-done').textContent = money(m.refunded);
    document.getElementById('refund-max').textContent  = money(_refundMax);
    document.getElementById('refund-amount').value     = '';
    document.getElementById('refund-notes').value      = '';
    document.getElementById('refund-date').value       = todayISO();
    document.getElementById('refund-err').style.display = 'none';
    updateRefundHint();
    openModal('modal-refund');
    if (finePointer) document.getElementById('refund-amount').focus();
}

function setRefundTotal() {
    document.getElementById('refund-amount').value = _refundMax.toFixed(2);
    updateRefundHint();
}

function updateRefundHint() {
    const hint = document.getElementById('refund-hint');
    const amt  = parseAmt(document.getElementById('refund-amount').value);
    if (amt <= 0) { hint.textContent = ''; return; }
    if (amt > _refundMax + 0.001) {
        hint.style.color = 'var(--color-error)';
        hint.textContent = `No puede superar ${money(_refundMax)}.`;
    } else if (Math.abs(amt - _refundMax) < 0.005) {
        hint.style.color = 'var(--color-warning)';
        hint.textContent = 'Se le devuelve todo lo que queda.';
    } else {
        hint.style.color = 'var(--color-text-muted)';
        hint.textContent = `Devolución parcial — quedarán ${money(_refundMax - amt)} por devolver.`;
    }
}

async function submitRefund() {
    const err = document.getElementById('refund-err');
    err.style.display = 'none';
    const amt = parseAmt(document.getElementById('refund-amount').value);
    if (amt <= 0 || amt > _refundMax + 0.001) {
        err.textContent = `Ingresa un monto entre $0.01 y ${money(_refundMax)}.`;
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
            showToast(`Devolución de ${money(amt)} registrada. ✓`, 'success');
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

// ── Agregar / quitar miembros ─────────────────────────────────────────────────
let _avail = [], _rmUuid = null;

async function openAddModal() {
    document.getElementById('add-err').style.display = 'none';
    document.getElementById('add-search').value = '';
    openModal('modal-add');
    const list = document.getElementById('avail-list');
    list.innerHTML = '<p class="empty">Cargando…</p>';
    try {
        const r = await fetch(AVAIL_URL, {headers:{'Accept':'application/json','X-CSRF-TOKEN':CSRF}});
        const j = await r.json();
        _avail = j.status ? j.data : [];
        renderAvail(_avail);
    } catch {
        list.innerHTML = '<p class="empty c-red">No se pudieron cargar los miembros.</p>';
    }
}

function renderAvail(list) {
    const el = document.getElementById('avail-list');
    if (!list.length) { el.innerHTML = '<p class="empty">No hay miembros disponibles.</p>'; return; }
    el.innerHTML = list.map(m => `
        <div class="chk-item">
            <input type="checkbox" id="c${Number(m.oid)}" value="${Number(m.oid)}">
            <label for="c${Number(m.oid)}">${esc(m.first_name)} ${esc(m.last_name)} <span class="c-muted" style="font-size:.78rem;">${esc(m.identification)}</span></label>
        </div>`).join('');
}

function filterAvail() {
    const q = norm(document.getElementById('add-search').value);
    renderAvail(_avail.filter(m => norm(m.first_name + ' ' + m.last_name + ' ' + m.identification).includes(q)));
}

async function submitEnroll() {
    const checked = [...document.querySelectorAll('#avail-list input:checked')];
    const err = document.getElementById('add-err');
    if (!checked.length) { err.textContent = 'Selecciona al menos un miembro.'; err.style.display = 'block'; return; }
    err.style.display = 'none';
    const btn = document.getElementById('btn-enroll');
    btn.disabled = true; btn.textContent = 'Agregando…';
    try {
        const r = await fetch(ENROLL_URL, {
            method: 'POST',
            headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
            body: JSON.stringify({member_oids: checked.map(c => parseInt(c.value))}),
        });
        const j = await r.json();
        if (r.ok && j.status) {
            closeModal('modal-add');
            showBanner(j.message || 'Miembros agregados.');
            setTimeout(() => location.reload(), 1200);
        } else {
            err.textContent = j.message || 'No se pudieron agregar.'; err.style.display = 'block';
        }
    } catch { err.textContent = 'Error de conexión.'; err.style.display = 'block'; }
    finally { btn.disabled = false; btn.textContent = 'Agregar seleccionados'; }
}

function confirmRemove(oid) {
    const m = MEMBERS[oid];
    if (!m) return;
    _rmUuid = m.cm_uuid;
    document.getElementById('remove-name').textContent = m.name;
    openModal('modal-remove');
}

async function submitRemove() {
    const btn = document.getElementById('btn-remove');
    btn.disabled = true; btn.textContent = 'Quitando…';
    try {
        const r = await fetch(REMOVE_BASE + '/' + _rmUuid, {
            method: 'DELETE',
            headers: {'X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
        });
        const j = await r.json();
        if (r.ok && j.status) {
            closeModal('modal-remove');
            showBanner('Miembro quitado de la campaña.');
            setTimeout(() => location.reload(), 1000);
        } else { showToast(j.message || 'No se pudo quitar.', 'error'); }
    } catch { showToast('Error de conexión.', 'error'); }
    finally { btn.disabled = false; btn.textContent = 'Quitar'; }
}

// ── Compartir por WhatsApp ────────────────────────────────────────────────────
function copyText(text, okMsg) {
    const done = () => showToast(okMsg + ' Pégalo en WhatsApp.', 'success');
    const fallback = () => {
        try {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            ta.remove();
            done();
        } catch {
            showToast('No se pudo copiar al portapapeles.', 'error');
        }
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done).catch(fallback);
    } else {
        fallback();
    }
}

function openDescriptionModal() {
    openModal('modal-description');
}

function copyDescriptionWhatsApp() {
    const desc = (CAMP_PAYLOAD.description || '').trim();
    if (!desc) {
        showToast('Esta campaña no tiene descripción.', 'error');
        return;
    }
    const text = `📣 *${CAMP_NAME}*\n\n${desc}`;
    copyText(text, '✓ Plan copiado.');
    closeModal('modal-description');
}

function copyWhatsApp(withPenalty) {
    // Con mora: siempre "cuota + mora X = total" (aunque la mora sea $0).
    // Sin mora: la mora se excluye de todos los cálculos (solo cuotas).
    const line = (base, penalty) => withPenalty ? `${money(base)} + mora ${money(penalty)} = ${money(base + penalty)}` : money(base);
    const rows = Object.values(MEMBERS).map(m => ({
        name:     m.name,
        paidBase: m.paid - m.pen_paid,
        paidPen:  withPenalty ? m.pen_paid : 0,
        owedBase: m.fees,
        owedPen:  withPenalty ? m.pen : 0,
    })).map(r => ({ ...r, owed: r.owedBase + r.owedPen, paid: r.paidBase + r.paidPen }));

    const paid   = rows.filter(r => r.owed <= 0.005).sort((a, b) => a.name.localeCompare(b.name));
    const debted = rows.filter(r => r.owed >  0.005).sort((a, b) => b.owed - a.owed);
    const totalCollected = rows.reduce((s, r) => s + r.paid, 0);
    const totalOwed      = rows.reduce((s, r) => s + r.owed, 0);

    let text = '📊 *Transparencia Financiera*\n';
    text += '📣 ' + CAMP_NAME + '\n';
    text += '💰 Recaudado: ' + money(totalCollected) + '   |   ⚠️ Deuda total: ' + money(totalOwed) + '\n\n';
    if (paid.length) {
        text += '✅ *Al día:*\n';
        paid.forEach(m => { text += `• ${m.name} — Pagado: ${line(m.paidBase, m.paidPen)}\n`; });
    }
    if (debted.length) {
        text += '\n⚠️ *Con deuda:*\n';
        debted.forEach(m => { text += `• ${m.name} — Debe: ${line(m.owedBase, m.owedPen)}\n`; });
    }
    copyText(text.trim(), withPenalty ? '✓ Transparencia con mora copiada.' : '✓ Transparencia sin mora copiada.');
}

@php
$cashForJs = [
    'collected' => (float) $campaign['collected_amount'],
    'expenses'  => array_map(fn ($e) => ['label' => $e['description'], 'amount' => (float) $e['amount'], 'date' => $e['expense_date']], $expenses),
    'refunds'   => array_map(fn ($r) => ['label' => $r['member_name'], 'amount' => (float) $r['amount'], 'date' => $r['refund_date']], $refunds ?? []),
    'budgets'   => array_map(fn ($b) => ['label' => $b['description'], 'amount' => (float) $b['amount'], 'date' => $b['planned_date']], $budgets),
];
@endphp
const CASH_DATA = @json($cashForJs);

function copyCashSummary() {
    const fdate = s => s ? ' (' + fmtD(s) + ')' : '';
    const sum   = list => list.reduce((s, x) => s + x.amount, 0);
    const lines = list => list.map(x => `   • ${x.label} — ${money(x.amount)}${fdate(x.date)}\n`).join('');

    const spent    = sum(CASH_DATA.expenses);
    const refunded = sum(CASH_DATA.refunds);
    const reserved = sum(CASH_DATA.budgets);
    const inCash   = CASH_DATA.collected - spent - refunded;
    const free     = inCash - reserved;

    let text = '💼 *Resumen de caja*\n';
    text += '📣 ' + CAMP_NAME + '\n\n';
    text += `💰 *Total recaudado:* ${money(CASH_DATA.collected)}\n\n`;
    text += `🧾 *Total gastado:* ${money(spent)}\n`;
    text += CASH_DATA.expenses.length ? lines(CASH_DATA.expenses) : '   (sin gastos)\n';
    text += `\n↩️ *Total devuelto:* ${money(refunded)}\n`;
    text += CASH_DATA.refunds.length ? lines(CASH_DATA.refunds) : '   (sin devoluciones)\n';
    text += `\n💵 *En caja:* ${money(inCash)}\n`;
    text += `\n📌 *Total apartado:* ${money(reserved)}\n`;
    text += CASH_DATA.budgets.length ? lines(CASH_DATA.budgets) : '   (nada apartado)\n';
    text += free < 0 ? `\n⚠️ *Faltan:* ${money(-free)} para cubrir todo lo apartado` : `\n✅ *Queda libre:* ${money(free)}`;
    copyText(text, '✓ Resumen de caja copiado.');
}

// ── Egresos ───────────────────────────────────────────────────────────────────
const EXPENSES_URL = @json(route('campaigns.expenses.store', $campaign['uuid']));
let _cancelExpenseUuid = null;

function openExpenseModal() {
    ['exp-description', 'exp-amount', 'exp-notes'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('exp-date').value = todayISO();
    document.getElementById('expense-err').style.display = 'none';
    openModal('modal-expense');
    if (finePointer) document.getElementById('exp-description').focus();
}

async function submitExpense() {
    const err = document.getElementById('expense-err');
    const payload = {
        description:  document.getElementById('exp-description').value.trim(),
        amount:       parseAmt(document.getElementById('exp-amount').value),
        expense_date: document.getElementById('exp-date').value,
        notes:        document.getElementById('exp-notes').value.trim(),
    };
    if (!payload.description || !(payload.amount > 0) || !payload.expense_date) {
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
const BUDGETS_URL = @json(route('campaigns.budgets.store', $campaign['uuid']));
const CASH_FREE   = {{ $free }};   // libre actual (con todos los apartados)
let _budget = null, _cancelBudgetUuid = null;

function openBudgetModal(budget = null) {
    _budget = budget;
    document.getElementById('budget-title').textContent    = budget ? '✏️ Editar apartado' : '📌 Apartar dinero';
    document.getElementById('btn-save-budget').textContent = budget ? 'Guardar cambios' : 'Apartar';
    document.getElementById('bud-description').value = budget?.description ?? '';
    document.getElementById('bud-amount').value      = budget ? Number(budget.amount).toFixed(2) : '';
    document.getElementById('bud-date').value        = budget?.planned_date ?? '';
    document.getElementById('bud-notes').value       = budget?.notes ?? '';
    document.getElementById('budget-err').style.display = 'none';
    updateBudgetHint();
    openModal('modal-budget');
    if (finePointer) document.getElementById('bud-description').focus();
}

// Cuánto quedaría libre con este monto (al editar, se descuenta el monto anterior)
function updateBudgetHint() {
    const hint = document.getElementById('budget-hint');
    const amt  = parseAmt(document.getElementById('bud-amount').value);
    if (amt <= 0) { hint.textContent = ''; return; }
    const freeAfter = CASH_FREE + (_budget ? Number(_budget.amount) : 0) - amt;
    if (freeAfter < 0) {
        hint.style.color = 'var(--color-error)';
        hint.textContent = `⚠ No alcanza: faltarían ${money(Math.abs(freeAfter))}. Igual puedes guardarlo para planear.`;
    } else {
        hint.style.color = 'var(--color-text-muted)';
        hint.textContent = `Quedarían libres ${money(freeAfter)}.`;
    }
}

async function submitBudget() {
    const err = document.getElementById('budget-err');
    const payload = {
        description:  document.getElementById('bud-description').value.trim(),
        amount:       parseAmt(document.getElementById('bud-amount').value),
        planned_date: document.getElementById('bud-date').value || null,
        notes:        document.getElementById('bud-notes').value.trim() || null,
    };
    if (!payload.description || !(payload.amount > 0)) {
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
    document.getElementById('buy-reserved').textContent = money(budget.amount);
    document.getElementById('buy-amount').value         = Number(budget.amount).toFixed(2);
    document.getElementById('buy-date').value           = todayISO();
    document.getElementById('buy-notes').value          = budget.notes ?? '';
    document.getElementById('buy-err').style.display    = 'none';
    updateBuyHint();
    openModal('modal-buy');
    if (finePointer) document.getElementById('buy-amount').select();
}

function updateBuyHint() {
    const hint = document.getElementById('buy-hint');
    const amt  = parseAmt(document.getElementById('buy-amount').value);
    const diff = Math.round((Number(_budget.amount) - amt) * 100) / 100;
    if (amt <= 0 || diff === 0) { hint.textContent = ''; return; }
    hint.style.color = diff > 0 ? 'var(--color-success)' : 'var(--color-warning)';
    hint.textContent = diff > 0
        ? `Costó menos: ${money(diff)} vuelven a quedar libres.`
        : `Costó ${money(Math.abs(diff))} más de lo apartado.`;
}

async function submitBuy() {
    const err = document.getElementById('buy-err');
    const payload = {
        amount:       parseAmt(document.getElementById('buy-amount').value),
        expense_date: document.getElementById('buy-date').value,
        notes:        document.getElementById('buy-notes').value.trim() || null,
    };
    if (!(payload.amount > 0) || !payload.expense_date) {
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

// ── Activar campaña ───────────────────────────────────────────────────────────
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
            showToast('Campaña activada. ✓', 'success');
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

// ── Cobros y moras: 1) vista previa → 2) guardar ──────────────────────────────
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
            ? `<div class="alert alert-success" style="text-align:center;margin:0;">✓ Todo está al día. No hay cuotas ni moras nuevas para crear.</div>`
            : `<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:.6rem;margin-bottom:1rem;">
                   <div class="stat-card"><div class="lbl">Cuotas nuevas</div><div class="val" style="font-size:1.1rem;">${d.fees_generated} · ${money(d.fees_amount)}</div></div>
                   <div class="stat-card"><div class="lbl">Moras nuevas</div><div class="val c-red" style="font-size:1.1rem;">${d.penalties_generated} · ${money(d.penalties_amount)}</div></div>
                   <div class="stat-card"><div class="lbl">Miembros afectados</div><div class="val" style="font-size:1.1rem;">${rows.length}</div></div>
               </div>
               <div style="max-height:300px;overflow:auto;border:1px solid var(--color-border);border-radius:var(--radius-md);">
                   <table style="width:100%;border-collapse:collapse;font-size:.82rem;min-width:420px;">
                       <thead><tr style="text-align:left;color:var(--color-text-muted);">
                           <th style="padding:.55rem .7rem;">Miembro</th><th style="padding:.55rem .7rem;text-align:right;">Cuotas</th>
                           <th style="padding:.55rem .7rem;text-align:right;">Moras</th><th style="padding:.55rem .7rem;">Días de mora</th>
                       </tr></thead>
                       <tbody>${rows.map(x => `
                           <tr style="border-top:1px solid var(--color-border);">
                               <td style="padding:.5rem .7rem;color:var(--color-text-primary);">${esc(x.member_name)}</td>
                               <td style="padding:.5rem .7rem;text-align:right;">${x.fees_count ? x.fees_count + ' · ' + money(x.fees_amount) : '—'}</td>
                               <td style="padding:.5rem .7rem;text-align:right;" class="c-red">${x.penalties_count ? x.penalties_count + ' · ' + money(x.penalties_amount) : '—'}</td>
                               <td style="padding:.5rem .7rem;" class="c-muted">${x.penalties_count ? fmtD(x.penalties_from) + ' → ' + fmtD(x.penalties_to) : ''}</td>
                           </tr>`).join('')}
                       </tbody>
                   </table>
               </div>`;
        document.getElementById('btn-save-process').style.display = nothing ? 'none' : '';
        openModal('modal-preview');
    } catch { showToast('Error de conexión.', 'error'); }
    finally { btn.disabled = false; btn.textContent = '⟳ Actualizar cobros y moras'; }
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
                `<strong class="c-green">Guardado ✓</strong><br>
                Miembros procesados: <strong>${d.members_processed ?? 0}</strong><br>
                Cuotas creadas: <strong>${d.fees_generated ?? 0}</strong> (${money(d.fees_amount)})<br>
                Moras creadas: <strong>${d.penalties_generated ?? 0}</strong> (${money(d.penalties_amount)})<br>
                <span class="note">Si algo no está bien, usa "↺ Restablecer última".</span>`;
            openModal('modal-process-result');
        } else if (r.status === 409) {
            showToast(j.message || 'El proceso ya se está ejecutando.', 'error');
        } else {
            showToast((j.message || 'Error al guardar.') + ' No se guardó nada.', 'error');
        }
    } catch { showToast('Error de conexión. No se guardó nada.', 'error'); }
    finally { btn.disabled = false; btn.textContent = '💾 Guardar'; }
}
</script>
    </x-slot:after>
</x-layout.app>
