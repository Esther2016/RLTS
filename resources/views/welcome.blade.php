<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>RLTS | Dashboard</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
        <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    </head>
    <body>
        <div class="premium-container">
            <header class="hero">
                <div class="role-badge" style="background: rgba(245, 48, 3, 0.1); color: #f53003; border: 1px solid #f53003;">System Active</div>
                <h1>RLTS API Protection</h1>
                <p>Enterprise-grade throttling & rate limiting dashboard. Monitor abuse and test role-based performance in real-time.</p>
            </header>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value">{{ $blockedLastHour }}</div>
                    <div style="font-size: 0.875rem; color: var(--text-muted);">Blocked (Last Hour)</div>
                </div>
                <div class="stat-card" style="background: rgba(255, 255, 255, 0.02); border-color: var(--card-border);">
                    <div class="stat-value" style="color: white;">{{ count(config('throttle.roles')) }}</div>
                    <div style="font-size: 0.875rem; color: var(--text-muted);">Protected Roles</div>
                </div>
                <div class="stat-card" style="background: rgba(255, 255, 255, 0.02); border-color: var(--card-border);">
                    <div class="stat-value" style="color: white;">{{ $activeEndpoints->sum('total') }}</div>
                    <div style="font-size: 0.875rem; color: var(--text-muted);">Total Weekly API Hits</div>
                </div>
            </div>

            <div class="grid" style="grid-template-columns: 1.5fr 1fr;">
                <div class="glow-card" style="margin-bottom: 0;">
                    <h2 style="margin-bottom: 1.5rem; font-size: 1.25rem;">Active Endpoint Traffic</h2>
                    <div class="chart-container">
                        @php
                            $maxHits = $activeEndpoints->max('total') ?: 1;
                        @endphp
                        @forelse($activeEndpoints as $endpoint)
                            <div class="bar-row">
                                <div class="bar-label">
                                    <span>/{{ $endpoint->endpoint }}</span>
                                    <span>{{ $endpoint->total }} hits</span>
                                </div>
                                <div class="bar-bg">
                                    <div class="bar-fill" style="width: {{ ($endpoint->total / $maxHits) * 100 }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p style="color: var(--text-muted); text-align: center; padding: 2rem;">No traffic data yet.</p>
                        @endforelse
                    </div>
                </div>

                <div class="glow-card" style="margin-bottom: 0;">
                    <h2 style="margin-bottom: 1.5rem; font-size: 1.25rem;">Quick Role Test</h2>
                    <form id="login-form" class="login-form">
                        <div class="input-group">
                            <input type="email" id="email" placeholder="Email (e.g. admin@rlts.test)" required>
                        </div>
                        <div class="input-group">
                            <input type="password" id="password" placeholder="Password" required value="password">
                        </div>
                        <button type="submit" class="btn">Generate Auth Token</button>
                    </form>
                    <div id="auth-result"></div>
                </div>
            </div>

            <div class="glow-card" style="margin-top: 2rem;">
                <h2 style="margin-bottom: 2rem; font-size: 1.25rem;">Current Rate Limits</h2>
                <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                    @foreach(config('throttle.roles') as $role => $cfg)
                        <div class="limit-item">
                            <div class="role-badge">{{ $role }}</div>
                            <h3 style="font-size: 1.1rem;">{{ $cfg['max_attempts'] }} req / min</h3>
                        </div>
                    @endforeach
                    <div class="limit-item" style="border-style: dashed;">
                        <div class="role-badge" style="background: gray;">guest</div>
                        <h3 style="font-size: 1.1rem;">{{ config('throttle.guest.max_attempts') }} req / min</h3>
                    </div>
                </div>
            </div>
        </div>

        <footer class="footer">
            &copy; {{ date('Y') }} RLTS API Protection. Use generated tokens in <code>Authorization: Bearer</code> header.
        </footer>

        <script>
            document.getElementById('login-form').addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = e.target.querySelector('.btn');
                const result = document.getElementById('auth-result');
                
                btn.textContent = 'Authenticating...';
                result.style.display = 'none';

                try {
                    const response = await fetch('/api/auth/login', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            email: document.getElementById('email').value,
                            password: document.getElementById('password').value
                        })
                    });

                    const data = await response.json();
                    
                    if (data.success) {
                        result.innerHTML = `<strong>Success! Copy token:</strong><br><span style="color:white">${data.token}</span><br>Role: ${data.user.role}`;
                        result.style.background = 'rgba(74, 222, 128, 0.1)';
                    } else {
                        result.innerHTML = `Error: ${data.message}`;
                        result.style.background = 'rgba(239, 68, 68, 0.1)';
                        result.style.color = '#ef4444';
                    }
                } catch (err) {
                    result.innerHTML = 'Network error or table not found.';
                }

                result.style.display = 'block';
                btn.textContent = 'Generate Auth Token';
            });
        </script>
    </body>
</html>
