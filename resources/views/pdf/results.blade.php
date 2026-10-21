<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $election->title }} · Official Results</title>
    <style>
        @page { margin: 28px 36px 60px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        .header { border-bottom: 3px solid #FFD400; padding-bottom: 10px; margin-bottom: 14px; }
        .header td { vertical-align: middle; }
        .logo { height: 54px; }
        .logo-text { font-size: 20px; font-weight: bold; color: #0055A5; }
        .school { font-size: 15px; font-weight: bold; color: #0B2545; }
        .muted { color: #6b7280; }
        h1 { font-size: 17px; color: #0B2545; margin: 0 0 2px; }
        h2 { font-size: 12px; background: #0B2545; color: #fff; padding: 5px 8px; margin: 14px 0 0; }
        table { width: 100%; border-collapse: collapse; }
        .results td, .results th { padding: 5px 8px; border-bottom: 1px solid #e5e7eb; text-align: left; }
        .results th { background: #f3f4f6; font-size: 9px; text-transform: uppercase; color: #6b7280; }
        .num { text-align: right !important; }
        .winner td { font-weight: bold; background: #fff8cc; }
        .summary td { padding: 6px 8px; border: 1px solid #e5e7eb; }
        .signatures { margin-top: 50px; }
        .signatures td { width: 50%; text-align: center; padding: 0 24px; }
        .line { border-top: 1px solid #111827; margin-top: 40px; padding-top: 4px; font-weight: bold; }
        .footer { position: fixed; bottom: -40px; left: 0; right: 0; font-size: 9px; color: #9ca3af; text-align: center; }
        .avoid-break { page-break-inside: avoid; }
    </style>
</head>
<body>
    <div class="footer">Generated {{ now()->format('F j, Y g:i A') }} · {{ $settings['campus'] }} SSG Elections · Ballots are anonymous.</div>

    <table class="header">
        <tr>
            <td style="width: 70px;">
                @if ($logo)
                    <img src="{{ $logo }}" class="logo" alt="Logo">
                @else
                    <span class="logo-text">STI</span>
                @endif
            </td>
            <td>
                <div class="school">{{ $settings['school_name'] }}</div>
                <div class="muted">{{ $settings['campus'] }} · SSG Elections</div>
            </td>
            <td style="text-align: right;" class="muted">OFFICIAL RESULTS</td>
        </tr>
    </table>

    <h1>{{ $election->title }}</h1>
    <div class="muted">
        Voting period: {{ $election->starts_at->format('F j, Y g:i A') }} to {{ $election->ends_at->format('F j, Y g:i A') }}
        @if ($election->results_published_at)
            · Published {{ $election->results_published_at->format('F j, Y g:i A') }}
        @endif
    </div>

    <table class="summary" style="margin-top: 12px;">
        <tr>
            <td><span class="muted">Registered voters</span><br><strong>{{ number_format($eligible) }}</strong></td>
            <td><span class="muted">Students who voted</span><br><strong>{{ number_format($voters) }}</strong></td>
            <td><span class="muted">Ballots counted</span><br><strong>{{ number_format($ballots) }}</strong></td>
            <td><span class="muted">Turnout</span><br><strong>{{ $turnout }}%</strong></td>
        </tr>
    </table>

    @foreach ($positions as $result)
        <div class="avoid-break">
            <h2>{{ $result['position']->name }} @if ($result['tie']) (TIE: for resolution by the election committee) @endif</h2>
            <table class="results">
                <tr><th>Candidate</th><th>Partylist</th><th class="num">Votes</th><th class="num">%</th><th></th></tr>
                @foreach ($result['rows'] as $row)
                    <tr @class(['winner' => $row['winner']])>
                        <td>{{ $row['candidate']->name }}</td>
                        <td>{{ $row['candidate']->partylist?->name ?? 'Independent' }}</td>
                        <td class="num">{{ number_format($row['votes']) }}</td>
                        <td class="num">{{ $row['percent'] }}%</td>
                        <td>{{ $row['winner'] ? 'WINNER' : '' }}</td>
                    </tr>
                @endforeach
                @if ($result['position']->allow_abstain)
                    <tr class="muted"><td colspan="2">Abstained</td><td class="num">{{ number_format($result['abstain']) }}</td><td colspan="2"></td></tr>
                @endif
            </table>
        </div>
    @endforeach

    <table class="signatures avoid-break">
        <tr>
            <td><div class="line">Election Committee Chairperson</div><div class="muted">Signature over printed name</div></td>
            <td><div class="line">SSG Adviser</div><div class="muted">Signature over printed name</div></td>
        </tr>
    </table>
</body>
</html>
