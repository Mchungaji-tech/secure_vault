<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title ?? 'SecureVault', ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="description" content="SecureVault is a cinematic password vault with modern security and two-factor authentication.">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui'],
                        display: ['Syne', 'Inter', 'ui-sans-serif', 'system-ui'],
                    },
                    colors: {
                        ink: '#050816',
                    },
                    boxShadow: {
                        glow: '0 30px 120px rgba(34, 211, 238, 0.15)',
                    }
                }
            }
        };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Syne:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="min-h-screen bg-ink text-slate-100 antialiased">
    <div class="fixed inset-0 overflow-hidden">
        <div class="absolute -left-24 top-16 h-80 w-80 rounded-full bg-cyan-500/20 blur-3xl"></div>
        <div class="absolute right-0 top-0 h-[28rem] w-[28rem] rounded-full bg-fuchsia-500/10 blur-3xl"></div>
        <div class="absolute bottom-0 left-1/3 h-72 w-72 rounded-full bg-blue-500/10 blur-3xl"></div>
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_top,rgba(255,255,255,0.06),transparent_35%),linear-gradient(to_bottom,rgba(15,23,42,0.2),rgba(2,6,23,0.95))]"></div>
        <div class="absolute inset-0 opacity-30" style="background-image: linear-gradient(rgba(255,255,255,0.05) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.05) 1px, transparent 1px); background-size: 80px 80px;"></div>
    </div>

    <div class="relative z-10 min-h-screen">
        <nav class="border-b border-white/10 bg-slate-950/45 backdrop-blur-xl">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                <a href="?action=<?php echo isset($_SESSION['user']) ? 'dashboard' : 'home'; ?>" class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl border border-white/10 bg-white/10 text-cyan-200 shadow-glow">
                        <i class="fa-solid fa-vault"></i>
                    </span>
                    <div>
                        <p class="font-display text-lg font-semibold tracking-[0.2em] text-white">SECUREVAULT</p>
                        <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Encrypted Access Layer</p>
                    </div>
                </a>

                <?php if (isset($_SESSION['user'])): ?>
                <div class="hidden items-center gap-2 lg:flex">
                    <?php
                    $links = [
                        'dashboard' => 'Vault',
                        'add' => 'New Entry',
                        'import' => 'Import CSV',
                        'categories' => 'Categories',
                        'setup_2fa' => 'Security',
                    ];
                    foreach ($links as $route => $label):
                        $isActive = ($action ?? '') === $route;
                    ?>
                    <a href="?action=<?php echo $route; ?>" class="rounded-full px-4 py-2 text-sm font-medium transition <?php echo $isActive ? 'bg-white text-slate-950' : 'text-slate-300 hover:bg-white/5 hover:text-white'; ?>">
                        <?php echo $label; ?>
                    </a>
                    <?php endforeach; ?>
                </div>
                <div class="flex items-center gap-3">
                    <div class="hidden rounded-full border border-emerald-400/20 bg-emerald-400/10 px-4 py-2 text-xs font-semibold uppercase tracking-[0.3em] text-emerald-100 md:block">
                        <?php echo !empty($_SESSION['user']['two_factor_enabled']) ? '2FA Active' : '2FA Ready'; ?>
                    </div>
                    <a href="?action=logout" class="rounded-full border border-white/15 px-4 py-2 text-sm font-semibold text-slate-200 transition hover:bg-white/5">Sign Out</a>
                </div>
                <?php else: ?>
                <div class="flex items-center gap-3">
                    <a href="?action=login" class="rounded-full px-4 py-2 text-sm font-semibold text-slate-200 transition hover:bg-white/5">Log In</a>
                    <a href="?action=register" class="rounded-full bg-white px-5 py-2 text-sm font-semibold text-slate-950 transition hover:scale-[1.02]">Start Free</a>
                </div>
                <?php endif; ?>
            </div>
        </nav>

        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
            <?php if (!empty($title) && !in_array($action ?? '', ['home', 'login', 'register', 'verify_2fa'], true)): ?>
            <div class="mb-8 flex items-end justify-between gap-4">
                <div>
                    <p class="mb-3 text-xs uppercase tracking-[0.45em] text-cyan-200/70">Vault Surface</p>
                    <h1 class="font-display text-4xl font-semibold tracking-tight text-white sm:text-5xl"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></h1>
                </div>
                <?php if (isset($_SESSION['user'])): ?>
                <div class="hidden rounded-[1.75rem] border border-white/10 bg-white/5 px-5 py-4 text-right backdrop-blur-xl md:block">
                    <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Signed In As</p>
                    <p class="mt-2 text-lg font-semibold text-white"><?php echo htmlspecialchars($_SESSION['user']['username'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php echo $content; ?>
        </main>
    </div>

    <script>
        function copyToClipboard(value, label) {
            if (!navigator.clipboard) {
                return;
            }

            navigator.clipboard.writeText(value).then(function () {
                showToast(label + ' copied');
            });
        }

        function showToast(message) {
            var toast = document.createElement('div');
            toast.className = 'fixed bottom-6 right-6 z-50 rounded-full border border-white/10 bg-slate-950/90 px-5 py-3 text-sm font-medium text-white shadow-2xl backdrop-blur';
            toast.textContent = message;
            document.body.appendChild(toast);

            setTimeout(function () {
                toast.classList.add('opacity-0', 'translate-y-2');
                toast.style.transition = 'all 250ms ease';
            }, 1800);

            setTimeout(function () {
                toast.remove();
            }, 2200);
        }

        function filterVaultEntries() {
            var input = document.getElementById('vault-search');
            if (!input) {
                return;
            }

            var query = input.value.toLowerCase().trim();
            document.querySelectorAll('[data-entry-card]').forEach(function (card) {
                var haystack = (card.getAttribute('data-search') || '').toLowerCase();
                card.style.display = haystack.indexOf(query) !== -1 ? '' : 'none';
            });
        }

        function toggleVaultSecret(id) {
            var field = document.getElementById(id);
            if (!field) {
                return;
            }

            var isMasked = field.getAttribute('data-masked') === 'true';
            var value = field.getAttribute('data-value') || '';
            field.textContent = isMasked ? value : '••••••••';
            field.setAttribute('data-masked', isMasked ? 'false' : 'true');

            if (isMasked) {
                setTimeout(function () {
                    if (field.getAttribute('data-masked') === 'false') {
                        field.textContent = '••••••••';
                        field.setAttribute('data-masked', 'true');
                    }
                }, 12000);
            }
        }

        function generateVaultPassword(type) {
            if (!navigator.clipboard) {
                return;
            }

            var url = new URL(window.location.origin + window.location.pathname);
            url.searchParams.set('action', 'generate_password');
            url.searchParams.set('type', type || 'mixed');
            url.searchParams.set('length', '16');

            fetch(url, { credentials: 'same-origin' })
                .then(function (res) {
                    if (!res.ok) {
                        throw new Error('Failed to generate password');
                    }
                    return res.json();
                })
                .then(function (data) {
                    document.getElementById('password').value = data.password;
                    updatePasswordStrength(document.getElementById('password').value);
                })
                .catch(function (err) {
                    console.error(err);
                });
        }

        function regenerateVaultPassword(type) {
            generateVaultPassword(type);
        }

        function updatePasswordStrength(value) {
            var container = document.getElementById('password-strength-add') || document.getElementById('password-strength-edit');
            var bar = document.getElementById('strength-bar-add') || document.getElementById('strength-bar-edit');
            var label = document.getElementById('strength-label-add') || document.getElementById('strength-label-edit');

            if (!container || !bar || !label) {
                return;
            }

            if (!value) {
                container.classList.add('hidden');
                return;
            }

            container.classList.remove('hidden');

            var score = 0;
            var len = value.length;
            if (len >= 8) score++;
            if (len >= 12) score++;
            if (len >= 16) score++;
            if (/[a-z]/.test(value)) score++;
            if (/[A-Z]/.test(value)) score++;
            if (/[0-9]/.test(value)) score++;
            if (/[^A-Za-z0-9]/.test(value)) score++;

            var levels = [
                { label: 'Weak', color: 'bg-rose-400', pct: 15 },
                { label: 'Fair', color: 'bg-orange-400', pct: 30 },
                { label: 'Good', color: 'bg-amber-400', pct: 50 },
                { label: 'Strong', color: 'bg-lime-400', pct: 70 },
                { label: 'Strong', color: 'bg-lime-400', pct: 85 },
                { label: 'Excellent', color: 'bg-emerald-400', pct: 100 },
                { label: 'Excellent', color: 'bg-emerald-400', pct: 100 },
            ];

            var idx = Math.max(0, Math.min(score - 1, levels.length - 1));
            var lvl = levels[idx] || levels[0];
            bar.style.width = lvl.pct + '%';
            bar.className = 'h-1 rounded-full transition-all duration-300 ' + lvl.color;
            label.textContent = lvl.label;
        }

        function copyGeneratedPassword(context) {
            var passwordField = document.getElementById('password');
            var displayField = document.getElementById('generated-password-' + context);
            var feedback = document.getElementById('generator-feedback-' + context);

            if (!displayField || !passwordField) {
                return;
            }

            if (!passwordField.value) {
                return;
            }

            displayField.value = passwordField.value;

            if (navigator.clipboard) {
                navigator.clipboard.writeText(passwordField.value).then(function () {
                    if (feedback) {
                        feedback.classList.remove('hidden');
                        setTimeout(function () {
                            feedback.classList.add('hidden');
                        }, 2000);
                    }
                });
            }
        }
    </script>

    <script>
        (function () {
            var passwordField = document.getElementById('password');
            if (passwordField) {
                passwordField.addEventListener('input', function () {
                    updatePasswordStrength(passwordField.value);
                });
            }
        })();
    </script>

    <!-- WebAuthn / Windows Hello JavaScript -->
    <script>
        // ─── Base64URL Helpers ───────────────────────────────────────
        function urlBase64ToBuffer(baseurlstring) {
            var padding = '='.repeat((4 - baseurlstring.length % 4) % 4);
            var base = (baseurlstring + padding).replace(/-/g, '+').replace(/_/g, '/');
            var rawData = atob(base);
            var outputArray = new Uint8Array(rawData.length);
            for (var i = 0; i < rawData.length; ++i) {
                outputArray[i] = rawData.charCodeAt(i);
            }
            return outputArray.buffer;
        }

        function bufferToUrlBase64(buffer) {
            var bytes = new Uint8Array(buffer);
            var binary = '';
            for (var i = 0; i < bytes.byteLength; i++) {
                binary += String.fromCharCode(bytes[i]);
            }
            return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=/g, '');
        }

        function getCsrfToken() {
            var token = document.querySelector('input[name="csrf_token"]');
            return token ? token.value : '';
        }

        // ─── WebAuthn Registration (Windows Hello Setup) ─────────────
        async function registerWebAuthn() {
            var btn = document.getElementById('webauthn-register-btn');
            var btnText = document.getElementById('webauthn-register-text');
            var btnLoading = document.getElementById('webauthn-register-loading');

            if (btn) { btn.disabled = true; }
            if (btnText) { btnText.classList.add('hidden'); }
            if (btnLoading) { btnLoading.classList.remove('hidden'); }

            try {
                // Step 1: Get registration options from server
                var optionsResponse = await fetch('?action=webauthn_register', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ csrf_token: getCsrfToken() })
                });
                var options = await optionsResponse.json();

                if (!options.success) {
                    throw new Error(options.error || 'Failed to get registration options');
                }

                // Step 2: Convert base64url to ArrayBuffer
                var publicKey = options.publicKey;
                publicKey.challenge = urlBase64ToBuffer(publicKey.challenge);
                if (publicKey.user && publicKey.user.id) {
                    publicKey.user.id = urlBase64ToBuffer(publicKey.user.id);
                }
                if (publicKey.excludeCredentials) {
                    for (var i = 0; i < publicKey.excludeCredentials.length; i++) {
                        publicKey.excludeCredentials[i].id = urlBase64ToBuffer(publicKey.excludeCredentials[i].id);
                    }
                }

                // Step 3: Call WebAuthn API
                var credential = await navigator.credentials.create({ publicKey: publicKey });

                // Step 4: Convert response to sendable format
                var response = {
                    id: credential.id,
                    rawId: bufferToUrlBase64(credential.rawId),
                    type: credential.type,
                    response: {
                        attestationObject: bufferToUrlBase64(credential.response.attestationObject),
                        clientDataJSON: bufferToUrlBase64(credential.response.clientDataJSON),
                        transports: credential.response.getTransports ? credential.response.getTransports() : null
                    },
                    csrf_token: getCsrfToken()
                };

                // Step 5: Send to server for verification
                var verifyResponse = await fetch('?action=webauthn_register_verify', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(response)
                });
                var result = await verifyResponse.json();

                var resultDiv = document.getElementById('webauthn-result');
                var resultText = document.getElementById('webauthn-result-text');

                if (resultDiv && resultText) {
                    resultDiv.classList.remove('hidden');
                    if (result.success) {
                        resultText.innerHTML = '<span class="text-emerald-300">✓ Windows Hello credential registered successfully!</span>';
                        setTimeout(function() { window.location.reload(); }, 1500);
                    } else {
                        resultText.innerHTML = '<span class="text-rose-300">✗ ' + (result.error || 'Registration failed') + '</span>';
                    }
                }
            } catch (err) {
                var resultDiv = document.getElementById('webauthn-result');
                var resultText = document.getElementById('webauthn-result-text');
                if (resultDiv && resultText) {
                    resultDiv.classList.remove('hidden');
                    resultText.innerHTML = '<span class="text-rose-300">✗ ' + (err.message || 'Registration failed') + '</span>';
                }
            } finally {
                if (btn) { btn.disabled = false; }
                if (btnText) { btnText.classList.remove('hidden'); }
                if (btnLoading) { btnLoading.classList.add('hidden'); }
            }
        }

        // ─── WebAuthn Authentication (Windows Hello Login) ───────────
        async function authenticateWebAuthn() {
            var username = document.getElementById('webauthn_username') ? document.getElementById('webauthn_username').value : '';

            if (!username) {
                showToast('Please enter your username first');
                return;
            }

            try {
                // Step 1: Get authentication options from server
                var optionsResponse = await fetch('?action=webauthn_authenticate', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ username: username, csrf_token: getCsrfToken() })
                });
                var options = await optionsResponse.json();

                if (!options.success) {
                    throw new Error(options.error || 'Failed to get authentication options');
                }

                // Step 2: Convert base64url to ArrayBuffer
                var publicKey = options.publicKey;
                publicKey.challenge = urlBase64ToBuffer(publicKey.challenge);
                if (publicKey.allowCredentials) {
                    for (var i = 0; i < publicKey.allowCredentials.length; i++) {
                        publicKey.allowCredentials[i].id = urlBase64ToBuffer(publicKey.allowCredentials[i].id);
                    }
                }

                // Step 3: Call WebAuthn API
                var credential = await navigator.credentials.get({ publicKey: publicKey });

                // Step 4: Convert response to sendable format
                var response = {
                    id: credential.id,
                    rawId: bufferToUrlBase64(credential.rawId),
                    type: credential.type,
                    response: {
                        authenticatorData: bufferToUrlBase64(credential.response.authenticatorData),
                        clientDataJSON: bufferToUrlBase64(credential.response.clientDataJSON),
                        signature: bufferToUrlBase64(credential.response.signature),
                        userHandle: credential.response.userHandle ? bufferToUrlBase64(credential.response.userHandle) : null
                    },
                    csrf_token: getCsrfToken()
                };

                // Step 5: Send to server for verification
                var verifyResponse = await fetch('?action=webauthn_authenticate_verify', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(response)
                });
                var result = await verifyResponse.json();

                if (result.success) {
                    showToast('Windows Hello sign-in successful!');
                    window.location.href = '?action=dashboard';
                } else {
                    showToast(result.error || 'Authentication failed');
                }
            } catch (err) {
                showToast(err.message || 'Authentication failed');
            }
        }
    </script>
</body>
</html>
