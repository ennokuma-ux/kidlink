<div class="relative" x-data="{ visible: false }">
    <x-ui.input :attributes="$attributes->class('kl-password-input')" type="password" x-bind:type="visible ? 'text' : 'password'" />
    <button type="button" class="kl-password-toggle kl-focus text-kl-ink-muted hover:text-kl-ink" x-on:click="visible = !visible"
        aria-label="{{ __('login.show_password') }}" x-bind:aria-pressed="visible">
        <x-icon name="eye" class="size-5" />
    </button>
</div>
