<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="utf-8">
    <title>TOP reyting</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .meta { color: #555; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #bbb; padding: 4px 6px; text-align: left; }
        th { background: #eee; }
        td.num, th.num { text-align: right; }
    </style>
</head>
<body>
    <h1>Futbol seleksiyasi — TOP reyting</h1>
    <div class="meta">
        Sana: {{ now()->format('d.m.Y H:i') }}
        @foreach ($filters as $label => $value) · {{ $label }}: {{ $value }} @endforeach
        · Ko'rsatilgan: {{ $rows->count() }} ta
    </div>
    <table>
        <thead>
            <tr>
                <th class="num">#</th>
                <th>ID</th>
                @if ($showNames)<th>F.I.Sh.</th>@endif
                <th class="num">Tug'ilgan yil</th>
                <th>Hudud</th>
                <th>Maktab</th>
                <th class="num">Sinf</th>
                <th class="num">Jami ball</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $i => $row)
                <tr>
                    <td class="num">{{ $i + 1 }}</td>
                    <td>{{ $row['display_id'] }}</td>
                    @if ($showNames)<td>{{ $row['full_name'] }}</td>@endif
                    <td class="num">{{ $row['birth_year'] }}</td>
                    <td>{{ $row['region'] }}</td>
                    <td>{{ $row['school'] }}</td>
                    <td class="num">{{ $row['grade'] }}</td>
                    <td class="num">{{ rtrim(rtrim(number_format($row['total_score'], 2, '.', ''), '0'), '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
