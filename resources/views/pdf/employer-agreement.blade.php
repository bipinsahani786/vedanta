<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>School Recruitment Terms &amp; Commercial Acceptance - {{ $employerCode }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 82px 32px 50px 32px;
        }

        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 7.7pt;
            line-height: 1.33;
            color: #111827;
            margin: 0;
            padding: 0;
        }

        /* Fixed Background Watermark */
        .watermark {
            position: fixed;
            top: 29%;
            left: 22%;
            width: 56%;
            text-align: center;
            opacity: 0.06;
            z-index: -1000;
        }
        .watermark img {
            width: 280px;
            height: auto;
        }

        /* Fixed Top Header Bar (replicates brand banner across all 3 pages) */
        .page-header {
            position: fixed;
            top: -82px;
            left: -32px;
            right: -32px;
            height: 70px;
            background-color: #ffffff;
        }
        .header-left-band {
            position: absolute;
            top: 0;
            left: 0;
            width: 52%;
            height: 58px;
            background-color: #041d4a;
            border-bottom-right-radius: 32px;
        }
        .header-logo-wrap {
            position: absolute;
            top: 6px;
            left: 34px;
        }
        .header-logo-wrap img {
            height: 46px;
            width: auto;
        }
        .header-right-pill {
            position: absolute;
            top: 6px;
            right: 0;
            width: 68%;
            height: 44px;
            background-color: #020617;
            border: 4px solid #ffffff;
            border-right: none;
            border-top-left-radius: 26px;
            border-bottom-left-radius: 26px;
            text-align: center;
        }
        .header-brand-text {
            color: #ffffff;
            font-size: 14.5pt;
            font-weight: bold;
            padding-top: 10px;
            line-height: 1.15;
            letter-spacing: 0.2px;
        }

        /* Fixed Bottom Footer Bar */
        .page-footer {
            position: fixed;
            bottom: -50px;
            left: -32px;
            right: -32px;
            height: 44px;
        }
        .page-number-row {
            text-align: right;
            padding: 0 32px 3px 32px;
            font-size: 8pt;
            color: #1f2937;
        }
        .page-number-label:after {
            content: "Page " counter(page);
        }
        .footer-contact-bar {
            width: 100%;
            height: 26px;
            background-color: #041d4a;
            color: #ffffff;
            border-collapse: collapse;
        }
        .footer-contact-bar td {
            color: #ffffff;
            font-size: 8pt;
            text-align: center;
            vertical-align: middle;
            padding: 5px 8px;
        }
        .footer-sep {
            color: #93c5fd;
            padding: 0 6px;
        }
        .footer-icon {
            display: inline-block;
            vertical-align: middle;
            width: 11px;
            height: 11px;
            margin-right: 4px;
        }

        /* Page Break Container */
        .page-break {
            page-break-after: always;
        }

        /* Page 1 Title */
        .doc-title {
            text-align: center;
            font-size: 13.5pt;
            font-weight: bold;
            color: #041d4a;
            line-height: 1.22;
            margin: 0 0 5px 0;
            text-transform: uppercase;
        }
        .title-accent {
            width: 180px;
            height: 2px;
            background-color: #041d4a;
            margin: 0 auto 9px auto;
        }
        .title-accent-gold {
            width: 54px;
            height: 3px;
            background-color: #f59e0b;
            margin: -0.5px auto 0 auto;
        }

        /* Section Header Bar */
        .section-bar {
            width: 100%;
            border-collapse: collapse;
            margin: 7px 0 4px 0;
            page-break-after: avoid;
        }
        .section-num {
            width: 24px;
            background-color: #041d4a;
            color: #ffffff;
            font-weight: bold;
            font-size: 9pt;
            text-align: center;
            padding: 2.5px 4px;
        }
        .section-title {
            background-color: #d6e8f6;
            color: #041d4a;
            font-weight: bold;
            font-size: 8.8pt;
            padding: 2.5px 9px;
            text-transform: uppercase;
        }

        /* Tables */
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin: 3px 0 6px 0;
        }
        .details-table th,
        .details-table td {
            border: 1px solid #9ca3af;
            padding: 4px 8px;
            font-size: 8pt;
            text-align: left;
            vertical-align: middle;
        }
        .details-table th {
            width: 35%;
            background-color: #e6f0f8;
            color: #0f172a;
            font-weight: bold;
        }
        .details-table td {
            background-color: transparent;
            color: #111827;
            height: 11px;
        }

        .acceptance-table {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0 20px 0;
        }
        .acceptance-table th,
        .acceptance-table td {
            border: 1px solid #94a3b8;
            padding: 8.5px 12px;
            font-size: 8.8pt;
            text-align: left;
            vertical-align: middle;
        }
        .acceptance-table th {
            width: 38%;
            background-color: #e6f0f8;
            color: #041d4a;
            font-weight: bold;
        }
        .acceptance-table td {
            background-color: transparent;
            height: 18px;
        }

        p {
            margin: 0 0 4.2px 0;
            text-align: justify;
        }

        ul.clean-list {
            margin: 2px 0 5px 20px;
            padding: 0;
        }
        ul.clean-list li {
            margin: 0 0 2.5px 0;
            text-align: left;
        }

        .example-box {
            background-color: #e9f3fc;
            border: 1px solid #bfdbfe;
            border-radius: 4px;
            padding: 5.5px 9px;
            margin: 4px 0 6px 0;
            font-size: 7.7pt;
            line-height: 1.32;
        }

        .institution-note-box {
            background-color: #e9f3fc;
            border: 1px solid #bfdbfe;
            border-radius: 4px;
            padding: 6.5px 10px;
            margin-top: 6px;
            font-size: 7.8pt;
            line-height: 1.32;
        }
        .institution-note-title {
            font-size: 8.8pt;
            font-weight: bold;
            color: #041d4a;
            margin: 0 0 3px 0;
            text-transform: uppercase;
        }

        /* Page 3 Title & Signature Cards */
        .page3-title {
            font-size: 12.5pt;
            font-weight: bold;
            color: #041d4a;
            margin: 2px 0 6px 0;
            text-transform: uppercase;
        }
        .sign-cards-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 14px 0;
            margin: 4px -14px 0 -14px;
        }
        .sign-card-cell {
            width: 50%;
            border: 1.2px solid #1e3a5f;
            border-radius: 5px;
            padding: 0;
            vertical-align: top;
        }
        .sign-card-header {
            background-color: #041d4a;
            color: #ffffff;
            text-align: center;
            padding: 7px 10px;
        }
        .sign-card-header-title {
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 2px 0;
        }
        .sign-card-header-sub {
            font-size: 7.8pt;
            color: #e2e8f0;
            margin: 0;
        }
        .sign-space {
            height: 112px;
        }
        .sign-meta-fields {
            border-top: 1px solid #94a3b8;
            padding: 9px 14px 11px 14px;
            font-size: 8.5pt;
            color: #111827;
        }
        .sign-meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .sign-meta-table td {
            padding: 4.5px 0;
            vertical-align: bottom;
            font-size: 8.5pt;
        }
        .sign-meta-label {
            width: 74px;
            font-weight: normal;
        }
        .sign-meta-colon {
            width: 12px;
            text-align: center;
        }
        .sign-meta-line {
            border-bottom: 1px solid #64748b;
            height: 13px;
        }
        .stamp-space {
            height: 200px;
        }
    </style>
