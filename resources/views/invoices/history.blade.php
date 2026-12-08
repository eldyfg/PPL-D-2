@extends('layouts.app')

@section('content')
<div class="mb-7 flex flex-col justify-between gap-4 md:flex-row md:items-end">
    <div>
        <p class="mb-2 text-sm font-medium text-slate-500">Invoice</p>
        <h2 class="text-2xl font-extrabold tracking-tight text-slate-950 md:text-3xl">Riwayat Invoice</h2>
        <p class="mt-2 text-sm text-slate-500">Daftar seluruh invoice beserta status dan riwayat terakhir.</p>
    </div>
    <button id="refresh-invoice-history" type="button" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-700 shadow-sm transition hover:border-indigo-200 hover:text-indigo-600">
        Muat ulang
    </button>
</div>

<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 md:flex-row md:items-center md:justify-between md:px-6">
        <div>
            <h3 class="font-bold text-slate-950">Daftar invoice</h3>
            <p id="invoice-history-summary" class="mt-1 text-xs text-slate-500">Memuat riwayat invoice...</p>
        </div>
        <label class="relative block">
            <span class="sr-only">Cari invoice</span>
            <input
                id="invoice-history-search"
                type="search"
                placeholder="Cari nomor invoice atau kontrak..."
                class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 md:w-72"
            >
        </label>
    </div>

    <div id="invoice-history-error" class="hidden m-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"></div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[980px] text-left">
            <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                <tr>
                    <th class="px-6 py-3">Nomor invoice</th>
                    <th class="px-6 py-3">Tanggal</th>
                    <th class="px-6 py-3">Kontrak</th>
                    <th class="px-6 py-3">Total</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3">Perubahan terakhir</th>
                    <th class="px-6 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody id="invoice-history-rows" class="divide-y divide-slate-100 text-sm">
                <tr>
                    <td colspan="7" class="px-6 py-10 text-center text-slate-400">Memuat data...</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>
@endsection
