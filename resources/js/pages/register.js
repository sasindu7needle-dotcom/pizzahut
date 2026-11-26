import { gsap } from 'gsap';

/**
 * Registration form: instant client-side validation with animated messages.
 * The server re-validates everything (RegisterPlayerRequest).
 */
export default (options) => ({
    form: {
        name: options.old.name ?? '',
        mobile: options.old.mobile ?? '',
        email: options.old.email ?? '',
        consent_terms: !!options.old.consent_terms,
    },
    errors: { ...options.serverErrors },
    touched: {},
    submitting: false,
    mobilePattern: new RegExp(options.mobileRegex),

    init() {
        // Shake fields that came back with server errors.
        this.$nextTick(() => Object.keys(this.errors).forEach((field) => this.shake(field)));
    },

    rules: {
        name(v) {
            if (!v.trim()) return 'Please tell us your name.';
            if (v.trim().length < 2) return 'Your name looks a little short.';
            return null;
        },
        mobile(v, ctx) {
            const clean = v.replace(/[\s\-()]/g, '');
            if (!clean) return 'We need your mobile number.';
            if (!ctx.mobilePattern.test(clean)) return 'Enter a valid mobile number, e.g. 0712345678.';
            return null;
        },
        email(v) {
            if (v && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'That email address doesn\'t look right.';
            return null;
        },
        consent_terms(v) {
            return v ? null : 'Please accept the terms to play.';
        },
    },

    validate(field) {
        const message = this.rules[field]?.(this.form[field], this);
        if (message) this.errors[field] = message;
        else delete this.errors[field];
        return !message;
    },

    blur(field) {
        this.touched[field] = true;
        this.validate(field);
    },

    /** Re-validate as they type, but only after the first blur. */
    input(field) {
        if (this.touched[field] || this.errors[field]) this.validate(field);
    },

    /** Only digits for the mobile field (kiosk numeric keypad). */
    digitsOnly() {
        this.form.mobile = this.form.mobile.replace(/[^\d]/g, '').slice(0, 12);
        this.input('mobile');
    },

    submit(event) {
        const fields = Object.keys(this.rules);
        const invalid = fields.filter((f) => !this.validate(f));

        if (invalid.length) {
            event.preventDefault();
            invalid.forEach((f) => this.shake(f));
            this.$refs[`field_${invalid[0]}`]?.focus();
            return;
        }

        this.submitting = true;
    },

    shake(field) {
        const el = this.$refs[`wrap_${field}`];
        if (!el || window.PH?.reducedMotion) return;
        gsap.fromTo(el, { x: 0 }, {
            keyframes: { x: [-10, 10, -7, 7, -3, 0] },
            duration: 0.45,
            ease: 'power2.out',
        });
    },
});
