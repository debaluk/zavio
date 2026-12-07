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


---

# Rancangan Teknis — Authorization Scope Service

- **Tanggal:** 2026-12-07
- **Status:** Rancangan teknis; belum diimplementasikan.
- **Branch:** `main`
- **Dasar keputusan:** Default-Deny, Allow-Union, Tenant-Wide Access, Entity inheritance, dan BU-only scope.

## 1. Tujuan

Menyediakan satu mekanisme konsisten untuk memutuskan apakah Membership Tenant boleh membaca atau mengubah data pada tingkat Tenant, Entity, atau Business Unit. Implementasi harus mudah dipakai lintas modul dan tidak menggantungkan keamanan pada UI.

## 2. Komponen yang diusulkan

### 2.1 Authorization Scope Service

Usulan kelas: `App\\Support\\Authorization\\OrganizationAccess`

Tanggung jawab:
- Mengambil Membership aktif milik user pada TenantContext.
- Memeriksa permission tindakan dengan aturan Allow-Union.
- Memeriksa apakah Membership memiliki permission khusus `organization.scope.tenant`.
- Menghasilkan query Entity dan Business Unit yang terlihat oleh Membership.
- Memvalidasi akses ke Entity atau Business Unit tertentu.
- Memutuskan apakah Membership boleh mengakses data tingkat Entity.

Service harus menerima konteks Tenant/Membership yang sudah tervalidasi; jangan menerima tenant ID dari request sebagai sumber otorisasi.

### 2.2 Tenant Membership sebagai sumber scope

Scope dibaca dari:
- `tenant_user_entities`
- `tenant_user_business_units`

Role hanya menjadi sumber permission. Assignment organisasi tetap berada pada Membership, sehingga penambahan atau penghapusan Role tidak mengubah daftar organisasi yang ditetapkan kepada Membership.

### 2.3 Integrasi dengan Permission

`User::hasPermission()` tetap dapat menjadi pemeriksaan permission tingkat Tenant. Service scope memanggil pemeriksaan permission tersebut untuk permission tindakan dan permission khusus tenant-wide.

Pemeriksaan permission tindakan dan pemeriksaan scope wajib keduanya terpenuhi. Permission `organization.scope.tenant` bukan pengganti `organization.view`, `organization.manage`, atau permission modul lainnya.

## 3. Aturan resolusi scope

### Entity

Membership boleh mengakses Entity jika:
- memiliki permission tenant-wide; atau
- Entity terdapat pada assignment `tenant_user_entities`.

### Business Unit

Membership boleh mengakses Business Unit jika:
- memiliki permission tenant-wide; atau
- Business Unit berada di bawah Entity yang ditetapkan pada `tenant_user_entities`; atau
- Business Unit terdapat pada assignment `tenant_user_business_units`.

### Data tingkat Entity

Membership boleh mengakses data tingkat Entity jika:
- memiliki permission tenant-wide; atau
- Entity tersebut ditetapkan langsung pada `tenant_user_entities`.

Assignment BU saja tidak memenuhi syarat ini. Ini termasuk COA dan data keuangan bersama pada tingkat Entity.

### Scope kosong

Jika tidak ada tenant-wide permission dan tidak ada assignment Entity/BU, query hasilnya kosong dan akses ke objek tertentu ditolak.

## 4. Kontrak API service yang diusulkan

Nama method bersifat rancangan dan dapat disesuaikan ketika implementasi dimulai.

| Method | Fungsi |
|---|---|
| `membership()` | Mengambil Membership aktif pada TenantContext |
| `hasTenantWideAccess()` | Memeriksa permission `organization.scope.tenant` |
| `entitiesQuery()` | Query Entity yang dapat diakses |
| `businessUnitsQuery()` | Query BU yang dapat diakses |
| `canAccessEntity(Entity $entity)` | Memeriksa akses ke Entity |
| `canAccessBusinessUnit(BusinessUnit $unit)` | Memeriksa akses ke BU |
| `canAccessEntityData(Entity $entity)` | Memeriksa akses data tingkat Entity |
| `requireEntity(Entity $entity)` | Menolak akses bila Entity di luar scope |
| `requireBusinessUnit(BusinessUnit $unit)` | Menolak akses bila BU di luar scope |

Query harus selalu menyertakan TenantContext sebagai batas awal. Relasi atau objek dengan UUID yang valid tetapi berasal dari Tenant/scope lain tetap harus ditolak.

## 5. Pola pemakaian pada modul

### Daftar dan pencarian
Controller mengambil data melalui `entitiesQuery()` atau `businessUnitsQuery()`, bukan query Tenant tanpa filter scope.

