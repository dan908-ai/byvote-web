<li class="flex items-center gap-3 py-3.5 text-sm">
    <x-avatar :name="$u->name" size="36" />
    <div class="min-w-0 flex-1">
        <p class="truncate font-medium">{{ $u->name }}
            @if ($u->is_blocked)<span class="badge ml-1 bg-pink-50 text-pink-deep">Dibekukan</span>@endif
            @if ($u->role !== 'user')<span class="badge ml-1 bg-blue-50 text-blue-deep">{{ ucfirst($u->role) }}</span>@endif
        </p>
        <p class="text-xs text-ink-3 tabular-nums">{{ $u->maskedMsisdn() }} · {{ angka((int) $u->votes_sum_amount) }} suara diberikan</p>
    </div>
    @if ($u->id !== auth()->id())
        <form method="POST" action="{{ route('admin.users.toggle', $u) }}">@csrf @method('PATCH')
            <button @class(['btn btn-sm', 'btn-outline' => $u->is_blocked, 'btn-dark' => ! $u->is_blocked])>{{ $u->is_blocked ? 'Pulihkan' : 'Bekukan' }}</button>
        </form>
    @endif
</li>
