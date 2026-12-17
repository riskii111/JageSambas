@php
    $uid = $userId ?? null;
    $displayName = trim((string) ($name ?? 'Pengguna'));
    if ($displayName === '') {
        $displayName = 'Pengguna';
    }
    $words = preg_split('/\s+/', $displayName) ?: [$displayName];
    $initials = count($words) >= 2
        ? strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1))
        : strtoupper(mb_substr($displayName, 0, 2));
    $sizeClass = $sizeClass ?? 'w-7 h-7 rounded-lg text-[10px]';
    $bgClass = $bgClass ?? 'bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/70';
    $extraClass = $extraClass ?? '';
    $serverAvatarUrl = $uid ? \App\Http\Controllers\ProfileController::avatarUrlFor((int) $uid) : null;
@endphp
<div @if($uid) data-avatar-user-id="{{ $uid }}" @endif
     @if($serverAvatarUrl) data-avatar-server-url="{{ $serverAvatarUrl }}" @endif
     class="{{ $sizeClass }} {{ $bgClass }} {{ $extraClass }} flex items-center justify-center font-extrabold overflow-hidden shrink-0 select-none">
    @if($uid)
        <img class="user-avatar-img w-full h-full object-cover object-center bg-slate-100 {{ $serverAvatarUrl ? '' : 'hidden' }}"
             @if($serverAvatarUrl) src="{{ $serverAvatarUrl }}" @endif
             alt="{{ $displayName }}"
             onerror="if(this.getAttribute('src')){this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden');}">
    @endif
    <span class="user-avatar-initial leading-none {{ $serverAvatarUrl ? 'hidden' : '' }}">{{ $initials }}</span>
</div>
