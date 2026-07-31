<?php
ob_start();
$pendingUsername = $_SESSION['pending_2fa_username'] ?? 'your account';
?>
<section class="mx-auto grid max-w-5xl gap-8 lg:grid-cols-[0.9fr_1.1fr]">
    <div class="rounded-[2.5rem] border border-white/10 bg-white/5 p-8 backdrop-blur-2xl">
        <p class="text-xs uppercase tracking-[0.45em] text-cyan-200/70">Step Two</p>
        <h1 class="mt-5 font-display text-4xl font-semibold text-white">Verify your sign-in</h1>
        <p class="mt-4 text-base leading-7 text-slate-300">
            Account <span class="font-semibold text-white"><?php echo htmlspecialchars($pendingUsername, ENT_QUOTES, 'UTF-8'); ?></span> requires a second proof of access.
        </p>

        <div class="mt-8 space-y-4">
            <div class="rounded-[1.75rem] border border-white/10 bg-slate-950/50 p-5">
                <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Authenticator App</p>
                <p class="mt-3 text-lg font-semibold text-white">Enter the live 6-digit code from Google Authenticator, Authy, or Microsoft Authenticator.</p>
            </div>
            <div class="rounded-[1.75rem] border border-white/10 bg-slate-950/50 p-5">
                <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Recovery Option</p>
                <p class="mt-3 text-lg font-semibold text-white">If your device is unavailable, use one saved recovery code instead.</p>
            </div>
        </div>
    </div>

    <div class="rounded-[2.5rem] border border-white/10 bg-slate-950/70 p-8 shadow-2xl shadow-black/50 backdrop-blur-2xl">
        <?php if (isset($error)): ?>
        <div class="mb-6 rounded-2xl border border-rose-400/30 bg-rose-500/10 p-4">
            <p class="text-sm font-medium text-rose-100"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <?php endif; ?>

        <form method="post" action="?action=verify_2fa" class="space-y-5">
            <?php echo App\CsrfProtection::hiddenInput(); ?>
            <div>
                <label for="method" class="mb-2 block text-sm font-medium text-slate-200">Verification method</label>

                <select id="method" name="method" class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white focus:border-cyan-400 focus:outline-none">
                    <option value="totp">Authenticator code</option>
                    <option value="recovery">Recovery code</option>
                </select>
            </div>

            <div>
                <label for="code" class="mb-2 block text-sm font-medium text-slate-200">Code</label>
                <input type="text" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" required class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none" placeholder="123456 or ABCD-EFGH">
            </div>

            <button type="submit" class="w-full rounded-full bg-white px-6 py-4 text-sm font-semibold uppercase tracking-[0.3em] text-slate-950 transition hover:scale-[1.01]">
                Verify Access
            </button>
        </form>

        <a href="?action=login" class="mt-6 inline-flex text-sm font-semibold text-cyan-200 transition hover:text-white">Return to sign in</a>
    </div>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';

