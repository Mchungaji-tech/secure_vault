<?php
$title = 'Register';
ob_start();
?>
<section class="grid gap-8 lg:grid-cols-[1.05fr_0.95fr] lg:items-stretch">
    <div class="rounded-[2.5rem] border border-white/10 bg-slate-950/70 p-8 shadow-2xl shadow-black/50 backdrop-blur-2xl">
        <div class="mb-8">
            <p class="text-xs uppercase tracking-[0.45em] text-slate-400">Onboarding</p>
            <h1 class="mt-4 font-display text-4xl font-semibold text-white">Create your vault</h1>
            <p class="mt-3 text-sm leading-6 text-slate-300">Register once, then activate authenticator-based 2FA from your security settings after sign-in.</p>
        </div>

        <?php if (isset($error)): ?>
        <div class="mb-6 rounded-2xl border border-rose-400/30 bg-rose-500/10 p-4">
            <p class="text-sm font-medium text-rose-100"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <?php endif; ?>

        <form method="post" action="?action=register" class="space-y-5">
            <?php echo App\CsrfProtection::hiddenInput(); ?>
            <div>
                <label for="username" class="mb-2 block text-sm font-medium text-slate-200">Username</label>

                <input type="text" id="username" name="username" required class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none" placeholder="Choose a username">
            </div>

            <div>
                <label for="password" class="mb-2 block text-sm font-medium text-slate-200">Password</label>
                <input type="password" id="password" name="password" required class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none" placeholder="Create a strong password">
            </div>

            <button type="submit" class="w-full rounded-full bg-white px-6 py-4 text-sm font-semibold uppercase tracking-[0.3em] text-slate-950 transition hover:scale-[1.01]">
                Create Account
            </button>
        </form>

        <p class="mt-6 text-sm text-slate-400">
            Already have an account?
            <a href="?action=login" class="font-semibold text-cyan-200 transition hover:text-white">Sign in</a>
        </p>
    </div>

    <div class="relative overflow-hidden rounded-[2.5rem] border border-white/10 bg-white/5 p-8 backdrop-blur-2xl">
        <div class="absolute inset-y-0 right-0 w-40 bg-gradient-to-l from-fuchsia-500/10 to-transparent"></div>
        <div class="relative">
            <p class="text-xs uppercase tracking-[0.45em] text-cyan-200/70">What You Get</p>
            <h2 class="mt-5 font-display text-4xl font-semibold leading-tight text-white">A more editorial, high-trust vault interface from the first login.</h2>
            <div class="mt-8 grid gap-4">
                <div class="rounded-[1.75rem] border border-white/10 bg-slate-950/50 p-5">
                    <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Encrypted Records</p>
                    <p class="mt-3 text-lg font-semibold text-white">Usernames, passwords, and notes stay protected in storage.</p>
                </div>
                <div class="rounded-[1.75rem] border border-white/10 bg-slate-950/50 p-5">
                    <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Modern Flow</p>
                    <p class="mt-3 text-lg font-semibold text-white">Cleaner card composition, stronger typographic rhythm, and better empty states.</p>
                </div>
                <div class="rounded-[1.75rem] border border-white/10 bg-slate-950/50 p-5">
                    <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Security Upgrade</p>
                    <p class="mt-3 text-lg font-semibold text-white">Enable time-based one-time codes and keep recovery keys for emergencies.</p>
                </div>
            </div>
        </div>
    </div>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
?>

