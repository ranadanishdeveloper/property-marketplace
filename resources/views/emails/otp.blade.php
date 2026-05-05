<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your OTP Code</title>
    <style>
        /* Reset */
        body, p, h1, h2, h3, h4, h5, h6 { margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f3f4f6; color: #374151; line-height: 1.6; }
        
        /* Container */
        .email-container {
            max-width: 600px;
            margin: 40px auto;
            background-color: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
            padding: 32px 24px;
            text-align: center;
        }
        .logo {
            color: #ffffff;
            font-size: 24px;
            font-weight: 700;
            letter-spacing: -0.5px;
            text-decoration: none;
        }
        .logo span { opacity: 0.9; font-weight: 400; }

        /* Body */
        .content { padding: 40px 32px; text-align: center; }
        .greeting { font-size: 18px; color: #111827; margin-bottom: 24px; }
        .instruction { color: #6b7280; margin-bottom: 32px; font-size: 16px; }

        /* OTP Box */
        .otp-wrapper {
            background-color: #f9fafb;
            border: 2px dashed #e5e7eb;
            border-radius: 8px;
            padding: 24px;
            margin: 0 auto 32px;
            display: inline-block;
            min-width: 200px;
        }
        .otp-code {
            font-family: 'Courier New', Courier, monospace;
            font-size: 32px;
            font-weight: 700;
            color: #4f46e5;
            letter-spacing: 8px;
            margin: 0;
        }
        .expiry { font-size: 14px; color: #9ca3af; margin-top: 12px; }

        /* Footer */
        .footer {
            background-color: #f9fafb;
            padding: 24px;
            text-align: center;
            border-top: 1px solid #e5e7eb;
            font-size: 12px;
            color: #9ca3af;
        }
        .footer p { margin-bottom: 8px; }
        .divider { height: 1px; background-color: #e5e7eb; margin: 24px 0; }
        
        /* Utility */
        .text-sm { font-size: 14px; }
        .text-muted { color: #6b7280; }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Header -->
        <div class="header">
            <div class="logo">Wesila<span>Connect</span></div>
        </div>

        <!-- Content -->
        <div class="content">
            <h1 class="greeting">Verify Your Account</h1>
            
            <p class="instruction">
                Please use the One-Time Password (OTP) below to verify your email address and complete your login.
            </p>

            <div class="otp-wrapper">
                <div class="otp-code">{{ $otp }}</div>
            </div>

            <p class="expiry">
                This code will expire in <strong>10 minutes</strong>.
            </p>

            <div class="divider"></div>

            <p class="text-sm text-muted">
                If you did not request this verification code, please ignore this email or contact support if you have concerns about your account security.
            </p>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>&copy; {{ date('Y') }} WesilaConnect. All rights reserved.</p>
            <p>This is an automated message, please do not reply.</p>
        </div>
    </div>
</body>
</html>