<div class="flex items-center gap-3">
    <div @class(['flex size-10 shrink-0 items-center justify-center rounded-full text-sm font-bold text-kl-on-primary',
        'bg-kl-primary' => ! ($archived ?? false), 'bg-kl-border' => $archived ?? false]) aria-hidden="true">
        {{ mb_strtoupper(mb_substr($account->first_name, 0, 1).mb_substr($account->last_name, 0, 1)) }}
    </div>
    <div class="min-w-0">
        <p @class(['font-semibold', 'text-kl-ink' => ! ($archived ?? false), 'text-kl-ink-muted' => $archived ?? false])>{{ $account->full_name }}</p>
        <x-ui.badge class="mt-1" data-account-role :variant="match ($account->role) { 'teacher' => 'info', 'parent' => 'violet', 'super_admin', 'admin' => 'warning', default => 'neutral' }">
            {{ __($account->role === 'admin' ? 'admin_ui.super_admin' : 'admin_ui.'.$account->role) }}
        </x-ui.badge>
    </div>
</div>
