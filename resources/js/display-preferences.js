const DISPLAY_PREFERENCES_KEY = 'sepakat.display-preferences';
const DEFAULT_PREFERENCES = {
    language: 'id',
    timezone: 'Asia/Jakarta',
    currency: 'IDR',
    date_format: 'DD/MM/YYYY',
};

const validTimezones = ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'];
const validDateFormats = ['DD/MM/YYYY', 'YYYY-MM-DD', 'MM/DD/YYYY'];
const sourceTextNodes = new WeakMap();
const sourceAttributes = new WeakMap();
let sourceDocumentTitle;

const indonesian = {
    'MAIN MENU': 'MENU UTAMA',
    ACCOUNT: 'AKUN',
    Dashboard: 'Dasbor',
    'Vendor Directory': 'Direktori Vendor',
    'My Contracts': 'Kontrak Saya',
    'Transaction History': 'Riwayat Transaksi',
    Verification: 'Verifikasi',
    'Profil Bisnis': 'Profil Bisnis',
    Pengaturan: 'Pengaturan',
    'Search contracts or vendors...': 'Cari kontrak atau vendor...',
    'Sign in to search contracts...': 'Masuk untuk mencari kontrak...',
    Notifications: 'Notifikasi',
    Help: 'Bantuan',
    'Sign in': 'Masuk',
    Register: 'Daftar',
    'Log out': 'Keluar',
    'Welcome back': 'Selamat datang kembali',
    Login: 'Masuk',
    'Sign In': 'Masuk',
    Admin: 'Admin',
    'Guest Preview': 'Pratinjau Tamu',
    'Sign in to manage contracts': 'Masuk untuk mengelola kontrak',
    'Profile photo not set': 'Foto profil belum diatur',
    'Client account': 'Akun klien',
    'Vendor account': 'Akun vendor',
    'Admin account': 'Akun admin',
    'Welcome back,': 'Selamat datang kembali,',
    'Welcome to SEPAKAT': 'Selamat datang di SEPAKAT',
    'Laravel has an incredibly rich ecosystem.': 'Laravel memiliki ekosistem yang sangat luas.',
    'Read the': 'Baca',
    'Laravel documentation': 'dokumentasi Laravel',
    'We suggest starting with the following.': 'Kami menyarankan untuk memulai dengan hal berikut.',
    'Create Account': 'Buat Akun',
    'Forgot Password': 'Lupa Kata Sandi',
    'Choose New Password': 'Buat Kata Sandi Baru',
    'Here’s an overview of your business agreements.': 'Berikut ringkasan perjanjian bisnis Anda.',
    'You’re viewing a preview. Sign in to see your own contract data.': 'Anda sedang melihat pratinjau. Masuk untuk melihat data kontrak Anda.',
    'Active Contracts': 'Kontrak Aktif',
    'Currently in progress': 'Sedang berlangsung',
    'Needs Review': 'Perlu Ditinjau',
    'Draft or pending review': 'Draf atau menunggu peninjauan',
    'Contract Value (YTD)': 'Nilai Kontrak (Tahun Ini)',
    'Contracts created this year': 'Kontrak yang dibuat tahun ini',
    'Completed Contracts': 'Kontrak Selesai',
    'Successfully completed': 'Berhasil diselesaikan',
    'Pending review': 'Menunggu pemeriksaan',
    'Awaiting approval': 'Menunggu persetujuan',
    'In review': 'Sedang ditinjau',
    'In progress': 'Berlangsung',
    'In Progress': 'Berlangsung',
    'Overdue': 'Terlambat',
    'Recent Contract Activity': 'Aktivitas Kontrak Terbaru',
    'View All': 'Lihat Semua',
    Contract: 'Kontrak',
    Contracts: 'Kontrak',
    Vendor: 'Vendor',
    Vendors: 'Vendor',
    Client: 'Klien',
    Clients: 'Klien',
    Status: 'Status',
    Value: 'Nilai',
    'Start Date': 'Tanggal Mulai',
    'End Date': 'Tanggal Selesai',
    'Action Required': 'Perlu Tindakan',
    'No contracts need review right now.': 'Tidak ada kontrak yang perlu ditinjau saat ini.',
    'All caught up': 'Semua sudah ditangani',
    'Review contracts': 'Tinjau kontrak',
    'Monthly Contract Value': 'Nilai Kontrak Bulanan',
    'Frequent Vendors': 'Vendor Teratas',
    'Frequent Clients': 'Klien Teratas',
    'Counterparty information will appear here when available.': 'Informasi mitra akan muncul di sini jika tersedia.',
    'Browse Contracts': 'Lihat Kontrak',
    'No contracts yet': 'Belum ada kontrak',
    'Create your first contract to see activity here.': 'Buat kontrak pertama untuk melihat aktivitas di sini.',
    'Create a contract': 'Buat kontrak',
    'Vendor Directory': 'Direktori Vendor',
    'Discover businesses in the SEPAKAT marketplace.': 'Temukan usaha di pasar SEPAKAT.',
    Search: 'Cari',
    'Search vendors': 'Cari vendor',
    'Search business, category, or location': 'Cari usaha, kategori, atau lokasi',
    'All vendors': 'Semua vendor',
    'Verified': 'Terverifikasi',
    'Category not provided': 'Kategori belum diisi',
    'Location not provided': 'Lokasi belum diisi',
    'SEPAKAT Vendor': 'Vendor SEPAKAT',
    'Pilih Vendor': 'Pilih Vendor',
    'No vendors match these filters': 'Tidak ada vendor yang sesuai dengan filter',
    'No vendors listed yet': 'Belum ada vendor',
    'Try another search or category.': 'Coba kata pencarian atau kategori lain.',
    'Vendor businesses will appear here when available.': 'Usaha vendor akan muncul di sini jika tersedia.',
    'Clear filters': 'Hapus filter',
    'My Contracts': 'Kontrak Saya',
    'Manage and track your business agreements.': 'Kelola dan pantau perjanjian bisnis Anda.',
    'New Contract': 'Kontrak Baru',
    'Total Contracts': 'Total Kontrak',
    Active: 'Aktif',
    Completed: 'Selesai',
    'All Contracts': 'Semua Kontrak',
    'Search contracts': 'Cari kontrak',
    'Search name, vendor, or code': 'Cari nama, vendor, atau kode',
    'All statuses': 'Semua status',
    'Filter by status': 'Filter berdasarkan status',
    Filter: 'Filter',
    Clear: 'Hapus',
    'Value (IDR)': 'Nilai (IDR)',
    Actions: 'Tindakan',
    'No matching contracts': 'Kontrak tidak ditemukan',
    'Try another search or filter.': 'Coba pencarian atau filter lain.',
    View: 'Lihat',
    Edit: 'Ubah',
    'Transaction History': 'Riwayat Transaksi',
    'Payment records for contracts you participate in.': 'Catatan pembayaran kontrak yang Anda ikuti.',
    Payments: 'Pembayaran',
    'Order ID': 'ID Pesanan',
    Provider: 'Penyedia',
    'Amount (IDR)': 'Jumlah (IDR)',
    'Paid at': 'Dibayar pada',
    Action: 'Tindakan',
    'No transactions yet': 'Belum ada transaksi',
    'Payments will appear here after a client starts checkout.': 'Pembayaran akan muncul setelah klien memulai proses pembayaran.',
    Details: 'Detail',
    'Back to My Contracts': 'Kembali ke Kontrak Saya',
    '← Back to My Contracts': '← Kembali ke Kontrak Saya',
    'Back to My Contracts →': 'Kembali ke Kontrak Saya →',
    'Preview Document': 'Pratinjau Dokumen',
    Payment: 'Pembayaran',
    'Edit Contract': 'Ubah Kontrak',
    'Contract Details': 'Detail Kontrak',
    'Agreement information and current status.': 'Informasi perjanjian dan status saat ini.',
    'Contract Code': 'Kode Kontrak',
    'Agreement Period': 'Periode Perjanjian',
    'Payment Type': 'Jenis Pembayaran',
    'Total Value': 'Nilai Total',
    'Not set': 'Belum diatur',
    Description: 'Deskripsi',
    'No description provided.': 'Deskripsi belum tersedia.',
    Created: 'Dibuat',
    'Manage Status': 'Kelola Status',
    'Update the current contract status.': 'Perbarui status kontrak saat ini.',
    'Update Status': 'Perbarui Status',
    'Last updated': 'Terakhir diperbarui',
    'Back to Contract': 'Kembali ke Kontrak',
    'Back to Contract Details': 'Kembali ke Detail Kontrak',
    'Document Preview': 'Pratinjau Dokumen',
    'Contract Payment': 'Pembayaran Kontrak',
    'Payment Summary': 'Ringkasan Pembayaran',
    'Payment is processed securely by Midtrans.': 'Pembayaran diproses dengan aman oleh Midtrans.',
    'Business partner': 'Mitra bisnis',
    'Contract status': 'Status kontrak',
    'Payment schedule': 'Jadwal pembayaran',
    'Payment due date': 'Batas pembayaran',
    'Amount due': 'Jumlah yang harus dibayar',
    'Latest payment': 'Pembayaran terakhir',
    'Continue to secure payment': 'Lanjutkan ke pembayaran aman',
    'You will be redirected to Midtrans to select an available payment method.': 'Anda akan diarahkan ke Midtrans untuk memilih metode pembayaran.',
    'Payment is not configured. Add your Midtrans server key to the local environment to enable checkout.': 'Pembayaran belum dikonfigurasi. Tambahkan kunci server Midtrans pada lingkungan lokal untuk mengaktifkan pembayaran.',
    'Only the client can start payment. You can check the transaction status here.': 'Hanya klien yang dapat memulai pembayaran. Anda dapat memeriksa status transaksi di sini.',
    'Payment is recorded as paid.': 'Pembayaran tercatat telah lunas.',
    'Payment details are handled by Midtrans. SEPAKAT does not ask for card, bank, or wallet credentials on this page.': 'Detail pembayaran diproses oleh Midtrans. SEPAKAT tidak meminta data kartu, rekening, atau dompet digital pada halaman ini.',
    'Payment can be started by the client after the contract is approved.': 'Klien dapat memulai pembayaran setelah kontrak disetujui.',
    'Secure payment': 'Pembayaran aman',
    'Review contract document': 'Tinjau dokumen kontrak',
    'Review contract document →': 'Tinjau dokumen kontrak →',
    'Contract Document': 'Dokumen Kontrak',
    'Review the agreement, then use your browser to print or save it as a PDF.': 'Tinjau perjanjian, lalu gunakan browser untuk mencetak atau menyimpannya sebagai PDF.',
    'Print / Save PDF': 'Cetak / Simpan PDF',
    'Preview only — this contract is not signed or legally verified by SEPAKAT.': 'Pratinjau saja — kontrak ini belum ditandatangani atau diverifikasi secara hukum oleh SEPAKAT.',
    'BUSINESS AGREEMENT': 'PERJANJIAN BISNIS',
    'CONTRACT CODE': 'KODE KONTRAK',
    'Draft preview · Not signed': 'Pratinjau draf · Belum ditandatangani',
    'Scope of Agreement': 'Ruang Lingkup Perjanjian',
    '1. Scope of Agreement': '1. Ruang Lingkup Perjanjian',
    CLIENT: 'KLIEN',
    VENDOR: 'VENDOR',
    Parties: 'Para Pihak',
    'Address not provided': 'Alamat belum tersedia',
    'Not provided': 'Belum tersedia',
    'Contract Period': 'Periode Kontrak',
    'START DATE': 'TANGGAL MULAI',
    'END DATE': 'TANGGAL SELESAI',
    'DELIVERY DATE': 'TANGGAL PENGIRIMAN',
    'DELIVERY TIME': 'WAKTU PENGIRIMAN',
    'Not specified': 'Belum ditentukan',
    'Products / Services': 'Produk / Layanan',
    Item: 'Barang',
    Unit: 'Satuan',
    Quantity: 'Jumlah',
    'Unit Price': 'Harga Satuan',
    Subtotal: 'Subtotal',
    'No line items were provided.': 'Belum ada rincian barang atau jasa.',
    'Total Contract Value': 'Nilai Total Kontrak',
    'Delivery Terms': 'Ketentuan Pengiriman',
    'Delivery address': 'Alamat pengiriman',
    'Special instructions': 'Instruksi khusus',
    None: 'Tidak ada',
    'Payment Terms': 'Ketentuan Pembayaran',
    'Terms and conditions': 'Syarat dan ketentuan',
    'Penalty clause': 'Klausul penalti',
    'CLIENT REPRESENTATIVE': 'PERWAKILAN KLIEN',
    'VENDOR REPRESENTATIVE': 'PERWAKILAN VENDOR',
    'Signature / date': 'Tanda tangan / tanggal',
    'Generated from information entered by the parties. This preview is not a digital signature, independent legal review, or proof of payment.': 'Dibuat dari informasi yang dimasukkan para pihak. Pratinjau ini bukan tanda tangan digital, tinjauan hukum independen, atau bukti pembayaran.',
    'Create Contract': 'Buat Kontrak',
    'Create New Contract': 'Buat Kontrak Baru',
    'Update your agreement details and terms.': 'Perbarui detail dan ketentuan perjanjian.',
    'Create a business agreement with a registered vendor.': 'Buat perjanjian bisnis dengan vendor terdaftar.',
    'Keep your agreement details accurate': 'Pastikan detail perjanjian akurat',
    'STEP 1': 'LANGKAH 1',
    'STEP 2': 'LANGKAH 2',
    'STEP 3': 'LANGKAH 3',
    'STEP 4': 'LANGKAH 4',
    'Contract Information': 'Informasi Kontrak',
    'Product Details': 'Rincian Produk',
    'Delivery & Payment': 'Pengiriman & Pembayaran',
    'Review Contract': 'Tinjau Kontrak',
    'Enter the basic information for this agreement.': 'Masukkan informasi dasar perjanjian ini.',
    'Contract Name': 'Nama Kontrak',
    'Contract Template': 'Templat Kontrak',
    'Select a vendor': 'Pilih vendor',
    'Select a client': 'Pilih klien',
    'No vendor accounts are registered yet. Add vendors in Vendor Directory or seed local demo vendors.': 'Belum ada akun vendor. Tambahkan vendor melalui Direktori Vendor atau isi data demo lokal.',
    'No client accounts are registered yet. Add vendors in Vendor Directory or seed local demo vendors.': 'Belum ada akun klien yang terdaftar.',
    'No accounts are registered yet. Add vendors in Vendor Directory or seed local demo vendors.': 'Belum ada akun terdaftar. Tambahkan vendor melalui Direktori Vendor atau isi data demo lokal.',
    'Generated after saving': 'Dibuat setelah disimpan',
    'Generated automatically when the contract is saved.': 'Dibuat otomatis saat kontrak disimpan.',
    'Contract Start Date': 'Tanggal Mulai Kontrak',
    'Contract End Date': 'Tanggal Selesai Kontrak',
    'Contract Scope & Description': 'Ruang Lingkup & Deskripsi Kontrak',
    'Describe the agreement and the goods or services covered.': 'Jelaskan perjanjian serta barang atau layanan yang dicakup.',
    'Business Information': 'Informasi Bisnis',
    'Details are shown from your registered account.': 'Detail diambil dari akun terdaftar Anda.',
    'Business Entity': 'Badan Usaha',
    'Not provided': 'Belum tersedia',
    'Registered Address': 'Alamat Terdaftar',
    'Add the items covered by this agreement. Total is calculated from line items.': 'Tambahkan barang atau jasa dalam perjanjian. Total dihitung dari rincian.',
    '+ Add Product': '+ Tambah Produk',
    'Product Name': 'Nama Produk',
    'Product or service': 'Produk atau layanan',
    pcs: 'pcs',
    'Unit Price (IDR)': 'Harga Satuan (IDR)',
    'Remove product': 'Hapus produk',
    'Total Contract Value (IDR)': 'Nilai Total Kontrak (IDR)',
    'Enter a total manually when you do not add line items.': 'Masukkan total secara manual jika tidak menambahkan rincian.',
    'Delivery Schedule': 'Jadwal Pengiriman',
    'Specify the delivery date and destination.': 'Tentukan tanggal dan tujuan pengiriman.',
    'First Scheduled Delivery Date': 'Tanggal Pengiriman Terjadwal Pertama',
    'Estimated Delivery Time': 'Perkiraan Waktu Pengiriman',
    'Destination / Delivery Address': 'Tujuan / Alamat Pengiriman',
    'Delivery address': 'Alamat pengiriman',
    'Special Delivery Instructions': 'Instruksi Pengiriman Khusus',
    'Optional instructions for delivery': 'Instruksi pengiriman tambahan (opsional)',
    'Payment Terms & Escrow': 'Ketentuan Pembayaran & Escrow',
    'Record the agreed terms. Payments are collected only after contract approval.': 'Catat ketentuan yang disepakati. Pembayaran dilakukan setelah kontrak disetujui.',
    'Midtrans checkout is available after the contract has been approved. Do not enter bank credentials in this form.': 'Pembayaran Midtrans tersedia setelah kontrak disetujui. Jangan masukkan kredensial bank pada formulir ini.',
    'Payment Schedule': 'Jadwal Pembayaran',
    'Full payment': 'Pembayaran penuh',
    Installment: 'Cicilan',
    'Payment Due Date': 'Tanggal Jatuh Tempo Pembayaran',
    'Payment Terms & Conditions': 'Syarat & Ketentuan Pembayaran',
    'Describe the payment schedule and conditions.': 'Jelaskan jadwal dan syarat pembayaran.',
    'Penalty Clause': 'Klausul Penalti',
    'Optional late payment or delivery terms.': 'Ketentuan keterlambatan pembayaran atau pengiriman (opsional).',
    'Save the draft, then review the generated contract document.': 'Simpan draf, lalu tinjau dokumen kontrak yang dibuat.',
    'Saving creates a draft. It does not mean the vendor has approved the agreement or that a payment has been made.': 'Menyimpan akan membuat draf. Ini tidak berarti vendor menyetujui perjanjian atau pembayaran telah dilakukan.',
    Cancel: 'Batal',
    'Save as Draft': 'Simpan sebagai Draf',
    'Save Changes': 'Simpan Perubahan',
    'Contract Summary': 'Ringkasan Kontrak',
    'Draft preview. It is not a signed document.': 'Pratinjau draf. Dokumen ini belum ditandatangani.',
    'This is a draft preview. It is not a signed document.': 'Ini adalah pratinjau draf. Dokumen ini belum ditandatangani.',
    'Need help with contract terms?': 'Perlu bantuan terkait ketentuan kontrak?',
    'Review all delivery and payment conditions with your business partner before approval.': 'Tinjau semua ketentuan pengiriman dan pembayaran bersama mitra bisnis sebelum menyetujui.',
    'Profil Pengguna': 'Profil Pengguna',
    'Informasi akun dan peran Anda di dalam SEPAKAT.': 'Informasi akun dan peran Anda di dalam SEPAKAT.',
    'Edit Profil Saya': 'Edit Profil Saya',
    'PERAN AKUN': 'PERAN AKUN',
    'Informasi Pribadi': 'Informasi Pribadi',
    'Data dasar untuk korespondensi akun.': 'Data dasar untuk korespondensi akun.',
    Ubah: 'Ubah',
    'Nama pengguna': 'Nama pengguna',
    'Email akun': 'Email akun',
    Peran: 'Peran',
    Bergabung: 'Bergabung',
    'Tanggal tidak tersedia': 'Tanggal tidak tersedia',
    'Foto profil, nomor telepon, jabatan, dan data perangkat belum tersedia pada struktur database aplikasi.': 'Foto profil, nomor telepon, jabatan, dan data perangkat belum tersedia pada struktur database aplikasi.',
    'Profil bisnis belum dilengkapi': 'Profil bisnis belum dilengkapi',
    'Nama usaha belum diisi': 'Nama usaha belum diisi',
    'Kategori usaha belum diisi': 'Kategori usaha belum diisi',
    'Kategori belum diisi': 'Kategori belum diisi',
    'Informasi badan usaha akun ini.': 'Informasi badan usaha akun ini.',
    'Status dokumen legal usaha.': 'Status dokumen legal usaha.',
    'Status saat ini:': 'Status saat ini:',
    'Buka Halaman Verifikasi': 'Buka Halaman Verifikasi',
    'Pengaturan': 'Pengaturan',
    'Kelola preferensi tampilan dan notifikasi pada browser ini.': 'Kelola preferensi tampilan dan notifikasi pada browser ini.',
    'Preferensi disimpan di browser ini': 'Preferensi disimpan di browser ini',
    Bahasa: 'Bahasa',
    'Bahasa Indonesia (ID)': 'Bahasa Indonesia (ID)',
    English: 'Bahasa Inggris',
    'English (EN)': 'Bahasa Inggris (EN)',
    'Zona waktu': 'Zona waktu',
    'WIB (UTC+07:00) Jakarta': 'WIB (UTC+07:00) Jakarta',
    'WITA (UTC+08:00) Makassar': 'WITA (UTC+08:00) Makassar',
    'WIT (UTC+09:00) Jayapura': 'WIT (UTC+09:00) Jayapura',
    'Mata uang': 'Mata uang',
    'IDR (Rupiah)': 'IDR (Rupiah)',
    'USD (not available: exchange rate not configured)': 'USD (belum tersedia: kurs belum dikonfigurasi)',
    'Format tanggal': 'Format tanggal',
    'Pengaturan ini disimpan secara lokal pada browser/perangkat ini.': 'Pengaturan ini disimpan secara lokal pada browser/perangkat ini.',
    'Pilihan bahasa langsung diterapkan pada teks aplikasi di browser ini.': 'Pilihan bahasa langsung diterapkan pada teks aplikasi di browser ini.',
    'Pilihan tersimpan lokal; belum mengubah bahasa tampilan aplikasi.': 'Pilihan tersimpan lokal; belum mengubah bahasa tampilan aplikasi.',
    'USD belum tersedia karena nilai kontrak dan pembayaran saat ini menggunakan IDR.': 'USD belum tersedia karena nilai kontrak dan pembayaran saat ini menggunakan IDR.',
    'Nilai kontrak dan pembayaran tetap dalam IDR sampai kurs USD ditentukan.': 'Nilai kontrak dan pembayaran tetap dalam IDR sampai kurs USD ditentukan.',
    'Simpan Preferensi': 'Simpan Preferensi',
    'Belum ada perubahan.': 'Belum ada perubahan.',
    'Preferensi tersimpan di browser ini.': 'Preferensi tersimpan di browser ini.',
    'Preferensi lokal tidak dapat dibaca pada browser ini.': 'Preferensi lokal tidak dapat dibaca pada browser ini.',
    'Preferensi gagal disimpan. Periksa izin penyimpanan browser.': 'Preferensi gagal disimpan. Periksa izin penyimpanan browser.',
    'Preferensi Notifikasi': 'Preferensi Notifikasi',
    'Toggle disimpan di browser ini dan belum mengubah pengiriman email server.': 'Toggle disimpan di browser ini dan belum mengubah pengiriman email server.',
    'Ringkasan aktivitas': 'Ringkasan aktivitas',
    'Preferensi pengingat aktivitas kontrak.': 'Preferensi pengingat aktivitas kontrak.',
    'Pembaruan kontrak': 'Pembaruan kontrak',
    'Preferensi notifikasi perubahan status kontrak.': 'Preferensi notifikasi perubahan status kontrak.',
    'Status verifikasi': 'Status verifikasi',
    'Preferensi pengingat status dokumen legal.': 'Preferensi pengingat status dokumen legal.',
    'Pengingat jatuh tempo': 'Pengingat jatuh tempo',
    'Preferensi pengingat tanggal pembayaran.': 'Preferensi pengingat tanggal pembayaran.',
    'Privasi & Data Akun': 'Privasi & Data Akun',
    'Informasi tentang data yang tersimpan saat ini.': 'Informasi tentang data yang tersimpan saat ini.',
    'Data profil dan dokumen legal': 'Data profil dan dokumen legal',
    'Data tersimpan pada tabel akun yang digunakan aplikasi. Dokumen NIB diunduh melalui rute privat dan memerlukan login.': 'Data tersimpan pada tabel akun yang digunakan aplikasi. Dokumen NIB diunduh melalui rute privat dan memerlukan login.',
    'Lihat Profil Bisnis': 'Lihat Profil Bisnis',
    'Penghapusan akun': 'Penghapusan akun',
    'Penonaktifan akun dan penghapusan data belum tersedia. Hubungi administrator sebelum meminta perubahan permanen pada akun.': 'Penonaktifan akun dan penghapusan data belum tersedia. Hubungi administrator sebelum meminta perubahan permanen pada akun.',
    'Verifikasi Akun': 'Verifikasi Akun',
    'Status saat ini': 'Status saat ini',
    'Verifikasi Identitas Bisnis': 'Verifikasi Identitas Bisnis',
    'Periksa data usaha dan kirim dokumen NIB untuk proses pemeriksaan.': 'Periksa data usaha dan kirim dokumen NIB untuk proses pemeriksaan.',
    'Pemeriksaan dokumen': 'Pemeriksaan dokumen',
    'STATUS SAAT INI': 'STATUS SAAT INI',
    'Dokumen untuk akun ini sudah berstatus terverifikasi. Jika data legal berubah, perbarui profil bisnis untuk meminta pemeriksaan ulang.': 'Dokumen untuk akun ini sudah berstatus terverifikasi. Jika data legal berubah, perbarui profil bisnis untuk meminta pemeriksaan ulang.',
    'Dokumen yang dikirim akan tercatat dengan status menunggu. Aplikasi belum terhubung ke OSS atau layanan pemeriksaan eksternal.': 'Dokumen yang dikirim akan tercatat dengan status menunggu. Aplikasi belum terhubung ke OSS atau layanan pemeriksaan eksternal.',
    'Dokumen disimpan privat pada server aplikasi': 'Dokumen disimpan privat pada server aplikasi',
    'Status tidak dapat disetujui oleh pengguna': 'Status tidak dapat disetujui oleh pengguna',
    'Pemeriksaan manual belum tersedia di aplikasi': 'Pemeriksaan manual belum tersedia di aplikasi',
    'DATA USAHA': 'DATA USAHA',
    'Nama usaha belum diisi': 'Nama usaha belum diisi',
    'NIB belum diisi': 'NIB belum diisi',
    'Kategori belum diisi': 'Kategori belum diisi',
    'Perbarui Profil Bisnis': 'Perbarui Profil Bisnis',
    'LANGKAH 1': 'LANGKAH 1',
    'Data Profil Bisnis': 'Data Profil Bisnis',
    'LANGKAH 2': 'LANGKAH 2',
    'Dokumen Legalitas NIB': 'Dokumen Legalitas NIB',
    'LANGKAH 3': 'LANGKAH 3',
    'Pemeriksaan Dokumen': 'Pemeriksaan Dokumen',
    'Data Entitas Perusahaan': 'Data Entitas Perusahaan',
    'Data yang tersimpan pada profil bisnis.': 'Data yang tersimpan pada profil bisnis.',
    'Nama badan usaha': 'Nama badan usaha',
    'Belum diisi': 'Belum diisi',
    'Nomor Induk Berusaha (NIB)': 'Nomor Induk Berusaha (NIB)',
    'Kategori usaha': 'Kategori usaha',
    'Alamat usaha': 'Alamat usaha',
    'Dokumen tersimpan': 'Dokumen tersimpan',
    Tersedia: 'Tersedia',
    'Belum tersedia': 'Belum tersedia',
    'Edit Data Bisnis': 'Edit Data Bisnis',
    'Dokumen Legalitas': 'Dokumen Legalitas',
    'Unggah dokumen NIB PDF, JPG, atau PNG (maks. 5 MB).': 'Unggah dokumen NIB PDF, JPG, atau PNG (maks. 5 MB).',
    'Dokumen NIB tersimpan': 'Dokumen NIB tersimpan',
    'Lihat atau unduh dokumen saat ini': 'Lihat atau unduh dokumen saat ini',
    'Pilih dokumen NIB': 'Pilih dokumen NIB',
    'Format PDF, JPG, atau PNG · Maksimal 5 MB': 'Format PDF, JPG, atau PNG · Maksimal 5 MB',
    'Saya menyatakan dokumen yang diunggah benar dan sesuai dengan data usaha.': 'Saya menyatakan dokumen yang diunggah benar dan sesuai dengan data usaha.',
    'Kirim untuk Pemeriksaan': 'Kirim untuk Pemeriksaan',
    'Status akun ini terverifikasi. Pengiriman ulang dinonaktifkan kecuali data legal bisnis diperbarui.': 'Status akun ini terverifikasi. Pengiriman ulang dinonaktifkan kecuali data legal bisnis diperbarui.',
    'Tentang proses verifikasi': 'Tentang proses verifikasi',
    'Pengiriman dokumen hanya memperbarui dokumen dan status menjadi menunggu. Keputusan verifikasi harus dilakukan melalui proses pemeriksaan terpisah; persetujuan otomatis, integrasi OSS, layanan KYC, dan blockchain belum tersedia.': 'Pengiriman dokumen hanya memperbarui dokumen dan status menjadi menunggu. Keputusan verifikasi harus dilakukan melalui proses pemeriksaan terpisah; persetujuan otomatis, integrasi OSS, layanan KYC, dan blockchain belum tersedia.',
    'Profil Bisnis': 'Profil Bisnis',
    'Kelola informasi usaha dan dokumen legal yang tersimpan di akun SEPAKAT Anda.': 'Kelola informasi usaha dan dokumen legal yang tersimpan di akun SEPAKAT Anda.',
    'Edit Profil Bisnis': 'Edit Profil Bisnis',
    'Nama usaha belum diisi': 'Nama usaha belum diisi',
    'Kategori usaha belum diisi': 'Kategori usaha belum diisi',
    'belum tersedia': 'belum tersedia',
    'Informasi Entitas Bisnis': 'Informasi Entitas Bisnis',
    'Data usaha yang digunakan pada dokumen kontrak.': 'Data usaha yang digunakan pada dokumen kontrak.',
    'Penanggung jawab akun': 'Penanggung jawab akun',
    'Data ini berasal dari profil SEPAKAT. Integrasi OSS atau validasi eksternal tidak tersedia pada aplikasi saat ini.': 'Data ini berasal dari profil SEPAKAT. Integrasi OSS atau validasi eksternal tidak tersedia pada aplikasi saat ini.',
    'Dokumen NIB yang tersimpan untuk akun Anda.': 'Dokumen NIB yang tersimpan untuk akun Anda.',
    'Dokumen NIB': 'Dokumen NIB',
    'File privat pada penyimpanan aplikasi': 'File privat pada penyimpanan aplikasi',
    'Lihat / Unduh Dokumen': 'Lihat / Unduh Dokumen',
    'Dokumen belum tersedia': 'Dokumen belum tersedia',
    'Tambahkan dokumen NIB melalui edit profil bisnis atau halaman verifikasi.': 'Tambahkan dokumen NIB melalui edit profil bisnis atau halaman verifikasi.',
    'Status verifikasi': 'Status verifikasi',
    Detail: 'Detail',
    'Data usaha dan akses akun': 'Data usaha dan akses akun',
    'Informasi legal digunakan pada kontrak. Batasi akses perangkat bersama dan jangan mengirim dokumen NIB melalui tautan publik.': 'Informasi legal digunakan pada kontrak. Batasi akses perangkat bersama dan jangan mengirim dokumen NIB melalui tautan publik.',
    'Edit Profil Pengguna': 'Edit Profil Pengguna',
    'Perbarui nama dan email akun Anda.': 'Perbarui nama dan email akun Anda.',
    'Informasi Akun': 'Informasi Akun',
    'Perubahan email akan digunakan untuk login berikutnya.': 'Perubahan email akan digunakan untuk login berikutnya.',
    'Simpan Profil': 'Simpan Profil',
    Batal: 'Batal',
    'Reset your password': 'Atur ulang kata sandi',
    'Enter your account email and we’ll send you a password reset link.': 'Masukkan email akun dan kami akan mengirim tautan untuk mengatur ulang kata sandi.',
    'Send Reset Link': 'Kirim Tautan Reset',
    'Back to Login': 'Kembali ke Login',
    'Choose a new password': 'Buat kata sandi baru',
    'Enter your email and a new password for your account.': 'Masukkan email dan kata sandi baru untuk akun Anda.',
    'New password': 'Kata sandi baru',
    'Confirm new password': 'Konfirmasi kata sandi baru',
    'Reset Password': 'Atur Ulang Kata Sandi',
    'Back to Contract': 'Kembali ke Kontrak',
    'Create your account': 'Buat akun Anda',
    'Register your account and business to get started.': 'Daftarkan akun dan usaha Anda untuk memulai.',
    'Full Name': 'Nama Lengkap',
    Email: 'Email',
    'Email address': 'Alamat email',
    'Account role': 'Peran akun',
    'Choose your role': 'Pilih peran',
    'Register as': 'Daftar sebagai',
    'Choose Client or Vendor': 'Pilih Klien atau Vendor',
    Password: 'Kata sandi',
    'Confirm Password': 'Konfirmasi Kata Sandi',
    'Business Full Name': 'Nama Lengkap Usaha',
    'Business Category': 'Kategori Usaha',
    'NIB (13 digits)': 'NIB (13 digit)',
    'Enter the 13-digit Nomor Induk Berusaha.': 'Masukkan Nomor Induk Berusaha yang terdiri dari 13 digit.',
    'Upload Document NIB': 'Unggah Dokumen NIB',
    'PDF, JPG, or PNG. Maximum size 5 MB.': 'PDF, JPG, atau PNG. Ukuran maksimal 5 MB.',
    'Business Address': 'Alamat Usaha',
    'Already registered?': 'Sudah terdaftar?',
    'New to SEPAKAT?': 'Baru di SEPAKAT?',
    'Create an account': 'Buat akun',
    'Welcome back': 'Selamat datang kembali',
    'Sign in to manage your business agreements.': 'Masuk untuk mengelola perjanjian bisnis Anda.',
    'Forgot password?': 'Lupa kata sandi?',
    'The email or password is incorrect.': 'Email, kata sandi, atau peran tidak sesuai.',
    'Account created successfully. Please sign in.': 'Akun berhasil dibuat. Silakan masuk.',
    'No account exists for the selected role.': 'Tidak ada akun untuk peran yang dipilih.',
    'Please check the fields below.': 'Periksa kembali kolom berikut.',
    'Save your changes before leaving this page.': 'Simpan perubahan sebelum meninggalkan halaman ini.',
    'January': 'Januari',
    'February': 'Februari',
    'March': 'Maret',
    'April': 'April',
    'May': 'Mei',
    'June': 'Juni',
    'July': 'Juli',
    'August': 'Agustus',
    'September': 'September',
    'October': 'Oktober',
    'November': 'November',
    'December': 'Desember',
    Jan: 'Jan',
    Feb: 'Feb',
    Mar: 'Mar',
    Apr: 'Apr',
    Jun: 'Jun',
    Jul: 'Jul',
    Aug: 'Agu',
    Sep: 'Sep',
    Oct: 'Okt',
    Nov: 'Nov',
    Dec: 'Des',
    Draft: 'Draf',
    Pending: 'Menunggu',
    Verified: 'Terverifikasi',
    Rejected: 'Ditolak',
    Approved: 'Disetujui',
    'Awaiting Payment': 'Menunggu Pembayaran',
    Paid: 'Lunas',
    Refunded: 'Dikembalikan',
};

