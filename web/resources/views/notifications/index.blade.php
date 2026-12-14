@extends('layouts.app')

@section('title', 'Notifikasi — JageSambas')

@section('content')
<div class="space-y-4 w-full">

    <header class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-3 md:py-3 md:px-5 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0 flex-1">
            <div class="w-9 h-9 rounded-xl bg-[#0F2A1D] text-white flex items-center justify-center shadow-xs shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#0F2A1D] tracking-tight leading-tight">Pusat Notifikasi</h1>
                <p class="text-[10px] md:text-[11px] text-[#6B9071] font-medium leading-snug mt-0.5">
                    Pembaruan laporan banjir, status verifikasi, dan peringatan siaga resmi BPBD
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 ml-auto shrink-0">
            @if($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-white text-xs font-bold shadow-xs transition-all cursor-pointer">
                        Tandai Semua Dibaca ({{ $unreadCount }})
                    </button>
                </form>
            @endif
            @include('components.profile-badge')
        </div>
    </header>

    <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-5 shadow-sm space-y-3">
        @forelse($notifications as $notification)
            @php
                $data = is_array($notification->data) ? $notification->data : [];
                $isUnread = $notification->read_at === null;
            @endphp
            <div class="p-4 rounded-2xl border transition-all flex flex-wrap items-start justify-between gap-3 {{ $isUnread ? 'bg-[#E3EED4]/45 border-[#6B9071]/50 shadow-2xs' : 'bg-[#F8FAF9] border-[#AEC3B0]/30' }}">
                <div class="space-y-1 flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        @if($isUnread)
                            <span class="w-2 h-2 rounded-full bg-red-500 shrink-0"></span>
                            <span class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200 text-[10px] font-black uppercase">Baru</span>
                        @endif
                        <h2 class="text-xs md:text-sm font-extrabold text-[#0F2A1D]">{{ $data['title'] ?? 'Pemberitahuan Sistem' }}</h2>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed">{{ $data['message'] ?? '' }}</p>
                    <p class="text-[10px] text-[#6B9071] font-semibold">{{ $notification->created_at?->diffForHumans() }} · {{ $notification->created_at?->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @if(! empty($data['url']))
                        <a href="{{ route('notifications.open', $notification->id) }}" class="px-3 py-1.5 rounded-xl border border-[#AEC3B0]/60 bg-white hover:bg-[#E3EED4] text-[#0F2A1D] text-xs font-bold transition-all">
                            Buka
                        </a>
                    @endif
                    @if($isUnread)
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-white text-xs font-bold transition-all cursor-pointer">
                                Tandai Dibaca
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="py-12 text-center space-y-2">
                <p class="text-sm font-extrabold text-[#0F2A1D]">Belum Ada Notifikasi</p>
                <p class="text-xs text-[#6B9071]">Anda akan menerima pemberitahuan di sini saat status laporan atau status siaga desa berubah.</p>
            </div>
        @endforelse

        <div class="pt-2">
            {{ $notifications->links() }}
        </div>
    </div>

</div>
@endsection
