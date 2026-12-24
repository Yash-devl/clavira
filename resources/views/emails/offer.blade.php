@component('emails.layout', ['title' => $offer->title])
    <p style="margin:0 0 16px; font-size:20px; font-family: Georgia, serif; color:#241f19;">
        Hello{{ $alert->name ? ' '.$alert->name : '' }},
    </p>

    <p style="margin:0 0 8px; font-size:18px; color:#241f19;"><strong>{{ $offer->title }}</strong></p>
    @if ($offer->bank)
        <p style="margin:0 0 8px; color:#7d7266;">{{ $offer->bank }}</p>
    @endif
    @if ($offer->description ?? null)
        <p style="margin:0 0 12px;">{{ $offer->description }}</p>
    @endif
    <p style="margin:0 0 20px; color:#7d7266;">
        Valid {{ $offer->starts_on?->format('j M') }} to {{ $offer->ends_on?->format('j M Y') }}.
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 24px;">
        <tr>
            <td align="center" bgcolor="#b08d57" style="border-radius:2px;">
                <a href="{{ url('/offers') }}"
                   style="display:inline-block; padding:14px 34px; font-family: Arial, Helvetica, sans-serif; font-size:13px; letter-spacing:2px; text-transform:uppercase; color:#ffffff; text-decoration:none;">
                    Details &amp; terms
                </a>
            </td>
        </tr>
    </table>

    <p style="margin:0; font-size:12px; color:#9a8f7d;">
        You asked to hear about Clavira offers. <a href="{{ $stopUrl }}" style="color:#b08d57;">Unsubscribe from all Clavira emails</a>
    </p>
@endcomponent