### Detail
Objek dimuat melalui query scope yang sesuai, atau diperiksa melalui `requireEntity()` / `requireBusinessUnit()` sebelum data digunakan. Mengambil model global berdasarkan UUID saja tidak cukup.

### Operasi tulis
Sebelum create/update/delete, service memvalidasi seluruh objek organisasi yang menjadi induk atau target transaksi. Contoh: transaksi BU harus memverifikasi BU target berada pada scope Membership.

### Export dan relasi
Export, autocomplete, dropdown, laporan, eager-loaded relation, dan endpoint pencarian menggunakan aturan scope yang sama. Jangan mengambil data tanpa scope lalu hanya menyembunyikannya pada tampilan.

### Data Entity bersama
Modul COA dan data keuangan tingkat Entity memakai `canAccessEntityData()`. Akses ke satu BU tidak boleh membuka seluruh data Entity.

## 6. Keputusan implementasi teknis

1. Hindari Eloquent global scope sebagai mekanisme utama authorization karena query tersembunyi, relasi, dan proses background berpotensi memiliki perilaku berbeda.
2. Gunakan service eksplisit dengan query builder Eloquent yang dapat diuji.
3. Middleware permission tetap memeriksa permission tindakan; service memeriksa scope objek dan query.
4. Policy dapat memanggil service untuk otorisasi objek jika diperlukan, tetapi aturan resolusi tidak boleh diduplikasi dalam Policy dan Controller.
5. TenantContext tetap menjadi sumber Tenant aktif setelah middleware memvalidasi Membership.
6. Queue/job/export di tahap berikutnya harus membawa identitas Tenant dan Membership yang tervalidasi atau konteks pelaksana yang sah; tidak boleh mengasumsikan session HTTP tersedia.
7. Tidak menambah tabel scope baru pada baseline ini. Permission khusus tenant-wide menggunakan katalog Permission global dan relasi Role yang sudah tersedia.

## 7. Catatan penting terhadap struktur saat ini

- Migration sudah memiliki tabel `tenant_user_entities` dan `tenant_user_business_units`; belum ada relasi Eloquent scope pada `TenantUser`.
- `User::hasPermission()` saat ini memeriksa permission dari Role yang terpasang pada Membership.
- Model `Role` belum memiliki kolom atau aturan status aktif/nonaktif. Baseline saat ini memperlakukan Role yang terpasang pada Membership aktif sebagai sumber Allow-Union.
- Controller organisasi saat ini mengambil seluruh Entity dan Business Unit Tenant. Setelah scope service diterapkan, query ini wajib diganti agar mengikuti scope Membership.
- Middleware `tenant.permission` hanya memeriksa permission tindakan dan tidak boleh dianggap sebagai bukti akses ke semua objek organisasi.

## 8. Rencana urutan implementasi

1. Tambahkan relasi Entity dan Business Unit scope pada model `TenantUser`.
2. Tambahkan permission katalog `organization.scope.tenant` melalui mekanisme seeding Permission yang sudah digunakan proyek; jangan mengubah migration fondasi hanya untuk menyisipkan data katalog.
3. Implementasikan `OrganizationAccess` beserta query scope dan pemeriksaan objek.
4. Tambahkan test unit/feature untuk tenant-wide, Entity inheritance, BU-only, scope kosong, lintas Tenant, dan data tingkat Entity.
5. Integrasikan controller organisasi sebagai modul pertama.
6. Audit semua endpoint, relasi, export, dan query modul lain sebelum menyatakan scope enforcement menyeluruh.

## 9. Kriteria penerimaan

- User tanpa assignment dan tanpa tenant-wide permission tidak melihat Entity/BU apa pun.
- Assignment Entity memberi akses ke Entity dan seluruh BU turunannya.
- BU baru di bawah Entity yang sudah ditetapkan otomatis termasuk scope.
- Assignment BU hanya memberi akses ke BU itu.
- Assignment BU tidak memberi akses ke COA/data tingkat Entity.
- Tenant-wide permission memberi scope semua Entity dan BU, tetapi tetap tidak menggantikan permission tindakan.
- UUID objek lintas Tenant atau di luar scope ditolak pada detail maupun operasi tulis.
- Daftar, pencarian, dropdown, relasi, dan export tidak membocorkan data di luar scope.
- Kombinasi Role mengikuti Allow-Union hanya untuk permission; scope tetap dibaca dari Membership.

Belum ada perubahan kode, migration, database, maupun test sebagai bagian dari rancangan teknis ini.


## Catatan Implementasi Authorization Scope — Tahap Fondasi

