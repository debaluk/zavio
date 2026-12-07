# AUD-001 — Audit Fondasi Keamanan dan Isolasi Tenant

- **Tanggal:** 2026-12-07
- **Area:** Identity, Platform Access, Tenant Isolation
- **Branch pencatatan:** `main`
- **Status:** Remediation implemented; 11 tests passed (22 assertions) on development server.

## Ruang lingkup

Pemeriksaan awal terhadap autentikasi, pemilihan Tenant, middleware konteks Tenant, pemeriksaan permission, dan test fondasi. Audit ini bukan penetration test menyeluruh atau sertifikasi keamanan produksi.

## Temuan

### AUD-001-01 — Platform Admin memperoleh bypass akses Tenant
- **Risiko:** Tinggi.
- **Kondisi awal:** `User::hasTenantAccess()`, `User::hasPermission()`, `EnsureTenantContext`, dan alur pemilihan Tenant memberikan akses otomatis kepada Platform Admin.
- **Dampak:** Batas Control Plane dan Data Plane tidak tegas; akun Platform Admin dapat memasuki workspace operasional Tenant.
- **Keputusan:** Platform Admin hanya mengelola Control Plane. Akses dukungan ke Tenant harus melalui Platform Support yang terpisah.
- **Remediasi:** Bypass dihapus dari pemeriksaan akses, middleware Tenant menolak Platform Admin, dan pemilihan workspace Tenant dibatasi untuk anggota aktif.
- **Status:** Remediated; test terkait lulus.

### AUD-001-02 — Status akun hanya diperiksa saat login
- **Risiko:** Tinggi.
- **Kondisi awal:** Akun yang dinonaktifkan setelah login berpotensi tetap memakai sesi aktif.
- **Dampak:** Pencabutan akses tidak berlaku segera pada request berikutnya.
- **Remediasi:** Middleware memuat ulang status user dari database pada setiap request terautentikasi. Akun nonaktif di-logout dan sesi diinvalidasi.
- **Status:** Remediated; test terkait lulus.

### AUD-001-03 — Permission membaca tenant_id langsung dari session
- **Risiko:** Sedang.
- **Kondisi awal:** Middleware permission menggunakan `active_tenant_id` dari session secara langsung.
- **Dampak:** Ada dua sumber konteks Tenant dan risiko ketidakkonsistenan antar-middleware.
- **Remediasi:** Pemeriksaan permission menggunakan `TenantContext` yang sudah ditetapkan setelah validasi membership.
- **Status:** Remediated; seluruh test fondasi lulus.

### AUD-001-04 — Platform Support belum tersedia
- **Risiko:** Tinggi jika dukungan operasional lintas Tenant dibutuhkan.
- **Kondisi awal:** Mekanisme akses dukungan yang terpisah, terbatas, dan dapat diaudit belum tersedia.
- **Dampak:** Belum ada jalur aman untuk dukungan operasional tanpa memberikan akses permanen kepada Platform Admin.
- **Rekomendasi:** Rancang dan implementasikan grant support dengan operator, Tenant sasaran, alasan/tiket, ruang lingkup, otorisasi sesuai kebijakan, waktu mulai/akhir, audit aktivitas, dan pencabutan.
- **Status:** Open — belum diimplementasikan.

### AUD-001-05 — Test negatif keamanan belum memadai
- **Risiko:** Sedang.
- **Kondisi awal:** Test belum mencakup Platform Admin yang ditolak dari workspace Tenant dan akun yang dinonaktifkan saat sesi aktif.
- **Remediasi:** Menambahkan test untuk skenario tersebut dan mengubah test manajemen organisasi agar memakai membership serta permission Tenant eksplisit.
- **Status:** Remediated — 11 test lulus dengan 22 assertions pada development server.

## Hasil validasi AUD-001

Perintah `php artisan test` pada development server menghasilkan:
- TenantContextTest: 2 test lulus.
- AuthenticationTest: 7 test lulus.
- OrganizationManagementTest: 2 test lulus.
- Total: **11 test lulus, 22 assertions**.

## Batas audit

Audit ini belum mencakup seluruh model/query tenant, queue, storage, export, PostgreSQL RLS, konfigurasi produksi, maupun penetration test. Kelulusan test otomatis bukan pengganti pemeriksaan keamanan produksi.

---

# AUD-002 — Audit Tenant dan Organization Foundation

- **Tanggal:** 2026-12-07
- **Area:** Tenant, Membership, Entity, Business Unit, Organization Scope
- **Branch pencatatan:** `main`
- **Status:** Review selesai; temuan terbuka menunggu keputusan dan remediasi.

