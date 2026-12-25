@php
    $label = 'padding:10px 0;border-bottom:1px solid #e2e8f0;font-size:13px;font-weight:bold;color:#64748b';
    $value = 'padding:10px 0;border-bottom:1px solid #e2e8f0;font-size:14px;color:#0f172a;line-height:1.6';
@endphp
<x-mail.shell :logo="$message->embed($logoFile)" :logo-height="$logoHeight">
    <tr><td align="center" style="padding:30px 32px;background:#2563eb;background-image:linear-gradient(115deg,#1d4ed8,#4f46e5 55%,#7c3aed)">
      <div style="font-size:22px;font-weight:bold;color:#ffffff;line-height:1.3">New contact message</div>
      <div style="margin-top:6px;font-size:14px;color:#e0e7ff">Sent from the Capel website contact form</div>
    </td></tr>
    <tr><td style="padding:26px 32px 8px">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr><td width="120" valign="top" style="{{ $label }}">Name</td><td style="{{ $value }}">{{ $contact->name }}</td></tr>
        <tr><td width="120" valign="top" style="{{ $label }}">Phone</td><td style="{{ $value }}"><a href="tel:{{ $contact->phone }}" style="color:#2563eb;text-decoration:none">{{ $contact->phone }}</a></td></tr>
        <tr><td width="120" valign="top" style="{{ $label }}">Email</td><td style="{{ $value }}"><a href="mailto:{{ $contact->email }}" style="color:#2563eb;text-decoration:none">{{ $contact->email }}</a></td></tr>
        <tr><td width="120" valign="top" style="{{ $label }}">Subject</td><td style="{{ $value }}">{{ $contact->subject }}</td></tr>
      </table>
      <div style="margin:20px 0 6px;font-size:13px;font-weight:bold;color:#64748b">Message</div>
      <div style="padding:16px;border-radius:10px;background:#f8fafc;border:1px solid #e2e8f0;font-size:14px;color:#334155;line-height:1.7;white-space:pre-wrap">{{ $contact->message }}</div>
    </td></tr>
    <tr><td align="center" style="padding:20px 32px 30px;font-size:13px;color:#64748b">Reply to this email to answer {{ $contact->name }} directly.</td></tr>
    <tr><td align="center" style="padding:18px 32px;background:#0f172a;font-size:12px;color:#94a3b8">
      &copy; {{ $year }} <strong style="color:#ffffff">Capel</strong>. All Rights Reserved | Developed by <strong style="color:#ffffff">Capel Infosys</strong>
    </td></tr>
</x-mail.shell>
