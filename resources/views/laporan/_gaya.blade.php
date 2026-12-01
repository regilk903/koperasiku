<style>
    .print-only { display: none; }
    .small-box .inner { padding-right: 66px; }
    .small-box .inner h3 { font-size: 1.3rem; white-space: nowrap; }
    .small-box .inner p { font-size: .9rem; margin-bottom: 0; }

    .btn-quick {
        border: 1px solid #dbe3ee; background: #fff; color: #475569;
        font-size: .8rem; font-weight: 600; padding: .3rem .8rem; border-radius: 999px;
    }
    .btn-quick:hover { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }

    .sec-title { display: flex; align-items: center; font-weight: 600; font-size: 1.05rem; color: #0f172a; margin: 0; }
    .sec-title .ico {
        width: 30px; height: 30px; border-radius: 8px; margin-right: .6rem;
        display: inline-flex; align-items: center; justify-content: center; color: #fff; font-size: .85rem;
    }

    .card .tbl { border-collapse: separate; border-spacing: 0; margin-bottom: 0; }
    .card .tbl thead th {
        background: linear-gradient(135deg, #1d4ed8, #2563eb);
        color: #fff; border: 0; border-right: 1px solid rgba(255,255,255,.18);
        padding: .75rem .65rem; font-size: .73rem; letter-spacing: .06em; white-space: nowrap;
    }
    .card .tbl thead th:last-child { border-right: 0; }
    .card .tbl tbody td {
        padding: .7rem .65rem; border-top: 0; vertical-align: middle;
        border-bottom: 1px solid #e2e8f0; border-right: 1px solid #eef2f7;
    }
    .card .tbl tbody td:last-child { border-right: 0; }
    .card .tbl tbody tr.row-total td { background: #eff6ff; font-weight: 700; color: #1e3a8a; }

    .uang { font-weight: 600; color: #0f172a; white-space: nowrap; }
    .sisa-ada { font-weight: 700; color: #b91c1c; white-space: nowrap; }
    .sisa-nol { font-weight: 700; color: #15803d; white-space: nowrap; }
    .agt-nama { font-weight: 600; color: #0f172a; line-height: 1.2; }
    .agt-no { font-size: .76rem; color: #64748b; }

    .pill { display: inline-flex; align-items: center; padding: .22rem .6rem; border-radius: 999px; font-size: .76rem; font-weight: 600; white-space: nowrap; }
    .pill .dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; margin-right: .4rem; }
    .st-menunggu, .st-sebagian { background: #fef3c7; color: #b45309; }
    .st-terverifikasi, .st-lunas { background: #dcfce7; color: #15803d; }
    .st-ditolak, .st-menunggak { background: #fee2e2; color: #b91c1c; }
    .st-dibatalkan, .st-belum_bayar { background: #e2e8f0; color: #475569; }

    .btn-icon {
        width: 32px; height: 32px; padding: 0; border: 0;
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 8px; font-size: .85rem; transition: all .15s ease;
    }
    .btn-icon:hover { transform: translateY(-2px); }
    .btn-soft-info { background: #e0f2fe; color: #0369a1; }
    .btn-soft-info:hover { background: #0369a1; color: #fff; }
    .empty-mini { padding: 2rem 1rem; text-align: center; color: #94a3b8; }

    @media print {
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .main-sidebar, .main-header, .main-footer, .content-header, .no-print { display: none !important; }
        .content-wrapper { margin-left: 0 !important; background: #fff !important; }
        .print-only { display: block; }
        .card { box-shadow: none !important; border: 1px solid #cbd5e1 !important; page-break-inside: avoid; }
        .small-box { box-shadow: none !important; transform: none !important; }
        .small-box .icon { display: none; }
        a[href]:after { content: none !important; }
    }
</style>