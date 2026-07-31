<?php
if (!isset($user)) {
    $user = $_SESSION['user'] ?? null;
}
$userModel = $userModel ?? new App\User();
$otpauthUri = $otpauthUri ?? null;
$setupSecret = $setupSecret ?? null;
$recoveryCodesPreview = $recoveryCodesPreview ?? null;
$title = 'Security Settings';
$recoveryCodeCount = $userModel->countRecoveryCodes((int) ($user['id'] ?? 0));
$webauthnModel = new App\WebAuthn();
$webauthnCredentials = $webauthnModel->getCredentialsForUser((int) ($user['id'] ?? 0));
$hasWebauthn = !empty($webauthnCredentials);
ob_start();
?>
<section class="grid gap-8 xl:grid-cols-[1.05fr_0.95fr]">
    <div class="space-y-8">
        <div class="rounded-[2.5rem] border border-white/10 bg-white/5 p-8 backdrop-blur-2xl">
            <p class="text-xs uppercase tracking-[0.45em] text-cyan-200/70">Account Security</p>
            <h2 class="mt-4 font-display text-4xl font-semibold text-white">Two-factor authentication</h2>
            <p class="mt-4 max-w-2xl text-base leading-7 text-slate-300">
                Add a rotating authenticator code on top of your password. This gives your vault stronger protection if a password is ever reused or exposed.
            </p>

            <div class="mt-8 grid gap-4 md:grid-cols-3">
                <div class="rounded-[1.75rem] border border-white/10 bg-slate-950/50 p-5">
                    <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Status</p>
                    <p class="mt-3 text-2xl font-semibold text-white"><?php echo !empty($user['two_factor_enabled']) ? 'Enabled' : 'Disabled'; ?></p>
                </div>
                <div class="rounded-[1.75rem] border border-white/10 bg-slate-950/50 p-5">
                    <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Recovery Codes</p>
                    <p class="mt-3 text-2xl font-semibold text-white"><?php echo (int) $recoveryCodeCount; ?></p>
                </div>
                <div class="rounded-[1.75rem] border border-white/10 bg-slate-950/50 p-5">
                    <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Last Login</p>
                    <p class="mt-3 text-lg font-semibold text-white"><?php echo !empty($user['last_login_at']) ? htmlspecialchars(date('M j, Y g:i A', strtotime($user['last_login_at'])), ENT_QUOTES, 'UTF-8') : 'Not yet recorded'; ?></p>
                </div>
            </div>
        </div>

        <?php if (isset($success)): ?>
        <div class="rounded-[2rem] border border-emerald-400/30 bg-emerald-500/10 p-5">
            <p class="text-sm font-medium text-emerald-100"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
        <div class="rounded-[2rem] border border-rose-400/30 bg-rose-500/10 p-5">
            <p class="text-sm font-medium text-rose-100"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <?php endif; ?>

        <?php if ($recoveryCodesPreview): ?>
        <div class="rounded-[2.25rem] border border-amber-300/30 bg-amber-500/10 p-6">
            <p class="text-xs uppercase tracking-[0.35em] text-amber-100/80">Save These Once</p>
            <h3 class="mt-3 text-2xl font-semibold text-white">Recovery codes</h3>
            <p class="mt-3 text-sm leading-6 text-amber-50/90">Each code works once. Store them somewhere safe outside this vault so you can recover access if your authenticator device is unavailable.</p>
            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                <?php foreach ($recoveryCodesPreview as $code): ?>
                <div class="rounded-2xl border border-white/10 bg-slate-950/70 px-4 py-3 font-mono text-sm text-white"><?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Windows Hello Section -->
        <div class="rounded-[2.5rem] border border-white/10 bg-white/5 p-8 backdrop-blur-2xl">
            <p class="text-xs uppercase tracking-[0.45em] text-cyan-200/70">Windows Hello</p>
            <h3 class="mt-4 font-display text-3xl font-semibold text-white">Biometric & passwordless sign-in</h3>
            <p class="mt-4 text-sm leading-6 text-slate-300">
                Register a Windows Hello credential to sign in with your face, fingerprint, or PIN.
                Your biometric data never leaves your device.
            </p>

            <?php if ($hasWebauthn): ?>
            <div class="mt-6 space-y-3">
                <?php foreach ($webauthnCredentials as $cred): ?>
                <div class="flex items-center justify-between rounded-[1.5rem] border border-white/10 bg-slate-950/50 p-4">
                    <div class="min-w-0">
                        <p class="font-mono text-xs text-slate-300 truncate"><?php echo htmlspecialchars($cred['credential_id'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="text-xs text-slate-500">
                            Registered <?php echo htmlspecialchars(date('M j, Y', strtotime($cred['created_at'])), ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    </div>
                    <form method="post" action="?action=webauthn_delete" onsubmit="return confirm('Remove this Windows Hello credential?')" class="inline-block">
                        <?php echo App\CsrfProtection::hiddenInput(); ?>
                        <input type="hidden" name="credential_id" value="<?php echo $cred['id']; ?>">
                        <button type="submit" class="rounded-full border border-rose-300/30 bg-rose-500/10 px-3 py-1 text-xs font-semibold text-rose-100 transition hover:bg-rose-500/20">
                            Remove
                        </button>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <a href="?action=webauthn_setup" class="mt-6 inline-flex items-center justify-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-semibold uppercase tracking-[0.3em] text-slate-950 transition hover:scale-[1.01]">
                <i class="fa-solid fa-face-smile"></i>
                <?php echo $hasWebauthn ? 'Manage Windows Hello' : 'Set Up Windows Hello'; ?>
            </a>
        </div>
    </div>

    <?php if (empty($user['two_factor_enabled'])): ?>
    <div class="rounded-[2.5rem] border border-white/10 bg-slate-950/70 p-8 shadow-2xl shadow-black/50 backdrop-blur-2xl">
        <p class="text-xs uppercase tracking-[0.45em] text-slate-400">Enable 2FA</p>
        <h3 class="mt-4 font-display text-3xl font-semibold text-white">Connect your authenticator app</h3>
        <p class="mt-4 text-sm leading-6 text-slate-300">Add the secret below to your app, then enter the current 6-digit code to confirm setup.</p>

        <div class="mt-6 space-y-4">
            <div class="rounded-[1.75rem] border border-white/10 bg-white/5 p-5">
                <p class="text-xs uppercase tracking-[0.3em] text-slate-400">Scan QR Code</p>
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&bgcolor=0f172a&color=22d3ee&data=<?php echo rawurlencode((string) $otpauthUri); ?>" alt="TOTP QR Code" class="mt-4 rounded-2xl border border-white/10 bg-white/5 p-2">
            </div>
            <div class="rounded-[1.75rem] border border-white/10 bg-white/5 p-5">
                <p class="text-xs uppercase tracking-[0.3em] text-slate-400">Manual Secret</p>
                <p class="mt-3 break-all font-mono text-lg text-white"><?php echo htmlspecialchars(App\TwoFactor::formatSecret((string) $setupSecret), ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
            <div class="rounded-[1.75rem] border border-white/10 bg-white/5 p-5">
                <p class="text-xs uppercase tracking-[0.3em] text-slate-400">OTP URI</p>
                <p class="mt-3 break-all text-xs leading-6 text-slate-300"><?php echo htmlspecialchars((string) $otpauthUri, ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
        </div>

        <form method="post" action="?action=setup_2fa" class="mt-6 space-y-5">
            <?php echo App\CsrfProtection::hiddenInput(); ?>
            <div>
                <label for="code" class="mb-2 block text-sm font-medium text-slate-200">Authenticator code</label>

                <input type="text" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" required class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none" placeholder="123456">
            </div>

            <button type="submit" class="w-full rounded-full bg-white px-6 py-4 text-sm font-semibold uppercase tracking-[0.3em] text-slate-950 transition hover:scale-[1.01]">
                Activate 2FA
            </button>
        </form>
    </div>
    <?php else: ?>
    <div class="rounded-[2.5rem] border border-white/10 bg-slate-950/70 p-8 shadow-2xl shadow-black/50 backdrop-blur-2xl">
        <p class="text-xs uppercase tracking-[0.45em] text-slate-400">Manage 2FA</p>
        <h3 class="mt-4 font-display text-3xl font-semibold text-white">Disable verification</h3>
        <p class="mt-4 text-sm leading-6 text-slate-300">To turn off 2FA, confirm both your account password and a current authenticator or recovery code.</p>

        <form method="post" action="?action=disable_2fa" class="mt-6 space-y-5">
            <?php echo App\CsrfProtection::hiddenInput(); ?>
            <div>
                <label for="password" class="mb-2 block text-sm font-medium text-slate-200">Account password</label>

                <input type="password" id="password" name="password" required class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none" placeholder="Enter password">
            </div>

            <div>
                <label for="code" class="mb-2 block text-sm font-medium text-slate-200">Authenticator or recovery code</label>
                <input type="text" id="code" name="code" required class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none" placeholder="123456 or ABCD-EFGH">
            </div>

            <button type="submit" class="w-full rounded-full border border-rose-300/30 bg-rose-500/10 px-6 py-4 text-sm font-semibold uppercase tracking-[0.3em] text-rose-100 transition hover:bg-rose-500/20">
                Disable 2FA
            </button>
        </form>
    </div>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
?>