</head>
<body>
    @if(!empty($logoBase64))
        <div class="watermark">
            <img src="{{ $logoBase64 }}" alt="">
        </div>
    @endif

    <!-- Fixed Brand Header -->
    <div class="page-header">
        <div class="header-left-band">
            @if(!empty($logoBase64))
                <div class="header-logo-wrap">
                    <img src="{{ $logoBase64 }}" alt="">
                </div>
            @endif
        </div>
        <div class="header-right-pill">
            <div class="header-brand-text">Vedanta Placement Agency</div>
        </div>
    </div>

    <!-- Fixed Bottom Footer -->
    <div class="page-footer">
        <div class="page-number-row">
            <span class="page-number-label"></span>
        </div>
        <table class="footer-contact-bar">
            <tr>
                <td>
                    +91 7070938975
                    <span class="footer-sep">|</span>
                    info@vedantaplacementagency.in
                    <span class="footer-sep">|</span>
                    Patna, Bihar, India
                </td>
            </tr>
        </table>
    </div>

    <!-- ==================== PAGE 1 ==================== -->
    <div class="page-break">
        <div class="doc-title">
            SCHOOL RECRUITMENT TERMS &amp; COMMERCIAL<br>ACCEPTANCE
        </div>
        <div class="title-accent">
            <div class="title-accent-gold"></div>
        </div>

        <table class="section-bar">
            <tr>
                <td class="section-num">1.</td>
                <td class="section-title">SCHOOL / INSTITUTION DETAILS</td>
            </tr>
        </table>
        <table class="details-table">
            <tr>
                <th>School / Institution Name</th>
                <td></td>
            </tr>
            <tr>
                <th>School Address</th>
                <td></td>
            </tr>
            <tr>
                <th>Authorised POC</th>
                <td></td>
            </tr>
            <tr>
                <th>Designation</th>
                <td></td>
            </tr>
            <tr>
                <th>Mobile</th>
                <td></td>
            </tr>
            <tr>
                <th>Email</th>
                <td></td>
            </tr>
        </table>

        <table class="section-bar">
            <tr>
                <td class="section-num">2.</td>
                <td class="section-title">PURPOSE</td>
            </tr>
        </table>
        <p>This document records the School&rsquo;s acceptance of the recruitment process and commercial terms for recruitment support provided by Vedanta Placement Agency for teaching, academic, leadership, management and non-teaching positions.</p>

        <table class="section-bar">
            <tr>
                <td class="section-num">3.</td>
                <td class="section-title">RECRUITMENT SERVICES</td>
            </tr>
        </table>
        <ul class="clean-list">
            <li>Candidate sourcing and database screening.</li>
            <li>Initial screening and shortlisting as per the School&rsquo;s requirements.</li>
            <li>Candidate profile/CV submission.</li>
            <li>Interview scheduling, candidate coordination and follow-up.</li>
            <li>Selection and joining coordination.</li>
        </ul>

        <table class="section-bar">
            <tr>
                <td class="section-num">4.</td>
                <td class="section-title">PROFESSIONAL FEE &amp; PAYMENT TERMS</td>
            </tr>
        </table>
        <p>There is no upfront recruitment fee payable by the School.</p>
        <p>Upon successful joining of a candidate introduced by Vedanta Placement Agency, the following professional fee shall apply:</p>
        <p><strong>Teaching Staff:</strong> 50% of the candidate&rsquo;s one-month gross salary.</p>
        <p><strong>Management / Leadership / Non-Teaching Staff:</strong> 66.67% of the candidate&rsquo;s one-month gross salary.</p>
        <p><strong>15th-Day Payment:</strong> The applicable professional fee shall become due on the 15th-Day Payment from the candidate&rsquo;s date of joining. Where the School proposes to recover the amount from the candidate&rsquo;s payable salary/amount, such recovery shall be made only with the candidate&rsquo;s prior written authorisation and to the extent permitted by applicable law. The School shall remit the applicable fee directly to Vedanta Placement Agency on the due date.</p>
        <div class="example-box">
            <strong>Example:</strong> For a teacher joining at &#8377;50,000 gross monthly salary, the applicable 50% professional fee is &#8377;25,000, payable to Vedanta on the 15th-Day Payment from joining.
        </div>

        <table class="section-bar">
            <tr>
                <td class="section-num">5.</td>
                <td class="section-title">AGENCY-INTRODUCED CANDIDATE</td>
            </tr>
        </table>
        <p style="margin-bottom: 0;">Any candidate introduced or referred by Vedanta and subsequently selected and joined by the School shall be treated as an agency-introduced candidate for the applicable professional fee. If the School had already received or processed the same candidate before Vedanta&rsquo;s introduction, the School shall inform Vedanta promptly.</p>
    </div>

    <!-- ==================== PAGE 2 ==================== -->
    <div class="page-break">
        <table class="section-bar" style="margin-top: 0;">
            <tr>
                <td class="section-num">6.</td>
                <td class="section-title">CANDIDATE CONDUCT &amp; INDEPENDENT RESPONSIBILITY</td>
            </tr>
        </table>
        <p>Vedanta Placement Agency provides recruitment and coordination support and does not control the candidate&rsquo;s conduct, performance, attendance, discipline, personal decisions or actions after joining the School.</p>
        <p>The School shall independently verify the candidate&rsquo;s suitability, credentials, references and documents as part of its own selection process. Any misconduct, non-performance, absence, resignation, withdrawal, misrepresentation or any other act/omission by a candidate after introduction or joining shall be the responsibility of the candidate and/or the party legally responsible for that conduct. Vedanta shall not be liable for a candidate&rsquo;s independent acts or omissions, except to the extent directly caused by Vedanta&rsquo;s own proven negligence, wilful misconduct or breach of these terms.</p>
        <p>Vedanta may, where applicable, provide reasonable coordination or replacement support in accordance with the agreed replacement terms; however, replacement support shall not be treated as a guarantee of a candidate&rsquo;s future conduct or continued employment.</p>

        <table class="section-bar">
            <tr>
                <td class="section-num">7.</td>
                <td class="section-title">CANDIDATE CONSENT &amp; DOCUMENTATION</td>
            </tr>
        </table>
        <p>Where applicable, Vedanta shall separately obtain written consent/service documentation from the candidate. Any candidate-side arrangement is separate from this School acceptance and does not replace the School&rsquo;s payment obligation under these terms.</p>

        <table class="section-bar">
            <tr>
                <td class="section-num">8.</td>
                <td class="section-title">REPLACEMENT</td>
            </tr>
        </table>
        <p>Replacement support shall be available if the candidate leaves, resigns, withdraws, or is terminated by the School within 30 days from the candidate&rsquo;s date of joining, subject to the terms mutually agreed between the School and Vedanta Placement Agency. Replacement shall be provided once for the concerned position and shall not result in any additional professional fee, provided the School has complied with all payment obligations under these terms.</p>

        <table class="section-bar">
            <tr>
                <td class="section-num">9.</td>
                <td class="section-title">SCHOOL POC &amp; COORDINATION</td>
            </tr>
        </table>
        <p>The authorised POC mentioned above shall coordinate recruitment requirements, feedback, selection, joining and payment-related communication with Vedanta.</p>

        <table class="section-bar">
            <tr>
                <td class="section-num">10.</td>
                <td class="section-title">CONFIDENTIALITY</td>
            </tr>
        </table>
        <p>Both parties shall maintain reasonable confidentiality regarding non-public candidate information, recruitment discussions, salary details and other confidential information shared during the recruitment process.</p>

        <table class="section-bar">
            <tr>
                <td class="section-num">11.</td>
                <td class="section-title">TERM &amp; TERMINATION</td>
            </tr>
        </table>
        <p>These terms shall remain effective until terminated by either party through written communication. Any recruitment process already initiated, candidate already introduced, or professional fee already accrued before termination shall remain subject to these terms.</p>

        <table class="section-bar">
            <tr>
                <td class="section-num">12.</td>
                <td class="section-title">JURISDICTION</td>
            </tr>
        </table>
        <p>Any dispute arising out of or relating to these terms shall be subject to the exclusive jurisdiction of the competent courts at Patna, Bihar, India, subject to applicable law.</p>

        <table class="section-bar">
            <tr>
                <td class="section-num">13.</td>
                <td class="section-title">SCHOOL ACCEPTANCE &amp; AUTHORISATION</td>
            </tr>
        </table>
        <p>By signing below, the authorised representative confirms that the School has reviewed, understood and accepted these recruitment terms and authorises the designated POC to coordinate recruitment activities with Vedanta Placement Agency.</p>

        <div class="institution-note-box">
            <div class="institution-note-title">FOR THE SCHOOL / INSTITUTION</div>
            <p style="margin-bottom: 0; text-align: left;">This document records the School&rsquo;s acceptance of the stated recruitment terms and should be executed by an authorised representative of the School.</p>
        </div>
    </div>

    <!-- ==================== PAGE 3 ==================== -->
    <div>
        <div class="page3-title">SCHOOL ACCEPTANCE &amp; AUTHORISATION</div>
        <p style="text-align: left; margin-bottom: 10px;">
            By signing below, the School/Institution confirms that it has read, understood and agreed to all the terms and conditions of this Recruitment Facilitation Agreement with Vedanta Placement Agency.
        </p>

        <table class="acceptance-table">
            <tr>
                <th>School / Institution Name</th>
                <td></td>
            </tr>
            <tr>
                <th>Authorised Representative / POC</th>
                <td></td>
            </tr>
            <tr>
                <th>Designation</th>
                <td></td>
            </tr>
            <tr>
                <th>Mobile Number</th>
                <td></td>
            </tr>
            <tr>
                <th>Email Address</th>
                <td></td>
            </tr>
            <tr>
                <th>Correspondence Address</th>
                <td></td>
            </tr>
            <tr>
                <th>Date of Acceptance</th>
                <td></td>
            </tr>
        </table>

        <table class="sign-cards-table">
            <tr>
                <td class="sign-card-cell">
                    <div class="sign-card-header">
                        <div class="sign-card-header-title">AUTHORISED SIGNATURE</div>
                        <div class="sign-card-header-sub">(On behalf of School / Institution)</div>
                    </div>
                    <div class="sign-space"></div>
                    <div class="sign-meta-fields">
                        <table class="sign-meta-table">
                            <tr>
                                <td class="sign-meta-label">Name</td>
                                <td class="sign-meta-colon">:</td>
                                <td class="sign-meta-line"></td>
                            </tr>
                            <tr>
                                <td class="sign-meta-label">Designation</td>
                                <td class="sign-meta-colon">:</td>
                                <td class="sign-meta-line"></td>
                            </tr>
                            <tr>
                                <td class="sign-meta-label">Date</td>
                                <td class="sign-meta-colon">:</td>
                                <td class="sign-meta-line"></td>
                            </tr>
                        </table>
                    </div>
                </td>
                <td class="sign-card-cell">
                    <div class="sign-card-header">
                        <div class="sign-card-header-title">SCHOOL STAMP / SEAL</div>
                        <div class="sign-card-header-sub">(Official Stamp of School / Institution)</div>
                    </div>
                    <div class="stamp-space"></div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