- **Tanggal:** 2026-12-07
- **Branch:** `main`
- **Status:** Fondasi service dan test telah ditambahkan; validasi eksekusi belum dilakukan.

### Perubahan yang dibuat

1. Model `TenantUser` memiliki relasi ke Entity dan Business Unit melalui tabel scope yang sudah tersedia.
2. Relasi Role, Entity, dan Business Unit membatasi pivot menggunakan `tenant_id` Membership.
3. Service `App\\Support\\Authorization\\OrganizationAccess` ditambahkan untuk:
   - mengambil Membership aktif pada TenantContext;
   - memeriksa permission khusus `organization.scope.tenant`;
   - menyediakan query Entity dan Business Unit yang sudah dibatasi scope;
   - memeriksa akses Entity, Business Unit, dan data tingkat Entity;
   - menyediakan guard `requireEntity()` dan `requireBusinessUnit()` yang menolak objek di luar scope.
4. `DatabaseSeeder` menambahkan katalog permission `organization.scope.tenant`.
5. Feature test ditambahkan untuk scope kosong, pewarisan Entity, assignment BU saja, tenant-wide access, dan isolasi lintas Tenant.

### Batas tahap ini

- Controller organisasi belum diintegrasikan ke service. Query daftar organisasi yang ada belum boleh dianggap sudah scope-safe.
- Modul lain, export, pencarian, relasi, queue, dan background job belum diaudit atau diintegrasikan.
- Belum ada migration baru atau perubahan skema database.
- Tidak ada migration yang dijalankan.
- Test belum dijalankan pada runner proyek; hasil lulus/gagal belum dapat dinyatakan.
- Role belum memiliki atribut aktif/nonaktif tersendiri; permission dihitung dari Role yang terpasang pada Membership aktif sesuai struktur saat ini.

### Gerbang sebelum integrasi

Jalankan `php artisan test` dengan konfigurasi SQLite in-memory. Jika ada kegagalan, perbaiki sebelum mengintegrasikan service ke controller. Setelah test lolos, lanjutkan integrasi modul organisasi dan test HTTP untuk detail serta operasi tulis.


---

# AUD-004 — Audit Integrasi Organization Scope dan Status Database

- **Tanggal:** 2026-12-07
- **Area:** Organization Access, Organization UI, Route Coverage, Database Validation
- **Branch:** `main`
- **Status:** Review tahap awal selesai; satu temuan UI terbuka.

## Ruang lingkup

Review ulang terhadap `routes/web.php`, `DashboardController`, `OrganizationController`, `OrganizationAccess`, model Entity/BusinessUnit, dan halaman `organization.index` setelah integrasi scope.

## Hasil pemeriksaan

1. Route operasional yang tersedia saat ini baru mencakup Dashboard dan pengelolaan organisasi (daftar, update identitas Tenant, tambah Entity, tambah Business Unit). Belum ditemukan route modul transaksi, laporan, export, pencarian, atau background job pada route web saat ini. Area tersebut tetap harus diaudit ketika modulnya ditambahkan.
2. Daftar Entity pada halaman organisasi telah memakai `OrganizationAccess::entitiesQuery()`.
3. Pembuatan Business Unit memvalidasi Entity tujuan melalui query Entity dalam scope Membership.
4. Perubahan identitas Tenant dan pembuatan Entity mensyaratkan tenant-wide access, selain permission tindakan.
5. Dashboard Tenant hanya menampilkan Tenant aktif dari TenantContext; dashboard Platform menampilkan agregat Tenant untuk Control Plane.

### AUD-004-01 — Assignment Business Unit saja belum terakomodasi pada halaman organisasi
- **Risiko:** Sedang.
- **Kondisi:** `OrganizationAccess::businessUnitsQuery()` dan pemeriksaan objek mendukung assignment BU-only. Namun, `OrganizationController::index()` hanya mengirim Entity dari `entitiesQuery()`, sedangkan view menampilkan BU melalui relasi bertingkat di bawah Entity.
- **Dampak:** Membership yang hanya diberi assignment Business Unit tidak memperoleh Entity induk (sesuai keputusan scope) dan halaman organisasi tidak memiliki daftar khusus untuk menampilkan BU yang ditetapkan. Akibatnya, akses BU-only belum dapat digunakan melalui halaman ini.
- **Rekomendasi:** Sediakan bagian/daftar Business Unit tersendiri berdasarkan `businessUnitsQuery()`, dengan identitas Entity induk ditampilkan secara terbatas tanpa membuka data tingkat Entity. Tetap pisahkan permission tindakan dari scope.
- **Status:** Open — perlu implementasi UI dan feature test.

