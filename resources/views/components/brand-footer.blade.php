{{-- Small legal footer. Text + terms URL are editable in admin settings. --}}
<footer class="relative z-20 px-4 py-3 text-center text-xs text-brand-white/50 sm:text-sm">
    <span>{{ setting('footer_text') }}</span>
    @if (filled(setting('terms_url')) && setting('terms_url') !== '#')
        <span aria-hidden="true" class="mx-2">·</span>
        <a href="{{ setting('terms_url') }}" target="_blank" rel="noopener" class="underline underline-offset-2 hover:text-brand-white">
            Terms &amp; Conditions
        </a>
    @endif
</footer>
