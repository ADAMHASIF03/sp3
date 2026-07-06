<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Welcome to University System</title>
    <style>
        /* Import your brand font */
        @import url('https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap');

        /* Reset and base styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
            line-height: 1.6;
            color: #111827;
            background-color: #fafafa;
        }

        /* Your brand variables */
        :root {
            --skydash-primary-50: #eef2ff;
            --skydash-primary-600: #4b49ac;
            --skydash-row-border: rgba(17, 24, 39, 0.06);
        }

        /* Container */
        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(2, 6, 23, 0.05);
        }

        /* Header with gradient using your colors */
        .email-header {
            background: linear-gradient(135deg, #4b49ac 0%, #6366f1 100%);
            color: white;
            padding: 40px 32px;
            text-align: center;
        }

        .header-icon {
            width: 64px;
            height: 64px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
        }

        .header-title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
            line-height: 1.2;
        }

        .header-subtitle {
            font-size: 16px;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 400;
        }

        /* Content area */
        .email-content {
            padding: 32px;
        }

        /* Greeting */
        .greeting {
            margin-bottom: 32px;
        }

        .greeting h2 {
            font-size: 24px;
            font-weight: 600;
            color: #111827;
            margin-bottom: 12px;
        }

        .greeting .brand-accent {
            color: #4b49ac;
        }

        .greeting p {
            font-size: 16px;
            color: #6b7280;
            line-height: 1.6;
        }

        /* Using your skydash-card styling */
        .credentials-card {
            border: 1px solid var(--skydash-row-border);
            background: var(--skydash-primary-50);
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 8px 24px rgba(2, 6, 23, 0.05);
        }

        .credentials-title {
            font-size: 18px;
            font-weight: 700;
            color: #4b49ac;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }

        .credentials-title svg {
            margin-right: 8px;
            width: 20px;
            height: 20px;
        }

        .credentials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 16px;
        }

        .credential-item {
            background: white;
            border: 1px solid rgba(75, 73, 172, 0.1);
            border-radius: 12px;
            padding: 16px;
        }

        .credential-label {
            font-size: 12px;
            font-weight: 500;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            margin-bottom: 4px;
        }

        .credential-value {
            font-size: 14px;
            font-weight: 600;
            color: #111827;
            word-break: break-all;
        }

        .credential-note {
            font-size: 11px;
            color: #9ca3af;
            margin-top: 4px;
        }

        /* Info boxes using your design system */
        .info-box {
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
            border-left: 4px solid;
        }

        .info-box-warning {
            background: #fff8e1;
            border-left-color: #ff9800;
        }

        .info-box-info {
            background: #e3f2fd;
            border-left-color: #2196f3;
        }

        .info-box-danger {
            background: #ffebee;
            border-left-color: #f44336;
        }

        .info-box-title {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
        }

        .info-box-title svg {
            margin-right: 8px;
            width: 18px;
            height: 18px;
        }

        .info-box-warning .info-box-title { color: #e65100; }
        .info-box-info .info-box-title { color: #1976d2; }
        .info-box-danger .info-box-title { color: #d32f2f; }

        .info-box p, .info-box li {
            font-size: 14px;
            line-height: 1.5;
            color: #555;
        }

        .info-box ul, .info-box ol {
            margin: 8px 0;
            padding-left: 20px;
        }

        /* Button using your skydash-btn styles */
        .cta-section {
            text-align: center;
            margin: 32px 0;
        }

        .cta-text {
            font-size: 16px;
            color: #6b7280;
            margin-bottom: 24px;
        }

        .skydash-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 600;
            font-size: 14px;
            padding: 16px 32px;
            border-radius: 12px;
            border: 0;
            cursor: pointer;
            text-decoration: none;
            transition: filter 0.15s ease, transform 0.05s ease;
            background: #9b98ff;
            color: #fff;
            box-shadow: 0 6px 16px rgba(75, 73, 172, 0.25);
        }

        .skydash-btn:hover {
            filter: brightness(0.95);
            transform: translateY(-1px);
        }

        .skydash-btn svg {
            width: 18px;
            height: 18px;
        }

        /* Steps list */
        .steps-list {
            list-style: none;
            padding: 0;
            margin: 16px 0;
        }

        .steps-list li {
            display: flex;
            align-items: center;
            margin-bottom: 12px;
            font-size: 14px;
            color: #1976d2;
        }

        .step-number {
            background: #2196f3;
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
            margin-right: 12px;
            flex-shrink: 0;
        }

        /* Alternative link section */
        .alt-link-section {
            background: #f9fafb;
            border: 1px solid var(--skydash-row-border);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
        }

        .alt-link-title {
            font-size: 14px;
            font-weight: 500;
            color: #374151;
            margin-bottom: 12px;
        }

        .alt-link-box {
            background: white;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 12px;
            word-break: break-all;
            font-family: monospace;
            font-size: 12px;
            color: #1f2937;
        }

        /* Footer */
        .email-footer {
            background: #f9fafb;
            border-top: 1px solid var(--skydash-row-border);
            padding: 32px;
            text-align: center;
        }

        .footer-text {
            font-size: 12px;
            color: #6b7280;
            line-height: 1.5;
            margin-bottom: 8px;
        }

        .footer-highlight {
            font-weight: 500;
            color: #4b49ac;
        }

        .footer-copyright {
            border-top: 1px solid #e5e7eb;
            padding-top: 16px;
            margin-top: 16px;
            font-size: 11px;
            color: #9ca3af;
        }

        /* Responsive */
        @media (max-width: 600px) {
            .email-container {
                margin: 0;
                border-radius: 0;
            }

            .email-content {
                padding: 20px;
            }

            .email-header {
                padding: 32px 20px;
            }

            .credentials-grid {
                grid-template-columns: 1fr;
            }

            .header-title {
                font-size: 24px;
            }

            .greeting h2 {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Header -->
        <div class="email-header">
            <div class="header-icon">
                <!-- Lecturer/Academic icon -->
                <svg fill="currentColor" viewBox="0 0 24 24" width="32" height="32">
                    <path d="M12 3L1 9L12 15L21 11.09V17H23V9M5 13.18V17.18L12 21L19 17.18V13.18L12 17L5 13.18Z"/>
                </svg>
            </div>
            <h1 class="header-title">Welcome to University System</h1>
            <p class="header-subtitle">Join our academic community as an educator</p>
        </div>

        <!-- Content -->
        <div class="email-content">
            <!-- Greeting -->
            <div class="greeting">
                <h2>Hello <span class="brand-accent">{{ $invitation->full_name }}</span>,</h2>
                <p>Your university account has been created! You have been invited to join our University System as a <strong class="brand-accent">Lecturer</strong>.</p>
            </div>

            <!-- Credentials Card -->
            <div class="credentials-card">
                <div class="credentials-title">
                    <!-- Academic credentials icon -->
                    <svg fill="currentColor" viewBox="0 0 24 24">
                        <path d="M17,10.5V7A1,1 0 0,0 16,6H4A1,1 0 0,0 3,7V17A1,1 0 0,0 4,18H16A1,1 0 0,0 17,17V13.5L21,17.5V6.5L17,10.5M5,16V8H15V16H5Z"/>
                    </svg>
                    Your Login Credentials
                </div>

                <div class="credentials-grid">
                    <div class="credential-item">
                        <div class="credential-label">Login Email</div>
                        <div class="credential-value">{{ $invitation->institutional_email }}</div>
                    </div>

                    <div class="credential-item">
                        <div class="credential-label">Personal Email</div>
                        <div class="credential-value">{{ $invitation->personal_email }}</div>
                        <div class="credential-note">For notifications only</div>
                    </div>

                    <div class="credential-item">
                        <div class="credential-label">Staff Number</div>
                        <div class="credential-value">{{ $invitation->staff_number }}</div>
                    </div>

                    <div class="credential-item">
                        <div class="credential-label">Faculty</div>
                        <div class="credential-value">{{ $invitation->faculty->faculty_name ?? 'N/A' }}</div>
                    </div>
                </div>
            </div>

            <!-- Important Notice -->
            <div class="info-box info-box-warning">
                <div class="info-box-title">
                    <svg fill="currentColor" viewBox="0 0 24 24">
                        <path d="M13,13H11V7H13M11,15H13V17H13V15M12,2A10,10 0 0,0 2,12A10,10 0 0,0 12,22A10,10 0 0,0 22,12A10,10 0 0,0 12,2Z"/>
                    </svg>
                    Important Login Information
                </div>
                <p><strong>Use {{ $invitation->institutional_email }} to login to the system</strong></p>
                <p>This is your official university email address for the system.</p>
            </div>

            <!-- Call to Action -->
            <div class="cta-section">
                <p class="cta-text">To complete your registration and set your password, please click the button below:</p>

                <a href="{{ url('/register/lecturer/' . $invitation->token) }}" class="skydash-btn" >
                    <svg fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 1L3 5V11C3 16.55 6.84 21.74 12 23C17.16 21.74 21 16.55 21 11V5L12 1M12 7C13.4 7 14.8 8.6 14.8 10V11.5C14.8 12.1 14.3 12.5 13.8 12.5H10.2C9.7 12.5 9.2 12.1 9.2 11.5V10C9.2 8.6 10.6 7 12 7M12 8.2C11.2 8.2 10.5 8.7 10.5 9.5V11.2H13.5V9.5C13.5 8.7 12.8 8.2 12 8.2Z"/>
                    </svg>
                    Complete Registration & Set Password
                </a>
            </div>

            <!-- Registration Steps -->
            <div class="info-box info-box-info">
                <div class="info-box-title">
                    <svg fill="currentColor" viewBox="0 0 24 24">
                        <path d="M9 16.2L4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4L9 16.2z"/>
                    </svg>
                    Registration Steps
                </div>
                <ol class="steps-list">
                    <li>
                        <span class="step-number">1</span>
                        <span>Click the button above</span>
                    </li>
                    <li>
                        <span class="step-number">2</span>
                        <span>Create a secure password</span>
                    </li>
                    <li>
                        <span class="step-number">3</span>
                        <span>Save your login credentials</span>
                    </li>
                    <li>
                        <span class="step-number">4</span>
                        <span>Login using: <strong>{{ $invitation->institutional_email }}</strong></span>
                    </li>
                </ol>
            </div>

            <!-- Important Reminders -->
            <div class="info-box info-box-danger">
                <div class="info-box-title">
                    <svg fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12,2L13.09,8.26L22,9L13.09,9.74L12,16L10.91,9.74L2,9L10.91,8.26L12,2M12,11.5A0.5,0.5 0 0,0 11.5,12A0.5,0.5 0 0,0 12,12.5A0.5,0.5 0 0,0 12.5,12A0.5,0.5 0 0,0 12,11.5M7.5,10L6.5,10L5.5,10L5.5,11L6.5,11L7.5,11V10M18.5,10L17.5,10L16.5,10L16.5,11L17.5,11L18.5,11V10Z"/>
                    </svg>
                    ⚠️ Important Reminders
                </div>
                <ul>
                    <li>This invitation expires on <strong>{{ $invitation->expires_at->format('M d, Y \a\t g:i A') }}</strong></li>
                    <li>Use your institutional email ({{ $invitation->institutional_email }}) to login</li>
                    <li>Keep your login credentials secure</li>
                </ul>
            </div>

            <!-- Alternative Link -->
            <div class="alt-link-section">
                <div class="alt-link-title">If you cannot click the button above, copy and paste this link into your browser:</div>
                <div class="alt-link-box">{{ url('/register/lecturer/' . $invitation->token) }}</div>
            </div>
        </div>

        <!-- Footer -->
        <div class="email-footer">
            <div class="footer-text">This email was sent to your personal email for notification purposes only.</div>
            <div class="footer-text footer-highlight">For system login, use: {{ $invitation->institutional_email }}</div>
            <div class="footer-copyright">&copy; {{ date('Y') }} University System. All rights reserved.</div>
        </div>
    </div>
</body>
</html>
