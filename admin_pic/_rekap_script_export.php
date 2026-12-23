<?php /** Partial: script export PDF (Harian & Bulanan) rekapitulasi.php — dipisah biar file utama tidak kegemukan. Butuh variabel PHP dari scope pemanggil (nama_cabang, pengelola, dst) via <?= ?> di dalamnya. */ ?>
        <script>
            // Branding per cabang (lihat brand_cabang() di config/koneksi.php).
            const BRAND_NAMA  = <?= json_encode(brand_cabang($conn, (int) $id_cabang)['nama']) ?>;
            const LABEL_SEWA  = <?= json_encode(brand_cabang($conn, (int) $id_cabang)['label_sewa']) ?>;
            <?php if (brand_cabang($conn, (int) $id_cabang)['custom']): ?>
            // Logo PDF diambil dari <img id="logoWWB"> di sidebar -> ganti ke logo cabang.
            (function () { const i = document.getElementById('logoWWB'); if (i) i.src = '../' + <?= json_encode(brand_cabang($conn, (int) $id_cabang)['logo']) ?>; })();
            <?php endif; ?>
            // Pewarnaan kolom tabel "1. Rekapitulasi Pendapatan & Pengeluaran Harian" saat
            // di-export ke PDF — menyamai warna yang tampil di layar (lihat _rekap_tabel_harian.php).
            // Kolom di layar (index 0-based): 0 No, 1 Tanggal, 2 Tunai, 3 QRIS Asli,
            // 4 Pencairan QRIS, 5 QRIS Sisa, 6 Go-Food, 7 Grab-Food, 8 OMZET, 9-12
            // Pengeluaran Belanja, 13-15 Beban Operasional, 16 Total Pengeluaran,
            // 17 Sisa Tunai, 18 Net Profit, 19 Margin, 20 Keterangan.
            //
            // Export PDF HARIAN memakai versi RINGKAS tabel ini (3 kolom QRIS digabung
            // balik jadi 1 "QRIS (Sisa)" lewat buatKloneTabelHarianRingkas()) supaya PDF
            // Harian tetap ringkas seperti sebelumnya — kolom geser -2 dari index layar.
            // Export PDF BULANAN memakai tabel APA ADANYA (3 kolom QRIS lengkap).
            // colOffset: 0 untuk versi ringkas (Harian), 2 untuk versi lengkap (Bulanan).
            //
            // Baris JUMLAH (tfoot): latar hijau, SEMUA tulisan putih tanpa kecuali
            // (termasuk Net Profit/Margin walau minus) — beda dengan baris harian biasa.
            //
            // Catatan: dengan sumber html:, data.cell.raw untuk sel dari HTML adalah elemen DOM
            // <td> aslinya (BUKAN string) — jangan di-String()-kan langsung untuk cek isi teks,
            // ambil .textContent-nya. Deteksi baris JUMLAH juga dicek langsung lewat
            // tr.closest('tfoot') supaya tidak bergantung 100% pada data.section (beberapa versi
            // jspdf-autotable kurang konsisten mengklasifikasikan baris tfoot lewat html:).
            function rekapHarianDidParseCell(data, colOffset) {
                colOffset = colOffset || 0;
                if (data.section === 'head') return;

                function teksSel() {
                    const raw = data.cell.raw;
                    return (raw && typeof raw === 'object' && typeof raw.textContent === 'string')
                        ? raw.textContent
                        : (data.cell.text || []).join(' ');
                }
                function minus() { return teksSel().indexOf('-') !== -1; }

                const tr = data.row && data.row.raw;
                const isFoot = data.section === 'foot' || !!(tr && typeof tr.closest === 'function' && tr.closest('tfoot'));
                const idx = data.column.index;

                if (isFoot) {
                    data.cell.styles.fillColor = [25, 135, 84];
                    data.cell.styles.textColor = [255, 255, 255];
                    return;
                }

                if (idx === 14 + colOffset) {
                    data.cell.styles.textColor = [220, 53, 69];
                } else if (idx === 15 + colOffset) {
                    if (minus()) data.cell.styles.textColor = [220, 53, 69];
                } else if (idx === 16 + colOffset) {
                    data.cell.styles.textColor = minus() ? [220, 53, 69] : [25, 135, 84];
                } else if (idx === 17 + colOffset) {
                    data.cell.styles.textColor = minus() ? [220, 53, 69] : [13, 110, 253];
                }
            }

            // Klon tabel #tabelRekapHarian(Prev) LALU gabungkan 3 kolom QRIS (Asli,
            // Pencairan, Sisa — index leaf 3,4,5) balik jadi 1 kolom "QRIS (Sisa)" saja
            // (index 4 & 3 dihapus, sisakan index 3 dengan label diganti) — dipakai KHUSUS
            // export PDF Harian supaya tetap ringkas seperti sebelum kolom QRIS dipecah 3
            // di layar. Baris grup header (thead baris ke-1) & baris data/tfoot biasa (>=6
            // sel = 1:1 dgn kolom leaf) diproses beda dari baris "libur"/"belum ada data"
            // (sedikit sel, pakai colspan besar -- cukup dikurangi 2, bukan dihapus per index).
            function buatKloneTabelHarianRingkas(tableId) {
                const original = document.getElementById(tableId);
                if (!original) return null;
                const clone = original.cloneNode(true);

                const headRow1 = clone.querySelector('thead tr:nth-child(1)');
                if (headRow1 && headRow1.children[3]) headRow1.children[3].setAttribute('colspan', '3');

                const headRow2 = clone.querySelector('thead tr:nth-child(2)');
                if (headRow2 && headRow2.children.length >= 6) {
                    headRow2.children[4].remove();
                    headRow2.children[3].remove();
                    if (headRow2.children[3]) headRow2.children[3].textContent = 'QRIS (Sisa)';
                }

                clone.querySelectorAll('tbody tr, tfoot tr').forEach(function (tr) {
                    if (tr.children.length >= 6) {
                        // Cari DOM index yg menunjuk kolom visual ke-3 (QRIS Asli) —
                        // TIDAK selalu children[3] karena baris tfoot "JUMLAH" punya
                        // cell pertama colspan=2 (No+Tanggal), jadi offset-nya geser.
                        // Dulu asal hapus children[3]+[4] -> di tfoot malah QRIS Sisa
                        // yang terhapus, QRIS Asli yg tersisa -> total QRIS di PDF salah.
                        let acc = 0, idxAsli = -1;
                        for (let i = 0; i < tr.children.length; i++) {
                            if (acc === 3) { idxAsli = i; break; }
                            acc += parseInt(tr.children[i].getAttribute('colspan') || '1', 10);
                        }
                        if (idxAsli !== -1 && idxAsli + 1 < tr.children.length) {
                            tr.children[idxAsli + 1].remove(); // Pencairan QRIS
                            tr.children[idxAsli].remove();     // QRIS Asli — sisakan QRIS Sisa
                        }
                    } else {
                        Array.from(tr.children).forEach(function (cell) {
                            const cs = parseInt(cell.getAttribute('colspan') || '1', 10);
                            if (cs > 2) cell.setAttribute('colspan', String(cs - 2));
                        });
                    }
                });

                return clone;
            }

            // Dipakai saat tabel yang di-html:-capture ke PDF punya sel berisi
            // <input> (mis. "Keterangan Tambahan" di Beban Operasional, atau
            // Uraian/Nominal/Keterangan di Klaim Bulanan) — nilai <input> TIDAK
            // ikut ke .textContent, jadi harus diambil manual dari .value supaya
            // tidak tampil kosong di PDF.
            function isiInputKeCellText(data) {
                if (data.section !== 'body') return;
                const raw = data.cell.raw;
                if (!raw || typeof raw.querySelector !== 'function') return;
                const select = raw.querySelector('select');
                if (select) {
                    // <select> textContent = SEMUA <option> digabung (bukan cuma yg
                    // aktif) — ambil teks opsi yang benar-benar terpilih saja.
                    const opt = select.options[select.selectedIndex];
                    data.cell.text = [opt ? opt.textContent.trim() : '-'];
                    return;
                }
                const input = raw.querySelector('input');
                if (input) {
                    const nilai = (input.value || '').trim();
                    data.cell.text = nilai !== '' ? [nilai] : ['-'];
                }
            }

            // =========================================================
            // EXPORT PDF HARIAN
            //  Hal.1 : 1. Rekapitulasi Pendapatan & Pengeluaran Harian - bulan sebelumnya
            //  Hal.2 : 1. Rekapitulasi Pendapatan & Pengeluaran Harian - bulan berjalan
            //  Hal.3 : 2. Rincian Beban Operasional - bulan berjalan saja
            // =========================================================
            async function exportPdfHarian(mode) {
                const { jsPDF } = window.jspdf;
                const doc = new jsPDF('landscape', 'mm', 'a4');
                const margin = 14;

                const namaCabang = <?= json_encode($nama_cabang ?? 'WBB Cabang') ?>;
                const pengelola  = <?= json_encode($pengelola['nama_pengelola'] ?? '-') ?>;
                const investor   = <?= json_encode($cabang_info['investor'] ?? '-') ?>;
                const picHarian  = <?= json_encode($nama_pic ?? '-') ?>;
                const blnIni     = <?= json_encode(date('F Y', strtotime("$tahun-$bulan-01"))) ?>;
                const blnLalu    = <?= json_encode(date('F Y', mktime(0, 0, 0, (int) $bulan_prev, 1, (int) $tahun_prev))) ?>;
                const ALAMAT     = <?= json_encode($alamat_cabang ?? "Kantor Pusat : Jl. Pamulang Permai Raya, Pamulang Bar., Kec. Pamulang, Kota Tangerang Selatan, Banten 15417") ?>;
                const PHONE      = 'Phone : <?= h($no_hp_cabang ?? "087784838769") ?>';

                const baseStyles = {
                    theme: 'grid',
                    // fontSize/cellPadding sengaja kecil -- tabel "1. Rekapitulasi
                    // Pendapatan & Pengeluaran Harian" bisa sampai ~32+ baris (bulan
                    // penuh, atau periode gabungan closing) dan HARUS selalu muat 1
                    // halaman, tidak boleh meluber ke halaman berikutnya.
                    styles: { fontSize: 5, cellPadding: 0.6, overflow: 'linebreak' },
                    headStyles: { fillColor: [33, 37, 41], textColor: 255, halign: 'center', fontSize: 5 },
                    includeHiddenHtml: true
                };

                const addWatermark = () => {
                    const imgLogo = document.getElementById('logoWWB');
                    if (!imgLogo) return;
                    try {
                        const wmSize = 80, wmX = (297 - wmSize) / 2, wmY = (210 - wmSize) / 2;
                        doc.saveGraphicsState();
                        doc.setGState(new doc.GState({ opacity: 0.08 }));
                        doc.addImage(imgLogo, 'PNG', wmX, wmY, wmSize, wmSize);
                        doc.restoreGraphicsState();
                    } catch (e) { console.warn('watermark:', e); }
                };

                // Kop surat — DISAMAKAN dengan Export PDF. Return: startY untuk tabel.
                function kop(title, periodeLabel) {
                    addWatermark();
                    const startYContent = 12;
                    let textXPosition = margin;
                    const imgLogo = document.getElementById('logoWWB');
                    let logoHeight = 16, logoWidth = 16;
                    if (imgLogo) {
                        try {
                            const ratio = (imgLogo.naturalWidth || 1) / (imgLogo.naturalHeight || 1);
                            logoWidth = logoHeight * ratio;
                            doc.addImage(imgLogo, 'PNG', margin, startYContent, logoWidth, logoHeight);
                            textXPosition = margin + logoWidth + 5;
                        } catch (e) { textXPosition = margin; }
                    }
                    const textYStart = imgLogo ? startYContent + 4.5 : startYContent;
                    doc.setFont('helvetica', 'bold'); doc.setFontSize(14); doc.setTextColor(40, 40, 40);
                    doc.text(BRAND_NAMA, textXPosition, textYStart);
                    doc.setFont('helvetica', 'normal'); doc.setFontSize(8.5); doc.setTextColor(100, 100, 100);
                    // Alamat dibatasi lebar 140mm supaya panjang jadi maks. 2 baris & tidak
                    // menabrak blok keterangan Cabang/Pengelola/dst di sebelah kanan.
                    const alamatLines = doc.splitTextToSize(ALAMAT, 140);
                    doc.text(alamatLines, textXPosition, textYStart + 5);
                    doc.text(PHONE, textXPosition, textYStart + 5 + alamatLines.length * 3.5);
                    doc.autoTable({
                        body: [
                            ['Cabang', ': ' + namaCabang],
                            ['Periode', ': ' + periodeLabel],
                            ['Pengelola', ': ' + pengelola],
                            ['Investor', ': ' + investor],
                            ['PIC', ': ' + picHarian]
                        ],
                        startY: imgLogo ? startYContent + 1.5 : startYContent - 3, theme: 'plain',
                        styles: { fontSize: 8.5, cellPadding: 0.3, fontStyle: 'bold', textColor: [40, 40, 40] },
                        columnStyles: { 0: { cellWidth: 20 }, 1: { cellWidth: 80 } },
                        // Kanan blok ini disamakan dengan ujung kanan garis pembatas di bawah kop
                        // (doc.line(margin, yLine, 283, yLine)) -> 283 - (20+80) = 183.
                        margin: { left: 183, right: margin }
                    });
                    const yLine = startYContent + 24;
                    doc.setDrawColor(200, 200, 200); doc.setLineWidth(0.4); doc.line(margin, yLine, 283, yLine);
                    doc.setFont('helvetica', 'bold'); doc.setFontSize(11); doc.setTextColor(0, 0, 0);
                    doc.text(title, margin, yLine + 7);
                    return yLine + 11;
                }

                // Opsi dari dropdown "Opsi Cetak PDF Harian" di atas (sebelah input
                // Rentang Tanggal Custom). '1' = sertakan halaman "Bulan Kemarin"
                // (default/perilaku lama); '0' = lewati halaman itu & geser nomor
                // halaman Beban Operasional dari "3." ke "2.".
                const sertakanBulanLalu =
                    (document.getElementById('opsiCetakBulanLalu')?.value ?? '1') === '1';

                // Hal. 1 — Rekap harian bulan berjalan
                // PDF Harian sengaja RINGKAS: 3 kolom QRIS (Asli/Pencairan/Sisa) di layar
                // digabung balik jadi 1 kolom "QRIS (Sisa)" saja lewat klon tabel.
                // Opsi "Cetak Pencairan QRIS": '1' = pakai tabel LENGKAP (3 kolom QRIS, sama
                // seperti PDF Bulanan, colOffset 2); '0' = ringkas (colOffset 0).
                const sertakanQris =
                    (document.getElementById('opsiCetakPencairanQris')?.value ?? '0') === '1';
                const qrisOffset = sertakanQris ? 2 : 0;
                const qrisStyles = sertakanQris ? { styles: { fontSize: 5, cellPadding: 0.6 }, headStyles: { fillColor: [52, 58, 64], textColor: 255, halign: 'center', fontSize: 5 } } : {};
                const buatTabelHarian = function (id) {
                    return sertakanQris ? (document.getElementById(id)?.cloneNode(true) ?? null) : buatKloneTabelHarianRingkas(id);
                };
                let ty = kop('1. Rekapitulasi Pendapatan & Pengeluaran Harian - ' + blnIni, blnIni);
                const klonHarianIni = buatTabelHarian('tabelRekapHarian');
                if (klonHarianIni) {
                    doc.autoTable({ html: klonHarianIni, startY: ty, ...baseStyles, ...qrisStyles, didParseCell: function (d) { rekapHarianDidParseCell(d, qrisOffset); } });
                }

                let nomorHalBO = 2;
                if (sertakanBulanLalu) {
                    // Hal. 2 — Rekap harian bulan sebelumnya
                    doc.addPage('a4', 'landscape');
                    ty = kop('2. Rekapitulasi Pendapatan & Pengeluaran Harian - ' + blnLalu, blnLalu);
                    const klonHarianLalu = buatTabelHarian('tabelRekapHarianPrev');
                    if (klonHarianLalu) {
                        doc.autoTable({ html: klonHarianLalu, startY: ty, ...baseStyles, ...qrisStyles, didParseCell: function (d) { rekapHarianDidParseCell(d, qrisOffset); } });
                    }
                    nomorHalBO = 3;
                }

                // Hal. 2/3 — Rincian Beban Operasional bulan berjalan (nomor menyesuaikan
                // apakah halaman bulan kemarin disertakan atau tidak).
                doc.addPage('a4', 'landscape');
                ty = kop(nomorHalBO + '. Rincian Beban Operasional - ' + blnIni, blnIni);
                const t2 = document.querySelector('.table-clean-input');
                const el2 = t2 && (t2.tagName === 'TABLE' ? t2 : t2.querySelector('table'));
                if (el2) {
                    doc.autoTable({ html: el2, startY: ty, ...baseStyles, styles: { fontSize: 8, cellPadding: 1.5 }, didParseCell: isiInputKeCellText });
                }

                // Nama file: "Update Laporan Pembukuan Harian <Cabang> <tanggal LAPORAN>" —
                // pakai tanggal KEMARIN (bukan tanggal cetak/kirim), karena laporan harian
                // selalu berisi data transaksi kemarin (cabang input hari ini untuk kemarin).
                // Nama cabang ada di nama file, TANPA teks/redaksi terpisah saat dikirim ke WA.
                const filenameHarian = <?= json_encode(
                    'Update Laporan Pembukuan Harian ' . $nama_cabang . ' ' . date('j', strtotime('-1 day')) . ' ' . nama_bulan_id((int) date('n', strtotime('-1 day'))) . ' ' . date('Y', strtotime('-1 day')) . '.pdf'
                ) ?>;
                if (mode === 'share') {
                    await sharePdfToWA(doc, filenameHarian);
                } else {
                    doc.save(filenameHarian);
                }
            }

            async function exportPDF(mode) {
                const { jsPDF } = window.jspdf;
                let doc = new jsPDF('landscape', 'mm', 'a4');

                const margin = 14;
                const baseTableStyles = {
                    theme: 'grid',
                    styles: { fontSize: 8, cellPadding: 2 },
                    headStyles: { fillColor: [52, 58, 64], textColor: 255, halign: 'center' }
                };

                function parseAngka(val) {
                    return parseFloat(String(val || 0).replace(/[^0-9,.-]+/g, "").replace(/\./g, "").replace(",", ".")) || 0;
                }

                function formatRupiahPDF(angka) {
                    return 'Rp ' + Math.round(angka || 0).toLocaleString('id-ID');
                }

                const omzet_akumulasi = <?= (float)$penjualan ?>;
                const belanja_akumulasi = <?= (float)$belanja_akumulasi ?>;
                const bo_akumulasi = <?= (float)$bo_akumulasi ?>;
                const pengeluaran_akumulasi = <?= (float)$pengeluaran_akumulasi ?>;

                // Net Profit awal 100% dikurangi Modal Awal (manual) saja. Klaim Bulanan
                // (SEMUA baris) dipotong SEBELUM admin fee dihitung — Pengembalian Dana
                // Talangan (inv_modal, sekarang read-only = subset klaim ber-sumber
                // 'investor') TIDAK ikut mengurangi di sini lagi, cuma dipakai di
                // breakdown Koreksi Dividen Investor di bawah (talangan_val).
                const net_profit_100  = <?= (float) ($laba_bersih_dasar ?? 0) ?>;
                const persen_admin    = <?= (float) ($persen_admin ?? 3) ?>;
                const persen_investor = <?= (float) ($persen_investor ?? 50) ?>;
                const persen_pengelola = <?= (float) ($persen_pengelola ?? 50) ?>;
                // Baca LIVE dari RK_TOTAL_KLAIM_* (di-update tiap user ubah form Klaim
                // Bulanan — lihat _rekap_klaim_bulanan.php). Fallback ke nilai PHP
                // server-side kalau variabel JS belum terdefinisi (edge case init).
                // Supaya PDF ikut nilai klaim terbaru TANPA perlu refresh halaman.
                const total_klaim_bulanan = (typeof RK_TOTAL_KLAIM_BULANAN === 'number') ? RK_TOTAL_KLAIM_BULANAN : <?= (float) ($total_klaim_bulanan ?? 0) ?>;
                const total_klaim_dana_pusat = (typeof RK_TOTAL_KLAIM_DANA_PUSAT === 'number') ? RK_TOTAL_KLAIM_DANA_PUSAT : <?= (float) ($total_klaim_dana_pusat ?? 0) ?>;
                const modal_awal      = angkaBersih('matrik_modal_awal');
                const talangan_val    = parseFloat(document.getElementById('inv_modal')?.value || 0);
                const laba_akumulasi  = net_profit_100 - modal_awal;   // = Net Profit efektif (sebelum klaim)
                const net_profit_setelah_klaim = laba_akumulasi - total_klaim_bulanan;
                const admin_fee_val   = net_profit_setelah_klaim * persen_admin / 100;
                const laba_setelah_admin = net_profit_setelah_klaim - admin_fee_val;
                const share_inv_base  = laba_setelah_admin * persen_investor / 100;
                const share_pgl_base  = laba_setelah_admin * persen_pengelola / 100;

                const addWatermark = (pdfDoc) => {
                    let imgLogo = document.getElementById('logoWWB');
                    if (imgLogo) {
                        try {
                            const pageWidth = 297; const pageHeight = 210; const wmSize = 80;
                            const wmX = (pageWidth - wmSize) / 2; const wmY = (pageHeight - wmSize) / 2;
                            pdfDoc.saveGraphicsState();
                            pdfDoc.setGState(new pdfDoc.GState({ opacity: 0.08 }));
                            pdfDoc.addImage(imgLogo, 'PNG', wmX, wmY, wmSize, wmSize);
                            pdfDoc.restoreGraphicsState();
                        } catch (err) { console.warn("Gagal memuat watermark:", err); }
                    }
                };

                // HALAMAN 1
                addWatermark(doc);
                let startYContent = 12; let textXPosition = margin;
                let imgLogo = document.getElementById('logoWWB'); let logoHeight = 16; let logoWidth = 16;
                if (imgLogo) { try { let ratio = (imgLogo.naturalWidth||1)/(imgLogo.naturalHeight||1); logoWidth = logoHeight * ratio; doc.addImage(imgLogo, 'PNG', margin, startYContent, logoWidth, logoHeight); textXPosition = margin + logoWidth + 5; } catch (e) { textXPosition = margin; } }
                let textYStart = imgLogo ? startYContent + 4.5 : startYContent;
                doc.setFont('helvetica', 'bold'); doc.setFontSize(14); doc.setTextColor(40, 40, 40); doc.text(BRAND_NAMA, textXPosition, textYStart);
                doc.setFont('helvetica', 'normal'); doc.setFontSize(8.5); doc.setTextColor(100, 100, 100);
                // Alamat dibatasi lebar 140mm supaya panjang jadi maks. 2 baris & tidak
                // menabrak blok keterangan Cabang/Pengelola/dst di sebelah kanan.
                let alamatLinesHal1 = doc.splitTextToSize(<?= json_encode($alamat_cabang ?? "Kantor Pusat : Jl. Pamulang Permai Raya, Pamulang Bar., Kec. Pamulang, Kota Tangerang Selatan, Banten 15417") ?>, 140);
                doc.text(alamatLinesHal1, textXPosition, textYStart + 5);
                doc.text('Phone : <?= h($no_hp_cabang ?? "087784838769") ?>', textXPosition, textYStart + 5 + alamatLinesHal1.length * 3.5);
                let infoData = [
                    ['Cabang', ': <?= h($nama_cabang ?? "WBB Cabang") ?>'],
                    ['Periode', ': <?= date("F Y", strtotime("$tahun-$bulan-01")) ?>'],
                    ['Pengelola', ': <?= h($pengelola['nama_pengelola'] ?? "-") ?>'],
                    ['Investor', ': <?= h($cabang_info['investor'] ?? "-") ?>'],
                    ['PIC', ': <?= h($nama_pic ?? "-") ?>']
                ];
                doc.autoTable({ body: infoData, startY: imgLogo ? startYContent + 1.5 : startYContent - 3, theme: 'plain', styles: { fontSize: 8.5, cellPadding: 0.3, fontStyle: 'bold', textColor: [40, 40, 40] }, columnStyles: { 0: { cellWidth: 20 }, 1: { cellWidth: 80 } }, margin: { left: 183, right: margin } });
                let yLine = startYContent + 24; doc.setDrawColor(200, 200, 200); doc.setLineWidth(0.4); doc.line(margin, yLine, 283, yLine);
                let yTabelHarian = yLine + 7; doc.setFont('helvetica', 'bold'); doc.setFontSize(11); doc.setTextColor(0, 0, 0);
                doc.text('1. Rekapitulasi Pendapatan & Pengeluaran Harian - <?= date("F Y", strtotime("$tahun-$bulan-01")) ?>', margin, yTabelHarian);
                // fontSize/cellPadding kecil supaya tabel yang bisa ~32+ baris (bulan
                // penuh / periode gabungan closing) tetap muat 1 halaman, tidak meluber.
                // PDF Bulanan sengaja LENGKAP: tabel apa adanya (3 kolom QRIS Asli/
                // Pencairan/Sisa), tidak digabung seperti PDF Harian -> colOffset 2.
                doc.autoTable({ html: '#tabelRekapHarian', startY: yTabelHarian + 4, ...baseTableStyles, styles: { fontSize: 4.5, cellPadding: 0.5 }, headStyles: { fillColor: [52, 58, 64], textColor: 255, halign: 'center', fontSize: 4.5 }, didParseCell: function (d) { rekapHarianDidParseCell(d, 2); } });

                // HALAMAN 2 — Rincian Beban Operasional SAJA
                doc.addPage(); addWatermark(doc); let y = 15;
                doc.setFontSize(12); doc.setFont('helvetica', 'bold'); doc.text('2. Rincian Beban Operasional', margin, y);
                let t2 = document.querySelector('.table-clean-input'); let elTabel2 = t2?.tagName === 'TABLE' ? t2 : t2?.querySelector('table');
                if (elTabel2) { doc.autoTable({ html: elTabel2, startY: y + 5, ...baseTableStyles, didParseCell: isiInputKeCellText }); }

                // HALAMAN 3 — Matriks Akumulasi + Klaim Bulanan
                doc.addPage(); addWatermark(doc); y = 15;
                doc.setFontSize(12); doc.setFont('helvetica', 'bold'); doc.text('3. Matriks Akumulasi', margin, y);
                let dataMatriks = [
                    ['Omzet Penjualan', formatRupiahPDF(omzet_akumulasi), 'Pendapatan bruto masuk'],
                    ['Pengeluaran Belanja', formatRupiahPDF(belanja_akumulasi), 'Total belanja 1 bulan'],
                    ['Beban Operasional', formatRupiahPDF(bo_akumulasi), 'Total Beban Operasional 1 bulan'],
                    ['Total Pengeluaran', formatRupiahPDF(pengeluaran_akumulasi), 'Belanja + Beban Operasional'],
                    ['Modal Awal', formatRupiahPDF(modal_awal), 'Diisi manual, mengurangi Net Profit awal'],
                    ['Laba Bersih (Net Profit efektif)', formatRupiahPDF(laba_akumulasi), 'Net Profit 100% - Modal Awal'],
                    [`Admin Fee Management (${persen_admin.toString().replace('.', ',')}%)`, formatRupiahPDF(admin_fee_val), 'Potongan Admin Management Pusat dari Net Profit setelah Klaim Bulanan'],
                    ['Klaim Bulanan', formatRupiahPDF(total_klaim_bulanan), 'Lihat rincian "4. Klaim Bulanan" di bawah'],
                ];
                doc.autoTable({ head: [['Komponen Pokok', 'Jumlah', 'Catatan Ringkas']], body: dataMatriks, startY: y + 5, ...baseTableStyles });
                y = doc.lastAutoTable.finalY + 12;

                // "4. Klaim Bulanan" — tabel input dinamis (No/Iuran Beban/Jumlah
                // Akhir/Sumber Dana/Keterangan), ikut di-export persis seperti tampil
                // di layar. Kalau tidak muat di halaman ini, lanjut ke halaman baru
                // (jarang terjadi, cuma jaga-jaga kalau barisnya banyak).
                const elTabelKlaim = document.getElementById('tabelKlaimBulanan');
                if (elTabelKlaim) {
                    if (y > 170) { doc.addPage(); addWatermark(doc); y = 15; }
                    doc.setFontSize(12); doc.setFont('helvetica', 'bold'); doc.text('4. Klaim Bulanan', margin, y);
                    doc.autoTable({ html: elTabelKlaim, startY: y + 5, ...baseTableStyles, didParseCell: isiInputKeCellText });
                }

                // HALAMAN 4 — Koreksi Dividen Investor + Pengelola + Rekapan Hasil Akhir
                doc.addPage(); addWatermark(doc); y = 15;
                doc.setFontSize(12); doc.setFont('helvetica', 'bold'); doc.text('5. Koreksi Dividen: Sisi Investor', margin, y);

                const inv_profit = share_inv_base;
                // inv_sewa = Sewa Ruko (Total) -- sudah dikurangi Klaim Bulanan "Dana Ruko"
                // (lihat hitungCascade() di _rekap_script_matrix.php), bukan angka BO mentah.
                const inv_sewa = parseFloat(document.getElementById('inv_sewa')?.value || <?= (float)($sewa_ruko_total ?? 0) ?>);
                const inv_sewa_potongan = angkaBersih('inv_sewa_potongan') || 0;
                const inv_sewa_sumber = document.getElementById('inv_sewa_sumber')?.value || 'investor';
                const sewa_dana_pusat = (inv_sewa_sumber === 'pusat' && inv_sewa_potongan > 0) ? Math.min(inv_sewa_potongan, inv_sewa) : 0;
                const inv_modal = talangan_val;
                const inv_kasbon = angkaBersih('inv_kasbon');
                const inv_kasbon_sumber = document.getElementById('inv_kasbon_sumber')?.value || 'investor';
                const inv_kasbon_ket = (document.getElementById('inv_kasbon_keterangan')?.value || '').trim();

                // Kasbon SELALU dipotong dari sisi Pengelola (di bawah), tapi
                // penggantiannya cuma masuk Total Bersih Investor kalau sumbernya
                // "Dana Investor" — kalau "Dana Pusat", penggantiannya masuk
                // Admin Management Pusat lewat kasbon_dana_pusat (dipakai di
                // totalAdminGabungan).
                const kasbon_ke_investor = inv_kasbon_sumber === 'investor' ? inv_kasbon : 0;
                const kasbon_dana_pusat = inv_kasbon_sumber === 'pusat' ? inv_kasbon : 0;

                let inv_total_val = Math.max(0, inv_profit + inv_sewa - sewa_dana_pusat + kasbon_ke_investor + inv_modal);

                let dataInvestor = [
                    ['Profit Investor (50%)', formatRupiahPDF(inv_profit)],
                    [LABEL_SEWA + ' (Total)', formatRupiahPDF(inv_sewa)],
                    ...(sewa_dana_pusat > 0 ? [['Potongan ' + LABEL_SEWA + ' (ke Dana Pusat)', '- ' + formatRupiahPDF(sewa_dana_pusat)]] : []),
                    ...(inv_modal > 0 ? [['Pengembalian Dana Talangan (Klaim Bulanan "Dana Investor")', formatRupiahPDF(inv_modal)]] : []),
                    ['Kasbon Pengelola (sumber: ' + ({ investor: 'Dana Investor', pusat: 'Dana Pusat', warung: 'Dana Warung' }[inv_kasbon_sumber] || 'Dana Investor') + ')' + (inv_kasbon_ket ? ' — ' + inv_kasbon_ket : ''), formatRupiahPDF(kasbon_ke_investor)],
                    ['TOTAL BERSIH INVESTOR', formatRupiahPDF(inv_total_val)],
                ];
                doc.autoTable({ head: [['Keterangan Komponen', 'Nilai']], body: dataInvestor, startY: y + 5, ...baseTableStyles });
                y = doc.lastAutoTable.finalY + 12;

                doc.setFontSize(12); doc.setFont('helvetica', 'bold'); doc.text('6. Koreksi Dividen: Sisi Pengelola', margin, y);

                const pgl_profit = share_pgl_base;
                const elSelectFee = document.getElementById('pgl_admin_persen');
                const pct_admin = parseFloat(elSelectFee?.value || <?= (float)($persen_admin ?? 3) ?>);
                const pgl_service_fee = (pgl_profit * pct_admin) / 100;
                const pgl_kasbon = angkaBersih('inv_kasbon');
                const pgl_dana_pengelola = <?= (float) ($total_klaim_dana_pengelola ?? 0) ?>;
                const pct_bersih = 50 - pct_admin;
                const pgl_total_val = Math.max(0, pgl_profit - pgl_service_fee - pgl_kasbon + pgl_dana_pengelola);

                const str_pct_admin = pct_admin.toString().replace('.', ',');
                const str_pct_bersih = pct_bersih.toString().replace('.', ',');

                let dataPengelola = [
                    ['Profit Pengelola (50%)', formatRupiahPDF(pgl_profit)],
                    [`Service Fee / Admin (${str_pct_admin}%)`, formatRupiahPDF(pgl_service_fee)],
                    ['Potongan Kasbon', formatRupiahPDF(pgl_kasbon)],
                    ...(pgl_dana_pengelola > 0 ? [['Pengembalian Klaim Dana Pengelola', formatRupiahPDF(pgl_dana_pengelola)]] : []),
                    [`TOTAL BERSIH PENGELOLA (${str_pct_bersih}%)`, formatRupiahPDF(pgl_total_val)]
                ];
                doc.autoTable({ head: [['Keterangan Komponen', 'Nilai']], body: dataPengelola, startY: y + 5, ...baseTableStyles });
                y = doc.lastAutoTable.finalY + 12;

                // UPDATE FINAL DULU BARU AMBIL TABLE
                if (document.getElementById('final_inv')) document.getElementById('final_inv').innerText = formatRupiahPDF(inv_total_val);
                if (document.getElementById('final_pgl')) document.getElementById('final_pgl').innerText = formatRupiahPDF(pgl_total_val);
                const admin3Persen = admin_fee_val; // 3% dari Net Profit efektif
                const totalAdminGabungan = admin3Persen + pgl_service_fee + total_klaim_dana_pusat + kasbon_dana_pusat + sewa_dana_pusat;
                if (document.getElementById('final_admin')) document.getElementById('final_admin').innerText = formatRupiahPDF(totalAdminGabungan);

                doc.setFontSize(12); doc.setFont('helvetica', 'bold'); doc.text('7. Rekapan Hasil Akhir Keuntungan (Distribusi Payroll)', margin, y);
                let wrapperPayroll = document.querySelector('.card.border-0.mb-5');
                let elTabel6 = wrapperPayroll?.querySelector('table');
                if (elTabel6) {
                    doc.autoTable({ html: elTabel6, startY: y + 5, ...baseTableStyles, columnStyles: { 5: { halign: 'right' } } });
                    y = doc.lastAutoTable.finalY + 10;
                }

                // Total Hasil Revenue Sharing = Total Net Diterima Investor + Pengelola + Admin Management
                const totalRevenueSharing = inv_total_val + pgl_total_val + totalAdminGabungan;
                doc.autoTable({
                    body: [['TOTAL HASIL REVENUE SHARING', formatRupiahPDF(totalRevenueSharing)]],
                    startY: y,
                    theme: 'grid',
                    styles: { fontSize: 10, cellPadding: 3, fontStyle: 'bold' },
                    bodyStyles: { fillColor: [67, 24, 255], textColor: 255 },
                    columnStyles: { 1: { halign: 'right' } },
                });

                const filenameFull = "<?= h($nama_file_export) ?>.pdf";
                if (mode === 'share') {
                    await sharePdfToWA(doc, filenameFull);
                } else {
                    doc.save(filenameFull);
                }
            }

            // =========================================================
            // EXPORT EXCEL HARIAN — sheet per sheet menyamai isi Export PDF Harian:
            //  Sheet 1: Rekap harian bulan berjalan
            //  Sheet 2: Rekap harian bulan sebelumnya
            //  Sheet 3: Rincian Beban Operasional bulan berjalan
            // Catatan penting: sheet_add_dom() HARUS pakai { raw: true } — tanpa itu
            // SheetJS mencoba menebak angka dari teks tampilan & salah kaprah dengan
            // format Indonesia (mis. "500.000" terbaca sebagai 500, bukan 500000).
            // { raw: true } menjaga sel tetap berisi teks tampilan apa adanya.
            // =========================================================
            function exportExcelHarian() {
                const namaCabang = <?= json_encode($nama_cabang ?? 'WBB Cabang') ?>;
                const pengelola  = <?= json_encode($pengelola['nama_pengelola'] ?? '-') ?>;
                const investor   = <?= json_encode($cabang_info['investor'] ?? '-') ?>;
                const picHarian  = <?= json_encode($nama_pic ?? '-') ?>;
                const blnIni     = <?= json_encode(date('F Y', strtotime("$tahun-$bulan-01"))) ?>;
                const blnLalu    = <?= json_encode(date('F Y', mktime(0, 0, 0, (int) $bulan_prev, 1, (int) $tahun_prev))) ?>;

                function sheetInfoTabel(judul, periodeLabel, tableEl) {
                    const ws = XLSX.utils.aoa_to_sheet([
                        [BRAND_NAMA],
                        [judul],
                        [],
                        ['Cabang', namaCabang],
                        ['Periode', periodeLabel],
                        ['Pengelola', pengelola],
                        ['Investor', investor],
                        ['PIC', picHarian],
                        [],
                    ]);
                    if (tableEl) XLSX.utils.sheet_add_dom(ws, tableEl, { origin: -1, raw: true });
                    return ws;
                }

                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb,
                    sheetInfoTabel('1. Rekapitulasi Pendapatan & Pengeluaran Harian - ' + blnIni, blnIni, document.querySelector('#tabelRekapHarian')),
                    'Rekap Bulan Ini');
                XLSX.utils.book_append_sheet(wb,
                    sheetInfoTabel('1. Rekapitulasi Pendapatan & Pengeluaran Harian - ' + blnLalu, blnLalu, document.querySelector('#tabelRekapHarianPrev')),
                    'Rekap Bulan Lalu');

                const t2 = document.querySelector('.table-clean-input');
                const elBO = t2 && (t2.tagName === 'TABLE' ? t2 : t2.querySelector('table'));
                const wsBO = XLSX.utils.aoa_to_sheet([['2. Rincian Beban Operasional - ' + blnIni], []]);
                if (elBO) XLSX.utils.sheet_add_dom(wsBO, elBO, { origin: -1, raw: true });
                XLSX.utils.book_append_sheet(wb, wsBO, 'Rincian Beban Operasional');

                // Tanggal KEMARIN juga di sini, samakan dengan filenameHarian (PDF) di atas.
                const filenameHarianXLS = <?= json_encode(
                    'Update Laporan Pembukuan Harian ' . $nama_cabang . ' ' . date('j', strtotime('-1 day')) . ' ' . nama_bulan_id((int) date('n', strtotime('-1 day'))) . ' ' . date('Y', strtotime('-1 day')) . '.xlsx'
                ) ?>;
                XLSX.writeFile(wb, filenameHarianXLS);
            }

            // =========================================================
            // EXPORT EXCEL BULANAN — sheet per sheet menyamai isi Export PDF (lengkap):
            //  Rekap Harian, Rincian BO, Matriks Akumulasi, Koreksi Investor,
            //  Koreksi Pengelola, Distribusi Payroll. Rumus & nilai SAMA PERSIS dengan
            //  exportPDF() — dibaca dari input form yang sama pada saat tombol diklik.
            // =========================================================
            function exportExcel() {
                function formatRupiahXLS(angka) {
                    return 'Rp ' + Math.round(angka || 0).toLocaleString('id-ID');
                }

                const omzet_akumulasi = <?= (float)$penjualan ?>;
                const belanja_akumulasi = <?= (float)$belanja_akumulasi ?>;
                const bo_akumulasi = <?= (float)$bo_akumulasi ?>;
                const pengeluaran_akumulasi = <?= (float)$pengeluaran_akumulasi ?>;

                const net_profit_100  = <?= (float) ($laba_bersih_dasar ?? 0) ?>;
                const persen_admin    = <?= (float) ($persen_admin ?? 3) ?>;
                const persen_investor = <?= (float) ($persen_investor ?? 50) ?>;
                const persen_pengelola = <?= (float) ($persen_pengelola ?? 50) ?>;
                // Baca LIVE dari RK_TOTAL_KLAIM_* (di-update tiap user ubah form Klaim
                // Bulanan — lihat _rekap_klaim_bulanan.php). Fallback ke nilai PHP
                // server-side kalau variabel JS belum terdefinisi (edge case init).
                // Supaya PDF ikut nilai klaim terbaru TANPA perlu refresh halaman.
                const total_klaim_bulanan = (typeof RK_TOTAL_KLAIM_BULANAN === 'number') ? RK_TOTAL_KLAIM_BULANAN : <?= (float) ($total_klaim_bulanan ?? 0) ?>;
                const total_klaim_dana_pusat = (typeof RK_TOTAL_KLAIM_DANA_PUSAT === 'number') ? RK_TOTAL_KLAIM_DANA_PUSAT : <?= (float) ($total_klaim_dana_pusat ?? 0) ?>;
                const modal_awal      = angkaBersih('matrik_modal_awal');
                const talangan_val    = parseFloat(document.getElementById('inv_modal')?.value || 0);
                const laba_akumulasi  = net_profit_100 - modal_awal;
                const net_profit_setelah_klaim = laba_akumulasi - total_klaim_bulanan;
                const admin_fee_val   = net_profit_setelah_klaim * persen_admin / 100;
                const laba_setelah_admin = net_profit_setelah_klaim - admin_fee_val;
                const share_inv_base  = laba_setelah_admin * persen_investor / 100;
                const share_pgl_base  = laba_setelah_admin * persen_pengelola / 100;

                const namaCabangX = <?= json_encode($nama_cabang ?? 'WBB Cabang') ?>;
                const pengelolaX  = <?= json_encode($pengelola['nama_pengelola'] ?? '-') ?>;
                const investorX   = <?= json_encode($cabang_info['investor'] ?? '-') ?>;
                const picX        = <?= json_encode($nama_pic ?? '-') ?>;
                const periodeX    = <?= json_encode(date('F Y', strtotime("$tahun-$bulan-01"))) ?>;

                const wb = XLSX.utils.book_new();

                // Sheet 1: Rekap Harian
                const ws1 = XLSX.utils.aoa_to_sheet([
                    [BRAND_NAMA],
                    ['1. Rekapitulasi Pendapatan & Pengeluaran Harian - ' + periodeX],
                    [],
                    ['Cabang', namaCabangX],
                    ['Periode', periodeX],
                    ['Pengelola', pengelolaX],
                    ['Investor', investorX],
                    ['PIC', picX],
                    [],
                ]);
                const tblRekap = document.querySelector('#tabelRekapHarian');
                if (tblRekap) XLSX.utils.sheet_add_dom(ws1, tblRekap, { origin: -1, raw: true });
                XLSX.utils.book_append_sheet(wb, ws1, 'Rekap Harian');

                // Sheet 2: Rincian Beban Operasional
                const t2 = document.querySelector('.table-clean-input');
                const elBO = t2 && (t2.tagName === 'TABLE' ? t2 : t2.querySelector('table'));
                const ws2 = XLSX.utils.aoa_to_sheet([['2. Rincian Beban Operasional'], []]);
                if (elBO) XLSX.utils.sheet_add_dom(ws2, elBO, { origin: -1, raw: true });
                XLSX.utils.book_append_sheet(wb, ws2, 'Rincian Beban Operasional');

                // Sheet: 4. Klaim Bulanan
                const elKlaimX = document.getElementById('tabelKlaimBulanan');
                if (elKlaimX) {
                    const wsKlaim = XLSX.utils.aoa_to_sheet([['4. Klaim Bulanan'], []]);
                    XLSX.utils.sheet_add_dom(wsKlaim, elKlaimX, { origin: -1, raw: true });
                    XLSX.utils.book_append_sheet(wb, wsKlaim, 'Klaim Bulanan');
                }

                // Sheet 3: Matriks Akumulasi
                const dataMatriksX = [
                    ['Komponen Pokok', 'Jumlah', 'Catatan Ringkas'],
                    ['Omzet Penjualan', formatRupiahXLS(omzet_akumulasi), 'Pendapatan bruto masuk'],
                    ['Pengeluaran Belanja', formatRupiahXLS(belanja_akumulasi), 'Total belanja 1 bulan'],
                    ['Beban Operasional', formatRupiahXLS(bo_akumulasi), 'Total Beban Operasional 1 bulan'],
                    ['Total Pengeluaran', formatRupiahXLS(pengeluaran_akumulasi), 'Belanja + Beban Operasional'],
                    ['Modal Awal', formatRupiahXLS(modal_awal), 'Diisi manual, mengurangi Net Profit awal'],
                    ['Laba Bersih (Net Profit efektif)', formatRupiahXLS(laba_akumulasi), 'Net Profit 100% - Modal Awal'],
                    ['Klaim Bulanan', formatRupiahXLS(total_klaim_bulanan), 'Lihat rincian "4. Klaim Bulanan" di sheet lain'],
                ];
                XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet([['3. Matriks Akumulasi'], [], ...dataMatriksX]), 'Matriks Akumulasi');

                // Sheet 4: Koreksi Dividen — Investor
                const inv_profit = share_inv_base;
                // inv_sewa = Sewa Ruko (Total) -- sudah dikurangi Klaim Bulanan "Dana Ruko".
                const inv_sewa = parseFloat(document.getElementById('inv_sewa')?.value || <?= (float)($sewa_ruko_total ?? 0) ?>);
                const inv_sewa_potongan = angkaBersih('inv_sewa_potongan') || 0;
                const inv_sewa_sumber = document.getElementById('inv_sewa_sumber')?.value || 'investor';
                const sewa_dana_pusat = (inv_sewa_sumber === 'pusat' && inv_sewa_potongan > 0) ? Math.min(inv_sewa_potongan, inv_sewa) : 0;
                const inv_modal = talangan_val;
                const inv_kasbon = angkaBersih('inv_kasbon');
                const inv_kasbon_sumber = document.getElementById('inv_kasbon_sumber')?.value || 'investor';
                const inv_kasbon_ket = (document.getElementById('inv_kasbon_keterangan')?.value || '').trim();

                const kasbon_ke_investor = inv_kasbon_sumber === 'investor' ? inv_kasbon : 0;
                const kasbon_dana_pusat = inv_kasbon_sumber === 'pusat' ? inv_kasbon : 0;

                let inv_total_val = Math.max(0, inv_profit + inv_sewa - sewa_dana_pusat + kasbon_ke_investor + inv_modal);

                const dataInvestorX = [
                    ['Keterangan Komponen', 'Nilai'],
                    ['Profit Investor (50%)', formatRupiahXLS(inv_profit)],
                    [LABEL_SEWA + ' (Total)', formatRupiahXLS(inv_sewa)],
                    ...(sewa_dana_pusat > 0 ? [['Potongan ' + LABEL_SEWA + ' (ke Dana Pusat)', '- ' + formatRupiahXLS(sewa_dana_pusat)]] : []),
                    ...(inv_modal > 0 ? [['Pengembalian Dana Talangan (Klaim Bulanan "Dana Investor")', formatRupiahXLS(inv_modal)]] : []),
                    ['Kasbon Pengelola (sumber: ' + ({ investor: 'Dana Investor', pusat: 'Dana Pusat', warung: 'Dana Warung' }[inv_kasbon_sumber] || 'Dana Investor') + ')' + (inv_kasbon_ket ? ' — ' + inv_kasbon_ket : ''), formatRupiahXLS(kasbon_ke_investor)],
                    ['TOTAL BERSIH INVESTOR', formatRupiahXLS(inv_total_val)],
                ];
                XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet([['5. Koreksi Dividen: Sisi Investor'], [], ...dataInvestorX]), 'Koreksi Investor');

                // Sheet 5: Koreksi Dividen — Pengelola
                const pgl_profit = share_pgl_base;
                const elSelectFee = document.getElementById('pgl_admin_persen');
                const pct_admin = parseFloat(elSelectFee?.value || <?= (float)($persen_admin ?? 3) ?>);
                const pgl_service_fee = (pgl_profit * pct_admin) / 100;
                const pgl_kasbon = angkaBersih('inv_kasbon');
                const pgl_dana_pengelola = <?= (float) ($total_klaim_dana_pengelola ?? 0) ?>;
                const pct_bersih = 50 - pct_admin;
                const pgl_total_val = Math.max(0, pgl_profit - pgl_service_fee - pgl_kasbon + pgl_dana_pengelola);
                const str_pct_admin = pct_admin.toString().replace('.', ',');
                const str_pct_bersih = pct_bersih.toString().replace('.', ',');

                const dataPengelolaX = [
                    ['Keterangan Komponen', 'Nilai'],
                    ['Profit Pengelola (50%)', formatRupiahXLS(pgl_profit)],
                    ['Service Fee / Admin (' + str_pct_admin + '%)', formatRupiahXLS(pgl_service_fee)],
                    ['Potongan Kasbon', formatRupiahXLS(pgl_kasbon)],
                    ...(pgl_dana_pengelola > 0 ? [['Pengembalian Klaim Dana Pengelola', formatRupiahXLS(pgl_dana_pengelola)]] : []),
                    ['TOTAL BERSIH PENGELOLA (' + str_pct_bersih + '%)', formatRupiahXLS(pgl_total_val)],
                ];
                XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet([['6. Koreksi Dividen: Sisi Pengelola'], [], ...dataPengelolaX]), 'Koreksi Pengelola');

                // Sheet 6: Distribusi Payroll — samakan dulu angka final_inv/final_pgl/final_admin
                // di halaman (persis seperti exportPDF()) sebelum tabelnya dibaca.
                if (document.getElementById('final_inv')) document.getElementById('final_inv').innerText = formatRupiahXLS(inv_total_val);
                if (document.getElementById('final_pgl')) document.getElementById('final_pgl').innerText = formatRupiahXLS(pgl_total_val);
                const totalAdminGabunganX = admin_fee_val + pgl_service_fee + total_klaim_dana_pusat + kasbon_dana_pusat + sewa_dana_pusat;
                if (document.getElementById('final_admin')) document.getElementById('final_admin').innerText = formatRupiahXLS(totalAdminGabunganX);

                const wrapperPayroll = document.querySelector('.card.border-0.mb-5');
                const elTabel6 = wrapperPayroll?.querySelector('table');
                const ws6 = XLSX.utils.aoa_to_sheet([['7. Rekapan Hasil Akhir Keuntungan (Distribusi Payroll)'], []]);
                if (elTabel6) XLSX.utils.sheet_add_dom(ws6, elTabel6, { origin: -1, raw: true });
                XLSX.utils.book_append_sheet(wb, ws6, 'Distribusi Payroll');

                const filenameFullXLS = "<?= h($nama_file_export) ?>.xlsx";
                XLSX.writeFile(wb, filenameFullXLS);
            }
        </script>
