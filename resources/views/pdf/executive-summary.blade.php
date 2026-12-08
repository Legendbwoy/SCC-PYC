<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $branding['organization_name'] ?? 'St. Cecilia Catholic Church — Church Youth Council' }} — Executive Summary</title>
    <style>
        @page {
            margin: 38px 38px 46px 38px;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #1e293b;
            font-size: 9.6px;
            line-height: 1.48;
            margin: 0;
            padding: 0;
        }
        .running-footer {
            position: fixed;
            bottom: -30px;
            left: 0;
            right: 0;
            height: 22px;
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
            font-size: 8px;
            color: #64748b;
        }
        .footer-table {
            width: 100%;
            border-collapse: collapse;
        }
        .footer-table td {
            border: none;
            padding: 0;
        }
        .page-number:after {
            content: counter(page);
        }
        .inner-header {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #0F2D59;
            border-radius: 6px;
            padding: 6px 10px;
            margin-bottom: 12px;
        }
        .inner-header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .inner-header-table td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }
        .mini-crest {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #ffffff;
        }
        .masthead {
            background-color: #0F2D59;
            color: #ffffff;
            padding: 22px 24px;
            border-radius: 12px;
            border-bottom: 5px solid #F5C542;
            margin-bottom: 16px;
        }
        .masthead-table {
            width: 100%;
            border-collapse: collapse;
        }
        .masthead-table td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }
        .crest-wrap {
            width: 88px;
        }
        .crest-img {
            width: 74px;
            height: 74px;
            border-radius: 50%;
            background-color: #ffffff;
            padding: 3px;
        }
        .doc-badge {
            display: inline-block;
            background-color: #F5C542;
            color: #081F3F;
            font-size: 8.2px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 3px 10px;
            border-radius: 999px;
            margin-bottom: 5px;
        }
        .masthead-title {
            font-size: 16.5px;
            font-weight: bold;
            color: #ffffff;
            margin: 0 0 4px 0;
            line-height: 1.24;
        }
        .masthead-org {
            font-size: 11px;
            font-weight: bold;
            color: #bae6fd;
            margin: 0 0 3px 0;
        }
        .masthead-motto {
            font-size: 9.2px;
            color: #fde68a;
            margin: 0;
            letter-spacing: 0.3px;
        }
        h2.section-title {
            font-size: 11.5px;
            font-weight: bold;
            color: #0F2D59;
            margin: 13px 0 6px 0;
            padding-bottom: 3.5px;
            border-bottom: 2px solid #0F2D59;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        p {
            margin: 0 0 6px 0;
            text-align: justify;
        }
        ul {
            margin: 2px 0 6px 0;
            padding-left: 15px;
        }
        li {
            margin-bottom: 3px;
        }
        .kpi-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 7px 0;
            margin: 8px -7px 10px -7px;
        }
        .kpi-card {
            width: 25%;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-top: 3px solid #0F2D59;
            border-radius: 8px;
            padding: 8px 9px;
            vertical-align: top;
        }
        .kpi-card-gold {
            border-top-color: #d97706;
            background-color: #fffbeb;
        }
        .kpi-card-green {
            border-top-color: #059669;
            background-color: #ecfdf5;
        }
        .kpi-card-blue {
            border-top-color: #1E549F;
            background-color: #f0f9ff;
        }
        .kpi-heading {
            font-size: 9.2px;
            font-weight: bold;
            color: #0F2D59;
            margin: 0 0 3px 0;
            text-align: left;
        }
        .kpi-body {
            font-size: 8.3px;
            color: #475569;
            margin: 0;
            line-height: 1.38;
            text-align: left;
        }
        .two-col {
            width: 100%;
            border-collapse: separate;
            border-spacing: 9px 6px;
            margin: 2px -9px;
        }
        .panel {
            width: 50%;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 9px 11px;
            vertical-align: top;
        }
        .panel-navy {
            background-color: #f8fafc;
            border-left: 3.5px solid #0F2D59;
        }
        .panel-gold {
            background-color: #fffdf5;
            border-left: 3.5px solid #F5C542;
        }
        .panel-title {
            font-size: 9.6px;
            font-weight: bold;
            color: #0F2D59;
            margin: 0 0 4px 0;
            text-align: left;
        }
        table.gov-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
            margin-bottom: 8px;
        }
        table.gov-table th {
            background-color: #0F2D59;
            color: #ffffff;
            font-size: 8.2px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            padding: 5px 7px;
            text-align: left;
            border: 1px solid #0F2D59;
        }
        table.gov-table td {
            padding: 4.5px 7px;
            border: 1px solid #cbd5e1;
            font-size: 8.2px;
            vertical-align: top;
            line-height: 1.35;
        }
        table.gov-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .role-badge {
            font-weight: bold;
            color: #0F2D59;
        }
        .callout-box {
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            border-left: 4px solid #1E549F;
            border-radius: 8px;
            padding: 9px 12px;
            margin-top: 10px;
        }
        .callout-title {
            font-size: 9.4px;
            font-weight: bold;
            color: #0F2D59;
            margin: 0 0 3px 0;
            text-align: left;
        }
        .ministry-pill {
            display: inline-block;
            background-color: #e0f2fe;
            color: #0F2D59;
            font-size: 8px;
            font-weight: bold;
            padding: 2.5px 7px;
            border-radius: 999px;
            margin: 2px 3px 2px 0;
        }
        .page-break {
            page-break-before: always;
        }
        .signoff-box {
            margin-top: 8px;
            background-color: #0F2D59;
            color: #ffffff;
            border-radius: 9px;
            padding: 10px 14px;
            border-bottom: 3.5px solid #F5C542;
        }
    </style>
