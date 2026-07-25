<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body>
    <table>
        <!-- Kop Surat -->
        <tr>
            <td colspan="18" style="text-align: center; font-size: 14pt; font-weight: bold;">
                LAPORAN MONITORING PENGADAAN (RP-TE-RETE-PO)
            </td>
        </tr>
        <tr>
            <td colspan="18" style="text-align: center; font-size: 10pt; font-weight: bold;">
                {{ config('app.company_full_name') }} — DEPARTEMEN PENGADAAN
            </td>
        </tr>
        <tr>
            <td colspan="18" style="text-align: center; font-size: 8pt; font-style: italic; color: #555555;">
                Tanggal Cetak: {{ $generatedAt }}
            </td>
        </tr>
        <tr>
            <!-- Spacing Row -->
            <td colspan="18"></td>
        </tr>
        <!-- Data Table Header -->
        <thead>
            <tr style="background-color: #2F3F52; color: #ffffff; font-weight: bold; text-align: center;">
                <th>No</th>
                <th>RP</th>
                <th>Requester</th>
                <th>Dept</th>
                <th>Description</th>
                <th>Date Created</th>
                <th>Send Gen Dir</th>
                <th>Buyer</th>
                <th>TE In</th>
                <th>TE Out</th>
                <th>RE-TE</th>
                <th>PO</th>
                <th>SO</th>
                <th>QC</th>
                <th>Delivery</th>
                <th>RR</th>
                <th>Vendor</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($procurements as $index => $item)
                <tr>
                    <td style="text-align: center;">{{ $index + 1 }}</td>
                    <td style="text-align: center;">{{ $item->rp_number }}</td>
                    <td>{{ $item->requester_name ?? '—' }}</td>
                    <td style="text-align: center;">{{ $item->department ?? '—' }}</td>
                    <td>{{ $item->description }}</td>
                    <td style="text-align: center;">{{ $item->date_created ?? '—' }}</td>
                    <td style="text-align: center;">{{ $item->send_for_approval_general_director ?? '—' }}</td>
                    <td style="text-align: center;">{{ $item->buyer ?? '—' }}</td>
                    <td style="text-align: center;">{{ $item->te_in ?? '—' }}</td>
                    <td style="text-align: center;">{{ $item->te_out ?? '—' }}</td>
                    <td style="text-align: center;">{{ $item->re_te ?? '—' }}</td>
                    <td style="text-align: center;">{{ $item->po ?? '—' }}</td>
                    <td style="text-align: center;">{{ $item->so ?? '—' }}</td>
                    <td style="text-align: center;">{{ $item->qc ?? '—' }}</td>
                    <td style="text-align: center;">{{ $item->delivery ?? '—' }}</td>
                    <td style="text-align: center;">{{ $item->rr ?? '—' }}</td>
                    <td>{{ $item->vendor ?? '—' }}</td>
                    <td style="text-align: center;">{{ $item->status ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