## Ruang lingkup

Review terhadap model `Tenant`, `TenantUser`, `Entity`, dan `BusinessUnit`; migration fondasi; relasi organisasi; validasi controller; serta penerapan pembatasan tenant dan scope organisasi.

## Kontrol yang sudah baik

### AUD-002-01 — Relasi Business Unit dibatasi ke Entity dalam Tenant yang sama
- **Risiko:** Tidak ada temuan pada kontrol database yang direview.
- **Kondisi:** Migration menggunakan composite foreign key `(tenant_id, entity_id)` ke `entities(tenant_id, id)`.
- **Dampak positif:** Business Unit tidak dapat secara struktural menunjuk Entity milik Tenant lain, termasuk jika validasi aplikasi terlewati.
- **Status:** Kontrol tersedia pada migration; perlu diuji setelah migration dijalankan pada database development.

### AUD-002-02 — Kode Entity dan Business Unit memiliki uniqueness scope
- **Risiko:** Tidak ada temuan pada constraint yang direview.
- **Kondisi:** Entity memiliki unique key `(tenant_id, code)`; Business Unit memiliki unique key `(entity_id, code)`.
- **Dampak positif:** Kode dapat digunakan kembali di Tenant atau Entity berbeda tanpa benturan global.
- **Status:** Kontrol tersedia pada migration; perlu diuji setelah migration dijalankan.

### AUD-002-03 — Membership dan Role dibatasi dengan composite foreign key
- **Risiko:** Tidak ada temuan pada integritas relasi yang direview.
- **Kondisi:** Tabel `tenant_user_roles` mengikat pasangan membership dan role melalui `tenant_id` yang sama.
- **Dampak positif:** Membership Tenant A tidak dapat dipasangkan dengan Role Tenant B melalui penulisan data yang melanggar constraint.
- **Status:** Kontrol tersedia pada migration; perlu diuji setelah migration dijalankan.

## Temuan terbuka

### AUD-002-04 — Entity dan Business Unit scope belum diterapkan pada authorization
- **Risiko:** Tinggi sebelum fitur pembatasan akses per Entity/Business Unit digunakan.
- **Kondisi:** Migration sudah menyediakan tabel `tenant_user_entities` dan `tenant_user_business_units`, tetapi model/controller yang direview belum menggunakan relasi tersebut untuk membatasi akses. Pemeriksaan permission saat ini masih pada tingkat Tenant melalui `User::hasPermission()`.
- **Dampak:** User yang memiliki permission pada Tenant berpotensi melihat atau mengelola seluruh Entity dan Business Unit di Tenant tersebut, walaupun nantinya ditetapkan hanya boleh mengakses sebagian scope.
- **Keputusan:** Scope kosong berarti tidak memiliki akses ke Entity maupun Business Unit. Akses seluruh Tenant hanya boleh diberikan melalui kewenangan tenant-wide yang dinyatakan secara eksplisit, bukan karena assignment scope kosong.
- **Rekomendasi lanjutan:** Definisikan aturan pewarisan scope Entity ke Business Unit dan penggabungan beberapa Role sebelum implementasi. Terapkan satu mekanisme scope yang konsisten pada query, policy/middleware, dan operasi tulis.
- **Status:** Prinsip default-deny disetujui; implementasi dan detail pewarisan scope masih terbuka.

### AUD-002-05 — Business Unit dapat dibuat di bawah Entity nonaktif
- **Risiko:** Sedang.
- **Kondisi:** Validasi `storeBusinessUnit()` memastikan Entity berasal dari Tenant aktif yang sama, tetapi belum mensyaratkan `entities.is_active = true`.
- **Dampak:** Struktur organisasi baru dapat ditambahkan di bawah Entity yang sudah dinonaktifkan.
- **Rekomendasi:** Tentukan kebijakan status organisasi. Jika Entity nonaktif tidak boleh menerima unit baru, tambahkan syarat `is_active = true` pada validasi dan test negatif.
- **Status:** Open — menunggu penetapan kebijakan status.

### AUD-002-06 — Tampilan organisasi belum membedakan data aktif dan nonaktif
- **Risiko:** Rendah–Sedang.
- **Kondisi:** Query halaman organisasi memuat seluruh Entity dan relasi Business Unit tanpa filter status aktif.
- **Dampak:** Data nonaktif dapat tampil bercampur dengan organisasi operasional aktif; pengguna dapat salah menganggap data tersebut masih berlaku.
- **Rekomendasi:** Tentukan kebutuhan tampilan: default hanya aktif dengan filter/opsi arsip untuk nonaktif, atau tampilkan seluruh data dengan status yang terlihat jelas.
- **Status:** Open — keputusan UI/UX diperlukan.