## Catatan validasi database dan test

Migration `2026_12_07_000001_create_zavio_foundation_tables` telah dijalankan pada development database oleh pengguna dan berstatus `[1] Ran` pada `php artisan migrate:status`.

Pengguna menjalankan `php artisan test` setelah migration:
- TenantContextTest: 2 test lulus.
- AuthenticationTest: 7 test lulus.
- OrganizationAccessTest: 5 test lulus.
- OrganizationManagementTest: 3 test lulus.
- Total: **17 test lulus, 48 assertions**.

Hasil ini memvalidasi test suite yang tersedia pada environment development. Ini bukan bukti bahwa seluruh skenario authorization di semua modul telah tercakup.

## Batas audit

Belum ada modul transaksi, laporan, export, pencarian, queue/job, atau storage terpisah yang dapat diaudit pada route web saat ini. Temuan AUD-002-05 (Entity nonaktif masih dapat menjadi induk BU), AUD-002-06 (status aktif/nonaktif belum dibedakan pada tampilan), dan AUD-002-07 (reliability upload logo) tetap terbuka.


---

# AUD-005 — Organization Configuration Database Stage 1

- **Tanggal:** 2026-12-07
- **Area:** Warehouse, Entity Configuration, Fiscal Calendar, Document Numbering
- **Branch:** `main`
- **Status:** Source implementation committed; execution validation pending.

## Cakupan perubahan

1. Menambahkan migration MIG-002 untuk tujuh tabel konfigurasi organisasi.
2. Menambahkan composite unique key pada Business Unit agar referensi BU dapat divalidasi bersama Tenant dan Entity.
3. Menambahkan tujuh Eloquent model beserta relasi dasar.
4. Menambahkan `DocumentNumberGenerator` yang memakai transaksi, upsert, dan row lock untuk menaikkan counter.
5. Menambahkan feature test untuk Warehouse tenant integrity, JSON settings, fiscal period entity integrity, dan penomoran dokumen.

## Pemeriksaan desain

- Warehouse hanya menyimpan `tenant_id` dan `business_unit_id`; Entity diturunkan melalui BU sehingga tidak ada duplikasi Entity ID.
- Tahun buku dan periode akuntansi berada pada Entity, bukan BU.
- Counter nomor dokumen dipisahkan menurut profile, scope key, dan period key.
- Tahun reset tahunan mengikuti tahun kalender untuk baseline awal.
- Logo tidak dibuat sebagai tabel baru karena kolom `logo_path` sudah ada pada Tenant, Entity, dan Business Unit.

## Batas dan risiko yang masih perlu divalidasi

1. Migration belum dijalankan pada SQLite atau PostgreSQL.
2. Feature test baru belum dieksekusi; belum ada klaim test lulus.
3. Perilaku counter bersamaan perlu diuji pada PostgreSQL karena SQLite in-memory bukan bukti concurrency PostgreSQL.
4. Validasi rentang tanggal fiscal year dan accounting period harus dipastikan pada service/controller sebelum fitur input periode dibuka.
5. Generator belum terintegrasi ke modul transaksi karena modul dokumen belum dibuat.

## Referensi

- Migration: `database/migrations/2026_12_07_000002_create_organization_configuration_tables.php`.
- Models: Warehouse, EntitySetting, BusinessUnitSetting, FiscalYear, AccountingPeriod, NumberingProfile, DocumentSequence.
- Service: `app/Services/Organization/DocumentNumberGenerator.php`.
- Test: `tests/Feature/OrganizationConfigurationTest.php`.
- Migration note: `docs/database/MIG-002_ORGANIZATION_CONFIGURATION.md`.


### AUD-005-01 — Kesalahan Syntax pada Test Existing Ditemukan oleh CI

- **Temuan:** Workflow CI pada commit `7e90ada` gagal sebelum menjalankan test karena PHP parse error pada `tests/Feature/OrganizationManagementTest.php:83`. Penyebabnya adalah fully-qualified class reference dengan escaping backslash ganda.
- **Dampak:** Test suite berhenti saat PHPUnit memuat file test; belum ada hasil pengujian fungsional untuk MIG-002.
- **Perbaikan:** Mengganti referensi tersebut dengan import `App\\Models\\BusinessUnit` dan pemanggilan `BusinessUnit::create()`.
- **Commit perbaikan:** `afc163e`.
- **Status:** Source diperbaiki; workflow belum memberikan hasil ulang untuk commit perbaikan. Test tetap berstatus pending sampai dijalankan ulang.


---

# AUD-006 — Master Data Database Stage 2

