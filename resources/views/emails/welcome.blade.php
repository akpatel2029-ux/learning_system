<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Welcome to Learning Curve</title>
</head>
<body style="margin:0;padding:0;background:#f0f4f8;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f0f4f8;">
<tr><td align="center" style="padding:28px 16px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;">

  {{-- HEADER --}}
  <tr>
    <td style="background:linear-gradient(135deg,#059669 0%,#0d9488 100%);border-radius:14px 14px 0 0;padding:32px 36px;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td width="48" style="vertical-align:middle;">
          <div style="width:44px;height:44px;border-radius:10px;background:#fff;text-align:center;line-height:44px;font-size:16px;font-weight:900;color:#059669;">LC</div>
        </td>
        <td style="vertical-align:middle;padding-left:12px;">
          <div style="font-size:18px;font-weight:800;color:#fff;">Learning Curve</div>
          <div style="font-size:11px;color:rgba(255,255,255,0.75);letter-spacing:1.2px;text-transform:uppercase;margin-top:2px;">LJ University Platform</div>
        </td>
      </tr></table>
    </td>
  </tr>

  {{-- BODY --}}
  <tr><td style="background:#fff;padding:36px 36px 28px;">

    @if($user->role === 'staff')
    {{-- STAFF WELCOME --}}
    <div style="display:inline-block;background:#ecfdf5;border:1px solid #6ee7b7;color:#065f46;font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;padding:4px 12px;border-radius:20px;">Staff Onboarding</div>
    <h1 style="margin:16px 0 10px;font-size:26px;font-weight:800;color:#0f172a;line-height:1.2;">Welcome to the team, {{ $user->name }}!</h1>
    <p style="margin:0 0 20px;font-size:15px;line-height:1.7;color:#475569;">Your official staff account is ready. You can now access the <strong>Staff Portal</strong> to manage support tickets, live chats, attendance tracking, task assignments, and more.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0;margin-bottom:24px;">
      <tr><td style="padding:12px 20px;font-size:13px;color:#64748b;border-bottom:1px solid #e2e8f0;">Name</td><td align="right" style="padding:12px 20px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $user->name }}</td></tr>
      <tr><td style="padding:12px 20px;font-size:13px;color:#64748b;border-bottom:1px solid #e2e8f0;">Email</td><td align="right" style="padding:12px 20px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $user->email }}</td></tr>
      <tr><td style="padding:12px 20px;font-size:13px;color:#64748b;border-bottom:1px solid #e2e8f0;">Position</td><td align="right" style="padding:12px 20px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $user->position ?? 'Staff Member' }}</td></tr>
      <tr><td style="padding:12px 20px;font-size:13px;color:#64748b;">Joining Date</td><td align="right" style="padding:12px 20px;font-size:13px;font-weight:700;color:#0f172a;">{{ $user->created_at->format('d M Y') }}</td></tr>
    </table>
    <div style="text-align:center;">
      <a href="{{ config('app.url') }}/admin/login" style="display:inline-block;background:linear-gradient(135deg,#059669,#0d9488);color:#fff;font-size:14px;font-weight:700;text-decoration:none;padding:13px 32px;border-radius:8px;">Access Staff Portal</a>
    </div>

    @else
    {{-- STUDENT / MEMBER WELCOME --}}
    <div style="display:inline-block;background:#ecfdf5;border:1px solid #6ee7b7;color:#065f46;font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;padding:4px 12px;border-radius:20px;">Account Created</div>
    <h1 style="margin:16px 0 10px;font-size:26px;font-weight:800;color:#0f172a;line-height:1.2;">Welcome aboard, {{ $user->name }}!</h1>
    <p style="margin:0 0 20px;font-size:15px;line-height:1.7;color:#475569;">Your <strong>Learning Curve</strong> account is ready. Explore courses, track your progress, earn certificates, and grow your skills — all in one place.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0;margin-bottom:24px;">
      <tr><td style="padding:12px 20px;font-size:13px;color:#64748b;border-bottom:1px solid #e2e8f0;">Name</td><td align="right" style="padding:12px 20px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $user->name }}</td></tr>
      <tr><td style="padding:12px 20px;font-size:13px;color:#64748b;border-bottom:1px solid #e2e8f0;">Email</td><td align="right" style="padding:12px 20px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $user->email }}</td></tr>
      <tr><td style="padding:12px 20px;font-size:13px;color:#64748b;">Joined</td><td align="right" style="padding:12px 20px;font-size:13px;font-weight:700;color:#0f172a;">{{ $user->created_at->format('d M Y') }}</td></tr>
    </table>
    <div style="text-align:center;">
      <a href="{{ config('app.url') }}/dashboard" style="display:inline-block;background:linear-gradient(135deg,#059669,#0d9488);color:#fff;font-size:14px;font-weight:700;text-decoration:none;padding:13px 32px;border-radius:8px;">Go to My Dashboard</a>
    </div>
    @endif

  </td></tr>

  {{-- FOOTER --}}
  <tr>
    <td style="background:#1e293b;border-radius:0 0 14px 14px;padding:24px 36px;text-align:center;">
      <div style="font-size:14px;font-weight:700;color:#fff;">Learning Curve &nbsp;&bull;&nbsp; <span style="color:#94a3b8;font-weight:400;">LJ University</span></div>
      <div style="margin-top:12px;font-size:12px;">
        <a href="{{ config('app.url') }}" style="color:#34d399;text-decoration:none;">Home</a>
        <span style="color:#334155;padding:0 8px;">|</span>
        <a href="{{ config('app.url') }}/dashboard" style="color:#34d399;text-decoration:none;">Dashboard</a>
        <span style="color:#334155;padding:0 8px;">|</span>
        <a href="{{ config('app.url') }}/courses" style="color:#34d399;text-decoration:none;">Courses</a>
      </div>
      <div style="margin-top:10px;font-size:11px;color:#475569;">&copy; {{ date('Y') }} Learning Curve. All rights reserved.</div>
    </td>
  </tr>

</table>
</td></tr></table>
</body>
</html>
