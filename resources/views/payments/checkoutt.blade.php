<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Checkout</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, Arial, sans-serif;
            background:
                radial-gradient(circle at top left, rgba(99, 102, 241, 0.14), transparent 45%),
                radial-gradient(circle at bottom right, rgba(16, 185, 129, 0.12), transparent 45%),
                #f8fafc;
            padding: 20px;
            color: #0f172a;
        }
        .card {
            width: 100%;
            max-width: 410px;
            background: #ffffff;
            border-radius: 22px;
            padding: 30px 26px;
            box-shadow:
                0 20px 45px -15px rgba(15, 23, 42, 0.12),
                0 0 0 1px rgba(15, 23, 42, 0.05);
            text-align: center;
        }
        .top-icon {
            width: 52px;
            height: 52px;
            margin: 0 auto 14px;
            border-radius: 16px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            box-shadow: 0 10px 20px -6px rgba(79, 70, 229, 0.45);
        }
        .top-icon.warn {
            background: linear-gradient(135deg, #f59e0b, #ea580c);
            box-shadow: 0 10px 20px -6px rgba(245, 158, 11, 0.4);
        }
        .top-icon.success {
            background: linear-gradient(135deg, #059669, #10b981);
            box-shadow: 0 10px 20px -6px rgba(16, 185, 129, 0.4);
        }
        h1 {
            margin: 0 0 6px;
            font-size: 21px;
            font-weight: 700;
            letter-spacing: -0.3px;
        }
        .subtitle {
            margin: 0 0 22px;
            font-size: 13.5px;
            color: #64748b;
        }
        .order-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 22px;
        }
        .row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 14px;
            padding: 5px 0;
        }
        .row + .row {
            border-top: 1px dashed #e2e8f0;
            margin-top: 6px;
            padding-top: 10px;
        }
        .label {
            color: #64748b;
            font-size: 13.5px;
        }
        .value {
            font-weight: 600;
            color: #0f172a;
        }
        .amount-pill {
            background: #eef2ff;
            color: #4338ca;
            padding: 4px 10px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 13.5px;
        }
        .loader-box {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
            padding: 6px 0 2px;
        }
        .ring-loader {
            position: relative;
            width: 42px;
            height: 42px;
        }
        .ring-loader::before,
        .ring-loader::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 3px solid transparent;
        }
        .ring-loader::before {
            border-top-color: #4f46e5;
            border-right-color: #7c3aed;
            animation: spin 0.85s linear infinite;
        }
        .ring-loader::after {
            inset: 7px;
            border-bottom-color: #a5b4fc;
            animation: spinReverse 1.2s linear infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        @keyframes spinReverse {
            to { transform: rotate(-360deg); }
        }
        .status-msg {
            margin: 0;
            font-size: 13.5px;
            color: #475569;
            font-weight: 500;
        }
        .success-msg {
            margin: 8px 0 0;
            font-size: 14px;
            color: #047857;
            font-weight: 600;
        }
        .error-msg {
            margin: 8px 0 0;
            font-size: 13.5px;
            color: #dc2626;
            font-weight: 500;
        }
        .notice-card {
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
            border-radius: 14px;
            padding: 13px 15px;
            font-size: 13.5px;
            line-height: 1.55;
            text-align: left;
        }
        .btn-retry, .btn-return {
            margin-top: 14px;
            background: #4f46e5;
            color: #ffffff;
            border: none;
            border-radius: 12px;
            padding: 10px 18px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: transform 0.15s ease, background 0.2s ease;
        }
        .btn-return {
            background: #059669;
        }
        .btn-retry:hover {
            background: #4338ca;
            transform: translateY(-1px);
        }
        .btn-return:hover {
            background: #047857;
            transform: translateY(-1px);
        }
        .return-preview {
            display: none;
            margin-top: 12px;
            font-size: 12px;
            color: #64748b;
            word-break: break-all;
        }
        .return-preview a {
            color: #059669;
            text-decoration: underline;
        }
        .secure-note {
            margin-top: 20px;
            font-size: 12px;
            color: #94a3b8;
        }
    </style>
</head>
<body>

    <div class="card">
        @if ($currency === 'USD')
            <div class="top-icon" id="top-icon" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
            </div>
            <h1 id="page-title">Preparing Your Payment</h1>
            <p class="subtitle" id="page-subtitle">Please hold on while we set up your checkout session</p>

            <div class="order-box">
                <div class="row">
                    <span class="label">Order Reference</span>
                    <span class="value">{{ $orderId }}</span>
                </div>
                <div class="row">
                    <span class="label">Total Payable</span>
                    <span class="amount-pill">{{ $amount }} USD</span>
                </div>
            </div>

            <div class="loader-box">
                <div class="ring-loader" id="loader-ring"></div>
                <p class="status-msg" id="status-text">Redirecting to payment page...</p>
            </div>

            <button type="button" id="retry-btn" class="btn-retry" style="display: none;">Try Again</button>
            <a id="return-link" class="btn-return" href="#" style="display: none;">Return to Website Now</a>
            <p id="return-url-preview" class="return-preview"></p>
            <p class="secure-note">Encrypted &amp; safe transaction</p>

            <script>
                const topIcon = document.getElementById('top-icon');
                const pageTitle = document.getElementById('page-title');
                const pageSubtitle = document.getElementById('page-subtitle');
                const statusText = document.getElementById('status-text');
                const loaderRing = document.getElementById('loader-ring');
                const retryBtn = document.getElementById('retry-btn');
                const returnLink = document.getElementById('return-link');
                const returnUrlPreview = document.getElementById('return-url-preview');

                const params = new URLSearchParams(window.location.search);
                const returnUrl = params.get('returnUrl') || params.get('return_url') || '';
               const sourceApp = params.get('sourceApp') || params.get('source_app') || "{{ $sourceApp ?? 'ecommerce-web' }}";
                 const paymentStatus = (params.get('paymentStatus') || '').toLowerCase();
                const amountValue = Number("{{ $amount }}");

                function buildReturnTarget() {
                    if (!returnUrl) return '';
                    try {
                        const target = new URL(returnUrl);
                        target.searchParams.set('orderId', "{{ $orderId }}");
                        target.searchParams.set('paymentStatus', paymentStatus || 'paid');
                        return target.toString();
                    } catch (e) {
                        const sep = returnUrl.includes('?') ? '&' : '?';
                        return `${returnUrl}${sep}orderId=${encodeURIComponent("{{ $orderId }}")}&paymentStatus=${encodeURIComponent(paymentStatus || 'paid')}`;
                    }
                }

                async function initiateCheckout() {
                    if (isNaN(amountValue) || amountValue < 0.5) {
                        loaderRing.style.display = 'none';
                        statusText.className = 'error-msg';
                        statusText.innerText = 'Invalid payment amount. Minimum amount is 0.5 USD.';
                        return;
                    }

                    loaderRing.style.display = 'block';
                    statusText.className = 'status-msg';
                    statusText.innerText = 'Redirecting to payment page...';
                    retryBtn.style.display = 'none';
                    returnLink.style.display = 'none';
                    returnUrlPreview.style.display = 'none';

                    try {
                        const payload = {
                            orderId: "{{ $orderId }}",
                            amount: amountValue,
                            currency: "USD"
                        };

                        if (returnUrl) payload.returnUrl = returnUrl;
                        if (sourceApp) payload.sourceApp = sourceApp;

                        const res = await fetch('/api/payments/create', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify(payload)
                        });

                        const data = await res.json();

                        if (!res.ok || !data.checkoutUrl) {
                            loaderRing.style.display = 'none';
                            statusText.className = 'error-msg';
                            statusText.innerText = data.message || 'Unable to start payment right now.';
                            retryBtn.style.display = 'inline-block';
                            return;
                        }

                        window.location.href = data.checkoutUrl;
                    } catch (e) {
                        loaderRing.style.display = 'none';
                        statusText.className = 'error-msg';
                        statusText.innerText = 'Connection issue. Please try again.';
                        retryBtn.style.display = 'inline-block';
                    }
                }

                retryBtn.addEventListener('click', initiateCheckout);

                window.addEventListener('DOMContentLoaded', () => {
                    if (paymentStatus === 'paid' || paymentStatus === 'succeeded') {
                        topIcon.classList.add('success');
                        pageTitle.innerText = 'Payment Successful';
                        pageSubtitle.innerText = 'Your payment has been completed';
                        loaderRing.style.display = 'none';
                        retryBtn.style.display = 'none';

                        const targetUrl = buildReturnTarget();
                        if (targetUrl) {
                            let secondsLeft = 3;
                            statusText.className = 'success-msg';
                            statusText.innerText = `Payment successful! Redirecting back in ${secondsLeft}s...`;

                            returnLink.href = targetUrl;
                            returnLink.style.display = 'inline-block';

                            returnUrlPreview.innerHTML = `Link: <a href="${targetUrl}">${targetUrl}</a>`;
                            returnUrlPreview.style.display = 'block';

                            const timer = setInterval(() => {
                                secondsLeft -= 1;
                                if (secondsLeft > 0) {
                                    statusText.innerText = `Payment successful! Redirecting back in ${secondsLeft}s...`;
                                } else {
                                    clearInterval(timer);
                                    window.location.href = targetUrl;
                                }
                            }, 1000);
                        } else {
                            statusText.className = 'success-msg';
                            statusText.innerText = 'Payment successful! Thank you for your order.';
                        }
                        return;
                    }

                    if (paymentStatus === 'cancelled' || paymentStatus === 'failed') {
                        topIcon.classList.add('warn');
                        pageTitle.innerText = 'Payment Cancelled';
                        pageSubtitle.innerText = 'No charges were completed';
                        loaderRing.style.display = 'none';
                        statusText.className = 'error-msg';
                        statusText.innerText = 'Payment was not completed. You can try again below.';
                        retryBtn.style.display = 'inline-block';
                        return;
                    }

                    initiateCheckout();
                });
            </script>

        @elseif ($currency === 'LKR')
            <div class="top-icon warn" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>
            <h1>Payment Unavailable</h1>
            <p class="subtitle">Local currency checkout is coming soon</p>

            <div class="order-box">
                <div class="row">
                    <span class="label">Order Reference</span>
                    <span class="value">{{ $orderId }}</span>
                </div>
                <div class="row">
                    <span class="label">Total Payable</span>
                    <span class="value">{{ $amount }} LKR</span>
                </div>
            </div>

            <div class="notice-card">
                LKR online payments are not available at the moment. Please try again later or use USD.
            </div>

        @else
            <h1>Unsupported Currency</h1>
            <p class="error-msg">Please check your payment currency and try again.</p>
        @endif
    </div>

</body>
</html>
