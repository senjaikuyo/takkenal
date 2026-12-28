<h2 class="t2 bagian">Kuota bulan ini</h2>
<div class="grup isi2 angka">
  <p class="besar">{{ number_format($gb, 1, ',', '.') }} GB</p>
  <p class="sub">dari {{ $kuota }} GB</p>
  <div class="ukur" role="meter" aria-label="Kuota terpakai" aria-valuemin="0" aria-valuemax="{{ $kuota }}" aria-valuenow="{{ $gb }}">
    <i style="width:{{ min(100, $gb / max(1, $kuota) * 100) }}%"></i><b style="left:{{ config('takkenal.berhenti_persen') }}%"></b>
  </div>
  <p class="sub" style="text-align:right">Berhenti di {{ $berhenti }} GB</p>
</div>
<div class="grup">
  <div class="baris diam angka"><span>Hari ini</span><b class="kanan">{{ number_format($gbHariIni, 1, ',', '.') }} GB</b></div>
  <div class="baris diam angka"><span>Mulai lagi dari nol</span><b class="kanan">{{ now()->addMonthNoOverflow()->startOfMonth()->translatedFormat('j M') }}</b></div>
</div>
<p class="sub" style="margin-top:10px">Perkiraan dari lama telepon, bukan hasil ukur jaringan.</p>
