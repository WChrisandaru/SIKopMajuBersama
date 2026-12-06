# Asumsi Perancangan SI Koperasi Maju Bersama

Versi: 1.0  
Tanggal kesepakatan: 30 November 2026  
Status: **Asumsi Perancangan — disepakati dalam pembahasan proyek, belum divalidasi lanjutan oleh mitra**  
Cakupan: pinjaman, angsuran, Buku Kas, laporan, Arisan Uang, dan Arisan Emas.

## 1. Dasar dan penggunaan

Keterbatasan kesempatan validasi lanjutan bersama mitra membuat sebagian alur bisnis To-Be ditetapkan melalui analisis kebutuhan dan kesepakatan perancangan kelompok. Aturan berikut menjadi dasar pengembangan prototipe serta penyelarasan SRS, diagram, dan UI. Aturan ini belum merupakan kebijakan operasional yang disahkan Koperasi Maju Bersama dan tidak dinyatakan sebagai aturan yang berlaku untuk semua koperasi.

Dasar keputusan adalah pembahasan masukan dosen dan persetujuan pengguna pada 30 November 2026. Informasi bahwa setiap pertemuan menghasilkan dua penerima untuk masing-masing jenis arisan berasal dari hasil wawancara yang disampaikan pengguna; aturan rinci lainnya di bawah berstatus Asumsi Perancangan.

Dokumen ini mencatat target perilaku sistem, bukan laporan fitur yang seluruhnya sudah diimplementasikan. Implementasi harus diperiksa tersendiri. Untuk topik yang diatur di sini, gunakan kesepakatan ini ketika memperbarui dokumen kebutuhan UI sebelumnya. Bagian lain dari dokumen tersebut tetap berlaku sepanjang tidak bertentangan.

## 2. Peran dan prinsip transaksi

| ID | Kesepakatan |
| --- | --- |
| AP-01 | Bendahara mencatat dan mengelola transaksi; Ketua menggunakan sistem untuk monitoring serta pencetakan laporan. |
| AP-02 | Persetujuan pinjaman dilakukan di luar aplikasi. Bendahara mencatat nama pemberi persetujuan dan tanggalnya. Persetujuan digital Ketua tidak menjadi syarat alur versi awal. |
| AP-03 | Pencairan dan pembayaran yang terkonfirmasi otomatis menjadi sumber Buku Kas, histori, saldo terkait, dan laporan. Bendahara tidak memasukkan kembali transaksi yang sama secara manual. |
| AP-04 | Tanggal transaksi dibedakan dari waktu pencatatan. Laporan bulanan transaksi memakai tanggal pencairan/pembayaran yang sebenarnya. |
| AP-05 | Pencatatan keuangan terkait dalam satu transaksi harus konsisten: jika proses penyimpanan gagal, perubahan terkait dibatalkan. |

## 3. Pinjaman Reguler dan simulasi

| ID | Kesepakatan |
| --- | --- |
| AP-06 | Reguler menggunakan metode bunga flat dengan tarif yang diisi Bendahara dalam **persen per bulan**. Tarif merupakan input berdasarkan keputusan pengurus; tidak ada tarif tertentu yang ditetapkan dalam dokumen ini. |
| AP-07 | Label input harus menyebut “Bunga flat per bulan (%)”. Nilai 0% diperbolehkan apabila memang ditetapkan tanpa bunga. Nilai kosong tidak otomatis dianggap 0%. |
| AP-08 | Simulasi menerima pokok, tarif, dan jangka waktu dalam bulan; menghasilkan pokok angsuran, bunga, total angsuran, total bunga, total pembayaran, serta jadwal. Simulasi tidak mencatat kas atau mengaktifkan pinjaman. |
| AP-09 | Tarif dan jadwal disimpan untuk pinjaman bersangkutan dan dikunci setelah pencairan. Perubahan tarif untuk pinjaman baru tidak mengubah pinjaman lama. |
| AP-10 | Bendahara menentukan tanggal angsuran pertama. Angsuran berikutnya memakai tanggal yang sama pada bulan-bulan berikutnya; bila tanggal tidak tersedia, gunakan hari terakhir bulan tersebut. Acuan tetap tanggal pertama, sehingga jadwal tidak bergeser permanen setelah Februari. |
| AP-11 | Nominal angsuran menggunakan rupiah bulat. Selisih pembagian pokok disesuaikan pada angsuran terakhir sehingga jumlah seluruh angsuran pokok tepat sama dengan pokok pencairan. Metode pembulatan bunga secara rinci masih terbuka pada bagian 10. |

