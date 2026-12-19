<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ $customerCopy ? 'We received your inquiry' : 'New contact inquiry' }}</title>
</head>
<body style="margin:0; padding:0; background-color:#f3f0ec; color:#282522; font-family:Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; background-color:#f3f0ec;">
        <tr>
            <td align="center" style="padding:34px 14px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%; max-width:600px; background-color:#ffffff; border:1px solid #e8e2dc;">
                    <tr>
                        <td style="padding:30px 38px 24px; background-color:#4b202a;">
                            <p style="margin:0; color:#e4c783; font-size:11px; font-weight:bold; letter-spacing:3px; line-height:18px;">GURNIWAZ BOUTIQUE</p>
                            <p style="margin:7px 0 0; color:#ffffff; font-family:Georgia, 'Times New Roman', serif; font-size:14px; line-height:22px;">Timeless craft. Made for you.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:38px 38px 14px;">
                            @if ($customerCopy)
                                <p style="margin:0 0 12px; color:#9b7942; font-size:11px; font-weight:bold; letter-spacing:2px; line-height:18px; text-transform:uppercase;">Inquiry received</p>
                                <h1 style="margin:0; color:#33272a; font-family:Georgia, 'Times New Roman', serif; font-size:30px; font-weight:normal; line-height:38px;">Thank you, {{ $inquiry->name }}.</h1>
                                <p style="margin:16px 0 0; color:#625c57; font-size:15px; line-height:25px;">Your note has reached our client care team. We’ll get back to you as soon as we can.</p>
                            @else
                                <p style="margin:0 0 12px; color:#9b7942; font-size:11px; font-weight:bold; letter-spacing:2px; line-height:18px; text-transform:uppercase;">Website contact</p>
                                <h1 style="margin:0; color:#33272a; font-family:Georgia, 'Times New Roman', serif; font-size:30px; font-weight:normal; line-height:38px;">A new inquiry has arrived.</h1>
                                <p style="margin:16px 0 0; color:#625c57; font-size:15px; line-height:25px;">A customer sent a message through the Gurniwaz Boutique contact form.</p>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 38px 8px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; border:1px solid #eee8e2; background-color:#fcfaf8;">
                                <tr>
                                    <td style="padding:20px 22px 8px;">
                                        <p style="margin:0; color:#9b7942; font-size:10px; font-weight:bold; letter-spacing:1.8px; line-height:16px; text-transform:uppercase;">Inquiry details</p>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:0 22px 20px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;">
                                            <tr>
                                                <td width="145" style="padding:10px 12px 10px 0; border-bottom:1px solid #eee8e2; color:#827b74; font-size:12px; line-height:18px;">Name</td>
                                                <td style="padding:10px 0; border-bottom:1px solid #eee8e2; color:#33272a; font-size:14px; font-weight:bold; line-height:20px;">{{ $inquiry->name }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:10px 12px 10px 0; border-bottom:1px solid #eee8e2; color:#827b74; font-size:12px; line-height:18px;">Email</td>
                                                <td style="padding:10px 0; border-bottom:1px solid #eee8e2; color:#33272a; font-size:14px; line-height:20px; word-break:break-word;">{{ $inquiry->email }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:10px 12px 10px 0; color:#827b74; font-size:12px; line-height:18px;">Phone / WhatsApp</td>
                                                <td style="padding:10px 0; color:#33272a; font-size:14px; line-height:20px;">{{ $inquiry->phone }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 38px 8px;">
                            <p style="margin:0 0 10px; color:#9b7942; font-size:10px; font-weight:bold; letter-spacing:1.8px; line-height:16px; text-transform:uppercase;">Message</p>
                            <div style="padding:18px 20px; border-left:3px solid #b89a5d; background-color:#f8f5f1; color:#433c36; font-size:14px; line-height:24px; white-space:normal;">{!! nl2br(e($inquiry->message)) !!}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 38px 38px;">
                            @if ($customerCopy)
                                <a href="{{ route('storefront.home') }}" style="display:inline-block; padding:13px 21px; background-color:#4b202a; color:#ffffff; font-size:12px; font-weight:bold; letter-spacing:0.5px; line-height:18px; text-decoration:none;">VISIT OUR BOUTIQUE</a>
                            @else
                                <a href="mailto:{{ $inquiry->email }}?subject={{ rawurlencode('Re: Your Gurniwaz Boutique inquiry') }}" style="display:inline-block; padding:13px 21px; background-color:#4b202a; color:#ffffff; font-size:12px; font-weight:bold; letter-spacing:0.5px; line-height:18px; text-decoration:none;">REPLY TO CUSTOMER</a>
                                <p style="margin:12px 0 0; color:#827b74; font-size:12px; line-height:19px;">Inquiry #{{ $inquiry->id }} · Received {{ $inquiry->created_at->format('d M Y, h:i A') }}</p>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:19px 38px; border-top:1px solid #eee8e2; background-color:#fcfaf8;">
                            <p style="margin:0; color:#827b74; font-size:11px; line-height:18px;">Gurniwaz Boutique · <a href="mailto:info@gurniwaz.in" style="color:#4b202a; text-decoration:none;">info@gurniwaz.in</a></p>
                            <p style="margin:5px 0 0; color:#a49c94; font-size:10px; line-height:16px;">Handcrafted with care in India.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