const indonesianOnly = {
    'Masuk': 'Log in',
    'Pratinjau Tamu': 'Guest Preview',
    'Masuk untuk mengelola kontrak': 'Sign in to manage contracts',
    'Foto profil belum diatur': 'Profile photo not set',
    'Akun klien': 'Client account',
    'Akun vendor': 'Vendor account',
    'Akun admin': 'Admin account',
    'Status saat ini': 'Current status',
    Pengaturan: 'Settings',
    'Informasi Usaha': 'Business Information',
    'Pilih Vendor': 'Choose Vendor',
    'Lihat Profil Bisnis →': 'View Business Profile →',
    'Lihat Verifikasi': 'View Verification',
    'Dokumen NIB baru (opsional)': 'New NIB document (optional)',
    'Data profil dan dokumen legal': 'Profile and legal document data',
    'Pastikan data legal sesuai dokumen resmi.': 'Make sure legal details match official documents.',
    'PDF, JPG, atau PNG; maksimal 5 MB. Dokumen lama diganti setelah data berhasil disimpan.': 'PDF, JPG, or PNG; maximum 5 MB. The existing document will be replaced after the data is saved successfully.',
    'Perbarui data yang tersimpan untuk kontrak dan verifikasi.': 'Update the data saved for contracts and verification.',
    'Perubahan informasi legal atau dokumen akan mengembalikan status verifikasi ke menunggu pemeriksaan.': 'Changes to legal information or documents will return the verification status to pending review.',
    'Ubah email akun melalui halaman Profil Pengguna.': 'Change the account email from the User Profile page.',
    'Perbarui Profil Bisnis →': 'Update Business Profile →',
    'Tinjau dokumen kontrak →': 'Review contract document →',
    'Pilihan bahasa langsung diterapkan pada teks aplikasi di browser ini.': 'The language preference is immediately applied to the application text in this browser.',
    Klien: 'Client',
    'Nilai kontrak dan pembayaran tetap dalam IDR sampai kurs USD ditentukan.': 'Contract and payment amounts will remain in IDR until a USD exchange rate is configured.',
    'USD (belum tersedia: kurs belum dikonfigurasi)': 'USD (not available: exchange rate not configured)',
    'Cetak / Simpan PDF': 'Print / Save PDF',
    'Profil Pengguna': 'User Profile',
    'Informasi akun dan peran Anda di dalam SEPAKAT.': 'Your account information and role in SEPAKAT.',
    'Edit Profil Saya': 'Edit My Profile',
    'PERAN AKUN': 'ACCOUNT ROLE',
    'Informasi Pribadi': 'Personal Information',
    'Data dasar untuk korespondensi akun.': 'Basic information for account correspondence.',
    Ubah: 'Edit',
    'Nama pengguna': 'User name',
    'Email akun': 'Account email',
    Peran: 'Role',
    Bergabung: 'Joined',
    'Tanggal tidak tersedia': 'Date unavailable',
    'Foto profil, nomor telepon, jabatan, dan data perangkat belum tersedia pada struktur database aplikasi.': 'Profile photos, phone numbers, job titles, and device data are not available in the application database schema.',
    'Profil bisnis belum dilengkapi': 'Business profile is incomplete',
    'Informasi badan usaha akun ini.': 'Business information for this account.',
    'Nama usaha belum diisi': 'Business name not provided',
    'Kategori usaha belum diisi': 'Business category not provided',
    'Kategori belum diisi': 'Category not provided',
    'Status dokumen legal usaha.': 'Business legal document status.',
    'Status saat ini:': 'Current status:',
    'Buka Halaman Verifikasi': 'Open Verification Page',
    'Kelola preferensi tampilan dan notifikasi pada browser ini.': 'Manage display and notification preferences in this browser.',
    'Preferensi disimpan di browser ini': 'Preferences are saved in this browser',
    Bahasa: 'Language',
    'Bahasa Indonesia (ID)': 'Indonesian (ID)',
    'Bahasa Inggris': 'English',
    'Zona waktu': 'Time zone',
    'Mata uang': 'Currency',
    'Format tanggal': 'Date format',
    'Pengaturan ini disimpan secara lokal pada browser/perangkat ini.': 'These settings are stored locally in this browser/device.',
    'Pilihan tersimpan lokal; belum mengubah bahasa tampilan aplikasi.': 'This choice is saved locally and does not change the application display language.',
    'USD belum tersedia karena nilai kontrak dan pembayaran saat ini menggunakan IDR.': 'USD is unavailable because contract and payment amounts currently use IDR.',
    'Simpan Preferensi': 'Save Preferences',
    'Belum ada perubahan.': 'No changes yet.',
    'Preferensi tersimpan di browser ini.': 'Preferences saved in this browser.',
    'Preferensi lokal tidak dapat dibaca pada browser ini.': 'Local preferences cannot be read in this browser.',
    'Preferensi gagal disimpan. Periksa izin penyimpanan browser.': 'Could not save preferences. Check browser storage permissions.',
    'Preferensi Notifikasi': 'Notification Preferences',
    'Toggle disimpan di browser ini dan belum mengubah pengiriman email server.': 'Toggles are saved in this browser and do not change server email delivery.',
    'Ringkasan aktivitas': 'Activity summary',
    'Preferensi pengingat aktivitas kontrak.': 'Contract activity reminder preference.',
    'Pembaruan kontrak': 'Contract updates',
    'Preferensi notifikasi perubahan status kontrak.': 'Notifications for contract status changes.',
    'Status verifikasi': 'Verification status',
    'Preferensi pengingat status dokumen legal.': 'Legal document status reminder preference.',
    'Pengingat jatuh tempo': 'Due date reminders',
    'Preferensi pengingat tanggal pembayaran.': 'Payment date reminder preference.',
    'Privasi & Data Akun': 'Privacy & Account Data',
    'Informasi tentang data yang tersimpan saat ini.': 'Information about data currently stored.',
    'Data profil dan dokumen legal': 'Profile data and legal documents',
    'Data tersimpan pada tabel akun yang digunakan aplikasi. Dokumen NIB diunduh melalui rute privat dan memerlukan login.': 'Data is stored in the account table used by the app. NIB documents are downloaded through a private, login-protected route.',
    'Lihat Profil Bisnis': 'View Business Profile',
    'Penghapusan akun': 'Account deletion',
    'Penonaktifan akun dan penghapusan data belum tersedia. Hubungi administrator sebelum meminta perubahan permanen pada akun.': 'Account deactivation and data deletion are not available. Contact an administrator before requesting permanent account changes.',
    'Verifikasi Akun': 'Account Verification',
    'Verifikasi Identitas Bisnis': 'Business Identity Verification',
    'Periksa data usaha dan kirim dokumen NIB untuk proses pemeriksaan.': 'Review your business data and submit the NIB document for review.',
    'Pemeriksaan dokumen': 'Document review',
    'STATUS SAAT INI': 'CURRENT STATUS',
    'Dokumen untuk akun ini sudah berstatus terverifikasi. Jika data legal berubah, perbarui profil bisnis untuk meminta pemeriksaan ulang.': 'This account has verified documents. If legal details change, update your business profile to request another review.',
    'Dokumen yang dikirim akan tercatat dengan status menunggu. Aplikasi belum terhubung ke OSS atau layanan pemeriksaan eksternal.': 'Submitted documents are marked as pending. The app is not connected to OSS or an external review service.',
    'Dokumen disimpan privat pada server aplikasi': 'Documents are stored privately on the application server',
    'Status tidak dapat disetujui oleh pengguna': 'Users cannot approve their own status',
    'Pemeriksaan manual belum tersedia di aplikasi': 'Manual review is not available in the app',
    'DATA USAHA': 'BUSINESS DATA',
    'NIB belum diisi': 'NIB not provided',
    'Perbarui Profil Bisnis': 'Update Business Profile',
    'LANGKAH 1': 'STEP 1',
    'Data Profil Bisnis': 'Business Profile Data',
    'LANGKAH 2': 'STEP 2',
    'Dokumen Legalitas NIB': 'NIB Legal Document',
    'LANGKAH 3': 'STEP 3',
    'Pemeriksaan Dokumen': 'Document Review',
    'Data Entitas Perusahaan': 'Business Entity Data',
    'Data yang tersimpan pada profil bisnis.': 'Data saved in the business profile.',
    'Nama badan usaha': 'Business name',
    'Belum diisi': 'Not provided',
    'Nomor Induk Berusaha (NIB)': 'Business Identification Number (NIB)',
    'Kategori usaha': 'Business category',
    'Alamat usaha': 'Business address',
    'Dokumen tersimpan': 'Document stored',
    Tersedia: 'Available',
    'Edit Data Bisnis': 'Edit Business Data',
    'Dokumen Legalitas': 'Legal Documents',
    'Unggah dokumen NIB PDF, JPG, atau PNG (maks. 5 MB).': 'Upload an NIB document as PDF, JPG, or PNG (max 5 MB).',
    'Dokumen NIB tersimpan': 'NIB document stored',
    'Lihat atau unduh dokumen saat ini': 'View or download the current document',
    'Pilih dokumen NIB': 'Choose NIB document',
    'Format PDF, JPG, atau PNG · Maksimal 5 MB': 'PDF, JPG, or PNG · Maximum 5 MB',
    'Saya menyatakan dokumen yang diunggah benar dan sesuai dengan data usaha.': 'I confirm the uploaded document is genuine and matches the business information.',
    'Kirim untuk Pemeriksaan': 'Submit for Review',
    'Status akun ini terverifikasi. Pengiriman ulang dinonaktifkan kecuali data legal bisnis diperbarui.': 'This account is verified. Resubmission is disabled unless business legal data is updated.',
    'Tentang proses verifikasi': 'About the verification process',
    'Pengiriman dokumen hanya memperbarui dokumen dan status menjadi menunggu. Keputusan verifikasi harus dilakukan melalui proses pemeriksaan terpisah; persetujuan otomatis, integrasi OSS, layanan KYC, dan blockchain belum tersedia.': 'Submitting a document only updates the file and marks the status as pending. Verification decisions require a separate review process; automatic approval, OSS integration, KYC services, and blockchain are not available.',
    'Profil Bisnis': 'Business Profile',
    'Kelola informasi usaha dan dokumen legal yang tersimpan di akun SEPAKAT Anda.': 'Manage business information and legal documents saved to your SEPAKAT account.',
    'Edit Profil Bisnis': 'Edit Business Profile',
    'belum tersedia': 'not available',
    'Informasi Entitas Bisnis': 'Business Entity Information',
    'Data usaha yang digunakan pada dokumen kontrak.': 'Business data used in contract documents.',
    'Penanggung jawab akun': 'Account owner',
    'Data ini berasal dari profil SEPAKAT. Integrasi OSS atau validasi eksternal tidak tersedia pada aplikasi saat ini.': 'This data comes from the SEPAKAT profile. OSS integration and external validation are not currently available.',
    'Dokumen NIB yang tersimpan untuk akun Anda.': 'NIB document stored for your account.',
    'Dokumen NIB': 'NIB document',
    'File privat pada penyimpanan aplikasi': 'Private file in application storage',
    'Lihat / Unduh Dokumen': 'View / Download Document',
    'Dokumen belum tersedia': 'Document not available',
    'Tambahkan dokumen NIB melalui edit profil bisnis atau halaman verifikasi.': 'Add an NIB document from business profile editing or the verification page.',
    'Data usaha dan akses akun': 'Business data and account access',
    'Informasi legal digunakan pada kontrak. Batasi akses perangkat bersama dan jangan mengirim dokumen NIB melalui tautan publik.': 'Legal information is used in contracts. Limit access on shared devices and do not send NIB documents through public links.',
    'Edit Profil Pengguna': 'Edit User Profile',
    'Perbarui nama dan email akun Anda.': 'Update your account name and email.',
    'Informasi Akun': 'Account Information',
    'Perubahan email akan digunakan untuk login berikutnya.': 'Email changes will be used for your next login.',
    'Simpan Profil': 'Save Profile',
    Batal: 'Cancel',
    'Tanggal jatuh tempo': 'Due date',
    'Status verifikasi bisnis': 'Business verification status',
    'Menunggu pemeriksaan': 'Pending review',
};