Untuk pokok P, tarif flat per bulan r% dan tenor n bulan, sebelum pembulatan:

- Pokok per bulan = P ÷ n.
- Bunga per bulan = P × r ÷ 100.
- Angsuran per bulan = pokok per bulan + bunga per bulan.
- Total bunga = bunga per bulan × n.
- Total pembayaran terjadwal = P + total bunga, di luar denda.

**Contoh ilustratif, bukan tarif koperasi:** P = Rp3.000.000, r = 1%, n = 12. Pokok bulanan Rp250.000, bunga bulanan Rp30.000, angsuran Rp280.000, total bunga Rp360.000, dan total pembayaran Rp3.360.000.

## 4. Pembuatan dan pencairan pinjaman

| ID | Kesepakatan |
| --- | --- |
| AP-12 | Alur: pilih anggota → simulasi → simpan Draft → pemeriksaan/persetujuan pengurus di luar aplikasi → catat pencairan → Aktif → pembayaran → Lunas. Draft dapat Dibatalkan sebelum pencairan. |
| AP-13 | Status utama: Draft, Aktif, Lunas, Dibatalkan. Keterlambatan dapat ditampilkan sebagai penanda berdasarkan kewajiban yang jatuh tempo; bukan pengganti histori transaksi. |
| AP-14 | Draft belum menimbulkan kas keluar atau saldo pinjaman aktif. Konfirmasi pencairan mencatat tanggal, nominal, kas keluar, jadwal kewajiban, dan status Aktif. |
| AP-15 | Jadwal angsuran menjadi sumber komponen tagihan. Pembentukan tagihan bulanan mengambil kewajiban dari jadwal tersebut dan mencegah pembuatan komponen pinjaman yang sama berulang. |
| AP-16 | Pelunasan mempertimbangkan pokok, bunga yang menjadi kewajiban, dan denda yang belum diselesaikan. Saldo pokok nol tidak dengan sendirinya menyatakan seluruh kewajiban telah lunas. |

## 5. Pinjaman Sebrakan

| ID | Kesepakatan |
| --- | --- |
| AP-17 | Sebrakan dilunasi sekaligus pada pertemuan berikutnya, bukan dicicil bulanan seperti Reguler. |
| AP-18 | Jatuh tempo mengikuti tanggal pertemuan berikutnya. Jika tanggal belum tersedia di sistem, Bendahara mengisinya secara eksplisit; sistem tidak otomatis memakai tanggal pencairan ditambah satu bulan. |
| AP-19 | Batas **pokok** Sebrakan adalah 100% saldo Simpanan Pokok + Simpanan Wajib yang sudah tercatat atas anggota pada saat pencairan. Sukarela, Berjangka, dan dana arisan tidak masuk dasar batas ini. |
| AP-20 | Satu anggota hanya boleh memiliki satu Sebrakan yang belum lunas. Sebrakan aktif menghalangi pencairan Sebrakan berikutnya. |
| AP-21 | Batas saldo diperiksa kembali saat pencairan, disertai pemeriksaan ketersediaan dana koperasi. Saldo simpanan anggota tidak disamakan dengan kas koperasi yang tersedia. |
| AP-22 | Pencairan tidak mengurangi saldo simpanan anggota. Sistem tidak otomatis memotong simpanan untuk melunasi tunggakan. |
| AP-23 | Jika dikenakan bunga, Bendahara memasukkan “Bunga sekali untuk satu periode Sebrakan (%)”, dihitung dari pokok awal sekali untuk pinjaman tersebut. Tarif dapat 0%; tarif kosong tidak dianggap 0%. |
| AP-24 | Batas AP-19 berlaku untuk pokok. Total pelunasan dapat melebihi dasar batas karena bunga dan denda. Keterlambatan tidak otomatis menghasilkan bunga periode baru. |

