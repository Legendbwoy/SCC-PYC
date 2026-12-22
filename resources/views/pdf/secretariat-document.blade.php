<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $document->reference }} — {{ $document->title }}</title>
    <style>
        @page { margin: 26px 34px; }
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 11px; line-height: 1.55; margin: 0; position: relative; }
        /* Page 1 Header (normal flow at top -> appears ONLY on Page 1) */
        .lh-header-wrap { margin-bottom: 14px; }
        .lh-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .lh-table td { border: none; padding: 0; vertical-align: middle; }
        .logo-cell { width: 72px; }
        .logo-img { width: 64px; height: 64px; border-radius: 50%; }
        .lh-titles { text-align: center; }
        .lh-line1 { font-size: 15px; font-weight: bold; color: #0F2D59; letter-spacing: 0.4px; margin: 0; }
        .lh-line2 { font-size: 15px; font-weight: bold; color: #0F2D59; letter-spacing: 0.4px; margin: 1px 0 0 0; }
        .lh-loc { font-size: 12px; font-weight: bold; color: #D99B16; letter-spacing: 1px; margin: 3px 0 0 0; }
        .rule-navy { height: 4px; background: #0F2D59; width: 100%; }
        .rule-gold { height: 2.5px; background: #D99B16; width: 100%; margin-top: 2px; }

        /* Page 1 Watermark (absolute inside Page 1 flow -> appears behind Page 1 only) */
        .page1-watermark {
            position: absolute;
            top: 225px;
            left: 50%;
            margin-left: -170px;
            width: 340px;
            opacity: 0.08;
            z-index: -1;
        }

        .meta-bar { margin: 10px 0 14px 0; padding: 8px 12px; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 9.5px; }
        .meta-bar table { width: 100%; border-collapse: collapse; }
        .meta-bar td { padding: 2px 4px; vertical-align: top; }
        .doc-title { font-size: 14px; font-weight: bold; color: #0F2D59; margin: 10px 0 10px 0; text-transform: uppercase; border-bottom: 1px solid #cbd5e1; padding-bottom: 5px; }
        .body-content { font-size: 11px; color: #1e293b; }
        .body-content h1, .body-content h2, .body-content h3 { color: #0F2D59; margin-top: 12px; margin-bottom: 4px; }
        .body-content ul, .body-content ol { padding-left: 20px; }
        .body-content blockquote { border-left: 3px solid #D99B16; padding-left: 10px; color: #475569; margin: 8px 0; }
        .signature-block { margin-top: 28px; page-break-inside: avoid; }
        .sig-line { width: 230px; border-top: 1px solid #0F2D59; padding-top: 5px; font-size: 10px; font-weight: bold; color: #0F2D59; }

        /* Last Page Footer (normal flow at end -> appears ONLY on Last Page) */
        .lh-footer-wrap { margin-top: 30px; page-break-inside: avoid; }
        .footer-rule-gold { height: 2px; background: #D99B16; width: 100%; margin-bottom: 8px; }
        .footer-text { text-align: center; font-size: 10px; line-height: 1.45; }
        .footer-motto { font-weight: bold; color: #D99B16; font-size: 10.5px; margin: 0; }
        .footer-email { color: #0F2D59; font-weight: bold; margin: 2px 0 0 0; }
        .footer-loc { color: #0f172a; font-weight: bold; margin: 2px 0 0 0; }
    </style>
</head>
<body>
    @if(!empty($letterhead['watermark_enabled']) && !empty($letterhead['watermark_image_data_uri']))
        <img src="{{ $letterhead['watermark_image_data_uri'] }}" alt="" class="page1-watermark">
    @endif

    <!-- Page 1 Header -->
    <div class="lh-header-wrap">
        @if(!empty($letterhead['header_image_data_uri']))
            <img src="{{ $letterhead['header_image_data_uri'] }}" alt="Official Letterhead" style="width: 100%; height: auto; display: block;">
        @else
            <table class="lh-table">
                <tr>
                    @if(!empty($letterhead['logo_data_uri']))
                        <td class="logo-cell">
                            <img src="{{ $letterhead['logo_data_uri'] }}" alt="CYC Crest" class="logo-img">
                        </td>
                    @endif
                    <td class="lh-titles">
                        <p class="lh-line1">{{ $letterhead['header_line1'] }}</p>
                        <p class="lh-line2">{{ $letterhead['header_line2'] }}</p>
                        <p class="lh-loc">{{ $letterhead['location_tag'] }}</p>
                    </td>
                </tr>
            </table>
            <div class="rule-navy"></div>
            <div class="rule-gold"></div>
        @endif
    </div>

    <div class="meta-bar">
        <table>
            <tr>
                <td><strong>Reference:</strong> {{ $document->reference }}</td>
                <td style="text-align: right;"><strong>Date:</strong> {{ ($document->document_date ?? $document->created_at)?->format('d F Y') }}</td>
            </tr>
            <tr>
                <td><strong>Document Type:</strong> {{ $document->typeLabel() }}</td>
                <td style="text-align: right;"><strong>Status:</strong> {{ strtoupper($document->status) }}</td>
            </tr>
            @if($document->doc_type === 'minutes' && !empty($document->venue))
                <tr>
                    <td colspan="2"><strong>Venue:</strong> {{ $document->venue }}</td>
                </tr>
            @endif
            @if($document->doc_type === 'minutes' && !empty($document->attendees_summary))
                <tr>
                    <td colspan="2"><strong>Attendance / Quorum:</strong> {{ $document->attendees_summary }}</td>
                </tr>
            @endif
            @if($document->doc_type === 'letter' && !empty($document->recipient_label))
                <tr>
                    <td colspan="2"><strong>Addressed To:</strong> {{ $document->recipient_label }}</td>
                </tr>
            @endif
        </table>
    </div>

    <div class="doc-title">{{ $document->title }}</div>

    <div class="body-content">
        {!! $document->body_html !!}
    </div>

    <div class="signature-block">
        <div class="sig-line">
            {{ $document->publisher?->name ?? $document->creator?->name ?? 'General Secretary' }}<br>
            <span style="font-weight: normal; color: #475569;">{{ $letterhead['signatory'] }}</span>
        </div>
    </div>

    <!-- Last Page Footer -->
    <div class="lh-footer-wrap">
        @if(!empty($letterhead['footer_image_data_uri']))
            <img src="{{ $letterhead['footer_image_data_uri'] }}" alt="Letterhead Footer" style="width: 100%; height: auto; display: block;">
        @else
            <div class="footer-rule-gold"></div>
            <div class="footer-text">
                <p class="footer-motto">{{ $letterhead['motto'] }}</p>
                @if(!empty($letterhead['email']))
                    <p class="footer-email">Email: {{ $letterhead['email'] }}</p>
                @endif
                @if(!empty($letterhead['location']))
                    <p class="footer-loc">Location: {{ $letterhead['location'] }}</p>
                @endif
            </div>
        @endif
    </div>
</body>
</html>
