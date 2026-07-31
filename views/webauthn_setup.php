<?php
if (!isset($user)) {
    $user = $_SESSION['user'] ?? null;
}
$title = 'Windows Hello Setup';
$webauthnModel = $webauthnModel ?? new App\WebAuthn();
$credentials = $webauthnModel->getCredentialsForUser((int) ($user['id'] ?? 0));
ob_start();
?>
<section class="grid gap-8 xl:grid-cols-[1.1fr_0.9fr]">
    <div class="rounded-[2.5rem] border border-white/10 bg-slate-950/70 p-8 shadow-2xl shadow-black/50 backdrop-blur-2xl">
        <?php if (isset($error)): ?>
        <div class="mb-6 rounded-2xl border border-rose-400/30 bg-rose-500/10 p-4">
            <p class="text-sm font-medium text-rose-100"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <?php endif; ?>

        <?php if (isset($success)): ?>
        <div class="mb-6 rounded-2xl border border-emerald-400/30 bg-emerald-500/10 p-4">
            <p class="text-sm font-medium text-emerald-100"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <?php endif; ?>

        <div class="mb-8">
            <p class="text-xs uppercase tracking-[0.45em] text-slate-400">Windows Hello</p>
            <h2 class="mt-4 font-display text-4xl font-semibold text-white">Biometric & passwordless sign-in</h2>
            <p class="mt-3 text-sm leading-6 text-slate-300">
                Register a Windows Hello credential to sign in with your face, fingerprint, or PIN.
                This uses the WebAuthn / FIDO2 standard — your biometric data never leaves your device.
            </p>
        </div>

        <?php if (!empty($credentials)): ?>
        <div class="mb-6 space-y-3">
            <p class="text-xs uppercase tracking-[0.3em] text-slate-400">Registered Credentials</p>
            <?php foreach ($credentials as $cred): ?>
            <div class="flex items-center justify-between rounded-[1.5rem] border border-white/10 bg-white/5 p-4">
                <div class="min-w-0">
                    <p class="font-mono text-sm text-white truncate"><?php echo htmlspecialchars($cred['credential_id'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="text-xs text-slate-400">
                        Registered <?php echo htmlspecialchars(date('M j, Y g:i A', strtotime($cred['created_at'])), ENT_QUOTES, 'UTF-8'); ?>
                        · Sign count: <?php echo (int) $cred['sign_count']; ?>
                    </p>
                </div>
                <form method="post" action="?action=webauthn_delete" onsubmit="return confirm('Remove this Windows Hello credential?')" class="inline-block">
                    <?php echo App\CsrfProtection::hiddenInput(); ?>
                    <input type="hidden" name="credential_id" value="<?php echo $cred['id']; ?>">
                    <button type="submit" class="rounded-full border border-rose-300/30 bg-rose-500/10 px-4 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-rose-100 transition hover:bg-rose-500/20">
                        Remove
                    </button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="rounded-[2rem] border border-white/10 bg-white/5 p-6">
            <p class="text-xs uppercase tracking-[0.3em] text-slate-400">Register New Credential</p>
            <p class="mt-3 text-sm text-slate-300">
                Click below to register a new Windows Hello credential. You will be prompted to
                provide your face, fingerprint, or PIN to complete registration.
            </p>
            <button id="webauthn-register-btn" type="button"
                onclick="registerWebAuthn()"
                class="mt-4 w-full rounded-full bg-white px-6 py-4 text-sm font-semibold uppercase tracking-[0.3em] text-slate-950 transition hover:scale-[1.01] disabled:opacity-50 disabled:cursor-not-allowed">
                <span id="webauthn-register-text">Register Windows Hello</span>
                <span id="webauthn-register-loading" class="hidden">
                    <i class="fa-solid fa-spinner fa-spin"></i> Authenticating...
                </span>
            </button>
        </div>

        <div id="webauthn-result" class="hidden rounded-2xl border border-white/10 bg-white/5 p-4">
            <p id="webauthn-result-text" class="text-sm text-slate-300"></p>
        </div>
    </div>

    <div class="space-y-4">
        <div class="rounded-[2.25rem] border border-white/10 bg-white/5 p-6 backdrop-blur-2xl">
            <p class="text-xs uppercase tracking-[0.35em] text-cyan-200/70">How It Works</p>
            <h3 class="mt-3 text-2xl font-semibold text-white">Your biometrics stay local</h3>
            <p class="mt-3 text-sm leading-6 text-slate-300">
                Windows Hello uses the WebAuthn standard. When you register, a public/private key pair
                is created on your device. The private key never leaves your device — only the public key
                is stored in SecureVault. Your face, fingerprint, or PIN is never transmitted.
            </p>
        </div>
        <div class="rounded-[2.25rem] border border-white/10 bg-white/5 p-6 backdrop-blur-2xl">
            <p class="text-xs uppercase tracking-[0.35em] text-cyan-200/70">Requirements</p>
            <ul class="mt-3 space-y-2 text-sm text-slate-300">
                <li class="flex items-center gap-2"><i class="fa-solid fa-check text-emerald-400"></i> Windows 10/11 with Hello enabled</li>
                <li class="flex items-center gap-2"><i class="fa-solid fa-check text-emerald-400"></i> Edge, Chrome, or Firefox browser</li>
                <li class="flex items-center gap-2"><i class="fa-solid fa-check text-emerald-400"></i> HTTPS or localhost connection</li>
            </ul>
        </div>
    </div>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
?>