**Contoh ilustratif:** Pokok Rp100.000 + Wajib Rp900.000 menghasilkan batas pokok Sebrakan Rp1.000.000. Apabila dipinjam Rp800.000 dengan bunga sekali 1%, bunga Rp8.000 dan pelunasan Rp808.000 sebelum denda. Pinjaman jatuh tempo pada tanggal pertemuan berikutnya yang dicatat.

## 6. Histori anggota, angsuran, dan denda

| ID | Kesepakatan |
| --- | --- |
| AP-25 | Detail anggota memiliki dua kelompok: **Pinjaman berjalan** dan **Riwayat pinjaman lunas**. Setiap pinjaman dapat ditelusuri hingga rincian angsuran dan bukti pembayaran. |
| AP-26 | Ringkasan berjalan menampilkan nomor/jenis, tanggal pencairan, pokok awal, tarif, tenor, sisa pokok, kewajiban tertunggak, serta jumlah angsuran lunas dari seluruh jadwal. |
| AP-27 | Rincian angsuran menampilkan urutan, jatuh tempo, pokok, bunga, denda, nominal dibayar, sisa, status, dan referensi pembayaran. Riwayat lunas tetap menyimpan rincian tersebut beserta tanggal pelunasan dan total pembayaran per komponen. |
| AP-28 | Jumlah angsuran lunas dihitung dari kewajiban jadwal yang terselesaikan, bukan jumlah transaksi pembayaran. Pokok terbayar dengan bunga belum terbayar belum melunasi angsuran; denda yang masih terutang juga tetap ditampilkan. |
| AP-29 | Sisa pokok, bunga terutang, dan denda terutang ditampilkan terpisah. Total kewajiban tidak disamakan dengan sisa pokok. |
| AP-30 | Denda dicatat manual oleh Bendahara pada kewajiban yang terlambat, dengan nominal dan alasan. Tidak ada denda harian otomatis atau bunga atas denda. |
| AP-31 | Pembebasan denda menyimpan alasan dan jejak perubahan. Riwayat tidak dihapus untuk menyembunyikan denda yang pernah dicatat. |

## 7. Buku Kas dan laporan

| Peristiwa | Buku Kas | Dampak catatan pinjaman |
| --- | --- | --- |
| Simulasi atau Draft | Tidak ada transaksi kas | Tidak menambah pinjaman aktif |
| Pencairan | Kas keluar, kategori pencairan pinjaman | Pokok aktif bertambah |
| Pembayaran pokok | Kas masuk, kategori pengembalian pokok | Sisa pokok berkurang |
| Pembayaran bunga | Kas masuk, kategori bunga | Kewajiban bunga berkurang |
| Pembayaran denda | Kas masuk, kategori denda | Kewajiban denda berkurang |

| ID | Kesepakatan |
| --- | --- |
| AP-32 | Pencairan pokok tidak diperlakukan sebagai biaya operasional; penerimaan pokok tidak diperlakukan sebagai pendapatan bunga. Saldo kas tidak disamakan dengan laba/SHU. |
| AP-33 | Laporan bulanan memuat daftar pencairan, daftar pembayaran dengan pemisahan pokok/bunga/denda, serta saldo pokok dan tunggakan pada akhir bulan. |
| AP-34 | Pencairan Oktober dan cicilan November masuk periode transaksi masing-masing. Angka saldo akhir bulan merepresentasikan posisi pada akhir periode tersebut, bukan saldo terkini ketika laporan dibuka. |
| AP-35 | Laporan membedakan jumlah transaksi dari jumlah anggota unik. Anggota yang membayar dua kali pada satu bulan dihitung satu kali pada indikator jumlah anggota membayar. |

Tabel ini adalah acuan pencatatan operasional prototipe, bukan spesifikasi lengkap laporan keuangan atau perhitungan SHU.

## 8. Arisan Uang dan aturan bersama program