const english = Object.fromEntries(
    Object.entries(indonesian).map(([source, translated]) => [translated, source]),
);
Object.assign(english, indonesianOnly);

function normalizePreferences(value = {}) {
    return {
        language: value.language === 'en' ? 'en' : 'id',
        timezone: validTimezones.includes(value.timezone) ? value.timezone : DEFAULT_PREFERENCES.timezone,
        currency: 'IDR',
        date_format: validDateFormats.includes(value.date_format) ? value.date_format : DEFAULT_PREFERENCES.date_format,
    };
}

function readStoredPreferences(userId) {
    try {
        const globalValue = window.localStorage.getItem(DISPLAY_PREFERENCES_KEY);
        if (globalValue) return normalizePreferences(JSON.parse(globalValue));

        if (userId) {
            const oldKey = `sepakat.preferences.${userId}.regional`;
            const legacyValue = window.localStorage.getItem(oldKey);
            if (legacyValue) {
                const preferences = normalizePreferences(JSON.parse(legacyValue));
                window.localStorage.setItem(DISPLAY_PREFERENCES_KEY, JSON.stringify(preferences));
                return preferences;
            }
        }
    } catch (error) {
        console.error('Unable to load display preferences.', error);
        showPreferenceError('Preferensi lokal tidak dapat dibaca pada browser ini.');
    }

    return { ...DEFAULT_PREFERENCES };
}

