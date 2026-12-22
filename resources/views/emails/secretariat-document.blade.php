<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $document->title }}</title>
</head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <div style="max-width:660px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #cbd5e1;">
        <div style="background:#0F2D59;color:#ffffff;padding:20px 24px;border-bottom:4px solid #F5C542;">
            <p style="margin:0;font-size:11px;text-transform:uppercase;letter-spacing:1px;color:#F5C542;font-weight:bold;">
                {{ $letterhead['diocese'] ?? 'Catholic Archdiocese of Accra' }}
            </p>
            <h1 style="margin:4px 0 2px 0;font-size:18px;color:#ffffff;">
                {{ $letterhead['organization_name'] ?? 'St. Cecilia Catholic Church Youth Council' }}
            </h1>
            <p style="margin:0;font-size:12px;color:#bae6fd;">
                {{ $letterhead['subtitle'] ?? 'Office of the General Secretary' }}
            </p>
        </div>

        <div style="padding:22px 24px;">
            <p style="margin:0 0 10px 0;font-size:12px;color:#475569;">
                <strong>{{ $document->typeLabel() }}</strong> &bull; Ref: <strong>{{ $document->reference }}</strong>
                &bull; {{ ($document->document_date ?? $document->created_at)?->format('d M Y') }}
            </p>

            <h2 style="margin:0 0 14px 0;font-size:17px;color:#0F2D59;border-bottom:1px solid #e2e8f0;padding-bottom:8px;">
                {{ $document->title }}
            </h2>

            @if($document->doc_type === 'minutes' && (!empty($document->venue) || !empty($document->attendees_summary)))
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px;margin-bottom:14px;font-size:12px;color:#334155;">
                    @if(!empty($document->venue))
                        <div><strong>Venue:</strong> {{ $document->venue }}</div>
                    @endif
                    @if(!empty($document->attendees_summary))
                        <div style="margin-top:4px;"><strong>Attendance / Quorum:</strong> {{ $document->attendees_summary }}</div>
                    @endif
                </div>
            @endif

            @if($document->doc_type === 'letter' && !empty($document->recipient_label))
                <p style="font-size:12px;color:#334155;margin-bottom:12px;">
                    <strong>To:</strong> {{ $document->recipient_label }}
                </p>
            @endif

            <div style="font-size:13px;line-height:1.65;color:#1e293b;">
                {!! $document->body_html !!}
            </div>

            <div style="margin-top:24px;padding-top:14px;border-top:1px solid #e2e8f0;">
                <p style="margin:0;font-size:12px;font-weight:bold;color:#0F2D59;">
                    {{ $document->publisher?->name ?? $document->creator?->name ?? 'General Secretary' }}
                </p>
                <p style="margin:2px 0 0 0;font-size:11px;color:#64748b;">
                    {{ $letterhead['signatory'] ?? 'General Secretary, St. Cecilia CYC' }}
                </p>
            </div>

            <div style="margin-top:20px;text-align:center;">
                <a href="{{ route('secretariat.show', $document) }}"
                   style="display:inline-block;background:#0F2D59;color:#F5C542;text-decoration:none;font-weight:bold;font-size:12px;padding:10px 18px;border-radius:8px;">
                    Open in CYC Portal
                </a>
            </div>
        </div>

        <div style="background:#f8fafc;padding:12px 24px;border-top:1px solid #e2e8f0;font-size:11px;color:#64748b;text-align:center;">
            {{ $letterhead['footer'] ?? 'Official Secretariat Correspondence' }} &bull; PDF copy attached.
        </div>
    </div>
</body>
</html>
