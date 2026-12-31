@extends('layouts.app')

@section('title', 'Akses Dibatasi | HVM')

@push('styles')
<style>
.forbidden-box {
    display:flex; flex-direction:column; justify-content:center; align-items:center;
    min-height:60vh; text-align:center; border:1px solid rgba(255,255,255,0.08);
    background:rgba(16,16,16,0.72); border-radius:16px; padding:40px 24px; margin-top:20px;
}
.forbidden-icon { font-size:3.2rem; color:#ff5a5a; margin-bottom:18px; }
.forbidden-text { color:#fff; font-size:1.3rem; font-weight:900; margin-bottom:8px; letter-spacing:2px; }
.forbidden-sub { color:#888; margin-bottom:24px; font-size:.85rem; }
.btn-neon {
    display:inline-flex; align-items:center; gap:8px;
    background:linear-gradient(135deg,#a1ff5a,#4efdc4); color:#000;
    padding:12px 26px; border-radius:50px; font-weight:800; text-decoration:none; font-size:.84rem;
}
</style>
@endpush

@section('content')
<div class="forbidden-box">
    <div class="forbidden-icon"><i class="fa-solid fa-shield-halved"></i></div>
    <div class="forbidden-text">AKSES DIBATASI</div>
    <div class="forbidden-sub">Anda tidak memiliki izin untuk membuka halaman ini.</div>
    <a href="{{ route('payment.index') }}" class="btn-neon">
        <i class="fa-solid fa-arrow-left"></i> Kembali
    </a>
</div>
@endsection