function showPreferenceError(message) {
    const status = document.querySelector('[data-settings-save-status]');
    if (status) status.textContent = translateText(message, DEFAULT_PREFERENCES.language);
}

export function getDisplayPreferences(userId = document.body?.dataset.preferenceUser) {
    return readStoredPreferences(userId);
}

export function saveDisplayPreferences(value, userId) {
    const preferences = normalizePreferences(value);
    window.localStorage.setItem(DISPLAY_PREFERENCES_KEY, JSON.stringify(preferences));
    if (userId) {
        window.localStorage.setItem(`sepakat.preferences.${userId}.regional`, JSON.stringify(preferences));
    }

    return preferences;
}

export function translateText(value, language = getDisplayPreferences().language) {
    const dictionary = language === 'id' ? indonesian : english;
    const normalized = value.trim().replace(/\s+/g, ' ');
    let translated = dictionary[normalized];

    if (!translated) {
        const titleMatch = normalized.match(/^(.+?) - (.+)$/);
        if (titleMatch && dictionary[titleMatch[1]]) {
            translated = `${dictionary[titleMatch[1]]} - ${titleMatch[2]}`;
        }
    }

    if (!translated && language === 'id') {
        const match = normalized.match(/^Welcome back, (.+)!$/);
        if (match) translated = `Selamat datang kembali, ${match[1]}!`;
    } else if (!translated && language === 'en') {
        const match = normalized.match(/^Selamat datang kembali, (.+)!$/);
        if (match) translated = `Welcome back, ${match[1]}!`;
    }

    if (!translated && language === 'id') {
        const counts = normalized.match(/^(\d+) (vendors|agreement\(s\)|transaction\(s\)|contract\(s\))$/);
        if (counts) {
            const labels = {
                vendors: 'vendor',
                'agreement(s)': 'perjanjian',
                'transaction(s)': 'transaksi',
                'contract(s)': 'kontrak',
            };
            translated = `${counts[1]} ${labels[counts[2]]}`;
        }
        const review = normalized.match(/^(\d+) contract\(s\) need your review\.$/);
        if (review) translated = `${review[1]} kontrak perlu Anda tinjau.`;
    } else if (!translated && language === 'en') {
        const counts = normalized.match(/^(\d+) (vendor|perjanjian|transaksi|kontrak)$/);
        if (counts) {
            const labels = {
                vendor: 'vendors',
                perjanjian: 'agreement(s)',
                transaksi: 'transaction(s)',
                kontrak: 'contract(s)',
            };
            translated = `${counts[1]} ${labels[counts[2]]}`;
        }
        const review = normalized.match(/^(\d+) kontrak perlu Anda tinjau\.$/);
        if (review) translated = `${review[1]} contract(s) need your review.`;
    }

    if (!translated && language === 'id') {
        const match = normalized.match(/^Showing (\d+)–(\d+) of (\d+)$/);
        if (match) translated = `Menampilkan ${match[1]}–${match[2]} dari ${match[3]}`;
        const created = normalized.match(/^Created (.+) · Last updated (.+)$/);
        if (created) translated = `Dibuat ${created[1]} · Terakhir diperbarui ${created[2]}`;
    } else if (!translated && language === 'en') {
        const match = normalized.match(/^Menampilkan (\d+)–(\d+) dari (\d+)$/);
        if (match) translated = `Showing ${match[1]}–${match[2]} of ${match[3]}`;
        const created = normalized.match(/^Dibuat (.+) · Terakhir diperbarui (.+)$/);
        if (created) translated = `Created ${created[1]} · Last updated ${created[2]}`;
    }

    if (!translated) return value;
    const leading = value.match(/^\s*/)?.[0] ?? '';
    const trailing = value.match(/\s*$/)?.[0] ?? '';

    return `${leading}${translated}${trailing}`;
}

