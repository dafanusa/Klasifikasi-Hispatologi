<x-layout title="Evaluasi">
    <x-intro icon="chart-no-axes-combined" label="Data uji LC25000" title="Evaluasi Model">Bandingkan hasil pada {{ number_format($report['split']['test'],0,',','.') }} citra uji dan telusuri visualisasi asli dari notebook.</x-intro>
    <div class="wrap content space-y-12">
        <section>
            <h2 class="mb-5">Metrik pengujian</h2>
            <x-metrics :results="$results"/>
            <p class="caption">Ensemble salah pada 2 citra, ResNet50 pada 3 citra, dan MobileNetV2 pada 33 citra. Variasi dari citra sumber yang sama dapat muncul di beberapa subset sehingga akurasi ini belum menggambarkan kinerja klinis.</p>
        </section>
        <section>
            <div class="flex items-center gap-4 flex-wrap justify-between mb-5">
                <h2>Laporan per kelas</h2>
                <select id="report" aria-label="Model laporan">
                    @foreach($tables as $mode=>$rows)<option>{{ $mode }}</option>@endforeach
                </select>
            </div>
            <div class="grid gap-5 lg:grid-cols-[1fr_2fr]">
                <div class="card p-5 min-w-0"><div class="relative h-60"><canvas id="chart" aria-label="Jumlah citra uji per kelas" role="img"></canvas></div></div>
                <div class="card overflow-x-auto" tabindex="0" role="region" aria-label="Klasifikasi per kelas">
                @foreach($tables as $mode=>$rows)
                    <table data-report="{{ $mode }}" @if(!$loop->first) hidden @endif>
                        <thead><tr><th>Kelas</th><th>Presisi</th><th>Recall</th><th>F1</th><th>Citra uji</th></tr></thead>
                        <tbody>
                        @foreach($rows as $code=>$values)
                            <tr><th title="{{ $labels[$code] }}">{{ $code }}</th>
                                @foreach(['precision','recall','f1'] as $key)<td>{{ number_format($values[$key]*100,2,',','.') }}%</td>@endforeach
                                <td>{{ (int)$values['support'] }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endforeach
                </div>
            </div>
        </section>
        <section>
            <h2 class="mb-6">Galeri visualisasi</h2>
            <x-gallery :figures="$figures" filter/>
        </section>
    </div>
</x-layout>