- **Tanggal:** 2026-12-07
- **Area:** Master Data, Tenant Isolation, Units of Measure, Tax Reference
- **Branch:** `main`
- **Status:** Source implementation committed; execution validation pending.

## Cakupan

1. Migration MIG-003 untuk delapan tabel master data.
2. Delapan model Eloquent.
3. Seeder katalog UOM global.
4. Relasi master data pada model Tenant.
5. Feature test untuk tenant isolation, composite FK, UOM lintas Tenant, kode unik, dan tax code.

## Review desain

- Unit of Measure adalah katalog global platform; tidak membawa tenant_id.
- Item Category dan Item dimiliki Tenant.
- Customer dan Supplier Tenant-wide pada baseline.
- Item UOM Conversion melekat pada Item dan menyimpan faktor konversi dengan presisi 8 desimal.
- Tax Code adalah referensi kode/tarif; belum menjadi mesin perhitungan pajak.
- Master data yang sudah digunakan transaksi nantinya harus dinonaktifkan, bukan dihapus fisik.

## Risiko dan validasi terbuka

1. MIG-002 dan MIG-003 belum dijalankan oleh assistant.
2. Test feature belum dijalankan oleh assistant.
3. PostgreSQL CHECK constraint untuk decimal places, conversion factor, tax rate, dan rentang tanggal perlu divalidasi pada PostgreSQL uji.
4. Validasi item_type terhadap category.item_type dan pencegahan siklus kategori memerlukan service layer sebelum UI CRUD dibuat.
5. Seed katalog UOM global perlu direview jika platform membutuhkan variasi satuan tambahan.

## Referensi

- Specification: `docs/database/STAGE_2_MASTER_DATA_v1.0.md`.
- Migration: `database/migrations/2026_12_07_000003_create_master_data_tables.php`.
- Test: `tests/Feature/MasterDataTest.php`.


---

# AUD-007 — Accounting Core Database Stage 3

- **Tanggal:** 2026-12-07
- **Area:** Entity COA, General Journal, Reversal, Group COA
- **Branch:** `main`
- **Status:** Source implementation committed; execution validation pending.

## Cakupan

1. Migration MIG-004 untuk delapan tabel Accounting Core.
2. Delapan Eloquent model dan relasi.
3. Journal Posting Service dengan transaksi, row lock, validasi periode, Entity scope, akun, BU, dan keseimbangan.
4. Journal Reversal Service yang membuat jurnal pembalik dan menghubungkan jurnal asal.
5. Proteksi perubahan Journal Entry/Lines posted melalui Eloquent model events.
6. Feature test untuk posting seimbang, ketidakseimbangan, periode tertutup, tanggal di luar periode, scope Entity, immutability, dan reversal.

## Review arsitektur

- COA operasional dimiliki Entity; BU hanya dimensi jurnal.
- Journal Entry mengacu Accounting Period Entity yang sama.
- Journal Lines memakai composite FK ke Journal Entry, Account, dan BU.
- Group COA dimiliki Tenant dan dipisahkan dari akun operasional Entity.
- Account Period Balance adalah cache; ledger posted tetap sumber kebenaran.
- Reversal dilakukan dengan jurnal baru, bukan mengubah atau menghapus detail jurnal lama.

## Risiko dan validasi terbuka

1. Migration belum dijalankan pada SQLite/PostgreSQL.
2. Test feature belum dijalankan oleh assistant dan belum ada klaim test lulus.
3. PostgreSQL CHECK constraints, composite FK, dan row locking harus divalidasi pada PostgreSQL test database.
4. Siklus hierarki COA lebih dari satu tingkat harus dicegah oleh service sebelum UI CRUD dibuat.
5. Effective date overlap pada Group Account Mapping perlu validasi service.
6. Account Period Balance belum memiliki rebuild service; tabel disediakan sebagai cache dan belum menjadi bagian dari posting.
7. Auto-journal dari Sales, Purchasing, Inventory, Finance, dan AR/AP belum termasuk.
8. Model events melindungi perubahan melalui Eloquent; akses SQL langsung tetap berada di luar perlindungan model dan harus dibatasi melalui hak akses database serta service layer.
9. CI menemukan dan membantu memperbaiki dua masalah integrasi: UnitOfMeasure perlu memetakan nama tabel `units_of_measure`, dan Accounting Period memerlukan candidate key komposit untuk referensi Journal Entry. Kedua koreksi sudah masuk MIG-004/source.

## Referensi

