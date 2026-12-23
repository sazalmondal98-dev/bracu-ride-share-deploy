@extends('layouts.app')
@section('title', 'Verify University Email — Bracu Ride Share')

@section('content')
<div class="max-w-xl mx-auto py-8">
    <div class="card-surface p-8 sm:p-10 text-center">
        <div class="w-16 h-16 rounded-2xl bg-[#0B1E3D]/10 text-[#0B1E3D] flex items-center justify-center mx-auto mb-5">
            <i class="bi bi-envelope-check text-3xl"></i>
        </div>
        <h1 class="page-title mb-2">Verify Your BRAC University Email</h1>
        <p class="text-[15px] text-slate-600 mb-6">
            We sent a verification link to <strong class="text-[#0B1E3D]">{{ $user->email }}</strong> to confirm you are a BRAC University student.
        </p>

        <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 text-left">
            <div class="text-sm font-semibold text-[#0B1E3D] mb-1">Local Development Mode</div>
            <p class="text-sm text-slate-600 mb-4">
                Because <code>php artisan serve</code> runs locally without an SMTP mail server, you can click the verification button below directly:
            </p>
            <a href="{{ route('verification.verify', $user->verification_token) }}" class="btn-emerald w-full sm:w-auto">
                <i class="bi bi-check2-circle"></i>
                <span>Verify {{ $user->email }} Now</span>
            </a>
        </div>
    </div>
</div>
@endsection
