import apiFetch from './api-client';

const rows = document.getElementById('invoice-history-rows');

if (rows) {
    const search = document.getElementById('invoice-history-search');
    const summary = document.getElementById('invoice-history-summary');
    const error = document.getElementById('invoice-history-error');
    let items = [];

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

    const render = () => {
        const query = search.value.toLowerCase();
        const visible = items.filter(item => [
            item.invoiceNumber,
            item.contractNumber,
            item.projectId,
            item.status,
        ].join(' ').toLowerCase().includes(query));

        summary.textContent = `${visible.length} dari ${items.length} invoice`;
        rows.innerHTML = visible.length ? visible.map(item => {
            const latest = item.latestHistory;
            const statusTone = item.status === 'TERBAYAR'
                ? 'bg-emerald-50 text-emerald-700'
                : 'bg-indigo-50 text-indigo-700';

            return `<tr class="transition hover:bg-slate-50">
                <td class="whitespace-nowrap px-6 py-4 font-bold text-slate-800">${item.invoiceNumber}</td>
                <td class="whitespace-nowrap px-6 py-4 text-slate-500">${date(item.invoiceDate)}</td>
                <td class="whitespace-nowrap px-6 py-4 text-slate-500">${item.contractNumber || '-'}</td>
                <td class="whitespace-nowrap px-6 py-4 font-semibold text-slate-800">${money(item.totalAmount)}</td>
                <td class="px-6 py-4"><span class="rounded-full px-2.5 py-1 text-[11px] font-bold ${statusTone}">${item.status}</span></td>
                <td class="px-6 py-4 text-slate-500">${latest ? `${latest.status} - ${date(latest.changedAt)}` : '-'}</td>
                <td class="px-6 py-4 text-right"><a href="/invoices/${encodeURIComponent(item.invoiceId)}" class="inline-flex rounded-lg border border-indigo-200 px-3 py-2 text-xs font-bold text-indigo-700 transition hover:bg-indigo-50">Lihat detail</a></td>
            </tr>`;
        }).join('') : '<tr><td colspan="7" class="px-6 py-10 text-center text-slate-400">Tidak ada invoice yang sesuai.</td></tr>';
    };

    const load = async () => {
        error.classList.add('hidden');
        rows.innerHTML = '<tr><td colspan="7" class="px-6 py-10 text-center text-slate-400">Memuat data...</td></tr>';

        try {
            const response = await apiFetch('/api/v1/invoices');
            const payload = await response.json();

            if (!response.ok) throw new Error(payload.message || 'Riwayat invoice gagal dimuat.');

            items = payload.data.items || [];
            render();
        } catch (exception) {
            error.textContent = exception.message;
            error.classList.remove('hidden');
            rows.innerHTML = '<tr><td colspan="7" class="px-6 py-10 text-center text-slate-400">Data belum dapat dimuat.</td></tr>';
        }
    };

    search.addEventListener('input', render);
    document.getElementById('refresh-invoice-history').addEventListener('click', load);
    load();
}