- Specification: `docs/database/STAGE_3_ACCOUNTING_CORE_v1.0.md`.
- Migration: `database/migrations/2026_12_07_000004_create_accounting_core_tables.php`.
- Posting: `app/Services/Accounting/JournalPostingService.php`.
- Reversal: `app/Services/Accounting/JournalReversalService.php`.
- Tests: `tests/Feature/AccountingCoreTest.php`.
- Migration note: `docs/database/MIG-004_ACCOUNTING_CORE.md`.


---

# AUD-007 — Accounting Core Database Stage 3

- **Tanggal:** 2026-12-07
- **Area:** Entity COA, General Journal, Reversal, Group COA
- **Branch:** `main`
- **Status:** Source committed; CI run 166 succeeded with warnings; PostgreSQL validation pending.

## Cakupan

1. Migration MIG-004 untuk delapan tabel Accounting Core.
2. Delapan Eloquent model dan relasi.
3. Journal Posting Service dengan transaksi, row lock, validasi periode, Entity scope, akun, BU, dan keseimbangan.
4. Journal Reversal Service yang membuat jurnal pembalik dan menghubungkan jurnal asal.
5. Proteksi perubahan Journal Entry/Lines posted melalui Eloquent model events.
6. Feature test untuk posting seimbang, ketidakseimbangan, periode tertutup, tanggal di luar periode, scope Entity, immutability, dan reversal.

## Review arsitektur

- COA operasional dimiliki Entity; BU hanya dimensi jurnal.
- Journal Entry mengacu Accounting Period Entity yang sama.
- Journal Lines memakai composite FK ke Journal Entry, Account, dan BU.
- Group COA dimiliki Tenant dan dipisahkan dari akun operasional Entity.
- Account Period Balance adalah cache; ledger posted tetap sumber kebenaran.
- Reversal dilakukan dengan jurnal baru, bukan mengubah atau menghapus detail jurnal lama.

## Risiko dan validasi terbuka

1. Migration belum dijalankan pada database development/production.
2. CI run 166 berhasil untuk test command dan frontend build, tetapi PHPUnit mengeluarkan 32 warnings karena file `.env` tidak tersedia pada runner.
3. PostgreSQL CHECK constraints, composite FK, dan row locking harus divalidasi pada PostgreSQL test database.
4. Siklus hierarki COA lebih dari satu tingkat harus dicegah oleh service sebelum UI CRUD dibuat.
5. Effective date overlap pada Group Account Mapping perlu validasi service.
6. Account Period Balance belum memiliki rebuild service; tabel disediakan sebagai cache dan belum menjadi bagian dari posting.
7. Auto-journal dari Sales, Purchasing, Inventory, Finance, dan AR/AP belum termasuk.
8. Model events melindungi perubahan melalui Eloquent; akses SQL langsung tetap berada di luar perlindungan model dan harus dibatasi melalui hak akses database serta service layer.

## Referensi

- Specification: `docs/database/STAGE_3_ACCOUNTING_CORE_v1.0.md`.
- Migration: `database/migrations/2026_12_07_000004_create_accounting_core_tables.php`.
- Posting: `app/Services/Accounting/JournalPostingService.php`.
- Reversal: `app/Services/Accounting/JournalReversalService.php`.
- Tests: `tests/Feature/AccountingCoreTest.php`.
- Migration note: `docs/database/MIG-004_ACCOUNTING_CORE.md`.


---

# AUD-008 — Perlindungan Penghapusan Entity pada Data Akuntansi

- **Tanggal:** 2026-12-07
- **Area:** Entity Lifecycle / Fiscal Calendar / Accounting Core
- **Branch:** `main`
- **Status:** Source constraint diperbarui; validasi PostgreSQL menunggu.

## Keputusan yang disetujui

Entity tidak boleh dihapus secara fisik selama masih memiliki data periode atau akuntansi. Entity yang tidak digunakan harus dinonaktifkan, bukan dihapus.

## Perubahan source

1. MIG-002: foreign key `fiscal_years → entities` menggunakan `RESTRICT`.
2. MIG-002: foreign key `accounting_periods → entities` menggunakan `RESTRICT`.
3. MIG-004: foreign key `accounts → entities` menggunakan `RESTRICT`.
4. MIG-004: foreign key `account_mappings → entities` menggunakan `RESTRICT`.
5. MIG-004: foreign key `journal_entries → entities` menggunakan `RESTRICT`.

Cascade pada relasi konfigurasi non-akuntansi tidak diubah. Relasi turunan seperti journal lines dan account period balances tetap mengikuti aturan masing-masing; perlindungan utama berada pada foreign key Entity ke data induk periode/akuntansi.

## Risiko yang ditutup

Penghapusan fisik Entity tidak lagi dapat menghapus secara berantai tahun buku, periode, COA, mapping akun, atau header jurnal yang menjadi sumber data akuntansi.