</head>
<body>

    <div class="running-footer">
        <table class="footer-table">
            <tr>
                <td><strong>{{ $branding['organization_name'] ?? 'St. Cecilia Catholic Church — Church Youth Council (SCC-CYC)' }}</strong> &bull; Executive Summary &amp; Governance Overview</td>
                <td style="text-align: right;">Prepared {{ $preparedDate }} &bull; Page <span class="page-number"></span></td>
            </tr>
        </table>
    </div>

    <!-- ==================== PAGE 1: MASTHEAD, VISION & PUBLIC PRESENCE ==================== -->
    <div class="masthead">
        <table class="masthead-table">
            <tr>
                <td class="crest-wrap">
                    @if(!empty($branding['logo_data_uri']))
                        <img src="{{ $branding['logo_data_uri'] }}" alt="St. Cecilia Catholic Church Youth Council Crest" class="crest-img">
                    @endif
                </td>
                <td>
                    <span class="doc-badge">Official Executive Summary</span>
                    <p class="masthead-title">Digital Governance, Membership &amp; Financial Stewardship Platform</p>
                    <p class="masthead-org">{{ $branding['organization_name'] ?? 'St. Cecilia Catholic Church — Church Youth Council (Fafraha, Accra)' }}</p>
                    <p class="masthead-motto">{{ $branding['tagline'] ?? 'Faith · Service · Leadership' }} &mdash; &ldquo;Catholic Youth! Action in Christ!&rdquo;</p>
                </td>
            </tr>
        </table>
    </div>

    <h2 class="section-title" style="margin-top: 2px;">1. Executive Vision &amp; Strategic Purpose</h2>
    <p>
        The <strong>{{ $branding['organization_name'] ?? 'St. Cecilia Catholic Church — Church Youth Council' }} ({{ $branding['short_name'] ?? 'SCC-CYC' }})</strong> platform is a purpose-built church governance, membership administration, financial stewardship, event coordination, and pastoral communications system. Designed around the real operational life of St. Cecilia Youth Council in Fafraha, it replaces fragmented spreadsheets and manual paper records with a single, transparent, auditable, and member-friendly digital platform.
    </p>
    <p>
        Every workflow upholds Catholic church stewardship principles: <strong>accurate youth records, constitutional separation of duties, dual officer financial verification, immutable accounting books, member self-service transparency, and strict personal data protection</strong>.
    </p>

    <table class="kpi-grid">
        <tr>
            <td class="kpi-card kpi-card-blue">
                <p class="kpi-heading">Unified Youth Register</p>
                <p class="kpi-body">Aligned with all 28 St. Cecilia Google Form registration fields, sacraments, ministries, talents &amp; official member IDs.</p>
            </td>
            <td class="kpi-card kpi-card-green">
                <p class="kpi-heading">Transparent Finance</p>
                <p class="kpi-body">Paystack Mobile Money &amp; Card checkout, dual-verified cash collections, instant receipts &amp; balanced ledger accounting.</p>
            </td>
            <td class="kpi-card kpi-card-gold">
                <p class="kpi-heading">7-Role Demarcation</p>
                <p class="kpi-body">Clear separation between Executive Officers, Finance Stewards, General Secretary, Auditor &amp; Youth Members.</p>
            </td>
            <td class="kpi-card">
                <p class="kpi-heading">Enterprise Security</p>
                <p class="kpi-body">OWASP-aligned cyber defense, mandatory Officer 2FA, zero secret/version exposure &amp; permanent audit logs.</p>
            </td>
        </tr>
    </table>

    <h2 class="section-title">2. Public Church Presence, Know Your Executives (KYE) &amp; Media Showcase</h2>
    <table class="two-col">
        <tr>
            <td class="panel panel-navy">
                <p class="panel-title">Official Church Youth Landing Experience</p>
                <ul>
                    <li><strong>Welcoming Church Showcase:</strong> Presents the Church Youth Council mission, motto, upcoming retreats, Bible studies, and general youth meetings in the official St. Cecilia royal-navy and gold identity with the official Church Youth Council crest.</li>
                    <li><strong>Know Your Executives (KYE):</strong> Public leadership showcase displaying the Church Youth Chaplain and Executive Council Officers with official portraits, portfolios, council tenure, and pastoral biographies—managed directly from the administration console.</li>
                </ul>
            </td>
            <td class="panel panel-gold">
                <p class="panel-title">Event Gallery &amp; Church Visual Branding</p>
                <ul>
                    <li><strong>Church &amp; Event Photo Galleries:</strong> Curated photo albums capturing youth retreats, liturgical celebrations, outreach, and sports fellowships, with featured highlights showcased on the public homepage.</li>
                    <li><strong>Configurable Visual Identity:</strong> Authorized administrators can update the church crest, homepage hero photography, sign-in backdrop, event cover flyers, executive portraits, and member profile photos without technical intervention.</li>
                </ul>
            </td>
        </tr>
    </table>

    <div class="callout-box">
        <p class="callout-title">Key Pastoral &amp; Administrative Impact for St. Cecilia Church</p>
        <p style="margin: 0; font-size: 8.8px; color: #334155;">
            <strong>1) Complete Continuity Across Council Handovers:</strong> Institutional memory—membership history, sacramental records, financial ledgers, receipts, and event archives—remains intact across executive tenures.
            &nbsp;&bull;&nbsp;
            <strong>2) Member Trust &amp; Participation:</strong> Every youth member can verify their own dues balance and download official church-crested receipts anytime from their phone.
            &nbsp;&bull;&nbsp;
            <strong>3) Audit-Ready Accountability:</strong> The Church Chaplain, Pastoral Council, and Auditor have verifiable, tamper-proof financial statements at any moment.
        </p>
    </div>

    <!-- ==================== PAGE 2: MEMBERSHIP, GOOGLE FORM INTEGRATION & MEMBER PORTAL ==================== -->
    <div class="page-break"></div>

    <div class="inner-header">
        <table class="inner-header-table">
            <tr>
                <td style="width: 32px;">
                    @if(!empty($branding['logo_data_uri']))
                        <img src="{{ $branding['logo_data_uri'] }}" class="mini-crest" alt="Logo">
                    @endif
                </td>
                <td><strong style="color: #0F2D59; font-size: 9px;">ST. CECILIA CATHOLIC CHURCH — Church Youth Council</strong> <span style="color: #64748b; font-size: 8.5px;">&bull; Membership &amp; Member Portal</span></td>
                <td style="text-align: right; font-size: 8px; color: #1E549F; font-weight: bold;">FAITH &middot; SERVICE &middot; LEADERSHIP</td>
            </tr>
        </table>
    </div>

    <h2 class="section-title" style="margin-top: 2px;">3. Membership Register &amp; Google Form Data Integration</h2>
    <p>
        Rather than allowing unverified strangers to self-register into internal church systems, SCC-CYC enforces a structured, Secretary-reviewed onboarding pipeline aligned directly with the Church's live Google Form registration workflow:
    </p>
    <ul>
        <li><strong>Complete 28-Field Church Profile Alignment:</strong> Captures Full Name, Preferred Name to Be Called, Gender, Birthday (safely preserving birth month and day for birthday wishes even when birth year is omitted), Marital Status, Standardized Ghana/International Phone &amp; WhatsApp Numbers, Email Address, Residential Area, Current Educational/Employment Status, School/Institution/Workplace, Course/Programme/Occupation, Length of Church Membership, Sacraments Received (<em>Baptism, First Holy Communion, Confirmation</em>), Skills &amp; Talents, Participation Frequency &amp; Challenges, Preferred Youth Activities, Announcement Channel Preferences, Official WhatsApp Group Status, and Direct Feedback to Youth Leadership.</li>
        <li><strong>Live Spreadsheet Synchronization &amp; Direct CSV Import:</strong> Supports both scheduled/on-demand Google Sheet synchronization and direct CSV file uploads from the St. Cecilia registration sheet—preserving existing Youth IDs alongside official sequential Council Member Numbers while automatically preventing duplicate imports on repeat runs.</li>
        <li><strong>Intelligent Duplicate Flagging &amp; Secretary Review:</strong> Automatically detects potential duplicate submissions across phone, email, or full name and flags them for human verification by the General Secretary before approval or rejection.</li>
        <li><strong>Automatic Portal Account &amp; Temporary Password Provisioning:</strong> Upon onboarding or Secretary approval, the system automatically creates the member's Portal Account with a secure generated temporary password, sends their sign-in details (Email, Phone Number, or Member Number) via available <strong>SMS and/or Email</strong>, and enforces a <strong>mandatory password change upon first sign-in</strong>.</li>
    </ul>

    <div class="callout-box" style="margin-top: 6px; margin-bottom: 10px;">
        <p class="callout-title">Active St. Cecilia Youth Ministries &amp; Societies Mapped in the Register</p>
        <div>
            <span class="ministry-pill">Media &amp; Communications</span>
            <span class="ministry-pill">Youth Choir &amp; Liturgical Music</span>
            <span class="ministry-pill">Lectors &amp; Lay Readers</span>
            <span class="ministry-pill">Youth Ushers &amp; Hospitality</span>
            <span class="ministry-pill">KNOLTA — Knights &amp; Ladies of the Altar</span>
            <span class="ministry-pill">Church Marshals</span>
            <span class="ministry-pill">CPC — Church Council / Committees</span>
            <span class="ministry-pill">CYC Sports &amp; Soccer Team</span>
            <span class="ministry-pill">Sunday School Teaching</span>
            <span class="ministry-pill">CYO — Catholic Youth Organization</span>
        </div>
    </div>

    <h2 class="section-title">4. Member Self-Service Portal Experience</h2>
    <p>
        Every activated youth member enjoys a clean, mobile-friendly personal portal strictly isolated to their own records:
    </p>
    <table class="two-col">
        <tr>
            <td class="panel panel-navy">
                <p class="panel-title">Personal Dashboard &amp; Official Member Card</p>
                <ul>
                    <li><strong>Digital Membership Card:</strong> Displays active membership status, official Council Member Number, Form Youth ID, joined date, portrait photo, and assigned church youth ministries.</li>
                    <li><strong>At-a-Glance Standing:</strong> Summarizes next upcoming youth event, current monthly dues standing, unread notifications, and recent payment/registration activity.</li>
                    <li><strong>Governed Full-Profile Updates:</strong> Members can submit updates across all onboarding fields (identity, sacraments, school/workplace, ministries, talents, contact &amp; portrait photo), which take effect on the official register only after Admin / Secretary review and approval.</li>
                </ul>
            </td>
            <td class="panel panel-gold">
                <p class="panel-title">Dues Transparency, Events &amp; Preferences</p>
                <ul>
                    <li><strong>Itemized Dues Statement:</strong> Full personal ledger showing total billed dues (GHS 10.00/month), campaign obligations, allocated payments, arrears due, and net balance.</li>
                    <li><strong>Instant Receipt Access:</strong> Anytime online preview, printing, and PDF download of every official receipt issued to the member.</li>
                    <li><strong>Events &amp; Communication Controls:</strong> One-click registration for church youth retreats and meetings, plus personal toggles for SMS, Email, and event announcements.</li>
                </ul>
            </td>
        </tr>
    </table>

    <!-- ==================== PAGE 3: FINANCE, PAYSTACK, RECEIPTS, ACCOUNTING & COMMUNICATIONS ==================== -->
    <div class="page-break"></div>

    <div class="inner-header">
        <table class="inner-header-table">
            <tr>
                <td style="width: 32px;">
                    @if(!empty($branding['logo_data_uri']))
                        <img src="{{ $branding['logo_data_uri'] }}" class="mini-crest" alt="Logo">
                    @endif
                </td>
                <td><strong style="color: #0F2D59; font-size: 9px;">ST. CECILIA CATHOLIC CHURCH — Church Youth Council</strong> <span style="color: #64748b; font-size: 8.5px;">&bull; Financial Stewardship, Accounting &amp; Communications</span></td>
                <td style="text-align: right; font-size: 8px; color: #1E549F; font-weight: bold;">TRANSPARENT STEWARDSHIP</td>
            </tr>
        </table>
    </div>

    <h2 class="section-title" style="margin-top: 2px;">5. Financial Stewardship, Paystack Checkout &amp; Official Receipts</h2>
    <table class="two-col">
        <tr>
            <td class="panel panel-navy">
                <p class="panel-title">Paystack Online Checkout (MoMo, Card &amp; Bank)</p>
                <ul>
                    <li><strong>Flexible Digital Contributions:</strong> Members pay monthly dues, arrears, selected campaign obligations, or multi-month advance dues online via <strong>Paystack</strong> using MTN Mobile Money, Telecel Cash, AT Money, Visa/Mastercard, or Bank Transfer.</li>
                    <li><strong>Strict Server-Side Verification:</strong> No payment is ever marked paid from browser redirects alone; every transaction is verified directly with Paystack (and confirmed via signed webhooks) for exact amount and Ghana Cedi currency match before posting.</li>
                    <li><strong>One-Click Checkout Recovery:</strong> Interrupted checkouts can be resumed or re-verified by the member or finance officers with one click.</li>
                </ul>
            </td>
            <td class="panel panel-gold">
                <p class="panel-title">Cash Maker-Checker &amp; Official Branded Receipts</p>
                <ul>
                    <li><strong>Dual-Verified Church Cash Collection:</strong> Physical cash collected after Mass or at meetings is recorded by the Financial Secretary or Treasurer and <em>must</em> be independently verified and approved by a second authorized officer before posting—self-approval is strictly blocked.</li>
                    <li><strong>Previewable &amp; Downloadable Official Receipts:</strong> Every verified payment automatically issues a permanent, sequentially numbered Official Receipt bearing the <strong>St. Cecilia Catholic Church Youth Council crest</strong>, itemized obligation breakdown, ledger journal reference, and verification code—both previewable online and downloadable as PDF.</li>
                </ul>
            </td>
        </tr>
    </table>

    <h2 class="section-title">6. Double-Entry Accounting, Expenses &amp; Audit Reporting</h2>
    <ul>
        <li><strong>Balanced Double-Entry General Ledger:</strong> Every verified online payment, approved cash collection, Paystack bank settlement (cleanly separating gross collections, gateway charges, and net bank deposits), dual-approved refund, and expense disbursement automatically posts balanced debit and credit entries across the Council's Chart of Accounts.</li>
        <li><strong>Immutable Financial Books &amp; Period Closing:</strong> Posted financial entries and official receipts can <strong>never be deleted or silently altered</strong>. Corrections occur exclusively through authorized accounting reversals that preserve a complete audit trail, alongside formal period-closing locks.</li>
        <li><strong>Dual-Authorized Council Expenses:</strong> Expense submissions require independent approval by a separate authorized officer (President or Treasurer) prior to disbursement.</li>
        <li><strong>Executive &amp; Auditor Reports (Branded PDF &amp; Excel CSV):</strong> Instant generation and export of the <em>Trial Balance, Income &amp; Expenditure Statement, Balance Sheet, Cash Book, Bank Book, Membership Register, Member Arrears Statement, and Expenses Register</em>.</li>
    </ul>

    <h2 class="section-title">7. Church Events, Pastoral Communications &amp; Occasion Messaging</h2>
    <ul>
        <li><strong>Youth Events &amp; Attendance Management:</strong> Complete coordination of retreats, Bible studies, general meetings, and rallies with event cover flyers, optional campaign contribution links, capacity limits, member registration, attendance roll-call, and event photo albums.</li>
        <li><strong>Governed SMS, Email &amp; In-App Communications Hub:</strong> Centralized broadcast console for youth announcements and event reminders using approved, versioned message templates, delivery tracking, and historical broadcast logs while honoring member communication preferences.</li>
        <li><strong>Automated Daily Birthday Greetings:</strong> Automatically dispatches warm St. Cecilia CYC birthday wishes via SMS and Email to active youth celebrants every morning at 7:00 AM (Accra time), recording annual delivery dates so no member receives duplicate messages in the same year.</li>
    </ul>

    <!-- ==================== PAGE 4: 7-ROLE DEMARCATION & OWASP CYBERSECURITY ==================== -->
    <div class="page-break"></div>

    <div class="inner-header">
        <table class="inner-header-table">
            <tr>
                <td style="width: 32px;">
                    @if(!empty($branding['logo_data_uri']))
                        <img src="{{ $branding['logo_data_uri'] }}" class="mini-crest" alt="Logo">
                    @endif
                </td>
                <td><strong style="color: #0F2D59; font-size: 9px;">ST. CECILIA CATHOLIC CHURCH — Church Youth Council</strong> <span style="color: #64748b; font-size: 8.5px;">&bull; Governance Matrix &amp; Cybersecurity Assurance</span></td>
                <td style="text-align: right; font-size: 8px; color: #1E549F; font-weight: bold;">GOVERNANCE &amp; SECURITY</td>
            </tr>
        </table>
    </div>

    <h2 class="section-title" style="margin-top: 2px;">8. Seven-Role Governance &amp; Segregation of Duties</h2>
    <p>
        Access across every menu, report, and action is strictly demarcated by role so each council officer operates solely within their constitutional mandate:
    </p>

    <table class="gov-table">
        <thead>
            <tr>
                <th style="width: 20%;">Council Role</th>
                <th style="width: 48%;">Authorized Mandate &amp; Capabilities</th>
                <th style="width: 32%;">Enforced Governance Guardrails</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><span class="role-badge">Super Administrator</span></td>
                <td>Manages officer accounts, role assignments, church identity &amp; branding settings, media library, KYE profiles, system health, and audit logs.</td>
                <td>Cannot self-approve financial entries or bypass accounting and maker-checker rules.</td>
            </tr>
            <tr>
                <td><span class="role-badge">PYC President</span></td>
                <td>Council oversight, independent approval of cash payments, expenses &amp; refunds, financial period closing, events, KYE, and church broadcasts.</td>
                <td>Cannot unilaterally record and self-approve the same cash or expense transaction.</td>
            </tr>
            <tr>
                <td><span class="role-badge">Treasurer</span></td>
                <td>Custodian of funds; records/approves cash collections (initiated by another officer), settlements, reconciliations, expenses, payouts &amp; reports.</td>
                <td>Maker-checker blocks approving any cash entry, refund, or expense initiated by oneself.</td>
            </tr>
            <tr>
                <td><span class="role-badge">Financial Secretary</span></td>
                <td>Manages monthly youth dues, contribution campaigns, obligation waivers/adjustments, cash recording, independent cash approval &amp; arrears.</td>
                <td>Cannot disburse expenses unilaterally or approve own recorded cash entries.</td>
            </tr>
            <tr>
                <td><span class="role-badge">General Secretary</span></td>
                <td>Manages Membership Register, Google Form sync &amp; CSV imports, duplicate review, member approvals/invitations, events, galleries, KYE &amp; notices.</td>
                <td>No access to post ledger entries, record cash, or approve financial disbursements.</td>
            </tr>
            <tr>
                <td><span class="role-badge">Auditor</span></td>
                <td>Independent read-only inspection across Membership, Payments, Ledger Journals, Reconciliations, Expenses, Reports (PDF/CSV) &amp; Audit Logs.</td>
                <td>Strictly read-only; zero ability to create, edit, approve, or delete any operational record.</td>
            </tr>
            <tr>
                <td><span class="role-badge">CYC Member</span></td>
                <td>Personal Member Portal: views own profile, dues statement, Paystack checkout, official receipts (preview &amp; PDF), events &amp; alert preferences.</td>
                <td>Strictly isolated to own personal records; zero access to executive screens or other members.</td>
            </tr>
        </tbody>
    </table>

    <h2 class="section-title">9. Cybersecurity, Data Privacy &amp; OWASP Protection Framework</h2>
    <p>
        The platform incorporates defense-in-depth security controls aligned with international <strong>OWASP Application Security</strong> standards to protect youth personal data, church funds, and officer accounts:
    </p>

    <table class="two-col">
        <tr>
            <td class="panel panel-navy">
                <p class="panel-title">Identity, Access &amp; Privacy Controls</p>
                <ul>
                    <li><strong>Mandatory Officer Two-Factor Authentication (2FA):</strong> All Executive Officers, Auditors, and Administrators must confirm TOTP Authenticator protection before accessing administrative portals.</li>
                    <li><strong>Brute-Force &amp; Abuse Throttling:</strong> Automated rate limiting protects sign-in, two-factor verification, invitation acceptance, payment checkout, and webhook endpoints.</li>
                    <li><strong>Zero Cross-Member Exposure:</strong> Strict ownership enforcement prevents any member from viewing or downloading another member's profile, statement, or receipt.</li>
                    <li><strong>Shared-Device Cache Prevention:</strong> Authenticated pages block browser caching so personal and financial screens remain protected after sign-out on shared devices.</li>
                </ul>
            </td>
            <td class="panel panel-gold">
                <p class="panel-title">Transaction, Application &amp; Secret Protection</p>
                <ul>
                    <li><strong>Zero Exposure of Secrets &amp; System Versions:</strong> Sensitive keys and recovery codes are encrypted or hashed at rest, masked on screen, redacted from audit logs, and all software/server version details are suppressed.</li>
                    <li><strong>Injection, Upload &amp; Redirect Defenses:</strong> Protects against database injection, cross-site scripting, cross-site request forgery, CSV formula injection, open redirects, and disguised file uploads.</li>
                    <li><strong>Isolated PDF &amp; Signed Webhook Verification:</strong> Document generation runs in an offline sandbox, and external payment/messaging callbacks require cryptographic signature verification.</li>
                    <li><strong>Permanent Governance Audit Trail:</strong> Every sensitive administrative, financial, and security action is recorded in append-only audit logs.</li>
                </ul>
            </td>
        </tr>
    </table>

    <div class="signoff-box">
        <p style="font-size: 9.8px; font-weight: bold; color: #F5C542; margin: 0 0 2px 0; text-align: left;">
            Operational Readiness &amp; Stewardship Assurance
        </p>
        <p style="font-size: 8.6px; color: #f1f5f9; margin: 0; text-align: left;">
            The {{ $branding['organization_name'] ?? 'St. Cecilia Catholic Church Church Youth Council' }} ({{ $branding['short_name'] ?? 'SCC-CYC' }}) platform is complete, verified across automated functional, accounting, and cybersecurity assurance suites, and ready for full church deployment.
        </p>
    </div>

</body>
</html>