### AUD-002-07 — Penyimpanan logo belum konsisten menggunakan transaksi dan kompensasi file
- **Risiko:** Rendah.
- **Kondisi:** Penyimpanan logo Entity dan Business Unit dilakukan setelah record dibuat; penyimpanan logo Tenant mengganti path lalu menyimpan model. Operasi file dan database tidak berada dalam satu transaksi/kompensasi menyeluruh.
- **Dampak:** Kegagalan di antara operasi file dan database dapat meninggalkan file yatim atau path yang tidak sesuai.
- **Rekomendasi:** Saat alur upload dikembangkan lebih lanjut, gunakan penanganan kegagalan yang menghapus file baru jika penyimpanan database gagal; hapus file lama hanya setelah perubahan database berhasil. Pertimbangkan transaksi database untuk perubahan record.
- **Status:** Open — penyempurnaan reliability, bukan blocker untuk audit isolasi Tenant.

## Kesimpulan AUD-002

Pemisahan Tenant pada relasi Entity dan Business Unit sudah didukung oleh composite foreign key dan uniqueness constraint pada migration. Namun, pembatasan akses sampai tingkat Entity dan Business Unit belum aktif meskipun tabel scope sudah disiapkan. Hal ini menjadi temuan utama yang harus dibereskan sebelum ZAVIO mengaktifkan pengguna dengan akses organisasi terbatas.

Belum ada migration yang dijalankan pada database development. Karena itu, validasi constraint database masih bersifat review statis terhadap migration dan wajib dilanjutkan dengan pengujian setelah struktur database disetujui dan diterapkan.

## Batas audit

Review ini belum mencakup implementasi query seluruh modul, kebijakan arsip/penghapusan organisasi, audit trail perubahan master, concurrency, dan pengujian langsung constraint PostgreSQL.


## Keputusan Arsitektur — Organization Access Scope

- **Tanggal:** 2026-12-07
- **Status:** Disetujui
- **Keputusan:** Prinsip **default-deny** untuk scope Entity dan Business Unit.
1. Membership Tenant tidak otomatis memberikan akses ke seluruh Entity atau Business Unit.
2. Scope Entity/Business Unit yang kosong berarti user tidak memiliki akses ke objek organisasi tersebut.
3. Akses seluruh Tenant hanya boleh diberikan melalui kewenangan tenant-wide yang eksplisit.
4. Implementasi harus memeriksa scope pada pembacaan data dan operasi tulis, bukan hanya menyembunyikan menu atau tombol.
5. Detail pewarisan assignment Entity ke Business Unit dan penggabungan beberapa Role harus ditetapkan dalam desain authorization sebelum kode scope dibuat.

Keputusan ini menjadi dasar remediasi AUD-002 dan audit Role & Permission berikutnya.


---

# AUD-003 — Audit Role & Permission

- **Tanggal:** 2026-12-07
- **Area:** Identity, Membership, Role, Permission, Organization Scope
- **Branch:** `main`
- **Jenis:** Static Code & Migration Review
- **Status:** Review recorded; authorization design details and implementation remain open.

## Ruang lingkup pemeriksaan

Objek yang direview:
- `app/Models/Role.php`
- `app/Models/Permission.php`
- `app/Models/TenantUser.php`
- `app/Models/User.php`
- `app/Http/Middleware/EnsureTenantPermission.php`
- `routes/web.php`
- `database/migrations/2026_12_07_000001_create_zavio_foundation_tables.php`
- `tests/Feature/OrganizationManagementTest.php`

## Kontrol yang sudah tersedia

### AUD-003-01 — Role terikat pada Tenant
- **Kondisi:** Tabel `roles` memiliki `tenant_id`, unique key `(tenant_id, key)`, dan unique key `(tenant_id, id)`. Tabel `tenant_user_roles` menggunakan composite foreign key `(tenant_id, tenant_user_id)` dan `(tenant_id, role_id)`.
- **Penilaian:** Struktur migration dirancang untuk mencegah membership Tenant A menggunakan Role Tenant B.
- **Status:** Kontrol tersedia secara statis; perlu pengujian constraint pada PostgreSQL setelah migration diterapkan.