## Validasi yang masih diperlukan

- Jalankan ulang test suite SQLite setelah source diperbarui.
- Jalankan `php artisan migrate --pretend` pada koneksi PostgreSQL development.
- Pada PostgreSQL test database, buat Entity dengan fiscal year, accounting period, account, account mapping, dan journal entry; pastikan penghapusan Entity ditolak.
- Tidak ada migration yang dijalankan pada database pengguna sebagai bagian dari perubahan ini.

## Catatan batas

Temuan ini hanya mengubah foreign key langsung dari data periode dan Accounting Core ke Entity. Kebijakan penghapusan kategori master data tidak diubah dalam pekerjaan ini dan perlu keputusan tersendiri bila akan ditangani.

## AUD-009 — Audit Penghapusan Berantai pada Fiscal Calendar dan Accounting Core

- **Tanggal:** 2026-12-07
- **Area:** Database Integrity / Fiscal Calendar / Accounting Core / Consolidation
- **Branch:** `main`
- **Status:** Source migration dan dokumentasi diperbarui; validasi PostgreSQL dan test lanjutan menunggu.

### Temuan

Review terhadap MIG-002 dan MIG-004 menemukan beberapa relasi `CASCADE` yang berpotensi menghapus data histori atau jejak akuntansi ketika record induk dihapus:
1. Accounting Period → Fiscal Year.
2. Journal Line → Journal Entry.
3. Journal Reversal → Journal Entry (kedua arah relasi).
4. Account Period Balance → Accounting Period.
5. Group Account Mapping → Account Entity.

### Keputusan dan perbaikan

Kelima relasi di atas diubah menjadi `ON DELETE RESTRICT`. Penghapusan record induk ditolak selama detail atau referensi histori masih ada. Penghapusan draft/cache yang memang diperbolehkan harus dilakukan eksplisit melalui service yang memvalidasi status dan dependensi.

### Batas keputusan

- Cascade pada konfigurasi non-akuntansi dan master data yang tidak termasuk temuan ini tidak diubah.
- Jurnal posted/reversed tetap dikoreksi melalui reversal atau jurnal penyesuaian, bukan penghapusan.
- Entity yang sudah memiliki histori periode/akuntansi dinonaktifkan, bukan dihapus.
- Ini adalah penguatan constraint source sebelum MIG-002 dan MIG-004 dijalankan; database development pengguna belum berubah.

### Validasi yang diperlukan

1. Jalankan ulang `php artisan test` setelah pull.
2. Jalankan `php artisan migrate --pretend` pada koneksi PostgreSQL development dan periksa seluruh FK yang berubah.
3. Validasi di PostgreSQL test database bahwa penghapusan Fiscal Year, Accounting Period, Journal Entry, Account, dan Entity ditolak ketika masih memiliki dependensi terkait.
4. Jangan jalankan migrasi aktual sebelum hasil review dan persetujuan eksekusi.

## AUD-010 — PostgreSQL Self-Referencing Foreign Key pada Item Categories

- **Tanggal:** 2026-12-07
- **Area:** Master Data / PostgreSQL Schema Integrity
- **Status:** Source diperbaiki; menunggu validasi ulang pada PostgreSQL development.

### Temuan
MIG-003 gagal saat menambahkan foreign key self-reference `item_categories(tenant_id, parent_id)` yang mereferensikan `item_categories(tenant_id, id)`. Unique constraint komposit `(tenant_id, id)` dibuat setelah foreign key, sehingga PostgreSQL menolak constraint karena referenced key belum unique pada saat FK dibuat.

### Perbaikan
Urutan deklarasi diubah: unique `(tenant_id, id)` dan `(tenant_id, code)` dibuat sebelum self-referencing FK. Tidak ada perubahan pada bentuk relasi, tenant isolation, atau kebijakan cascade kategori.

### Tindak lanjut
1. Pull source terbaru dari `main`.
2. Periksa `php artisan migrate:status` dan pastikan MIG-003 masih Pending.
3. Pastikan tabel MIG-003 tidak tertinggal dari percobaan gagal; PostgreSQL migration transaction semestinya me-rollback DDL migration, tetapi kondisi aktual tetap diverifikasi.
4. Jalankan ulang migrasi hanya setelah status dan struktur terverifikasi.
5. Jalankan test suite dan validasi PostgreSQL.

## AUD-011 — PostgreSQL Composite Key Ordering pada Accounting Core

- **Tanggal:** 2026-12-07
- **Area:** Accounting Core / PostgreSQL Schema Integrity
- **Status:** Source diperbaiki; menunggu validasi ulang pada PostgreSQL development.

