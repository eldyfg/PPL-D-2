import apiFetch from './api-client';

const invoiceDetail = document.getElementById('invoice-detail');

if (invoiceDetail) {
    const money = value => new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value));
    const date = value => value
        ? new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        }).format(new Date(value))
        : '-';
    const invoiceId = invoiceDetail.dataset.invoiceId;

    apiFetch(`/api/v1/invoices/${encodeURIComponent(invoiceId)}`).then(async response => {
        const payload = await response.json();

        if (!response.ok) throw new Error(payload.message || 'Detail invoice gagal dimuat.');

        const item = payload.data;
        const relation = item.terkait || {};
        const history = item.riwayat || [];
        invoiceDetail.innerHTML = `<div class="no-print mb-6 flex justify-end"><button id="print-invoice" type="button" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-200 transition hover:bg-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V4h12v5M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v6H6v-6Z"/></svg>Print / Simpan PDF</button></div><div class="flex flex-col justify-between gap-4 border-b border-slate-100 pb-6 sm:flex-row sm:items-start"><div><p class="mb-2 text-sm font-medium text-slate-500">Invoice per Termin</p><h2 class="text-2xl font-extrabold text-slate-950">${item.invoiceNumber}</h2><p class="mt-2 text-sm text-slate-500">Diterbitkan ${date(item.invoiceDate)}</p></div><span class="w-fit rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700">${item.status || 'TERTAGIH'}</span></div><div class="mt-6 grid gap-6 lg:grid-cols-2"><div><h3 class="font-bold text-slate-950">Ringkasan tagihan</h3><dl class="mt-4 divide-y divide-slate-100 rounded-xl border border-slate-100">${[['Nilai invoice', item.dppAmount], ['PPN', item.ppnAmount], ['PPh', item.pphAmount], ['Total tagihan', item.totalAmount]].map(([label, value], index) => `<div class="flex justify-between px-4 py-3 text-sm ${index === 3 ? 'font-bold text-indigo-700' : ''}"><dt class="text-slate-500">${label}</dt><dd>${money(value)}</dd></div>`).join('')}</dl></div><div><h3 class="font-bold text-slate-950">Keterkaitan</h3><dl class="mt-4 space-y-3 rounded-xl bg-slate-50 p-4 text-sm"><div class="flex justify-between gap-4"><dt class="text-slate-500">Termin</dt><dd class="font-semibold text-slate-800">${relation.terminId || '-'}</dd></div><div class="flex justify-between gap-4"><dt class="text-slate-500">Kontrak</dt><dd class="font-semibold text-slate-800">${relation.contractNumber || relation.contractId || '-'}</dd></div><div class="flex justify-between gap-4"><dt class="text-slate-500">Status PO</dt><dd class="font-semibold text-slate-800">${relation.poStatus || '-'}</dd></div></dl></div></div><div class="mt-8"><h3 class="mb-4 font-bold text-slate-950">Riwayat status</h3><div class="overflow-x-auto rounded-xl border border-slate-100">${history.length ? `<table class="w-full min-w-[760px] text-left text-sm"><thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-400"><tr><th class="px-4 py-3">Status</th><th class="px-4 py-3">Tanggal berubah</th><th class="px-4 py-3">Diubah oleh</th><th class="px-4 py-3">Catatan</th></tr></thead><tbody class="divide-y divide-slate-100">${history.map(entry => `<tr class="hover:bg-slate-50"><td class="px-4 py-3"><span class="rounded-full ${entry.status === 'TERBAYAR' ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700'} px-2.5 py-1 text-xs font-bold">${entry.status}</span></td><td class="px-4 py-3 whitespace-nowrap text-slate-500">${date(entry.changedAt)}</td><td class="px-4 py-3 font-semibold text-slate-700">${entry.changedBy || '-'}</td><td class="px-4 py-3 text-slate-500">${entry.note || '-'}</td></tr>`).join('')}</tbody></table>` : '<p class="px-4 py-6 text-sm text-slate-500">Belum ada riwayat status.</p>'}</div></div><div class="no-print mt-8"><a href="/termins" class="inline-flex rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white hover:bg-indigo-700">Kembali ke daftar termin</a></div>`;
        document.getElementById('print-invoice').addEventListener('click', () => window.print());
    }).catch(exception => {
        invoiceDetail.innerHTML = `<div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">${exception.message}</div>`;
    });
}
