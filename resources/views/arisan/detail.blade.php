@php $p=$business['program']; $participants=$business['participants']; $recipients=$business['recipients']; $programItems=$business['items']->where('program_id',$p->id); @endphp
<section class="panel"><a href="/{{ $page }}">← Program arisan</a><h2>{{ $p->name }}</h2><span class="badge">{{ $p->status }}</span><div class="stats"><article><span>Peserta</span><b>{{ $participants->count() }}</b></article><article><span>Iuran per pertemuan</span><b>{{ $money($p->contribution) }}</b></article><article><span>Hak rupiah per penerima</span><b>{{ $p->entitlement?$money($p->entitlement):'Belum dikunci' }}</b></article><article><span>Dana program tersisa</span><b>{{ $money($business['programCash']) }}</b></article></div>
<p>Rencana {{ $p->meeting_count ?? '—' }} pertemuan · Dua penerima setiap pertemuan. Peserta yang sudah menerima tetap wajib membayar.</p>@if($p->type==='Emas')<p class="note">Nilai hak rupiah tetap; gram emas dapat berbeda. Biaya termasuk hak. Selisih tambahan dibayar penerima atas persetujuannya; sisa dikembalikan dan dicatat.</p>@endif
</section>
<section class="panel"><h3>Peserta dan histori iuran</h3>
@if($operator && $p->status==='Draft')
<form method="post" action="{{ route('arisan.participants',$p->id) }}">@csrf<label>Cari nama / nomor<input type="search" id="participant-search" placeholder="Cari peserta"></label><div class="participant-picker">@foreach($allMembers->where('status','Aktif') as $m)<label data-participant-name="{{ strtolower($m->name.' '.$m->number) }}"><input type="checkbox" name="members[]" value="{{ $m->id }}" @checked($participants->contains('id',$m->id))> {{ $m->number }} · {{ $m->name }}</label>@endforeach</div><button type="submit">Simpan peserta draft</button></form>
<script>document.getElementById('participant-search').addEventListener('input',e=>{document.querySelectorAll('[data-participant-name]').forEach(row=>row.hidden=!row.dataset.participantName.includes(e.target.value.toLowerCase()));});</script>
<form method="post" action="{{ route('arisan.start',$p->id) }}" class="actions">@csrf<label><input type="checkbox" name="confirmed" value="1" required> Peserta genap, iuran dan hak sudah ditinjau; kunci program.</label><button type="submit" class="primary">Mulai program</button></form>
@else
<p class="muted">Peserta dikunci. Peserta tambahan menunggu putaran berikutnya.</p>
@endif
<div class="table-wrap"><table><tr><th>Peserta</th><th>Iuran tercatat / dibayar</th><th>Sisa sampai pertemuan tercatat</th><th>Penerimaan</th></tr>@forelse($participants as $m)
@php $memberBillIds=$programItems->where('member_id',$m->id); $award=$recipients->firstWhere('member_id',$m->id); @endphp
<tr><td><a href="/anggota/{{ $m->id }}">{{ $m->number }} · {{ $m->name }}</a></td><td>{{ $money($memberBillIds->sum('amount')) }} / {{ $money($memberBillIds->where('paid',true)->sum('amount')) }}</td><td>{{ $money($memberBillIds->where('paid',false)->sum('amount')) }}</td><td>{{ $award?->status ?? 'Belum terpilih' }}</td></tr>@empty<tr><td colspan="4">Pilih peserta sebelum memulai program.</td></tr>@endforelse</table></div>
<p class="muted">Total kewajiban satu putaran per peserta setelah program dimulai: {{ $p->meeting_count?$money($p->meeting_count*$p->contribution):'Belum ditetapkan' }}. Iuran dibayar melalui menu Pembayaran; bukti dapat ditelusuri di bawah.</p>
<details><summary>Rincian iuran dan bukti pembayaran</summary><table><tr><th>Peserta / pertemuan</th><th>Jatuh tempo</th><th>Nominal</th><th>Bukti</th></tr>@foreach($programItems as $item)
@php $billMember=$item->member_id; $allocation=$business['allocations']->get($item->id); @endphp
<tr><td>{{ $allMembers->firstWhere('id',$billMember)?->name }} · Pertemuan {{ $business['meetings']->firstWhere('id',$item->meeting_id)?->sequence }}</td><td>{{ $item->due_date }}</td><td>{{ $money($item->amount) }}</td><td>@if($allocation)<a href="/bukti/{{ $allocation->payment_id }}">{{ $allocation->reference }}</a>@else {{ $item->due_date<now('Asia/Jakarta')->toDateString()?'Tertunggak':'Belum dibayar' }}@endif</td></tr>@endforeach</table></details>
</section>
@if($operator && $p->status==='Aktif')
<section class="panel"><h3>Catat pertemuan berikutnya</h3><form method="post" action="{{ route('arisan.meeting',$p->id) }}" class="inline">@csrf<label>Tanggal pertemuan<input type="date" name="date" required></label><button type="submit">Buat pertemuan dan iuran</button></form><p class="muted">Tanggal diisi sesuai pertemuan. Iuran tetap dibuat untuk semua peserta, termasuk yang sudah menerima. Finalisasi tagihan draft pada menu Tagihan.</p></section>
@endif
@foreach($business['meetings'] as $meeting)
@php $awards=$recipients->where('meeting_id',$meeting->id); @endphp
<section class="panel"><h3>Pertemuan {{ $meeting->sequence }} · {{ $meeting->date }}</h3>
@if($operator && $p->status==='Aktif' && $awards->isEmpty())
<form method="post" action="{{ route('arisan.recipients',$meeting->id) }}" class="form-grid">@csrf
@foreach([1,2] as $slot)<label>Penerima {{ $slot }} hasil undian manual<select name="members[]" required><option value="">Pilih peserta belum terpilih</option>@foreach($participants->whereNotIn('id',$recipients->pluck('member_id')) as $m)<option value="{{ $m->id }}">{{ $m->number }} · {{ $m->name }}</option>@endforeach</select></label>@endforeach<button type="submit">Catat dua penerima</button></form>
@endif
@forelse($awards as $a)
<article class="award"><h3>{{ $a->name }} · {{ $a->status }}</h3><p>Hak {{ $money($p->entitlement) }} @if($a->delivered_on) · Diserahkan {{ $a->delivered_on }} @endif</p>
@if($a->purchased_on)<p>Emas {{ $a->grams }} gram · Kadar {{ $a->purity }} · Harga/gram {{ $money($a->price_per_gram) }}<br>Pembelian {{ $money($a->purchase_amount) }} + biaya {{ $money($a->purchase_fee) }} · {{ $a->purchased_on }}<br>Tambahan {{ $money($a->top_up) }} · Sisa dikembalikan {{ $money($a->refund) }}<br>Bukti: {{ $a->purchase_proof }}</p>@endif
@if($operator && $p->status==='Aktif' && $a->status!=='Diterima')
@if($p->type==='Emas' && $a->status==='Terpilih')
<details><summary>Catat pembelian emas</summary><form method="post" action="{{ route('arisan.purchase',$a->id) }}" class="form-grid">@csrf
<label>Tanggal pembelian<input type="date" name="date" value="{{ now('Asia/Jakarta')->toDateString() }}" max="{{ now('Asia/Jakarta')->toDateString() }}" required></label>
<label>Nilai pembelian emas (Rp)<input name="purchase_amount" type="number" min="1" max="100000000" required></label><label>Biaya pembelian (Rp)<input name="purchase_fee" type="number" min="0" max="100000000" value="0" required></label><label>Harga per gram (Rp)<input name="price_per_gram" type="number" min="1" max="100000000" required></label><label>Berat (gram)<input name="grams" type="number" min="0.0001" max="100000" step="0.0001" required></label><label>Kadar<input name="purity" maxlength="80" required placeholder="Misalnya 24 karat"></label><label>Nomor / referensi bukti pembelian<input name="purchase_proof" maxlength="255" required></label>
<label class="wide"><input type="checkbox" name="confirmed" value="1" required> Pembelian dan biaya diperiksa. Tambahan sudah disetujui dan diterima dari penerima bila melebihi hak; sisa sudah dikembalikan bila ada.</label><button class="primary" type="submit">Catat pembelian dan penyelesaian selisih</button></form></details>
@else
<form method="post" action="{{ route('arisan.deliver',$a->id) }}" class="inline">@csrf<label>Tanggal penyerahan<input type="date" name="date" value="{{ now('Asia/Jakarta')->toDateString() }}" max="{{ now('Asia/Jakarta')->toDateString() }}" required></label><label><input type="checkbox" name="confirmed" value="1" required> {{ $p->type==='Emas'?'Emas sudah diserahterimakan; tidak mencatat kas keluar lagi.':'Uang hak arisan benar-benar diserahkan.' }}</label><button class="primary" type="submit">Catat penyerahan</button></form>
@endif
@endif
</article>@empty<p class="muted">Hasil undian belum dicatat.</p>@endforelse</section>
@endforeach
@if($operator && $p->status==='Aktif')<section class="panel"><form method="post" action="{{ route('arisan.complete',$p->id) }}">@csrf<p>Putaran selesai setelah seluruh pertemuan, iuran, penyerahan, dan saldo program tuntas.</p><button type="submit">Selesaikan putaran</button></form></section>@endif