### AUD-003-02 — Permission merupakan katalog global
- **Kondisi:** `permissions.key` unik secara global. Role dimiliki Tenant, sedangkan definisi Permission tidak dimiliki Tenant.
- **Penilaian:** Pemisahan ini konsisten untuk katalog kemampuan aplikasi yang digunakan lintas Tenant, sementara pemberian kemampuan tetap dilakukan melalui Role Tenant.
- **Status:** Dapat diterima pada desain saat ini.

### AUD-003-03 — Pemeriksaan permission menggunakan membership aktif dan Role terkait
- **Kondisi:** `User::hasPermission()` memeriksa membership aktif berdasarkan Tenant dan permission melalui Role yang terhubung. Middleware mengambil Tenant dari `TenantContext`.
- **Penilaian:** Pemeriksaan tidak hanya mengandalkan ID Tenant dari input pengguna; konteks Tenant berasal dari middleware.
- **Status:** Kontrol tingkat Tenant tersedia; belum mencakup scope Entity/Business Unit.

## Temuan terbuka

### AUD-003-04 — Permission belum dibatasi oleh Organization Scope
- **Risiko:** Tinggi.
- **Kondisi:** `User::hasPermission()` hanya memeriksa permission pada membership Tenant. Tabel assignment Entity dan Business Unit belum dipakai pada middleware, model, query, atau controller yang direview.
- **Dampak:** Permission seperti `organization.view` dapat membuka daftar seluruh Entity dan Business Unit dalam Tenant, walaupun user seharusnya hanya memiliki akses pada sebagian organisasi.
- **Rekomendasi:** Buat pemeriksaan scope terpusat dan wajib digunakan pada query baca serta operasi tulis. Jangan menganggap lolos middleware permission Tenant berarti otomatis berhak atas semua Entity/Business Unit.
- **Status:** Open — tindak lanjut keputusan Default-Deny AUD-002.

### AUD-003-05 — Kewenangan tenant-wide belum memiliki representasi eksplisit
- **Risiko:** Tinggi untuk implementasi akses terbatas.
- **Kondisi:** Keputusan Default-Deny mengharuskan akses seluruh Tenant diberikan secara eksplisit, tetapi struktur saat ini hanya menyediakan assignment Entity dan Business Unit. Belum ada atribut atau mekanisme eksplisit yang membedakan user dengan akses organisasi terbatas dan user yang diberi akses tenant-wide.
- **Dampak:** Implementasi dapat keliru mengartikan scope kosong sebagai akses penuh, atau tidak memiliki cara yang aman untuk memberikan akses seluruh organisasi.
- **Rekomendasi:** Tambahkan konsep tenant-wide access yang eksplisit pada desain authorization. Hak tersebut harus diberikan melalui Role/permission khusus atau mekanisme eksplisit setara, dan tidak boleh disimpulkan dari tidak adanya assignment scope.
- **Status:** Open — desain diperlukan sebelum implementasi.

### AUD-003-06 — Penggabungan beberapa Role bersifat allow-union
- **Risiko:** Sedang.
- **Kondisi:** Implementasi `whereHas('roles.permissions')` memberikan permission jika setidaknya satu Role yang terpasang memiliki permission tersebut.
- **Dampak:** Beberapa Role digabungkan secara OR/union. Tidak ada mekanisme deny, prioritas Role, atau override yang terlihat pada implementasi saat ini.
- **Rekomendasi:** Tetapkan union sebagai aturan resmi untuk permission: hak yang diberikan oleh salah satu Role berlaku. Jangan memperkenalkan deny/priority sebelum ada kebutuhan dan desain eksplisit. Organization Scope tetap menjadi pembatas terpisah yang wajib dipenuhi.
- **Status:** Rekomendasi desain; perlu disahkan sebagai aturan authorization.

### AUD-003-07 — Flag System Role belum disertai aturan proteksi
- **Risiko:** Sedang, ketika fitur administrasi Role dikembangkan.
- **Kondisi:** Model Role memiliki atribut `is_system`, tetapi pada objek yang direview belum ditemukan aturan yang melindungi Role sistem dari penghapusan, perubahan key, atau perubahan permission yang tidak semestinya.
- **Dampak:** Jika controller administrasi Role dibuat tanpa guard, Role bawaan sistem dapat berubah dan memengaruhi otorisasi.
- **Rekomendasi:** Saat CRUD Role dikembangkan, tetapkan Role sistem sebagai Role terlindungi; perubahan hanya melalui mekanisme administrasi yang berwenang dan tercatat.
- **Status:** Open — belum menjadi jalur fitur aktif yang direview.