| ID | Kesepakatan |
| --- | --- |
| AP-36 | Arisan Uang dan Arisan Emas memiliki program/putaran terpisah. Anggota aktif koperasi tidak otomatis menjadi peserta. Bendahara memilih peserta untuk setiap program. |
| AP-37 | Alur: buat program → pilih peserta dan ketentuan → mulai program/kunci peserta → catat pertemuan dan iuran → catat dua penerima → catat penyerahan → selesaikan putaran. |
| AP-38 | Peserta minimal dua orang dan berjumlah genap. Setiap pertemuan memiliki dua penerima berbeda untuk masing-masing program yang berjalan. Jumlah pertemuan terjadwal = jumlah peserta ÷ 2. |
| AP-39 | Ketika program dimulai, daftar peserta serta ketentuan iuran dan hak penerimaan dikunci. Peserta tambahan menunggu putaran berikutnya. |
| AP-40 | Setiap peserta memperoleh satu kesempatan penerimaan per program. Pengundian dilakukan manual; Bendahara mencatat hasilnya. Sistem mencegah penerima yang sama dipilih kembali pada program yang sama. |
| AP-41 | Peserta yang sudah menerima tetap membayar sampai putaran selesai. Status “terpilih” dibedakan dari “sudah menerima”. |
| AP-42 | Dengan iuran tetap I dan N peserta genap, tanpa potongan, hak setiap penerima = N × I ÷ 2. Hak ditetapkan sejak awal program; bukan dihitung ulang menjadi lebih kecil ketika ada tunggakan. |
| AP-43 | Tunggakan ditandai. Jika dana belum cukup, penyerahan menunggu penyelesaian pengurus; sistem tidak otomatis mengurangi hak atau mengambil dana program lain. |
| AP-44 | Iuran merupakan kas masuk yang terkait peserta, program, dan pertemuan. Penyerahan uang kepada penerima merupakan kas keluar terkait program dan penerima; dana arisan dipisahkan kategorinya dari pendapatan koperasi. |

**Contoh ilustratif:** 20 peserta × Rp100.000 = Rp2.000.000 setiap pertemuan. Dua penerima memperoleh masing-masing Rp1.000.000. Program terdiri atas 10 pertemuan dan total kewajiban iuran tiap peserta Rp1.000.000.

Usulan sebelumnya tentang satu penerima pada pertemuan terakhir untuk peserta ganjil tidak dipakai. AP-38 menetapkan peserta genap agar pertemuan, total iuran, dan hak tetap konsisten.

## 9. Arisan Emas dengan rupiah tetap

| ID | Kesepakatan |
| --- | --- |
| AP-45 | Iuran peserta dan hak pembelian emas ditetapkan dalam rupiah tetap sejak program dimulai. Berat emas tidak dijanjikan tetap; gram dapat berbeda sesuai harga dan biaya pembelian. |
| AP-46 | Bendahara mencatat hak rupiah, harga dan nilai pembelian, berat/kadar emas, biaya bila ada, bukti pembelian, tanggal penyerahan, serta penerima. Harga dicatat manual; integrasi harga otomatis tidak diperlukan. |
| AP-47 | Biaya pembelian diperhitungkan dalam hak rupiah penerima. Jika pembelian dan biaya melebihi hak, tambahan dibayar penerima atas persetujuannya. Jika lebih kecil, sisa dikembalikan dan dicatat. Dana peserta lain tidak menutup selisih. |
| AP-48 | Pembayaran pembelian emas dicatat sebagai kas keluar satu kali. Penyerahan emas dicatat sebagai serah terima barang dan tidak mencatat kas keluar yang sama lagi. Tambahan penerima atau pengembalian sisa dicatat sebagai transaksi tersendiri bila terjadi. |
| AP-49 | Aturan peserta terkunci, dua penerima, kewajiban iuran sampai selesai, dan kekurangan dana pada AP-36–43 berlaku juga untuk Arisan Emas. |

**Contoh ilustratif:** hak Rp1.000.000, pembelian dan biaya Rp980.000 → pengembalian sisa Rp20.000. Jika pembelian dan biaya Rp1.020.000, penerima menyetujui serta membayar tambahan Rp20.000 sebelum pembelian diselesaikan. Ini bukan kutipan harga pasar atau janji gram tertentu.

## 10. Keputusan yang masih terbuka

Bagian ini **belum disepakati**, sehingga tidak boleh diterjemahkan sebagai kebijakan otomatis.

