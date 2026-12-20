<span class="status-kerja sk-{{ $t->status_tiket }}">{{ \App\Services\AntreanLaporan::STATUS[$t->status_tiket] ?? 'Status belum tersedia' }}</span>
