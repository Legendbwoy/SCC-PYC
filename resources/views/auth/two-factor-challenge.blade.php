@component('layouts.guest', ['title' => 'Two-Factor Verification'])
    <div class="text-center mb-6">
        <h1 class="text-xl font-extrabold text-[#0B2545]">Two-Factor Authentication</h1>
        <p class="mt-1.5 text-xs text-slate-500 leading-relaxed max-w-xs mx-auto">
            @if(($hasSms ?? false) && ($hasAuthenticator ?? false))
                Enter the 6-digit SMS code sent to <strong>{{ $maskedPhone ?? 'your phone' }}</strong> or from your authenticator app.
            @elseif($hasSms ?? false)
                Enter the 6-digit SMS verification code sent to <strong>{{ $maskedPhone ?? 'your registered phone' }}</strong>.
            @else
                Enter the 6-digit verification code from your authenticator app or an emergency recovery code.
            @endif
        </p>
    </div>

    @if(session('status'))
        <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs font-semibold text-emerald-800 text-center">
            {{ session('status') }}
        </div>
    @endif
    @if(session('warning'))
        <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs font-semibold text-amber-900 text-center">
            {{ session('warning') }}
        </div>
    @endif

    <form id="pycTwoFactorForm" method="POST" action="{{ route('two-factor.sms.verify') }}" class="space-y-5">
        @csrf
        <input type="hidden" id="pycOtpCode" name="code" value="">

        <!-- 6-Digit Segmented OTP Input -->
        <div>
            <label class="sr-only" for="pycOtpDigit1">Authenticator 6-Digit Code</label>
            <div id="pycOtpBoxes" class="grid grid-cols-6 gap-2 sm:gap-2.5 max-w-[340px] mx-auto">
                @for($i = 1; $i <= 6; $i++)
                    <input id="pycOtpDigit{{ $i }}"
                           type="text"
                           inputmode="numeric"
                           maxlength="1"
                           autocomplete="{{ $i === 1 ? 'one-time-code' : 'off' }}"
                           placeholder="{{ $i }}"
                           aria-label="Digit {{ $i }}"
                           data-otp-index="{{ $i - 1 }}"
                           class="pyc-otp-digit h-12 sm:h-13 w-full rounded-xl border border-slate-200 bg-white text-center font-mono text-lg font-extrabold text-[#0F2D59] placeholder:text-slate-300 shadow-2xs focus:border-[#1E549F] focus:ring-2 focus:ring-[#1E549F]/25 focus:outline-none transition"
                           {{ $i === 1 ? 'autofocus' : '' }}>
                @endfor
            </div>
        </div>

        <!-- Collapsible Emergency Recovery Code -->
        <div class="text-center space-y-3">
            <button type="button"
                    id="pycToggleRecoveryBtn"
                    onclick="window.pycToggleRecoveryCode()"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-[#1E549F] hover:text-[#0F2D59] transition cursor-pointer">
                <span>Use an emergency recovery code instead</span>
                <svg id="pycRecoveryChevron" class="h-3.5 w-3.5 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                </svg>
            </button>

            <div id="pycRecoveryWrap" class="hidden pt-1 text-left">
                <label for="recovery_code" class="block text-[11px] font-semibold text-slate-600 mb-1">Emergency Recovery Code</label>
                <input id="recovery_code"
                       name="recovery_code"
                       type="text"
                       autocomplete="one-time-code"
                       placeholder="xxxx-xxxx"
                       class="pyc-input font-mono text-center text-sm">
            </div>
        </div>

        <button type="submit"
                class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#17468F] to-[#1E549F] hover:from-[#0F2D59] hover:to-[#17468F] text-white font-bold text-sm py-3 px-5 shadow-md transition cursor-pointer">
            <span>Verify &amp; Continue</span>
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/>
            </svg>
        </button>
    </form>

    @if($hasSms ?? false)
        <form method="POST" action="{{ route('two-factor.sms.resend') }}" class="mt-3 text-center">
            @csrf
            <button type="submit" class="text-xs font-bold text-[#1E549F] hover:underline cursor-pointer">
                Didn&apos;t receive the SMS? Resend 6-digit code
            </button>
        </form>
    @endif

    <script>
        (function () {
            const digits = Array.from(document.querySelectorAll('.pyc-otp-digit'));
            const hiddenCode = document.getElementById('pycOtpCode');
            const recoveryInput = document.getElementById('recovery_code');
            const recoveryWrap = document.getElementById('pycRecoveryWrap');
            const chevron = document.getElementById('pycRecoveryChevron');

            function syncOtp() {
                hiddenCode.value = digits.map(d => d.value.replace(/\D/g, '')).join('');
            }

            digits.forEach((input, idx) => {
                input.addEventListener('input', function () {
                    const cleaned = this.value.replace(/\D/g, '');
                    if (cleaned.length > 1) {
                        for (let j = 0; j < digits.length && j < cleaned.length; j++) {
                            digits[j].value = cleaned[j];
                        }
                        const nextFocus = Math.min(cleaned.length, digits.length - 1);
                        digits[nextFocus].focus();
                    } else {
                        this.value = cleaned;
                        if (cleaned.length === 1 && idx < digits.length - 1) {
                            digits[idx + 1].focus();
                        }
                    }
                    if (recoveryInput) recoveryInput.value = '';
                    syncOtp();
                });

                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Backspace' && this.value === '' && idx > 0) {
                        digits[idx - 1].focus();
                        digits[idx - 1].value = '';
                        syncOtp();
                    }
                });

                input.addEventListener('paste', function (e) {
                    const pasted = (e.clipboardData || window.clipboardData)?.getData('text') || '';
                    const onlyDigits = pasted.replace(/\D/g, '').slice(0, digits.length);
                    if (onlyDigits.length > 0) {
                        e.preventDefault();
                        for (let j = 0; j < digits.length; j++) {
                            digits[j].value = onlyDigits[j] || '';
                        }
                        const focusIdx = Math.min(onlyDigits.length, digits.length - 1);
                        digits[focusIdx].focus();
                        if (recoveryInput) recoveryInput.value = '';
                        syncOtp();
                    }
                });
            });

            if (recoveryInput) {
                recoveryInput.addEventListener('input', function () {
                    if (this.value.trim() !== '') {
                        digits.forEach(d => { d.value = ''; });
                        syncOtp();
                    }
                });
            }

            window.pycToggleRecoveryCode = function () {
                const isHidden = recoveryWrap.classList.contains('hidden');
                recoveryWrap.classList.toggle('hidden');
                chevron?.classList.toggle('rotate-180', isHidden);
                if (isHidden) {
                    recoveryInput?.focus();
                } else {
                    digits[0]?.focus();
                }
            };
        })();
    </script>
@endcomponent