### Temuan
MIG-004 gagal saat membuat self-referencing foreign key pada tabel `accounts`. FK menggunakan target `(tenant_id, entity_id, id)`, tetapi unique constraint untuk kolom tersebut dideklarasikan setelah FK. PostgreSQL menolak karena referenced key belum memiliki unique constraint saat FK dibuat.

Pemeriksaan source juga menemukan pola urutan serupa pada self-referencing FK tabel `group_accounts`, yang berpotensi gagal pada langkah berikutnya.

### Perbaikan
- Pada `accounts`, unique `(tenant_id, entity_id, id)` dan `(entity_id, code)` sekarang dideklarasikan sebelum self-referencing FK.
- Pada `group_accounts`, unique `(tenant_id, id)` dan `(tenant_id, code)` sekarang dideklarasikan sebelum self-referencing FK.
- Bentuk relasi, tenant/entity isolation, serta kebijakan `RESTRICT` tidak diubah.

### Tindak lanjut
1. Pull source terbaru dari `main`.
2. Periksa status migration; MIG-003 seharusnya Ran dan MIG-004 Pending.
3. Verifikasi kegagalan MIG-004 tidak meninggalkan tabel parsial sebelum retry.
4. Jalankan migration ulang setelah verifikasi.
5. Jalankan test suite dan validasi PostgreSQL.


## AUD-012 — Audit Statis Finalisasi Accounting Core sebelum MIG-004

- **Tanggal:** 2026-12-07
- **Area:** Accounting Core / Database Integrity / Consolidation
- **Branch:** `main`
- **Status:** Source review selesai; validasi PostgreSQL belum dilakukan.

### Ruang lingkup
Pemeriksaan ulang MIG-004 terhadap MIG-001 sampai MIG-003, spesifikasi fisik Tahap 3, migration note MIG-004, serta keputusan penghapusan yang telah dicatat pada AUD-009 sampai AUD-011.

### Hasil pemeriksaan
1. Composite FK Tenant + Entity pada COA, journal, periode, Business Unit, dan mapping mengikuti struktur organisasi yang telah tersedia.
2. `journal_reversals.created_by` wajib diisi dan menggunakan `ON DELETE RESTRICT`, sesuai spesifikasi fisik. Tidak perlu diubah menjadi nullable.
3. `group_accounts` adalah COA konsolidasi yang dimiliki Tenant, bukan Entity. FK tenant cascade dipertahankan sebagai perilaku data milik Tenant. Ini berbeda dari relasi histori Entity yang telah diputuskan menggunakan RESTRICT. Kebijakan penghapusan Tenant dan retensi seluruh data Tenant tetap perlu ditetapkan secara eksplisit sebelum menyediakan operasi penghapusan Tenant.
4. Relasi histori yang ditetapkan pada AUD-009/LOG-025 tetap menggunakan RESTRICT.
5. Constraint rentang tanggal hanya memastikan `effective_to` tidak lebih awal dari `effective_from`. Pencegahan rentang mapping yang tumpang tindih untuk akun yang sama tetap merupakan validasi service sesuai spesifikasi.
6. Constraint parent account mencegah akun menjadi parent dirinya sendiri. Pencegahan siklus hierarki lebih dari satu tingkat tetap merupakan tanggung jawab service sesuai spesifikasi.
7. Tidak ada perubahan source migration yang dilakukan karena tidak ditemukan cacat schema yang cukup kuat untuk membenarkan perubahan kebijakan FK pada review ini.

### Risiko dan tindak lanjut
- Jangan menyatakan validasi overlap mapping atau siklus hierarki telah tersedia sebelum service dan test terkait dibuat.
- Jalankan `php artisan migrate --pretend` dan verifikasi SQL PostgreSQL sebelum migration aktual.
- Jalankan migration dan test pada PostgreSQL test database untuk memvalidasi composite FK, CHECK constraints, urutan constraint, serta rollback.
- Verifikasi kembali `php artisan migrate:status` dan tabel hasil percobaan sebelumnya sebelum retry.
- MIG-004 tetap Pending sampai pengguna menyetujui eksekusi.

### Kesimpulan
MIG-004 tidak diubah pada audit statis ini. Perubahan `CASCADE` pada `group_accounts.tenant_id` tidak dilakukan secara otomatis karena Group COA dimiliki Tenant dan keputusan penghapusan Tenant merupakan kebijakan berbeda dari proteksi histori Entity. Validasi runtime PostgreSQL masih menjadi gerbang sebelum migration dinyatakan siap.
