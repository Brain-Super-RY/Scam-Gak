#!/usr/bin/env bash
# Smoke test panel customer + panel admin (alur HTTP + pemeriksaan isi database).
#
# HANYA jalankan pada database UJI yang baru dibuat (skrip membuat dan menghapus data).
# Prasyarat:
#   1. .env: DB_ENABLED=true dan DB_* menunjuk ke database uji
#   2. buat database, impor database/schema.sql ke dalamnya, lalu: php database/seed_rules.php
#   3. ADMIN_PASSWORD='admin-uji-12345' php database/create_admin.php admin_uji
#   4. Server jalan: php -S 127.0.0.1:8097 -t public
# Pakai:
#   SMOKE_CONFIRM=ya MYSQL_CMD="mysql -uroot" bash tests/smoke.sh
#   (opsional: BASE_URL=http://127.0.0.1:8097)
set -u
cd "$(dirname "$0")/.."
B=${BASE_URL:-http://127.0.0.1:8097}
MYSQL_CMD=${MYSQL_CMD:-mysql -uroot}
DB=${SMOKE_DB:-scamgak}   # nama database uji (samakan dengan DB_NAME di .env)

if [ "${SMOKE_CONFIRM:-}" != "ya" ]; then
  echo "Set SMOKE_CONFIRM=ya untuk melanjutkan (hanya untuk database uji kosong)."; exit 1
fi
if [ "$($MYSQL_CMD -N -e "select count(*) from $DB.checks" 2>/dev/null)" != "0" ]; then
  echo "Database scamgak tidak kosong atau tidak bisa diakses. Gunakan database uji yang baru."; exit 1
fi
if ! curl -s -o /dev/null "$B/"; then echo "Server tidak merespons di $B"; exit 1; fi

PASS=0; FAIL=0
ok() { if [ "$1" = "$2" ]; then PASS=$((PASS+1)); echo "  PASS  $3"; else FAIL=$((FAIL+1)); echo "  FAIL  $3  (dapat: [$1] harap: [$2])"; fi; }
has() { if grep -q -- "$2" "$1"; then PASS=$((PASS+1)); echo "  PASS  $3"; else FAIL=$((FAIL+1)); echo "  FAIL  $3  (tidak ada: $2)"; fi; }
hasnt() { if grep -q -- "$2" "$1"; then FAIL=$((FAIL+1)); echo "  FAIL  $3  (ada: $2)"; else PASS=$((PASS+1)); echo "  PASS  $3"; fi; }
sql() { $MYSQL_CMD -N -e "use $DB; $1"; }
tok() { curl -s -b "$1" -c "$1" "$B/" | grep -o 'name="_csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
post() { local jar=$1 path=$2; shift 2; local T; T=$(tok "$jar"); curl -s -b "$jar" -c "$jar" -o /tmp/out.html -w "%{http_code} %{redirect_url}" -X POST "$B$path" --data-urlencode "_csrf=$T" "$@"; }
get() { curl -s -b "$1" -c "$1" -o /tmp/out.html -w "%{http_code} %{redirect_url}" "$B$2"; }
rm -f /tmp/jA /tmp/jU /tmp/jU2 /tmp/jAd

echo "== 1. Pemeriksaan anonim dengan DB aktif =="
r=$(post /tmp/jA /periksa --data-urlencode "message=Selamat! Anda menang undian. Kirim kode OTP segera"); ok "$r" "303 $B/hasil" "POST /periksa redirect"
get /tmp/jA /hasil >/dev/null; has /tmp/out.html "Kemungkinan scam" "hasil tinggi tampil"; has /tmp/out.html "Mau menyimpan riwayat" "ajakan masuk untuk anonim"
ok "$(sql 'select count(*) from checks where user_id is null')" "1" "cek anonim tersimpan, user_id NULL"
ok "$(sql 'select count(*) from checks where input_masked is not null')" "0" "teks TIDAK disimpan tanpa persetujuan"
ok "$(sql 'select count(*) from check_flags')" "3" "tanda cocok tersimpan (3)"
r=$(post /tmp/jA /umpan-balik --data-urlencode "helpful=1"); ok "$r" "303 $B/hasil" "umpan balik diterima"
get /tmp/jA /hasil >/dev/null; has /tmp/out.html "Terima kasih atas masukanmu" "umpan balik: pesan terima kasih"
post /tmp/jA /umpan-balik --data-urlencode "helpful=0" >/dev/null
ok "$(sql 'select count(*) from feedback')" "1" "umpan balik ganda diabaikan"
post /tmp/jA /periksa --data-urlencode "message=Nomor saya 081234567890 rek 1234567890123" --data-urlencode "consent=1" >/dev/null
ok "$(sql "select input_masked from checks order by id desc limit 1")" "Nomor saya [nomor-telepon] rek [angka-panjang]" "dengan persetujuan: teks disimpan SUDAH disamarkan"

echo "== 2. Panel customer: daftar =="
r=$(get /tmp/jU /akun); ok "$r" "303 $B/masuk" "/akun tanpa login -> /masuk"
r=$(post /tmp/jU /daftar --data-urlencode "username=ab" --data-urlencode "password=short" --data-urlencode "password_confirm=beda"); ok "${r%% *}" "422" "daftar tidak valid -> 422"
has /tmp/out.html "3–30 karakter" "galat username"; has /tmp/out.html "minimal 8 karakter" "galat sandi pendek"; has /tmp/out.html "tidak sama" "galat konfirmasi"
r=$(post /tmp/jU /daftar --data-urlencode "username=budi_uji" --data-urlencode "password=sandi-budi-123" --data-urlencode "password_confirm=sandi-budi-123"); ok "$r" "303 $B/akun" "daftar sukses -> /akun"
get /tmp/jU /akun >/dev/null; has /tmp/out.html "Halo, budi_uji" "dasbor akun tampil"
ok "$(sql "select left(password_hash,4) from users where username='budi_uji'")" '$2y$' "sandi di-hash (bcrypt)"
r=$(post /tmp/jU2 /daftar --data-urlencode "username=BUDI_UJI" --data-urlencode "password=sandi-lain-123" --data-urlencode "password_confirm=sandi-lain-123"); ok "${r%% *}" "422" "username duplikat (case-insensitive) ditolak"

echo "== 3. Riwayat pribadi =="
post /tmp/jU /periksa --data-urlencode "message=Pihak bank minta kode OTP dan PIN segera" >/dev/null
post /tmp/jU /periksa --data-urlencode "message=Besok rapat jam 10 ya" >/dev/null
ok "$(sql "select count(*) from checks where user_id=(select id from users where username='budi_uji')")" "2" "2 cek tersimpan di akun budi"
get /tmp/jU /akun >/dev/null; has /tmp/out.html "Detail" "riwayat tampil"; has /tmp/out.html "tidak disimpan" "teks pesan tidak disimpan (tanpa persetujuan)"
CID=$(sql "select id from checks where user_id=(select id from users where username='budi_uji') order by id limit 1")
r=$(get /tmp/jU /akun/riwayat/$CID); ok "${r%% *}" "200" "detail cek milik sendiri"
has /tmp/out.html "Tanda yang cocok" "detail memuat tanda yang cocok"

echo "== 4. Isolasi antar-pengguna =="
post /tmp/jU2 /daftar --data-urlencode "username=sari_uji" --data-urlencode "password=sandi-sari-123" --data-urlencode "password_confirm=sandi-sari-123" >/dev/null
r=$(get /tmp/jU2 /akun/riwayat/$CID); ok "${r%% *}" "404" "pengguna lain TIDAK bisa membuka detail cek orang lain"
r=$(post /tmp/jU2 /akun/riwayat/$CID/hapus); ok "$(sql "select count(*) from checks where id=$CID")" "1" "pengguna lain TIDAK bisa menghapus cek orang lain"
r=$(post /tmp/jU /akun/riwayat/$CID/hapus); ok "$(sql "select count(*) from checks where id=$CID")" "0" "pemilik bisa menghapus cek sendiri"

echo "== 5. Keamanan sesi/CSRF =="
r=$(curl -s -b /tmp/jU -o /dev/null -w "%{http_code} %{redirect_url}" -X POST $B/akun/riwayat/hapus-semua); ok "$r" "303 $B/akun" "POST tanpa CSRF ditolak (kembali ke halaman asal)"
ok "$(sql "select count(*) from checks where user_id=(select id from users where username='budi_uji')")" "1" "data tidak terhapus tanpa CSRF"
r=$(get /tmp/jU /admin); ok "$r" "303 $B/admin/masuk" "sesi pengguna TIDAK memberi akses admin"

echo "== 6. Ganti sandi & masuk ulang =="
r=$(post /tmp/jU /akun/pengaturan/sandi --data-urlencode "current_password=salah" --data-urlencode "new_password=baru-12345" --data-urlencode "new_password_confirm=baru-12345"); get /tmp/jU /akun/pengaturan >/dev/null; has /tmp/out.html "saat ini salah" "sandi lama salah ditolak"
post /tmp/jU /akun/pengaturan/sandi --data-urlencode "current_password=sandi-budi-123" --data-urlencode "new_password=baru-12345" --data-urlencode "new_password_confirm=baru-12345" >/dev/null
get /tmp/jU /akun/pengaturan >/dev/null; has /tmp/out.html "berhasil diubah" "ganti sandi sukses"
post /tmp/jU /keluar >/dev/null; r=$(get /tmp/jU /akun); ok "$r" "303 $B/masuk" "setelah keluar /akun butuh login"
r=$(post /tmp/jU /masuk --data-urlencode "username=budi_uji" --data-urlencode "password=sandi-budi-123"); ok "$r" "303 $B/masuk" "sandi lama tidak lagi berlaku"
r=$(post /tmp/jU /masuk --data-urlencode "username=budi_uji" --data-urlencode "password=baru-12345"); ok "$r" "303 $B/akun" "sandi baru bisa masuk"

echo "== 7. Pembatasan percobaan masuk =="
sql "delete from login_attempts"; rm -f /tmp/jT
for i in 1 2 3 4 5; do post /tmp/jT /masuk --data-urlencode "username=sari_uji" --data-urlencode "password=salah$i" >/dev/null; done
ok "$(sql 'select count(*) from login_attempts')" "5" "5 percobaan gagal tercatat"
r=$(post /tmp/jT /masuk --data-urlencode "username=sari_uji" --data-urlencode "password=sandi-sari-123"); ok "$r" "303 $B/masuk" "percobaan ke-6 (sandi BENAR) tetap ditolak"
get /tmp/jT /masuk >/dev/null; has /tmp/out.html "Terlalu banyak percobaan" "pesan pembatasan tampil"
r=$(get /tmp/jT /akun); ok "$r" "303 $B/masuk" "tidak ada sesi login terbentuk saat diblokir"
ok "$(sql 'select count(*) from login_attempts')" "5" "percobaan yang diblokir tidak menambah catatan"
ok "$(sql "select count(*) from login_attempts where ip_hash like '%127%' or id_hash like '%sari%'")" "0" "IP/username mentah TIDAK disimpan"
ok "$(sql 'select max(char_length(ip_hash)) from login_attempts')" "64" "yang disimpan hash 64 karakter (HMAC-SHA256)"
sql "delete from login_attempts"
r=$(post /tmp/jT /masuk --data-urlencode "username=sari_uji" --data-urlencode "password=sandi-sari-123"); ok "$r" "303 $B/akun" "setelah catatan dihapus (simulasi 15 menit lewat), bisa masuk"
post /tmp/jT /keluar >/dev/null

echo "== 8. Hapus akun =="
r=$(post /tmp/jU /akun/pengaturan/hapus --data-urlencode "password=salah"); get /tmp/jU /akun/pengaturan >/dev/null; has /tmp/out.html "Akun tidak dihapus" "hapus akun dengan sandi salah ditolak"
post /tmp/jU /akun/pengaturan/hapus --data-urlencode "password=baru-12345" >/dev/null
ok "$(sql "select count(*) from users where username='budi_uji'")" "0" "akun terhapus"
ok "$(sql "select count(*) from checks where user_id is not null")" "0" "riwayat akun ikut terhapus (cascade)"

echo "== 9. Panel admin: akses dan login =="
for p in /admin /admin/aturan /admin/dataset /admin/cek /admin/pengguna /admin/uji /admin/dataset/ekspor /admin/sandi; do
  r=$(get /tmp/jAd $p); ok "$r" "303 $B/admin/masuk" "tanpa login $p -> login admin"
done
r=$(post /tmp/jAd /admin/masuk --data-urlencode "username=admin_uji" --data-urlencode "password=salah"); ok "$r" "303 $B/admin/masuk" "login admin sandi salah ditolak"
r=$(post /tmp/jAd /admin/masuk --data-urlencode "username=admin_uji" --data-urlencode "password=admin-uji-12345"); ok "$r" "303 $B/admin" "login admin sukses"
r=$(get /tmp/jAd /admin); ok "${r%% *}" "200" "dasbor admin"; has /tmp/out.html "Total pemeriksaan" "dasbor memuat statistik"; has /tmp/out.html 'noindex' "admin noindex"
for p in /admin/aturan /admin/dataset /admin/cek /admin/pengguna /admin/uji /admin/sandi /admin/aturan/baru /admin/dataset/baru; do r=$(get /tmp/jAd $p); ok "${r%% *}" "200" "admin $p"; done

echo "== 10. Admin: aturan red flag =="
r=$(post /tmp/jAd /admin/aturan/simpan --data-urlencode "code=uji_baru" --data-urlencode "category=uji" --data-urlencode "label=Kata rahasia uji" --data-urlencode "reason=Pesan memuat kata rahasia uji yang tidak wajar." --data-urlencode 'pattern=~\bkatarahasia\b~u' --data-urlencode "weight=40" --data-urlencode "is_active=1"); ok "$r" "303 $B/admin/aturan" "tambah aturan valid"
r=$(post /tmp/jAd /admin/aturan/simpan --data-urlencode "code=uji_baru" --data-urlencode "category=uji" --data-urlencode "label=Duplikat" --data-urlencode "reason=Penjelasan cukup panjang ya." --data-urlencode 'pattern=~x~u' --data-urlencode "weight=10"); ok "${r%% *}" "422" "kode duplikat ditolak"; has /tmp/out.html "Kode sudah dipakai" "pesan kode duplikat"
r=$(post /tmp/jAd /admin/aturan/simpan --data-urlencode "code=regex_rusak" --data-urlencode "category=uji" --data-urlencode "label=Regex rusak" --data-urlencode "reason=Penjelasan cukup panjang ya." --data-urlencode 'pattern=~(abc~u' --data-urlencode "weight=10"); ok "${r%% *}" "422" "regex tidak valid ditolak"; has /tmp/out.html "tidak valid" "pesan regex tidak valid"
r=$(post /tmp/jAd /admin/aturan/simpan --data-urlencode "code=regex_berat" --data-urlencode "category=uji" --data-urlencode "label=Regex berat" --data-urlencode "reason=Penjelasan cukup panjang ya." --data-urlencode 'pattern=~^(a+)+$~u' --data-urlencode "weight=10"); ok "${r%% *}" "422" "regex catastrophic backtracking ditolak"; has /tmp/out.html "terlalu berat" "pesan regex berat"
r=$(post /tmp/jAd /admin/aturan/simpan --data-urlencode "code=Bobot_Salah" --data-urlencode "category=uji" --data-urlencode "label=Bobot" --data-urlencode "reason=Penjelasan cukup panjang ya." --data-urlencode 'pattern=~x~u' --data-urlencode "weight=500"); ok "${r%% *}" "422" "bobot di luar 1-100 ditolak"
RID=$(sql "select id from red_flags where code='uji_baru'")
get /tmp/jAd /admin/aturan/$RID/ubah >/dev/null; has /tmp/out.html 'value="uji_baru"' "form ubah terisi"
r=$(post /tmp/jAd /admin/aturan/$RID/simpan --data-urlencode "code=uji_baru" --data-urlencode "category=uji" --data-urlencode "label=Kata rahasia uji (rev)" --data-urlencode "reason=Pesan memuat kata rahasia uji yang tidak wajar." --data-urlencode 'pattern=~\bkatarahasia\b~u' --data-urlencode "weight=45" --data-urlencode "is_active=1"); ok "$r" "303 $B/admin/aturan" "ubah aturan"
ok "$(sql "select weight from red_flags where id=$RID")" "45" "bobot berubah di DB"
# aturan DB dipakai detektor publik
post /tmp/jA /periksa --data-urlencode "message=halo ini katarahasia ya" >/dev/null; get /tmp/jA /hasil >/dev/null
has /tmp/out.html "Kata rahasia uji (rev)" "aturan baru dari admin langsung dipakai detektor publik"
post /tmp/jAd /admin/aturan/$RID/toggle >/dev/null
ok "$(sql "select is_active from red_flags where id=$RID")" "0" "nonaktifkan aturan"
post /tmp/jA /periksa --data-urlencode "message=halo ini katarahasia ya" >/dev/null; get /tmp/jA /hasil >/dev/null
hasnt /tmp/out.html "Kata rahasia uji" "aturan nonaktif tidak dipakai lagi"
post /tmp/jAd /admin/aturan/$RID/toggle >/dev/null
r=$(post /tmp/jAd /admin/uji --data-urlencode "text=kode OTP anda segera" --data-urlencode 'pattern=~segera~u'); ok "${r%% *}" "200" "uji aturan jalan"; has /tmp/out.html "Menyinggung kode rahasia" "playground menampilkan aturan cocok"; has /tmp/out.html "Pola kandidat cocok" "playground uji pola kandidat"
post /tmp/jAd /admin/aturan/$RID/hapus >/dev/null; ok "$(sql "select count(*) from red_flags where id=$RID")" "0" "hapus aturan"

echo "== 11. Admin: dataset =="
r=$(post /tmp/jAd /admin/dataset/simpan --data-urlencode "text=Hubungi 081298765432 atau a@b.com sekarang untuk hadiah" --data-urlencode "label=scam" --data-urlencode "category=hadiah_undian" --data-urlencode "source=uji" --data-urlencode "annotator=tim"); ok "$r" "303 $B/admin/dataset" "tambah sampel"
ok "$(sql "select text_masked from dataset_samples order by id desc limit 1")" "Hubungi [nomor-telepon] atau [email] sekarang untuk hadiah" "dataset: nomor & email disamarkan"
post /tmp/jAd /admin/dataset/simpan --data-urlencode "text=Besok rapat jam 10 di perpustakaan ya" --data-urlencode "label=bukan_scam" >/dev/null
post /tmp/jAd /admin/dataset/simpan --data-urlencode "text=<script>alert(1)</script> contoh" --data-urlencode "label=scam" >/dev/null
r=$(post /tmp/jAd /admin/dataset/simpan --data-urlencode "text=x" --data-urlencode "label=ngawur"); ok "${r%% *}" "422" "sampel tidak valid ditolak"
get /tmp/jAd /admin/dataset >/dev/null; hasnt /tmp/out.html "<script>alert" "XSS di daftar dataset di-escape"; has /tmp/out.html "&lt;script&gt;" "tag script tampil sebagai teks"
curl -s -b /tmp/jAd -o /tmp/export.csv -D /tmp/exp.hdr "$B/admin/dataset/ekspor"
has /tmp/exp.hdr "text/csv" "ekspor: Content-Type csv"; ok "$(head -1 /tmp/export.csv)" "text,label,category,source,annotator" "ekspor: header kolom sesuai skrip evaluasi"
ok "$(php tests/evaluate.php /tmp/export.csv 2>&1 | grep -c 'Sampel')" "1" "hasil ekspor bisa dibaca tests/evaluate.php"
DID=$(sql "select id from dataset_samples where label='bukan_scam' limit 1")
r=$(post /tmp/jAd /admin/dataset/$DID/simpan --data-urlencode "text=Besok rapat jam 11 di perpustakaan ya" --data-urlencode "label=bukan_scam"); ok "$r" "303 $B/admin/dataset" "ubah sampel"
post /tmp/jAd /admin/dataset/$DID/hapus >/dev/null; ok "$(sql "select count(*) from dataset_samples where id=$DID")" "0" "hapus sampel"

echo "== 12. Admin: riwayat cek & pengguna =="
r=$(get /tmp/jAd "/admin/cek?level=high"); ok "${r%% *}" "200" "filter riwayat level high"
post /tmp/jU2 /masuk --data-urlencode "username=sari_uji" --data-urlencode "password=sandi-sari-123" >/dev/null
SID=$(sql "select id from users where username='sari_uji'")
get /tmp/jAd /admin/pengguna >/dev/null; has /tmp/out.html "sari_uji" "daftar pengguna memuat sari_uji"
post /tmp/jAd /admin/pengguna/$SID/toggle >/dev/null; ok "$(sql "select is_active from users where id=$SID")" "0" "nonaktifkan pengguna"
r=$(get /tmp/jU2 /akun); ok "$r" "303 $B/masuk" "pengguna nonaktif otomatis dikeluarkan dari sesi"
rm -f /tmp/jU3; r=$(post /tmp/jU3 /masuk --data-urlencode "username=sari_uji" --data-urlencode "password=sandi-sari-123"); ok "$r" "303 $B/masuk" "pengguna nonaktif tidak bisa masuk"
post /tmp/jAd /admin/pengguna/$SID/toggle >/dev/null
post /tmp/jAd /admin/pengguna/$SID/reset >/dev/null; get /tmp/jAd /admin/pengguna >/dev/null
TEMP=$(grep -o 'sementara untuk &quot;sari_uji&quot;: [a-f0-9]*' /tmp/out.html | sed 's/.*: //'); ok "${#TEMP}" "12" "sandi sementara dibuat (12 karakter)"
r=$(post /tmp/jU3 /masuk --data-urlencode "username=sari_uji" --data-urlencode "password=$TEMP"); ok "$r" "303 $B/akun" "masuk dengan sandi sementara"
get /tmp/jAd /admin/pengguna >/dev/null; hasnt /tmp/out.html "$TEMP" "sandi sementara hanya tampil sekali"

echo "== 13. Admin: ganti sandi & keluar =="
post /tmp/jAd /admin/sandi --data-urlencode "current_password=admin-uji-12345" --data-urlencode "new_password=pendek" --data-urlencode "new_password_confirm=pendek" >/dev/null; get /tmp/jAd /admin/sandi >/dev/null; has /tmp/out.html "minimal 10 karakter" "sandi admin <10 ditolak"
post /tmp/jAd /admin/sandi --data-urlencode "current_password=admin-uji-12345" --data-urlencode "new_password=admin-baru-67890" --data-urlencode "new_password_confirm=admin-baru-67890" >/dev/null; get /tmp/jAd /admin/sandi >/dev/null; has /tmp/out.html "berhasil diubah" "ganti sandi admin"
post /tmp/jAd /admin/keluar >/dev/null; r=$(get /tmp/jAd /admin); ok "$r" "303 $B/admin/masuk" "setelah keluar /admin butuh login"
r=$(post /tmp/jAd /admin/masuk --data-urlencode "username=admin_uji" --data-urlencode "password=admin-baru-67890"); ok "$r" "303 $B/admin" "login dengan sandi admin baru"

echo "== 13b. Kedaluwarsa sesi admin (30 menit tidak aktif) =="
SID_COOKIE=$(grep PHPSESSID /tmp/jAd | awk '{print $7}')
SPATH=$(php -r 'echo ini_get("session.save_path");'); [ -z "$SPATH" ] && SPATH=/tmp
SFILE="$SPATH/sess_$SID_COOKIE"
if [ -f "$SFILE" ]; then
  r=$(get /tmp/jAd /admin); ok "${r%% *}" "200" "sesi admin aktif sebelum dimanipulasi"
  sed -i 's/s:4:"seen";i:[0-9]*;/s:4:"seen";i:1;/g' "$SFILE"
  r=$(get /tmp/jAd /admin); ok "$r" "303 $B/admin/masuk" "sesi admin tidak aktif >30 menit -> login ulang"
  get /tmp/jAd /admin/masuk >/dev/null; has /tmp/out.html "lama tidak aktif" "pesan sesi berakhir tampil"
else
  echo "  SKIP  berkas sesi tidak ditemukan di $SFILE"
fi

echo "== 14. Header, CSP, tanpa style inline =="
curl -s -I $B/ | grep -i -q "content-security-policy: default-src 'self'" && { PASS=$((PASS+1)); echo "  PASS  CSP terpasang"; } || { FAIL=$((FAIL+1)); echo "  FAIL  CSP"; }
for p in / /masuk /daftar /akun /admin/masuk; do curl -s -b /tmp/jU3 -c /tmp/jU3 $B$p > /tmp/pg.html; hasnt /tmp/pg.html ' style=' "tanpa atribut style inline: $p"; hasnt /tmp/pg.html '<script>' "tanpa script inline: $p"; done
for p in /admin /admin/aturan /admin/dataset /admin/cek /admin/pengguna /admin/uji; do curl -s -b /tmp/jAd -c /tmp/jAd $B$p > /tmp/pg.html; hasnt /tmp/pg.html ' style=' "tanpa style inline: $p"; done


echo
echo "HASIL: $PASS lulus, $FAIL gagal"
[ "$FAIL" -eq 0 ]
