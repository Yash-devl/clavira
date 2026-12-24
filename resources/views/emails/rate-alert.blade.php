@component('emails.layout', ['title' => 'Your gold-rate alert'])
    <p style="margin:0 0 16px; font-size:20px; font-family: Georgia, serif; color:#241f19;">
        Hello{{ $alert->name ? ' '.$alert->name : '' }},
    </p>

    <p style="margin:0 0 20px;">
        {{ $alert->karat }}K gold is <strong>₹{{ number_format($perGram, 2) }} per gram</strong>
        in the rate for {{ $rateDate }}, at or below the ₹{{ number_format($alert->target_rate, 2) }} you asked us to watch for.
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 24px;">
        <tr>
            <td align="center" bgcolor="#b08d57" style="border-radius:2px;">
                <a href="{{ url('/gold-rate') }}"
                   style="display:inline-block; padding:14px 34px; font-family: Arial, Helvetica, sans-serif; font-size:13px; letter-spacing:2px; text-transform:uppercase; color:#ffffff; text-decoration:none;">
                    See today's rate
                </a>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 8px; font-size:13px; color:#7d7266;">
        This was a one-time alert and it is now switched off. You can set another on our gold-rate page.
    </p>
    <p style="margin:0; font-size:12px; color:#9a8f7d;">
        <a href="{{ $stopUrl }}" style="color:#b08d57;">Unsubscribe from all Clavira emails</a>
    </p>
@endcomponent
