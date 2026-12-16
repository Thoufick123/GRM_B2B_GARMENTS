<div class="min-h-[70vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 bg-white p-8 rounded-2xl shadow-sm border border-gray-100">
        <?php
        $channels = $otpChannels ?? [];
        $hasWhatsapp = !empty($channels['whatsapp']);
        $hasSms      = !empty($channels['sms']);
        $hasEmail    = !empty($channels['email']);
        $rawPhone    = preg_replace('/[^0-9]/', '', (string)($channels['phone'] ?? ''));
        if (strlen($rawPhone) === 10) {
            $displayPhone = '+91 ' . $rawPhone;
        } elseif (strlen($rawPhone) === 12 && str_starts_with($rawPhone, '91')) {
            $displayPhone = '+91 ' . substr($rawPhone, 2);
        } else {
            $displayPhone = (string)($channels['phone'] ?? '');
        }
        $displayEmail = (string)($channels['email_addr'] ?? '');
        $hasAnyChannel = $hasWhatsapp || $hasSms || $hasEmail;
        ?>
        <div class="text-center">
            <h2 class="mt-2 text-3xl font-extrabold text-gray-900 font-display tracking-tight">Enter OTP</h2>
            <?php if ($hasAnyChannel): ?>
                <p class="mt-2 text-base text-gray-600 font-medium">
                    We've sent a 6-digit verification code to:
                </p>
                <div class="mt-3 flex flex-col gap-2 items-center">
                    <?php if ($hasWhatsapp && $displayPhone !== ''): ?>
                        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm font-medium shadow-xs">
                            <svg class="w-4 h-4 text-emerald-600 flex-shrink-0 fill-current" viewBox="0 0 24 24">
                                <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.275.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.086s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.099.824zm-3.392-12.416c-5.514 0-10 4.486-10 10 0 1.761.458 3.417 1.258 4.861l-1.297 4.747 4.869-1.276c1.4 1.026 3.123 1.636 4.989 1.636 5.514 0 10-4.486 10-10s-4.486-10-10-10z"/>
                            </svg>
                            <span>WhatsApp <strong class="font-bold"><?= htmlspecialchars($displayPhone) ?></strong></span>
                        </div>
                    <?php elseif ($hasSms && $displayPhone !== ''): ?>
                        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-sky-50 border border-sky-200 text-sky-900 text-sm font-medium shadow-xs">
                            <svg class="w-4 h-4 text-sky-600 flex-shrink-0 fill-none stroke-current" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                            </svg>
                            <span>SMS <strong class="font-bold"><?= htmlspecialchars($displayPhone) ?></strong></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($hasEmail && $displayEmail !== ''): ?>
                        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-pink-50 border border-pink-200 text-[#a62a5f] text-sm font-medium shadow-xs">
                            <svg class="w-4 h-4 text-[#f25996] flex-shrink-0 fill-none stroke-current" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            <span>Email <strong class="font-bold"><?= htmlspecialchars($displayEmail) ?></strong></span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <p class="mt-2 text-base text-gray-600 font-medium">
                    We've sent a 6-digit OTP to your WhatsApp / Email. Please enter it below to proceed.
                </p>
            <?php endif; ?>
        </div>
        
        <?php 
        $flashError = \Core\Session::getFlash('error') ?: \Core\Session::getFlash('Invalid OTP');
        if ($flashError): 
        ?>
            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Error',
                            text: <?= json_encode($flashError) ?>,
                            icon: 'error',
                            confirmButtonColor: '#f25996',
                            customClass: {
                                popup: 'rounded-2xl',
                                confirmButton: 'rounded-xl px-6 py-2'
                            }
                        });
                    } else {
                        alert(<?= json_encode($flashError) ?>);
                    }
                });
            </script>
        <?php endif; ?>

        <?php if ($flashSuccess = \Core\Session::getFlash('success')): ?>
            <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-md mt-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-green-700 font-medium"><?= htmlspecialchars($flashSuccess) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="text-center bg-[#fdf2f7] p-4 rounded-xl border border-[#fbaed2]">
            <p class="text-sm text-[#f25996] font-medium mb-1">Time Remaining</p>
            <div id="countdown" class="text-3xl font-bold font-display text-[#f25996] tracking-wider">01:00</div>
            <p id="expired-text" class="text-red-500 font-bold hidden mt-1">OTP Expired!</p>
        </div>


        <form id="otp-form" class="mt-6 space-y-6" action="<?= BASE_URL ?><?= $formAction ?? '/verify-otp' ?>" method="POST" novalidate>
            <div>
                <label for="otp" class="block text-base font-semibold text-gray-800 mb-1.5">Enter 6-Digit OTP</label>
                <input id="otp" name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" required maxlength="6" autocomplete="one-time-code" autofocus
                    class="appearance-none relative block w-full px-4 py-4 border border-gray-200 placeholder-gray-400 text-gray-900 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#f25996] focus:border-[#f25996] transition-all sm:text-lg text-center font-bold tracking-[0.5em]" 
                    placeholder="------">
            </div>

            <div>
                <button id="submit-btn" type="submit" 
                    class="group relative w-full flex justify-center py-3.5 px-4 border border-transparent text-sm font-bold rounded-xl text-white transition-all shadow-sm hover:opacity-90" style="background: #f25996;">
                    Verify & Proceed
                </button>
            </div>
        </form>

        <div class="text-center mt-6">
            <?php if (isset($isRegistration) && $isRegistration): ?>
                <form action="<?= BASE_URL ?><?= $resendAction ?? '/register/resend-otp' ?>" method="POST" class="inline">
                    <button type="submit" class="font-medium text-sm text-[#f25996] hover:text-[#d94883] transition-colors bg-transparent border-0 cursor-pointer p-0 underline">
                        Resend OTP
                    </button>
                </form>
            <?php else: ?>
                <a href="<?= BASE_URL ?><?= $resendAction ?? '/forgot-password' ?>" class="font-medium text-sm text-gray-500 hover:text-gray-900 transition-colors">
                    Request a new OTP
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    let timeLeft = <?= isset($otpExpirationRemaining) ? (int)$otpExpirationRemaining : 0 ?>;
    const countdownEl = document.getElementById('countdown');
    const expiredText = document.getElementById('expired-text');
    const submitBtn = document.getElementById('submit-btn');
    const otpInput = document.getElementById('otp');

    function updateTimerDisplay() {
        let minutes = Math.floor(timeLeft / 60);
        let seconds = timeLeft % 60;
        let minsStr = minutes < 10 ? '0' + minutes : minutes;
        let secsStr = seconds < 10 ? '0' + seconds : seconds;
        countdownEl.textContent = minsStr + ':' + secsStr;
    }

    function handleExpiration() {
        countdownEl.classList.add('hidden');
        expiredText.classList.remove('hidden');
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        submitBtn.textContent = 'OTP Expired';
        otpInput.disabled = true;
        
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'OTP Expired',
                text: 'Your OTP has expired. Please request a new one.',
                icon: 'warning',
                confirmButtonColor: '#f25996',
                customClass: {
                    popup: 'rounded-2xl',
                    confirmButton: 'rounded-xl px-6 py-2'
                }
            });
        }
    }

    if (timeLeft <= 0) {
        handleExpiration();
    } else {
        updateTimerDisplay();
        const timer = setInterval(() => {
            timeLeft--;
            updateTimerDisplay();

            if (timeLeft <= 0) {
                clearInterval(timer);
                handleExpiration();
            }
        }, 1000);
    }
    
    // Custom Frontend Validation to prevent empty/invalid submissions
    document.getElementById('otp-form').addEventListener('submit', function(e) {
        const otpVal = otpInput.value.trim();
        if (!otpVal || !/^\d{6}$/.test(otpVal)) {
            e.preventDefault();
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Incomplete',
                    text: 'Please enter the full 6-digit OTP before verifying.',
                    icon: 'warning',
                    confirmButtonColor: '#f25996',
                    customClass: {
                        popup: 'rounded-2xl',
                        confirmButton: 'rounded-xl px-6 py-2'
                    }
                });
            } else {
                alert('Please enter a valid 6-digit OTP.');
            }
        }
    });
</script>


