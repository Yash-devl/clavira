@component('emails.layout', ['title' => 'Gold rate update'])
    <p style="margin:0 0 16px; font-size:20px; font-family: Georgia, serif; color:#241f19;">
        Hello{{ $alert->name ? ' '.$alert->name : '' }},
    </p>

    <p style="margin:0 0 12px;">
        The gold rate for {{ ($rate->rate_date ?? $rate->effective_at)?->format('j M Y') }}, per gram:
    </p>
    <table role="presentation" cellpadding="6" cellspacing="0" style="margin:0 0 24px; font-size:15px;">
        @foreach ([24, 22, 18, 14] as $k)
            @if ($rate->perGram($k))
                <tr><td>{{ $k }}K</td><td style="padding-left:24px;"><strong>₹{{ number_format($rate->perGram($k), 2) }}</strong></td></tr>
            @endif
        @endforeach
    </table>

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

    <p style="margin:0; font-size:12px; color:#9a8f7d;">
        You asked for a weekly gold-rate update. <a href="{{ $stopUrl }}" style="color:#b08d57;">Unsubscribe from all Clavira emails</a>
    </p>
@endcomponent
