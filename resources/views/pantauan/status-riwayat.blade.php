<span role="status" x-text="pesanRiwayat() || 'Belum ada data valid untuk desa ini.'"></span>
<button x-show="!statusRiwayat.startsWith('Memuat')" type="button" class="tautan" @click="muatRiwayat()">Coba lagi</button>
