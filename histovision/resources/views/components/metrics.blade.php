@props(['results','efficiency'=>false])
<div class="card overflow-x-auto" tabindex="0" role="region" aria-label="Perbandingan model">
    <table>
        <thead><tr>
            <th>Model</th><th>Akurasi</th><th>F1 makro</th>
            @if($efficiency)
                <th>Parameter</th><th>Ukuran</th><th>Pelatihan</th><th>Inferensi / citra</th>
            @else
                <th>Presisi makro</th><th>Recall makro</th><th>F1 tertimbang</th><th>AUC (OvR)</th>
            @endif
        </tr></thead>
        <tbody>
        @foreach($results as $name=>$r)
            <tr><th>{{ $name }}</th>
                @foreach(['Accuracy','F1 (macro)'] as $metric)<td>{{ number_format($r[$metric]*100,2,',','.') }}%</td>@endforeach
                @if($efficiency)
                    <td>{{ number_format($r['Parameter'],0,',','.') }}</td>
                    <td>{{ number_format($r['Ukuran model (MB)'],1,',','.') }} MB</td>
                    <td>{{ number_format($r['Waktu training (menit)'],1,',','.') }} menit</td>
                    <td>{{ number_format($r['Inferensi (ms/gambar)'],2,',','.') }} ms</td>
                @else
                    @foreach(['Precision (macro)','Recall (macro)','F1 (weighted)'] as $metric)<td>{{ number_format($r[$metric]*100,2,',','.') }}%</td>@endforeach
                    <td>{{ number_format($r['AUC (OvR)'],7,',','.') }}</td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
