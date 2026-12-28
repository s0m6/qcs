<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>{{ $approval->title }} - {{ $category->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 14mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            direction: rtl;
            font-family: 'Cairo', 'Segoe UI', 'Tahoma', sans-serif;
            color: #1f2937;
            background: #ffffff;
            font-size: 13px;
            font-weight: 400;
            line-height: 1.55;
        }

        .num {
            font-family: 'Segoe UI', 'Arial', sans-serif;
            font-variant-numeric: tabular-nums;
            direction: ltr;
            unicode-bidi: isolate;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            border-bottom: 1px solid #d1d5db;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }

        .company-name {
            margin: 0;
            font-size: 19px;
            font-weight: 700;
            color: #16325c;
        }

        .doc-subtitle {
            margin-top: 4px;
            font-size: 13px;
            font-weight: 600;
            color: #4b5563;
        }

        .meta-box {
            text-align: left;
            font-size: 12px;
            color: #4b5563;
            line-height: 1.75;
            white-space: nowrap;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #d1d5db;
            padding: 8px 12px;
        }

        thead th {
            background-color: #f3f4f6;
            color: #1f2937;
            font-size: 13px;
            font-weight: 700;
        }

        tbody td {
            background-color: #ffffff;
            font-size: 13px;
            font-weight: 400;
            color: #1f2937;
        }

        .col-seq {
            width: 55px;
            text-align: center;
            color: #4b5563;
        }

        .col-name {
            text-align: right;
            overflow-wrap: anywhere;
        }

        .col-winner {
            width: 30%;
            overflow-wrap: anywhere;
            text-align: center;
        }

        .unit {
            font-size: 11px;
            color: #6b7280;
            margin-right: 4px;
        }

        .col-price {
            width: 140px;
            text-align: center;
            font-weight: 600;
        }

        .footer-status {
            margin-top: 18px;
            text-align: right;
            font-size: 12px;
            font-weight: 600;
            color: #4b5563;
        }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h1 class="company-name">شركة نخبة المباني للمقاولات</h1>
            <div class="doc-subtitle">بيان أسعار البنود — {{ $category->name }} ({{ $approval->title }})</div>
        </div>
        <div class="meta-box">
            <div>التاريخ: <span class="num">{{ $generatedAt }}</span></div>
            <div>تاريخ الاعتماد: <span class="num">{{ $approval->approved_at?->format('Y-m-d H:i') }}</span></div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="col-seq">م</th>
                <th class="col-name">اسم البند</th>
                <th class="col-price">السعر</th>
                @if ($showWinner)
                    <th class="col-winner">صاحب أقل سعر</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td class="col-seq num">{{ $row['seq'] }}</td>
                    <td class="col-name">
                        {{ $row['name'] }}
                        @if (! empty($row['unit']))
                            <span class="unit">({{ $row['unit'] }})</span>
                        @endif
                    </td>
                    <td class="col-price num">
                        {{ $row['price'] !== null ? number_format((float) $row['price'], 2) : '—' }}
                    </td>
                    @if ($showWinner)
                        <td class="col-winner">{{ implode('، ', $row['winning_titles']) ?: '—' }}</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer-status">
        {{ $isModified ? 'تسعير معدل' : 'تسعير معتمد' }}
    </div>
</body>
</html>