function translateDocument(language) {
    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    let node;
    while ((node = walker.nextNode())) {
        if (node.parentElement?.closest('script, style, noscript, [data-no-translate]')) continue;
        if (!sourceTextNodes.has(node)) sourceTextNodes.set(node, node.nodeValue);
        node.nodeValue = translateText(sourceTextNodes.get(node), language);
    }

    document.querySelectorAll('[title], [placeholder], [aria-label], [alt]').forEach((element) => {
        ['title', 'placeholder', 'aria-label', 'alt'].forEach((attribute) => {
            const value = element.getAttribute(attribute);
            if (!value) return;
            let originalAttributes = sourceAttributes.get(element);
            if (!originalAttributes) {
                originalAttributes = new Map();
                sourceAttributes.set(element, originalAttributes);
            }
            if (!originalAttributes.has(attribute)) originalAttributes.set(attribute, value);
            element.setAttribute(attribute, translateText(originalAttributes.get(attribute), language));
        });
    });

    if (sourceDocumentTitle === undefined) sourceDocumentTitle = document.title;
    document.title = translateText(sourceDocumentTitle, language);
}

export function formatCurrency(value, preferences = getDisplayPreferences()) {
    const amount = Number(value);
    if (!Number.isFinite(amount)) return String(value ?? '');
    const locale = preferences.language === 'id' ? 'id-ID' : 'en-US';
    const formattedAmount = new Intl.NumberFormat(locale, { maximumFractionDigits: 0 }).format(amount);
    const symbol = preferences.language === 'id' ? 'Rp' : 'IDR';

    return `${symbol} ${formattedAmount}`;
}