| Topik | Batas keputusan saat ini |
| --- | --- |
| Pelunasan Reguler lebih awal | Perlakuan bunga masa depan, potongan, dan biaya belum ditetapkan. Fitur pelunasan dipercepat menunggu keputusan ini; pembayaran sesuai jadwal tetap dapat dibangun. |
| Nilai dan batas tarif | Tarif tertentu, rentang maksimum tarif, plafon/tenor Reguler, serta nominal denda belum ditetapkan. Input khusus tidak berarti kebebasan menentukan tarif tanpa keputusan pengurus. |
| Pembulatan bunga | Rumus dan rupiah bulat disepakati; aturan pembulatan hasil bunga pecahan rupiah belum dirinci. |
| Pembayaran sebagian kewajiban | Pemisahan komponen dan histori disepakati; dukungan mencicil sebagian nominal satu komponen serta urutan alokasinya belum diputuskan. |
| Perubahan setelah pencairan | Koreksi, pembatalan transaksi terkonfirmasi, restrukturisasi, dan perubahan jadwal belum dirinci. Penguncian tidak boleh diatasi dengan menghapus histori. |
| Perubahan peserta arisan | Pengunduran diri, penggantian peserta, kematian peserta, atau pembatalan program berjalan memerlukan aturan tersendiri. |
| Penarikan simpanan saat berutang | Batas Sebrakan dan larangan pemotongan otomatis sudah disepakati; kebijakan pembatasan penarikan simpanan belum ditetapkan. |
| Perubahan tanggal pertemuan | Tanggal jatuh tempo eksplisit disepakati; pemindahan massal jadwal karena perubahan pertemuan belum dirinci. |

## 11. Dampak pada dokumentasi dan pengembangan

Urutan pengembangan yang disepakati sebagai arah kerja:

1. Simulasi, pembuatan, pencairan, jadwal Reguler, dan batas Sebrakan.
2. Pembayaran terhubung ke angsuran, histori anggota, pinjaman berjalan/lunas, dan denda.
3. Integrasi Buku Kas serta laporan pencairan dan pembayaran per bulan.
4. Program Arisan Uang dan Emas, peserta, iuran, penerima, dan penyerahan.

Saat memperbarui SRS, tautkan kebutuhan ke ID AP terkait dan pertahankan istilah **Asumsi Perancangan**. Pemetaan nomor FR selain FR-19 perlu diperiksa pada versi SRS yang dipakai, bukan ditebak. FR-19 terkait Sebrakan perlu diselaraskan terutama dengan AP-17–24.

BPMN, IA, sitemap, dan dokumentasi High-Fidelity UI yang dibuat sebelumnya merekam keadaan/desain sebelum kesepakatan ini. Dokumen tersebut perlu diselaraskan setelah rancangan dan implementasi diperbarui; penulisan dokumen asumsi ini belum memperbarui diagram atau screenshot tersebut.

## 12. Contoh pemeriksaan penerimaan

- Tarif dan tenor yang sama menghasilkan simulasi dan jadwal pinjaman yang konsisten; jumlah pokok seluruh jadwal sama dengan pencairan.
- Simulasi dan Draft tidak membuat transaksi kas; konfirmasi pencairan membuat transaksi sumber yang dapat ditelusuri.
- Angsuran pertama tanggal 31 Januari menghasilkan tanggal 28/29 Februari lalu 31 Maret.
- Sebrakan di atas Pokok + Wajib atau Sebrakan kedua yang belum melunasi pinjaman sebelumnya ditolak saat pencairan.
- Pembayaran mengurangi komponen terkait dan mencatat kas sekali; jumlah transaksi tidak dipakai sebagai jumlah angsuran lunas.
- Laporan bulan lampau memakai tanggal transaksi dan posisi akhir bulan yang diminta.
- Program arisan dengan peserta ganjil tidak dapat dimulai; peserta tidak dapat ditambah setelah program dimulai.
- Penerima yang sudah dipilih tidak dapat dipilih kedua kali dalam program yang sama dan tetap memiliki kewajiban iuran berikutnya.
- Pembelian serta penyerahan emas tidak menghasilkan dua pengeluaran kas untuk pembelian yang sama.

## 13. Riwayat dokumen

| Versi | Tanggal | Perubahan |
| --- | --- | --- |
| 1.0 | 30 November 2026 | Pencatatan kesepakatan pembahasan masukan dosen, keputusan Reguler/Sebrakan/arisan, dan ketentuan jadwal, pembulatan, denda, serta peserta genap. |
