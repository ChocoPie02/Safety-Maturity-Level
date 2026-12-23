@if ($hadir->isEmpty())
    <p>Belum ada yang mengisi.</p>
@else
    <p class="b-kecil">{{ $hadir->count() }} orang.</p>
    <div class="b-gulir"><table class="b-tabel"><thead><tr><th>ID</th><th>Nama</th><th>Jabatan</th><th>Departemen</th><th>Site</th></tr></thead><tbody>
        @foreach ($hadir as $h)
            <tr><td>{{ $h->employee->employee_no }}</td><td>{{ $h->employee->name }}</td><td>{{ $h->jabatan_nama }}</td><td>{{ $h->employee->department->name }}</td><td>{{ $h->employee->site->name }}</td></tr>
        @endforeach
    </tbody></table></div>
@endif
