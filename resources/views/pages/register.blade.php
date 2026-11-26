{{-- Player registration (kiosk / on-screen-keyboard friendly). --}}
<x-game-layout title="Register">
    @php
        $formOptions = [
            'old' => [
                'name' => old('name'),
                'mobile' => old('mobile'),
                'email' => old('email'),
                'consent_terms' => (bool) old('consent_terms'),
            ],
            'serverErrors' => collect($errors->getMessages())->map(fn ($m) => $m[0])->all(),
            'mobileRegex' => setting('mobile_regex'),
        ];
    @endphp

    <section class="mx-auto flex w-full max-w-5xl flex-1 flex-col justify-center px-4 py-6 sm:px-8">
        <div class="mb-5 text-center" data-animate>
            <span class="brush-banner text-lg sm:text-2xl">Step 1 of 3</span>
            <h2 class="mt-3 font-display text-5xl tracking-wide sm:text-6xl">Let's get <span class="text-brand-red">cooking!</span></h2>
            <p class="mt-1 text-brand-white/70">Tell us who's playing so we can put you on the leaderboard.</p>
        </div>

        <form method="POST" action="{{ route('register.store') }}" novalidate autocomplete="off"
              data-transition
              x-data="registerForm({{ Js::from($formOptions) }})"
              @submit="submit($event)"
              data-animate
              class="glass-panel grid gap-5 p-5 sm:p-8 md:grid-cols-2">
            @csrf

            {{-- Name --}}
            <div x-ref="wrap_name" class="md:col-span-2">
                <label for="name" class="ph-label">Full name <span class="text-brand-red">*</span></label>
                <input id="name" name="name" type="text" maxlength="100" autocapitalize="words" enterkeyhint="next"
                       x-ref="field_name" x-model="form.name" @blur="blur('name')" @input="input('name')"
                       :class="errors.name && 'is-invalid'" :aria-invalid="!!errors.name" aria-describedby="name-error"
                       class="ph-field" placeholder="e.g. Kasun Perera" required>
                <p id="name-error" class="ph-error" x-show="errors.name" x-transition.opacity.duration.200ms x-cloak role="alert">
                    <span aria-hidden="true">⚠</span><span x-text="errors.name"></span>
                </p>
            </div>

            {{-- Mobile --}}
            <div x-ref="wrap_mobile">
                <label for="mobile" class="ph-label">Mobile number <span class="text-brand-red">*</span></label>
                <input id="mobile" name="mobile" type="tel" inputmode="numeric" maxlength="12" enterkeyhint="next"
                       x-ref="field_mobile" x-model="form.mobile" @blur="blur('mobile')" @input="digitsOnly()"
                       :class="errors.mobile && 'is-invalid'" :aria-invalid="!!errors.mobile" aria-describedby="mobile-error"
                       class="ph-field tracking-[0.2em]" placeholder="07XXXXXXXX" required>
                <p id="mobile-error" class="ph-error" x-show="errors.mobile" x-transition.opacity.duration.200ms x-cloak role="alert">
                    <span aria-hidden="true">⚠</span><span x-text="errors.mobile"></span>
                </p>
            </div>

            {{-- Email --}}
            <div x-ref="wrap_email">
                <label for="email" class="ph-label">Email <span class="normal-case tracking-normal text-brand-white/65">(optional)</span></label>
                <input id="email" name="email" type="email" inputmode="email" maxlength="255" autocapitalize="off" enterkeyhint="next"
                       x-ref="field_email" x-model="form.email" @blur="blur('email')" @input="input('email')"
                       :class="errors.email && 'is-invalid'" aria-describedby="email-error"
                       class="ph-field" placeholder="you@example.com">
                <p id="email-error" class="ph-error" x-show="errors.email" x-transition.opacity.duration.200ms x-cloak role="alert">
                    <span aria-hidden="true">⚠</span><span x-text="errors.email"></span>
                </p>
            </div>

            {{-- Age group --}}
            <div>
                <label for="age_group" class="ph-label">Age group <span class="normal-case tracking-normal text-brand-white/65">(optional)</span></label>
                <select id="age_group" name="age_group" class="ph-field">
                    <option value="">Select…</option>
                    @foreach ($ageGroups as $group)
                        <option value="{{ $group }}" @selected(old('age_group') === $group)>{{ $group }}</option>
                    @endforeach
                </select>
            </div>

            {{-- City --}}
            <div>
                <label for="city" class="ph-label">City <span class="normal-case tracking-normal text-brand-white/65">(optional)</span></label>
                <input id="city" name="city" type="text" maxlength="100" autocapitalize="words" enterkeyhint="done"
                       value="{{ old('city') }}" class="ph-field" placeholder="e.g. Colombo">
            </div>

            {{-- Consents --}}
            <div class="space-y-3 md:col-span-2" x-ref="wrap_consent_terms">
                <label class="flex min-h-touch cursor-pointer items-center gap-4 rounded-2xl border-2 border-brand-white/10 bg-brand-black/40 px-4 py-3 transition"
                       :class="errors.consent_terms ? 'border-brand-red' : (form.consent_terms ? 'border-brand-gold/60' : '')">
                    <input type="checkbox" name="consent_terms" value="1" x-ref="field_consent_terms"
                           x-model="form.consent_terms" @change="blur('consent_terms')"
                           class="h-8 w-8 shrink-0 rounded-lg border-2 border-brand-white/40 bg-transparent text-brand-red focus:ring-brand-gold">
                    <span class="text-base">
                        I agree to the
                        @if (filled($termsUrl) && $termsUrl !== '#')
                            <a href="{{ $termsUrl }}" target="_blank" rel="noopener" class="font-semibold text-brand-gold underline">terms &amp; conditions</a>
                        @else
                            terms &amp; conditions
                        @endif
                        <span class="text-brand-red">*</span>
                    </span>
                </label>
                <p class="ph-error" x-show="errors.consent_terms" x-transition.opacity.duration.200ms x-cloak role="alert">
                    <span aria-hidden="true">⚠</span><span x-text="errors.consent_terms"></span>
                </p>

                <label class="flex min-h-touch cursor-pointer items-center gap-4 rounded-2xl border-2 border-brand-white/10 bg-brand-black/40 px-4 py-3">
                    <input type="checkbox" name="consent_marketing" value="1" @checked(old('consent_marketing'))
                           class="h-8 w-8 shrink-0 rounded-lg border-2 border-brand-white/40 bg-transparent text-brand-red focus:ring-brand-gold">
                    <span class="text-base text-brand-white/80">Send me Pizza Hut offers and news (optional)</span>
                </label>
            </div>

            <div class="flex flex-col-reverse items-center gap-4 pt-2 sm:flex-row sm:justify-between md:col-span-2">
                <a href="{{ route('landing') }}" class="btn-ghost">← Back</a>
                <button type="submit" data-ripple class="btn-brand w-full sm:w-auto" :disabled="submitting"
                        :class="submitting && 'opacity-70'">
                    <span x-show="!submitting">Choose my pizza →</span>
                    <span x-show="submitting" x-cloak>Loading…</span>
                </button>
            </div>
        </form>
    </section>
</x-game-layout>