### AUD-003-08 — Pengujian negatif integritas Role lintas Tenant belum tersedia
- **Risiko:** Sedang.
- **Kondisi:** Test yang direview menguji Entity lintas Tenant, tetapi belum menguji assignment Role Tenant B ke membership Tenant A maupun akses permission lintas Tenant.
- **Dampak:** Kontrol composite foreign key dan pemeriksaan permission belum memiliki bukti pengujian regresi khusus.
- **Rekomendasi:** Tambahkan test negatif untuk assignment Role lintas Tenant, membership nonaktif, Role tanpa permission, dan permission yang hanya dimiliki Role Tenant lain. Lanjutkan dengan pengujian constraint langsung pada PostgreSQL.
- **Status:** Open — menunggu migration dan test suite authorization.

## Rekomendasi aturan authorization

1. Permission dari beberapa Role digabungkan dengan aturan **allow-union**: satu Role yang memberikan permission sudah cukup untuk memenuhi pemeriksaan permission.
2. Organization Scope adalah lapisan terpisah. Permission tidak menghapus kewajiban pemeriksaan scope.
3. Scope kosong tetap berarti tidak ada akses.
4. Akses tenant-wide harus eksplisit dan tidak boleh berasal dari scope kosong.
5. Role Tenant tidak boleh digunakan oleh membership Tenant lain.
6. Role sistem harus dilindungi ketika fitur pengelolaan Role tersedia.

## Kesimpulan AUD-003

Fondasi Role dan Permission sudah memiliki pemisahan dasar yang tepat: Role berada di bawah Tenant, sedangkan Permission merupakan katalog global. Pemeriksaan permission juga terikat pada membership Tenant aktif.

Namun, otorisasi saat ini baru berada pada tingkat Tenant. Keputusan Default-Deny belum dapat ditegakkan sampai Organization Scope dan mekanisme tenant-wide access diterapkan. Aturan penggabungan Role yang terlihat pada kode adalah allow-union dan perlu dijadikan aturan eksplisit.

Review ini bersifat statis. Migration belum dijalankan pada database development, dan belum dilakukan pengujian langsung constraint PostgreSQL.


## Keputusan Arsitektur — Penggabungan Permission Antar-Role

- **Tanggal:** 2026-12-07
- **Status:** Disetujui
- **Keputusan:** Menggunakan aturan **Allow-Union** untuk permission dari beberapa Role dalam satu Membership Tenant.
1. Permission dianggap terpenuhi apabila minimal satu Role yang terpasang pada Membership aktif memberikan permission tersebut. Model Role saat ini belum memiliki flag status aktif/nonaktif.
2. Tidak ada mekanisme deny atau prioritas antar-Role pada baseline ini.
3. Allow-Union hanya berlaku untuk permission; aturan ini tidak memberikan atau memperluas Organization Scope.
4. Pemeriksaan Entity/Business Unit tetap wajib dilakukan secara terpisah dengan prinsip Default-Deny.
5. Akses tenant-wide tetap harus diberikan secara eksplisit dan tidak boleh disimpulkan dari scope kosong.

Keputusan ini menjadi standar penggabungan Permission ZAVIO dan dasar implementasi authorization berikutnya.


## Rancangan Authorization — Tenant-Wide Access dan Pewarisan Organization Scope

- **Tanggal:** 2026-12-07
- **Status:** Disetujui sebagai keputusan arsitektur; belum diimplementasikan.
- **Dasar:** Keputusan Default-Deny (AUD-002) dan Allow-Union (AUD-003).

### A. Prinsip pemisahan

1. **Permission** menentukan tindakan yang boleh dilakukan.
2. **Organization Scope** menentukan Entity dan Business Unit yang boleh dijangkau.
3. **Tenant-Wide Access** adalah kewenangan eksplisit untuk menjangkau seluruh organisasi dalam satu Tenant.
4. Permission biasa tidak otomatis memberikan scope organisasi.
5. Scope kosong tidak pernah berarti akses penuh.

### B. Representasi Tenant-Wide Access

Usulan menggunakan permission khusus pada katalog global:
- Key: `organization.scope.tenant`
- Nama: Akses Seluruh Organisasi dalam Tenant
- Fungsi: memberi Membership akses scope seluruh Entity dan Business Unit pada Tenant tersebut.
- Penempatan: diberikan melalui Role Tenant yang ditetapkan secara khusus dan hanya dapat dikelola oleh administrator Tenant yang memang memiliki kewenangan mengelola akses.
- Pengamanan: pemberian/pencabutan permission ini harus tercatat dalam audit trail; tidak boleh menjadi permission bawaan Role umum.

