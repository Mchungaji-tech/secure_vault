<?php
$title = 'Login';
ob_start();
?>
<section class="grid gap-8 lg:grid-cols-[0.95fr_1.05fr] lg:items-stretch">
    <div class="relative overflow-hidden rounded-[2.5rem] border border-white/10 bg-white/5 p-8 backdrop-blur-2xl">
        <div class="absolute inset-x-0 top-0 h-40 bg-gradient-to-b from-cyan-400/15 to-transparent"></div>
        <div class="relative">
            <p class="text-xs uppercase tracking-[0.45em] text-cyan-200/70">Access Layer</p>
            <h2 class="mt-5 font-display text-4xl font-semibold leading-tight text-white">Return to your encrypted workspace.</h2>
            <p class="mt-5 max-w-md text-base leading-7 text-slate-300">
                Sign in to inspect, edit, and secure credentials from a cleaner vault interface with optional two-factor verification.
            </p>

            <div class="mt-10 space-y-4">
                <div class="rounded-[1.75rem] border border-white/10 bg-slate-950/50 p-5">
                    <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Why it feels better</p>
                    <p class="mt-3 text-xl font-semibold text-white">Sharper hierarchy, calmer surfaces, better security flow.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-[1.75rem] border border-white/10 bg-white/5 p-5">
                        <p class="text-3xl font-semibold text-white">2FA</p>
                        <p class="mt-2 text-sm leading-6 text-slate-300">Authenticator app protection and recovery codes.</p>
                    </div>
                    <div class="rounded-[1.75rem] border border-white/10 bg-white/5 p-5">
                        <p class="text-3xl font-semibold text-white">AES</p>
                        <p class="mt-2 text-sm leading-6 text-slate-300">Sensitive data stays encrypted before it rests in storage.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="rounded-[2.5rem] border border-white/10 bg-slate-950/70 p-8 shadow-2xl shadow-black/50 backdrop-blur-2xl">
        <div class="mb-8">
            <p class="text-xs uppercase tracking-[0.45em] text-slate-400">Authentication</p>
            <h1 class="mt-4 font-display text-4xl font-semibold text-white">Welcome back</h1>
            <p class="mt-3 text-sm leading-6 text-slate-300">Use your username and password to begin. If 2FA is enabled, the next step asks for your authenticator code.</p>
        </div>

        <?php if (isset($success)): ?>
        <div class="mb-6 rounded-2xl border border-emerald-400/30 bg-emerald-500/10 p-4">
            <p class="text-sm font-medium text-emerald-100"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
        <div class="mb-6 rounded-2xl border border-rose-400/30 bg-rose-500/10 p-4">
            <p class="text-sm font-medium text-rose-100"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php if (isset($remainingAttempts)): ?>
            <p class="mt-2 text-xs text-rose-200/80"><?php echo (int) $remainingAttempts; ?> attempt<?php echo (int) $remainingAttempts !== 1 ? 's' : ''; ?> remaining before temporary lockout.</p>
            <?php endif; ?>
            <?php if (isset($lockoutSeconds)): ?>
            <p class="mt-2 text-xs text-rose-200/80">Too many attempts. Please wait <?php echo ceil((int) $lockoutSeconds / 60); ?> minute<?php echo (int) $lockoutSeconds > 60 ? 's' : ''; ?> before trying again.</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <form method="post" action="?action=login" class="space-y-5">
            <?php echo App\CsrfProtection::hiddenInput(); ?>
            <div>
                <label for="username" class="mb-2 block text-sm font-medium text-slate-200">Username</label>

                <input type="text" id="username" name="username" required class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none" placeholder="Enter your username">
            </div>

            <div>
                <label for="password" class="mb-2 block text-sm font-medium text-slate-200">Password</label>
                <input type="password" id="password" name="password" required class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none" placeholder="Enter your password">
            </div>

            <button type="submit" class="w-full rounded-full bg-white px-6 py-4 text-sm font-semibold uppercase tracking-[0.3em] text-slate-950 transition hover:scale-[1.01]">
                Enter Vault
            </button>
        </form>

        <div class="my-6 flex items-center">
            <div class="flex-1 border-t border-white/10"></div>
            <span class="px-4 text-xs uppercase tracking-[0.3em] text-slate-500">Or</span>
            <div class="flex-1 border-t border-white/10"></div>
        </div>

        <div class="space-y-4">
            <p class="text-sm text-slate-300">Sign in with Windows Hello using your face, fingerprint, or PIN.</p>
            <div class="space-y-3">
                <div>
                    <label for="webauthn_username" class="mb-2 block text-sm font-medium text-slate-200">Username</label>
                    <input type="text" id="webauthn_username" name="webauthn_username" required class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none" placeholder="Enter your username">
                </div>
                <button type="button" onclick="authenticateWebAuthn()" class="w-full rounded-full border border-white/15 px-6 py-4 text-sm font-semibold uppercase tracking-[0.3em] text-slate-100 transition hover:bg-white/5">
                    <i class="fa-solid fa-face-smile mr-2"></i> Sign in with Windows Hello
                </button>
            </div>
        </div>

        <p class="mt-6 text-sm text-slate-400">
            New here?
            <a href="?action=register" class="font-semibold text-cyan-200 transition hover:text-white">Create your account</a>
        </p>
    </div>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
?>
