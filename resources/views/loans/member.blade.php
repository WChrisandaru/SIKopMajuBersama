@php $memberLoans=$loans->where('member_id',$member->id); @endphp
@foreach(['Pinjaman berjalan'=>false,'Riwayat pinjaman lunas'=>true] as $heading=>$closed)
<section class="panel"><h3>{{ $heading }}</h3><div class="table-wrap"><table><tr><th>Pinjaman</th><th>Pokok awal / sisa pokok</th><th>Bunga dan denda tersisa</th><th>Angsuran lunas</th><th>Pencairan / pelunasan</th></tr>
@forelse($memberLoans->filter(fn($l)=>$closed?$l->status==='Lunas':!in_array($l->status,['Lunas','Dibatalkan'])) as $l)
@php $schedule=$business['installments']->where('loan_id',$l->id); $owed=$business['items']->where('loan_id',$l->id)->where('waived',false)->where('paid',false); @endphp
<tr><td><a href="/pinjaman/{{ $l->id }}">#{{ $l->id }} · {{ $l->type }} →</a><small>{{ $l->status }}</small></td><td>{{ $money($l->principal) }}<small>Sisa {{ $money($l->balance) }}</small></td><td>Bunga {{ $money($owed->filter(fn($i)=>str_starts_with($i->category,'Bunga '))->sum('amount')) }}<small>Denda {{ $money($owed->where('category','Denda')->sum('amount')) }}</small></td><td>@if($l->managed){{ $schedule->filter(fn($i)=>$i->paid_count===0)->count() }} / {{ $l->months }}@else Jadwal data lama belum tersedia @endif</td><td>{{ $l->disbursed_on ?? 'Data lama / belum cair' }}<small>{{ $l->closed_on }}</small></td></tr>
@empty<tr><td colspan="5">Tidak ada {{ strtolower($heading) }}.</td></tr>@endforelse</table></div></section>
@endforeach
