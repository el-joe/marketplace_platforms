{{--
  Print-friendly export view used as the "PDF" export format (see App\Traits\HasExport::exportPdf()).
  No PDF library is installed, so the browser print dialog opens automatically
  and the user saves the page as PDF.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "Segoe UI", Tahoma, Arial, sans-serif; color: #111827; margin: 24px; font-size: 12px; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .meta { color: #6b7280; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: start; vertical-align: top; }
        th { background: #f3f4f6; font-weight: 600; }
        tr { page-break-inside: avoid; }
        .toolbar { margin-bottom: 16px; }
        .toolbar button { padding: 6px 14px; border: 1px solid #d1d5db; background: #fff; border-radius: 6px; cursor: pointer; }
        @media print {
            body { margin: 0; }
            .toolbar { display: none; }
            thead { display: table-header-group; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">{{ __('common.export_pdf') }}</button>
    </div>

    <h1>{{ $title }}</h1>
    <div class="meta">{{ now()->format('d M Y H:i') }} &middot; {{ $rows->count() }}</div>

    <table>
        @if (! empty($headers))
            <thead>
                <tr>
                    @foreach ($headers as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    @foreach ($row as $value)
                        <td>{{ $value }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <script>
        window.addEventListener('load', function () { window.print(); });
    </script>
</body>
</html>