export function formatNumber(value, preferences = getDisplayPreferences()) {
    const number = Number(value);
    if (!Number.isFinite(number)) return String(value ?? '');
    const locale = preferences.language === 'id' ? 'id-ID' : 'en-US';

    return new Intl.NumberFormat(locale, { maximumFractionDigits: 2 }).format(number);
}

export function formatDate(value, preferences = getDisplayPreferences(), { kind = 'date', includeTime = false } = {}) {
    if (!value) return '';

    const dateOnly = kind === 'date' && /^\d{4}-\d{2}-\d{2}$/.test(String(value));
    let year;
    let month;
    let day;
    let hours;
    let minutes;

    if (dateOnly) {
        [year, month, day] = String(value).split('-');
    } else {
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return String(value);
        const parts = new Intl.DateTimeFormat(preferences.language === 'id' ? 'id-ID' : 'en-US', {
            timeZone: preferences.timezone,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            ...(includeTime ? { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' } : {}),
        }).formatToParts(date);
        const part = (type) => parts.find((item) => item.type === type)?.value ?? '';
        year = part('year');
        month = part('month');
        day = part('day');
        hours = part('hour');
        minutes = part('minute');
    }

    const formattedDate = preferences.date_format
        .replace('YYYY', year)
        .replace('MM', month)
        .replace('DD', day);

    return includeTime ? `${formattedDate} ${hours}:${minutes}` : formattedDate;
}

function applyFormattedValues(preferences) {
    document.querySelectorAll('[data-format-number]').forEach((element) => {
        element.textContent = formatNumber(element.dataset.formatNumber, preferences);
    });

    document.querySelectorAll('[data-format-currency]').forEach((element) => {
        element.textContent = formatCurrency(element.dataset.formatCurrency, preferences);
    });

    document.querySelectorAll('[data-format-currency-title]').forEach((element) => {
        const month = translateText(element.dataset.monthLabel ?? '', preferences.language).trim();
        element.title = `${month}: ${formatCurrency(element.dataset.formatCurrencyTitle, preferences)}`;
    });

    document.querySelectorAll('[data-format-date]').forEach((element) => {
        const value = element.dataset.formatDate;
        const kind = element.dataset.formatDateKind ?? 'date';
        const includeTime = element.dataset.formatDateTime === 'true';
        if (value) element.textContent = formatDate(value, preferences, { kind, includeTime });
    });

    document.querySelectorAll('[data-format-month-year]').forEach((element) => {
        const date = new Date(element.dataset.formatMonthYear);
        if (!Number.isNaN(date.getTime())) {
            element.textContent = new Intl.DateTimeFormat(preferences.language === 'id' ? 'id-ID' : 'en-US', {
                month: 'long',
                year: 'numeric',
                timeZone: preferences.timezone,
            }).format(date);
        }
    });
}

export function applyDisplayPreferences(preferences = getDisplayPreferences()) {
    document.documentElement.lang = preferences.language;
    translateDocument(preferences.language);
    applyFormattedValues(preferences);
}

export function initializeDisplayPreferences() {
    const userId = document.body?.dataset.preferenceUser;
    const preferences = getDisplayPreferences(userId);
    applyDisplayPreferences(preferences);

    document.querySelectorAll('[data-settings-preferences="regional"] [name]').forEach((field) => {
        if (field.name in preferences) field.value = preferences[field.name];
    });

    return preferences;
}
