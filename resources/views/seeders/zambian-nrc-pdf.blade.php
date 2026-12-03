<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Zambian National Registration Card - {{ $case->debtor_name }}</title>
    <style>
        @page { margin: 28px 34px; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 10px; color: #163019; margin: 0; line-height: 1.4; }
        .nrc-card {
            border: 2.5px solid #1b5e20;
            border-radius: 10px;
            background: #eef7ef;
            padding: 16px 18px;
            margin-bottom: 18px;
        }
        .nrc-header {
            background: #1b5e20;
            color: #ffffff;
            padding: 9px 14px;
            border-radius: 6px;
            margin-bottom: 14px;
        }
        .nrc-header h1 {
            font-size: 14px;
            margin: 0;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .nrc-header .sub {
            font-size: 9px;
            color: #c8e6c9;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            margin-top: 2px;
        }
        .nrc-number-box {
            background: #ffffff;
            border: 1.5px solid #2e7d32;
            border-radius: 4px;
            padding: 6px 10px;
            margin-bottom: 10px;
            display: inline-block;
        }
        .nrc-number-label {
            font-size: 7.5px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #2e7d32;
            font-weight: bold;
        }
        .nrc-number-val {
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 0.08em;
            color: #0d3b12;
        }
        table.fields { width: 100%; border-collapse: collapse; }
        table.fields td {
            padding: 4px 6px;
            border-bottom: 1px dashed #a5d6a7;
            vertical-align: top;
        }
        .lbl {
            width: 36%;
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #2e7d32;
            font-weight: bold;
        }
        .val { font-size: 10px; color: #0d2610; font-weight: bold; }
        .photo-wrap {
            width: 108px;
            border: 2px solid #1b5e20;
            border-radius: 6px;
            background: #ffffff;
            padding: 3px;
            text-align: center;
        }
        .photo { width: 98px; height: 112px; object-fit: cover; border-radius: 3px; }
        .citizen-tag {
            margin-top: 5px;
            background: #1b5e20;
            color: #ffffff;
            font-size: 7.5px;
            font-weight: bold;
            letter-spacing: 0.08em;
            padding: 2px 4px;
            border-radius: 3px;
            text-transform: uppercase;
        }
        .nrc-back {
            border: 2px solid #2e7d32;
            border-radius: 10px;
            background: #f5fbf6;
            padding: 14px 18px;
        }
        .stamp {
            display: inline-block;
            border: 1.5px solid #1b5e20;
            color: #1b5e20;
            padding: 3px 10px;
            border-radius: 4px;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }
        .footer { margin-top: 16px; border-top: 1px solid #c8e6c9; padding-top: 8px; font-size: 8px; color: #386641; }
    </style>
</head>
<body>
    @php
        $parts = preg_split('/\s+/', trim($case->debtor_name));
        $surname = strtoupper(count($parts) > 1 ? array_pop($parts) : $case->debtor_name);
        $otherNames = strtoupper(implode(' ', $parts) ?: $case->debtor_name);
        $nrcNumber = $case->debtor_national_id ?: '241893/10/1';
        $sex = $sex ?? 'M';
        $dob = $dob ?? '14/05/1996';
        $placeOfBirth = $placeOfBirth ?? 'LUSAKA, LUSAKA PROVINCE';
        $district = $district ?? 'LUSAKA';
        $issueDate = $issueDate ?? '18/07/2014';
    @endphp

    <div class="nrc-card">
        <div class="nrc-header">
            <table style="width: 100%;">
                <tr>
                    <td>
                        <h1>Republic of Zambia</h1>
                        <div class="sub">National Registration Card &middot; Green Citizen Card</div>
                    </td>
                    <td style="text-align: right; vertical-align: middle;">
                        <span style="background: #ff9800; color: #163019; padding: 3px 8px; border-radius: 3px; font-weight: bold; font-size: 8px; letter-spacing: 0.06em;">ZAMBIA</span>
                    </td>
                </tr>
            </table>
        </div>

        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 124px; vertical-align: top;">
                    <div class="photo-wrap">
                        @if (! empty($photoDataUri))
                            <img src="{{ $photoDataUri }}" alt="Holder Portrait" class="photo">
                        @else
                            <div style="width: 98px; height: 112px; background: #c8e6c9; line-height: 112px; font-weight: bold; color: #1b5e20;">PHOTO</div>
                        @endif
                        <div class="citizen-tag">Citizen &middot; Green NRC</div>
                    </div>
                </td>
                <td style="vertical-align: top; padding-left: 10px;">
                    <div class="nrc-number-box">
                        <div class="nrc-number-label">N.R.C. Number (6 / 2 / 1 Format)</div>
                        <div class="nrc-number-val">{{ $nrcNumber }}</div>
                    </div>

                    <table class="fields">
                        <tr><td class="lbl">Surname</td><td class="val">{{ $surname }}</td></tr>
                        <tr><td class="lbl">Other Names</td><td class="val">{{ $otherNames }}</td></tr>
                        <tr><td class="lbl">Date of Birth</td><td class="val">{{ $dob }}</td></tr>
                        <tr><td class="lbl">Sex</td><td class="val">{{ $sex === 'F' ? 'FEMALE (F)' : 'MALE (M)' }}</td></tr>
                        <tr><td class="lbl">Place of Birth</td><td class="val">{{ strtoupper($placeOfBirth) }}</td></tr>
                        <tr><td class="lbl">Registration District</td><td class="val">{{ strtoupper($district) }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <div class="nrc-back">
        <table class="fields">
            <tr><td class="lbl">Date of Registration / Issue</td><td class="val">{{ $issueDate }}</td></tr>
            <tr><td class="lbl">Residential Address</td><td class="val">{{ strtoupper($case->debtor_address ?: 'LUSAKA, ZAMBIA') }}</td></tr>
            <tr><td class="lbl">Issuing Authority</td><td class="val">DEPARTMENT OF NATIONAL REGISTRATION, PASSPORT &amp; CITIZENSHIP (MINISTRY OF HOME AFFAIRS)</td></tr>
            <tr><td class="lbl">Client Loan Reference</td><td class="val">{{ $case->reference }} &middot; {{ $client?->name }}</td></tr>
        </table>
        <div style="margin-top: 14px; text-align: right;">
            <span class="stamp">Verified Zambian NRC Copy On File</span>
        </div>
    </div>

    <div class="footer">
        Sample Zambian National Registration Card (NRC) KYC Record &middot; {{ $case->debtor_name }} ({{ $nrcNumber }}) &middot; Falcon Debt Managers
    </div>
</body>
</html>
