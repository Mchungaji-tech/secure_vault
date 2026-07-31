<?php
$title = 'SecureVault';
ob_start();
?>
<section class="grid gap-10 lg:grid-cols-[1.2fr_0.8fr] lg:items-center">
    <div class="space-y-8">
        <div class="inline-flex items-center gap-3 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-xs uppercase tracking-[0.35em] text-cyan-100/80 backdrop-blur-xl">
            <span class="h-2 w-2 rounded-full bg-emerald-300"></span>
            A cinematic vault experience
        </div>

        <div class="max-w-4xl space-y-5">
            <h1 class="font-display text-5xl font-semibold leading-[0.92] tracking-tight text-white sm:text-6xl lg:text-7xl">
                Store secrets like a premium product,
                not a plain admin panel.
            </h1>
            <p class="max-w-2xl text-lg leading-8 text-slate-300">
                SecureVault now blends encrypted storage, immersive presentation, and two-factor authentication into a sharper, more modern vault flow inspired by high-end showcase sites.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-4">
            <a href="?action=register" class="rounded-full bg-white px-7 py-4 text-sm font-semibold uppercase tracking-[0.3em] text-slate-950 transition hover:scale-[1.02]">
                Create Account
            </a>
            <a href="?action=login" class="rounded-full border border-white/15 px-7 py-4 text-sm font-semibold uppercase tracking-[0.3em] text-white transition hover:bg-white/5">
                Enter Vault
            </a>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-[1.75rem] border border-white/10 bg-white/5 p-5 backdrop-blur-xl">
                <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Security</p>
                <p class="mt-4 text-2xl font-semibold text-white">AES + 2FA</p>
                <p class="mt-2 text-sm text-slate-300">Passwords stay encrypted, and login can require a rotating authenticator code.</p>
            </div>
            <div class="rounded-[1.75rem] border border-white/10 bg-white/5 p-5 backdrop-blur-xl">
                <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Experience</p>
                <p class="mt-4 text-2xl font-semibold text-white">Editorial UI</p>
                <p class="mt-2 text-sm text-slate-300">Large type, layered depth, refined glass surfaces, and cleaner interaction cues.</p>
            </div>
            <div class="rounded-[1.75rem] border border-white/10 bg-white/5 p-5 backdrop-blur-xl">
                <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Workflow</p>
                <p class="mt-4 text-2xl font-semibold text-white">Fast CRUD</p>
                <p class="mt-2 text-sm text-slate-300">Search, reveal, copy, categorize, and maintain secrets without friction.</p>
            </div>
        </div>
    </div>

    <div class="relative">
        <div class="absolute inset-0 scale-95 rounded-[2.5rem] bg-cyan-500/10 blur-3xl"></div>
        <div class="relative overflow-hidden rounded-[2.5rem] border border-white/10 bg-slate-950/70 p-6 shadow-2xl shadow-black/50 backdrop-blur-2xl">
            <div class="flex items-center justify-between border-b border-white/10 pb-5">
                <div>
                    <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Vault Preview</p>
                    <h2 class="mt-2 font-display text-2xl font-semibold text-white">Secure command center</h2>
                </div>
                <div class="rounded-full border border-emerald-400/20 bg-emerald-500/10 px-3 py-2 text-xs font-semibold uppercase tracking-[0.3em] text-emerald-100">
                    Protected
                </div>
            </div>

            <div class="mt-6 space-y-4">
                <div class="rounded-[1.75rem] border border-white/10 bg-white/5 p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs uppercase tracking-[0.3em] text-slate-400">Vault Entry</p>
                            <p class="mt-2 text-xl font-semibold text-white">Production cPanel</p>
                        </div>
                        <span class="rounded-full bg-sky-500/10 px-3 py-1 text-xs font-semibold text-sky-100">Infrastructure</span>
                    </div>
                    <div class="mt-5 grid gap-3 text-sm text-slate-300">
                        <div class="rounded-2xl border border-white/10 bg-slate-950/60 px-4 py-3">
                            <span class="block text-[11px] uppercase tracking-[0.25em] text-slate-500">Username</span>
                            admin@securevault.local
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-slate-950/60 px-4 py-3">
                            <span class="block text-[11px] uppercase tracking-[0.25em] text-slate-500">Password</span>
                            ••••••••••••
                        </div>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-[1.75rem] border border-white/10 bg-white/5 p-5">
                        <p class="text-xs uppercase tracking-[0.3em] text-slate-400">Step Up</p>
                        <p class="mt-3 text-4xl font-semibold text-white">2FA</p>
                        <p class="mt-2 text-sm leading-6 text-slate-300">Authenticator codes and recovery keys protect sign-in.</p>
                    </div>
                    <div class="rounded-[1.75rem] border border-white/10 bg-white/5 p-5">
                        <p class="text-xs uppercase tracking-[0.3em] text-slate-400">Categories</p>
                        <p class="mt-3 text-4xl font-semibold text-white">Smart</p>
                        <p class="mt-2 text-sm leading-6 text-slate-300">Organize business apps, portals, hosting, and client access in one grid.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';