Permission tenant-wide ini hanya memperluas cakupan organisasi. Ia tidak menggantikan permission tindakan seperti `organization.view` atau `organization.manage`. User tetap harus memiliki permission tindakan yang sesuai.

### C. Pewarisan Entity ke Business Unit

Usulan aturan scope pada satu Membership:
1. Assignment Entity memberikan akses ke Entity tersebut dan seluruh Business Unit di bawahnya, termasuk Business Unit yang dibuat kemudian.
2. Assignment Business Unit memberikan akses hanya ke Business Unit yang ditetapkan; tidak memberikan akses ke Business Unit saudara.
3. Assignment Entity dan Business Unit digabungkan dengan union.
4. Akses tenant-wide memberikan scope seluruh Entity dan Business Unit Tenant.
5. Jika tidak ada tenant-wide permission dan tidak ada assignment Entity maupun Business Unit, hasilnya tidak ada akses.

### D. Batas data tingkat Entity

Karena data tertentu seperti COA berada pada tingkat Entity dan digunakan bersama oleh Business Unit:
- Akses ke data/master tingkat Entity mensyaratkan assignment Entity atau tenant-wide access.
- Assignment Business Unit saja memberikan akses pada data operasional yang secara eksplisit terikat pada Business Unit tersebut.
- Referensi identitas Entity yang diperlukan untuk menampilkan konteks Business Unit dapat ditampilkan secara terbatas; hal ini tidak boleh membuka data Entity lain atau data keuangan tingkat Entity.

### E. Lokasi penyimpanan scope

Scope tetap melekat pada Membership Tenant melalui tabel yang sudah tersedia:
- `tenant_user_entities`
- `tenant_user_business_units`

Role tetap menjadi pemberi Permission. Scope tidak disimpan per Role pada baseline ini agar kombinasi beberapa Role tidak menghasilkan perilaku scope yang membingungkan. Semua Role dalam Membership yang sama menggunakan scope organisasi Membership tersebut.

### F. Urutan evaluasi akses

1. Pastikan user aktif.
2. Pastikan Membership Tenant aktif dan konteks Tenant valid.
3. Pastikan Permission tindakan terpenuhi dengan aturan Allow-Union.
4. Tentukan Organization Scope: tenant-wide permission, assignment Entity, dan/atau assignment Business Unit.
5. Batasi query data dan validasi objek pada scope hasil evaluasi.
6. Tolak akses jika tidak ada scope yang cocok.

### G. Catatan implementasi dan risiko

- Query list, detail, export, pencarian, relasi, dan operasi tulis harus memakai scope yang sama.
- Validasi berdasarkan UUID saja tidak cukup; objek target harus diverifikasi berada dalam scope Membership.
- Penambahan Business Unit baru otomatis ikut scope jika Entity induknya sudah ditetapkan.
- Permission tenant-wide sangat sensitif karena Allow-Union berarti satu Role yang memuat permission tersebut cukup untuk membuka seluruh scope Tenant.
- Model Role saat ini belum memiliki flag `is_active`; istilah Allow-Union untuk baseline berarti union atas Role yang terpasang pada Membership aktif. Status Role terpisah belum tersedia.
- Status aktif/nonaktif Entity dan Business Unit merupakan kontrol operasional terpisah dari hak scope.

### H. Keputusan yang disetujui

Pada 2026-12-07, ketiga aturan berikut disetujui sebagai baseline arsitektur:

1. **Tenant-Wide Access:** menggunakan permission khusus `organization.scope.tenant` sebagai representasi eksplisit akses seluruh organisasi dalam satu Tenant. Permission ini memperluas scope organisasi, tetapi tidak menggantikan permission tindakan.
2. **Pewarisan Entity:** assignment Entity otomatis mencakup seluruh Business Unit di bawahnya, termasuk Business Unit yang dibuat kemudian.
3. **Scope Business Unit:** assignment Business Unit saja hanya memberikan akses ke Business Unit tersebut. Assignment ini tidak memberikan akses ke COA atau data keuangan tingkat Entity.

Ketentuan pendukung tetap berlaku: scope disimpan pada Membership, beberapa assignment scope digabungkan dengan union, scope kosong berarti tidak ada akses, dan seluruh operasi baca/tulis harus menerapkan scope.

Belum ada perubahan migration, model, middleware, controller, atau test sebagai bagian dari keputusan ini.
