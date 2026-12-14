<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Service Charge Invoice INV-SC-{{ str_pad($invoice->id, 5, '0', STR_PAD_LEFT) }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; margin: 0; padding: 22px; color: #1f2937; font-size: 13px; }
        .watermark { position: absolute; top: 30%; left: 20%; opacity: 0.06; z-index: -1; width: 400px; }
        .header { text-align: center; margin-bottom: 28px; border-bottom: 2px solid #031b4e; padding-bottom: 16px; }
        .header img.logo { width: 140px; margin-bottom: 8px; }
        .header h1 { margin: 0; color: #031b4e; font-size: 24px; letter-spacing: 0.5px; }
        .header p { margin: 4px 0 0 0; color: #4b5563; font-size: 12px; }
        .details-box { width: 100%; margin-bottom: 24px; border-collapse: collapse; }
        .details-box td { vertical-align: top; width: 50%; padding-right: 12px; }
        h3 { color: #031b4e; border-bottom: 1px solid #d1d5db; padding-bottom: 5px; margin: 0 0 8px 0; font-size: 14px; }
        p { margin: 3px 0; line-height: 1.45; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-weight: bold; font-size: 11px; text-transform: uppercase; }
        .badge-paid { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
        .badge-pending { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
        .badge-overdue { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .invoice-table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        .invoice-table th, .invoice-table td { border: 1px solid #d1d5db; padding: 10px 12px; text-align: left; }
        .invoice-table th { background-color: #f3f4f6; color: #031b4e; font-size: 12px; text-transform: uppercase; }
        .invoice-table .amount-col { text-align: right; white-space: nowrap; }
        .late-row td { color: #b91c1c; background-color: #fef2f2; }
        .discount-row td { color: #047857; background-color: #ecfdf5; }
        .total-row td { font-weight: bold; background-color: #f8fafc; font-size: 14px; color: #031b4e; }
        .footer { margin-top: 42px; text-align: center; font-size: 11px; color: #6b7280; border-top: 1px solid #d1d5db; padding-top: 16px; }
    </style>
</head>
<body>
    @php
        $candidate = $user ?? $invoice->candidate;
        $invCode = 'INV-SC-' . str_pad($invoice->id, 5, '0', STR_PAD_LEFT);
        $baseAmount = (float) ($invoice->amount ?? 0);
        $lateFee = (float) ($invoice->late_fee ?? 0);
        $discount = (float) ($invoice->discount_amount ?? 0);
        $netAmount = max(0, ($baseAmount + $lateFee) - $discount);
        $isPaid = $invoice->status === 'paid';
        $isOverdue = $invoice->status === 'overdue';
        $statusLabel = $isPaid ? 'Paid' : ($isOverdue ? 'Overdue (Unpaid)' : 'Pending Payment');
        $badgeClass = $isPaid ? 'badge-paid' : ($isOverdue ? 'badge-overdue' : 'badge-pending');
        $jobDesc = $invoice->description
            ?: ($invoice->jobApplication?->jobPost?->title
                ? 'Placement Service Charge — ' . $invoice->jobApplication->jobPost->title
                : 'Placement Service Charge');
        $paidTxn = $invoice->payment_transaction;
    @endphp

    @if(file_exists(public_path('images/logo.png')))
        <img src="{{ public_path('images/logo.png') }}" class="watermark" alt="Vedanta Watermark">
    @endif

    <div class="header">
        @if(file_exists(public_path('images/logo.png')))
            <img src="{{ public_path('images/logo.png') }}" class="logo" alt="Vedanta Logo">
        @endif
        <h1>SERVICE CHARGE INVOICE</h1>
        <p>Vedanta Placement Agency — Official Billing Statement</p>
    </div>

    <table class="details-box">
        <tr>
            <td>
                <h3>Invoice To:</h3>
                <p><strong>Name:</strong> {{ $candidate?->name ?? 'N/A' }}</p>
                @if($candidate?->profile && $candidate->profile->vpa_id)
                    <p><strong>Candidate ID:</strong> {{ $candidate->profile->vpa_id }}</p>
                @endif
                <p><strong>Email:</strong> {{ $candidate?->email ?? 'N/A' }}</p>
                <p><strong>Phone:</strong> {{ $candidate?->phone ?? 'N/A' }}</p>
            </td>
            <td>
                <h3>Invoice Details:</h3>
                <p><strong>Invoice No:</strong> {{ $invCode }}</p>
                <p><strong>Issued Date:</strong> {{ ($invoice->created_at ?? now())->format('d M Y') }}</p>
                <p><strong>Due Date:</strong> {{ $invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('d M Y') : 'N/A' }}</p>
                <p><strong>Status:</strong> <span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span></p>
                @if($isPaid)
                    <p><strong>Paid On:</strong> {{ $invoice->payment_date ? \Carbon\Carbon::parse($invoice->payment_date)->format('d M Y, h:i A') : ($paidTxn?->created_at?->format('d M Y, h:i A') ?? 'Recorded') }}</p>
                    <p><strong>Payment Ref:</strong> {{ $paidTxn?->transaction_id ?? $invoice->payment_method }}</p>
                @else
                    <p><strong>Payment Status:</strong> Payment Pending (Not Paid Yet)</p>
                @endif
            </td>
        </tr>
    </table>

    <table class="invoice-table">
        <thead>
            <tr>
                <th>Charge Component / Description</th>
                <th>Category</th>
                <th class="amount-col">Amount (INR)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $jobDesc }}</td>
                <td>Base Service Charge</td>
                <td class="amount-col">Rs. {{ number_format($baseAmount, 2) }}</td>
            </tr>
            @if($lateFee > 0)
                <tr class="late-row">
                    <td>Late Payment Fine / Penalty</td>
                    <td>Late Fee</td>
                    <td class="amount-col">+ Rs. {{ number_format($lateFee, 2) }}</td>
                </tr>
            @endif
            @if($discount > 0)
                <tr class="discount-row">
                    <td>Referral Coins Redeemed</td>
                    <td>Discount</td>
                    <td class="amount-col">- Rs. {{ number_format($discount, 2) }}</td>
                </tr>
            @endif
            <tr class="total-row">
                <td colspan="2" style="text-align: right;">{{ $isPaid ? 'Total Amount Paid' : 'Total Amount Due' }}</td>
                <td class="amount-col">Rs. {{ number_format($netAmount, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        <p><strong>Vedanta Placement Agency</strong> — Empowering Educational Leadership across India</p>
        <p>Career Point Building, 2nd floor, Patna, 800001, Bihar | Email: info@vedantaplacementagency.in | Phone: +91-7070938975</p>
        <p>This is a computer-generated document and does not require a physical signature.</p>
    </div>
</body>
</html>
