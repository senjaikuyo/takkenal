@extends('admin.layout')

@section('daftar')
  <h1 class="lt">Pemakaian</h1>
  @if ($tutup)<div class="kabar" style="margin-top:14px"><svg class="i" aria-hidden="true"><use href="#i-daya"/></svg><span>Layanan ditutup</span></div>@endif
  <div class="stat angka">
    <div class="grup"><p class="sub">Orang online</p><p class="besar">{{ $online }}</p></div>
    <div class="grup"><p class="sub">Telepon berjalan</p><p class="besar">{{ $berjalan }}</p></div>
    <div class="grup"><p class="sub">Sedang mencari</p><p class="besar">{{ $mencari }}</p></div>
  </div>
  <div class="sempit-saja">@include('admin.kuota')</div>
@endsection

@section('rinci')
  @include('admin.kuota')
@endsection
