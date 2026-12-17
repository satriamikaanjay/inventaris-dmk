package com.example.aplikasi_inventaris_dmk

import android.Manifest
import android.content.Intent
import android.content.pm.PackageManager
import android.graphics.BitmapFactory
import android.graphics.Color
import android.net.Uri
import android.os.Bundle
import android.text.Editable
import android.text.TextWatcher
import android.view.View
import android.view.ViewGroup
import android.widget.AdapterView
import android.widget.ArrayAdapter
import android.widget.Button
import android.widget.EditText
import android.widget.ImageView
import android.widget.LinearLayout
import android.widget.Spinner
import android.widget.TextView
import android.widget.Toast
import androidx.activity.OnBackPressedCallback
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import com.example.aplikasi_inventaris_dmk.network.ApiClient
import com.example.aplikasi_inventaris_dmk.network.AttachmentHelper
import com.example.aplikasi_inventaris_dmk.network.BranchListResponse
import com.example.aplikasi_inventaris_dmk.network.InventoryListResponse
import com.example.aplikasi_inventaris_dmk.network.PengajuanLocalStore
import com.example.aplikasi_inventaris_dmk.network.PengajuanRequest
import com.example.aplikasi_inventaris_dmk.network.PengajuanSubmitResponse
import java.util.Locale
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response

class FormPengajuanActivity : AppCompatActivity() {

    private data class BranchOption(
        val id: Int?,
        val namaCabang: String,
        val rooms: List<String>,
        val isPlaceholder: Boolean = false,
        val placeholderText: String = "-- Pilih Cabang Tujuan Baru --"
    ) {
        override fun toString(): String {
            if (isPlaceholder) return placeholderText
            return if (namaCabang.equals("Head Office", ignoreCase = true) || namaCabang.equals("HO", ignoreCase = true)) {
                "Head Office"
            } else {
                "Cabang $namaCabang"
            }
        }
    }

    private var selectedFileUri: Uri? = null
    private var selectedFileName: String? = null
    private var selectedFileBase64: String? = null
    private var selectedFileMime: String? = null
    private var pendingCameraUri: Uri? = null

    private lateinit var tvSelectedFileName: TextView
    private lateinit var tvSelectedFileInfo: TextView
    private lateinit var btnAmbilFotoKamera: Button
    private lateinit var btnPilihFile: Button
    private lateinit var btnLihatFile: Button
    private lateinit var btnHapusFile: Button
    private lateinit var layoutSelectedFileActions: LinearLayout

    private var isSubmitting = false
    private var currentSubmitCall: Call<PengajuanSubmitResponse>? = null
    private var currentBranchesCall: Call<BranchListResponse>? = null

    private var overlayLockCabangTujuan: View? = null
    private var overlayLockRuanganBaru: View? = null
    private var overlayLockRuanganManual: View? = null
    private var tvInfoCabangTujuan: TextView? = null
    private var tvInfoRuanganCabang: TextView? = null
    private var spinnerCabangTujuanRef: Spinner? = null
    private var spinnerRuanganBaruRef: Spinner? = null
    private var etRuanganBaruManualRef: EditText? = null
    private var etDeskripsiRef: EditText? = null
    private var btnSubmitRef: Button? = null
    private var defaultSubmitBtnText: String = "Ajukan"
    private var isDropdownRoomSelected = false

    private var isPerpindahanRuangan = false
    private var isPerpindahanCabang = false
    private var isFromUnusedAset = false
    private var unusedCountFromList = -1
    private var requestCabangId: Int? = null
    private var requestCabangName: String = "-"
    private val pengajuanAsetBranchOptions = mutableListOf<BranchOption>()
    private var selectedPengajuanAsetBranch: BranchOption? = null
    private var spinnerCabangPengajuanAsetRef: Spinner? = null
    private var etRuanganPengajuanAsetRef: EditText? = null

    private val targetBranchOptions = mutableListOf<BranchOption>()
    private var selectedTargetBranch: BranchOption? = null
    private var originCabangId: Int? = null
    private var originCabangName: String = "-"
    private var originRuanganName: String = "-"

    private val pickAnyFileLauncher = registerForActivityResult(
        ActivityResultContracts.OpenDocument()
    ) { uri: Uri? ->
        if (uri != null) {
            handlePickedUri(uri, fromCamera = false)
        }
    }

    private val takePictureLauncher = registerForActivityResult(
        ActivityResultContracts.TakePicture()
    ) { success: Boolean ->
        val capturedUri = pendingCameraUri
        pendingCameraUri = null
        if (success && capturedUri != null) {
            handlePickedUri(capturedUri, fromCamera = true)
        }
    }

    private val requestCameraPermissionLauncher = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { granted: Boolean ->
        if (granted) {
            launchCameraInternal()
        } else {
            Toast.makeText(
                this,
                "Izin kamera diperlukan untuk mengambil foto langsung dari kamera.",
                Toast.LENGTH_LONG
            ).show()
        }
    }

    private fun openCameraCapture() {
        if (isSubmitting) {
            Toast.makeText(this, "Tidak dapat mengubah saat mengirim", Toast.LENGTH_SHORT).show()
            return
        }
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.CAMERA) == PackageManager.PERMISSION_GRANTED) {
            launchCameraInternal()
        } else {
            requestCameraPermissionLauncher.launch(Manifest.permission.CAMERA)
        }
    }

    private fun launchCameraInternal() {
        try {
            val uri = AttachmentHelper.createCameraPhotoUri(this)
            pendingCameraUri = uri
            takePictureLauncher.launch(uri)
        } catch (e: Exception) {
            pendingCameraUri = null
            Toast.makeText(
                this,
                "Gagal membuka kamera: ${e.message ?: "Perangkat tidak mendukung kamera"}",
                Toast.LENGTH_LONG
            ).show()
        }
    }

    private fun handlePickedUri(uri: Uri, fromCamera: Boolean) {
        if (!fromCamera) {
            try {
                contentResolver.takePersistableUriPermission(
                    uri,
                    Intent.FLAG_GRANT_READ_URI_PERMISSION
                )
            } catch (_: Exception) {}
        }

        val prepResult = AttachmentHelper.prepareAttachment(this, uri)
        prepResult.onFailure { err ->
            Toast.makeText(
                this,
                "❌ ${err.message ?: "Gagal memproses file lampiran"}",
                Toast.LENGTH_LONG
            ).show()
            resetSelectedFile()
        }.onSuccess { prepared ->
            selectedFileUri = prepared.uri
            selectedFileMime = prepared.mimeType
            selectedFileName = prepared.fileName
            selectedFileBase64 = prepared.base64Data

            tvSelectedFileName.text = prepared.fileName
            tvSelectedFileInfo.text = if (prepared.wasCompressed) {
                "Siap dikirim • ${prepared.fileSizeStr} (otomatis dikompresi dari ${prepared.originalSizeStr})"
            } else {
                "Ukuran file: ${prepared.fileSizeStr} • Siap dilampirkan"
            }
            btnPilihFile.text = "📁 Ganti File"
            layoutSelectedFileActions.visibility = View.VISIBLE
        }
    }

    private fun resetSelectedFile() {
        selectedFileUri = null
        selectedFileName = null
        selectedFileBase64 = null
        selectedFileMime = null
        tvSelectedFileName.text = "Belum ada file dipilih (Opsional)"
        tvSelectedFileInfo.text = "Foto kamera/galeri otomatis dikompresi agar cepat di-upload"
        btnPilihFile.text = "📁 Pilih File"
        layoutSelectedFileActions.visibility = View.GONE
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_form_pengajuan)

        val savedSession = PengajuanLocalStore.getActiveSession(this)
        val jenisPengajuan  = intent.getStringExtra("JENIS_PENGAJUAN") ?: "Pengajuan Aset"
        val modePerpindahan = intent.getStringExtra("MODE_PERPINDAHAN") ?: ""
        isFromUnusedAset    = intent.getBooleanExtra("FROM_UNUSED_ASET", false)
        unusedCountFromList = intent.getIntExtra("UNUSED_COUNT", -1)

        val itemName        = intent.getStringExtra("ITEM_NAME")       ?: "Aset Inventaris"
        val itemCode        = intent.getStringExtra("ITEM_CODE")       ?: "Kode: -"
        val itemLocation    = intent.getStringExtra("ITEM_LOCATION")   ?: "-"
        val itemCategory    = intent.getStringExtra("ITEM_CATEGORY")   ?: "Umum"
        val itemCabang      = intent.getStringExtra("ITEM_CABANG")?.trim()?.ifBlank { "-" } ?: "-"
        val itemCabangId    = intent.getIntExtra("ITEM_CABANG_ID", 0).takeIf { it > 0 }
        val itemRuangan     = intent.getStringExtra("ITEM_RUANGAN")?.trim()?.ifBlank { "-" } ?: "-"
        val roomsInCabang   = intent.getStringArrayListExtra("ITEM_RUANGAN_CABANG") ?: arrayListOf()
        val asetId          = intent.getIntExtra("ITEM_ASET_ID", 0).takeIf { it > 0 }

        originCabangName = itemCabang
        originRuanganName = itemRuangan

        val userId   = intent.getIntExtra("USER_ID", 0).takeIf { it > 0 } ?: savedSession?.userId ?: 0
        val userName = intent.getStringExtra("USER_NAME")?.takeIf { it.isNotBlank() } ?: savedSession?.userName ?: "Pengguna"
        val userEmail = intent.getStringExtra("USER_EMAIL")?.takeIf { it.isNotBlank() } ?: savedSession?.userEmail ?: ""
        val userRole = intent.getStringExtra("USER_ROLE")?.takeIf { it.isNotBlank() } ?: savedSession?.userRole ?: ""

        val sessionCabangId = intent.getIntExtra("USER_CABANG_ID", 0).takeIf { it > 0 }
            ?: itemCabangId
            ?: savedSession?.cabangId
        val rawSessionCabangName = intent.getStringExtra("USER_CABANG_NAME")?.trim()?.takeIf { it.isNotBlank() }
            ?: itemCabang.takeIf { it != "-" }
            ?: savedSession?.cabangName
        val resolvedSessionCabangName = com.example.aplikasi_inventaris_dmk.network.BranchScopeHelper
            .resolveEffectiveBranchName(
                rawCabangName = rawSessionCabangName,
                userName = userName,
                userEmail = userEmail,
                userRole = userRole
            ) ?: "-"
        requestCabangId = sessionCabangId
        requestCabangName = resolvedSessionCabangName

        isPerpindahanCabang = modePerpindahan.equals("CABANG", ignoreCase = true) ||
            jenisPengajuan.contains("Antar Cabang", ignoreCase = true)
        isPerpindahanRuangan = !isPerpindahanCabang && (
            modePerpindahan.equals("RUANGAN", ignoreCase = true) ||
            jenisPengajuan.contains("Perpindahan", ignoreCase = true)
        )
        val isAnyPerpindahan = isPerpindahanRuangan || isPerpindahanCabang
        val rawCode = itemCode.removePrefix("Kode:").trim()

        // Tampilkan informasi di Header & Card Ringkasan
        val headerLabel = if (jenisPengajuan.startsWith("Form ", ignoreCase = true)) {
            jenisPengajuan
        } else {
            "Form $jenisPengajuan"
        }
        findViewById<TextView>(R.id.tvHeaderTitle)?.text = headerLabel
        findViewById<TextView>(R.id.tvBadgeJenisPengajuan)?.text = jenisPengajuan.uppercase(Locale.getDefault())
        findViewById<TextView>(R.id.tvFormAssetName)?.text = itemName
        val formattedRequestBranch = com.example.aplikasi_inventaris_dmk.network.BranchScopeHelper
            .formatLocationLabel(requestCabangName)
        findViewById<TextView>(R.id.tvFormAssetCode)?.text = if (isFromUnusedAset) {
            if (formattedRequestBranch.isNotBlank()) {
                "Pengajuan Aset untuk $formattedRequestBranch • Kategori: $itemCategory"
            } else {
                "Pengajuan Aset Cabang • Kategori: $itemCategory"
            }
        } else {
            itemCode
        }

        // 1. Nama otomatis terisi sesuai akun yang login
        val etNamaPengaju = findViewById<EditText>(R.id.etNamaPengaju)
        etNamaPengaju?.setText(userName)

        // 1B. Banner & Input Tambahan khusus Pengajuan Aset dari daftar "Aset Tidak Terpakai"
        val layoutInfoPengajuanAset = findViewById<LinearLayout>(R.id.layoutInfoPengajuanAset)
        val tvInfoPengajuanAsetTitle = findViewById<TextView>(R.id.tvInfoPengajuanAsetTitle)
        val tvInfoPengajuanAsetDesc = findViewById<TextView>(R.id.tvInfoPengajuanAsetDesc)
        val layoutPengajuanAsetCabang = findViewById<LinearLayout>(R.id.layoutPengajuanAsetCabang)
        val layoutPilihCabangPengajuanAset = findViewById<LinearLayout>(R.id.layoutPilihCabangPengajuanAset)
        spinnerCabangPengajuanAsetRef = findViewById(R.id.spinnerCabangPengajuanAset)
        etRuanganPengajuanAsetRef = findViewById(R.id.etRuanganPengajuanAset)

        if (isFromUnusedAset) {
            layoutInfoPengajuanAset?.visibility = View.VISIBLE
            layoutPengajuanAsetCabang?.visibility = View.VISIBLE
            val cabangDisplay = formattedRequestBranch.ifBlank { "cabang tujuan Anda" }

            if (unusedCountFromList > 0) {
                layoutInfoPengajuanAset?.setBackgroundResource(R.drawable.bg_badge_green)
                tvInfoPengajuanAsetTitle?.setTextColor(Color.parseColor("#1B5E20"))
                tvInfoPengajuanAsetTitle?.text = "✅ Tersedia $unusedCountFromList Unit Aset Tidak Terpakai"
                tvInfoPengajuanAsetDesc?.text = "Admin akan memilih unit aset secara manual untuk diberikan ke $cabangDisplay."
            } else {
                layoutInfoPengajuanAset?.setBackgroundResource(R.drawable.bg_badge_orange)
                tvInfoPengajuanAsetTitle?.setTextColor(Color.parseColor("#C2410C"))
                tvInfoPengajuanAsetTitle?.text = "🛒 Sisa Tidak Terpakai: 0 (Usulan Pengadaan Barang Baru)"
                tvInfoPengajuanAsetDesc?.text = "Karena stok aset tidak terpakai 0, pengajuan ini akan masuk Pengadaan Barang Baru sesuai keputusan Admin."
            }

            if (requestCabangName == "-") {
                layoutPilihCabangPengajuanAset?.visibility = View.VISIBLE
                setupBranchesForPengajuanAset()
            } else {
                layoutPilihCabangPengajuanAset?.visibility = View.GONE
            }
        } else {
            layoutInfoPengajuanAset?.visibility = View.GONE
            layoutPengajuanAsetCabang?.visibility = View.GONE
        }

        // 2. Pengaturan Seksi Perpindahan (Terpisah: Antar Ruangan vs Antar Cabang)
        val layoutPerpindahan = findViewById<LinearLayout>(R.id.layoutPerpindahanRuangan)
        val layoutCabangTujuanSection = findViewById<LinearLayout>(R.id.layoutCabangTujuanSection)
        val tvCabangPerpindahan = findViewById<TextView>(R.id.tvCabangPerpindahan)
        val tvLabelCabangTujuan = findViewById<TextView>(R.id.tvLabelCabangTujuan)
        val tvLabelRuanganBaru = findViewById<TextView>(R.id.tvLabelRuanganBaru)
        val tvLabelRuanganManual = findViewById<TextView>(R.id.tvLabelRuanganManual)
        val etRuanganLama = findViewById<EditText>(R.id.etRuanganLama)
        val spinnerCabangTujuan = findViewById<Spinner>(R.id.spinnerCabangTujuan)
        val spinnerRuanganBaru = findViewById<Spinner>(R.id.spinnerRuanganBaru)
        val etRuanganBaruManual = findViewById<EditText>(R.id.etRuanganBaruManual)

        spinnerCabangTujuanRef = spinnerCabangTujuan
        spinnerRuanganBaruRef = spinnerRuanganBaru
        etRuanganBaruManualRef = etRuanganBaruManual
        overlayLockCabangTujuan = findViewById(R.id.overlayLockCabangTujuan)
        overlayLockRuanganBaru = findViewById(R.id.overlayLockRuanganBaru)
        overlayLockRuanganManual = findViewById(R.id.overlayLockRuanganManual)
        tvInfoCabangTujuan = findViewById(R.id.tvInfoCabangTujuan)
        tvInfoRuanganCabang = findViewById(R.id.tvInfoRuanganCabang)

        overlayLockCabangTujuan?.setOnClickListener {
            Toast.makeText(this, "Tidak dapat mengubah saat mengirim", Toast.LENGTH_SHORT).show()
        }

        overlayLockRuanganBaru?.setOnClickListener {
            val msg = if (isSubmitting) {
                "Tidak dapat mengubah saat mengirim"
            } else {
                "Silakan pilih Cabang Tujuan Baru terlebih dahulu"
            }
            Toast.makeText(this, msg, Toast.LENGTH_SHORT).show()
        }

        overlayLockRuanganManual?.setOnClickListener {
            val msg = when {
                isSubmitting ->
                    "Tidak dapat mengubah saat mengirim"
                isPerpindahanCabang && (selectedTargetBranch == null || selectedTargetBranch?.isPlaceholder == true) ->
                    "Silakan pilih Cabang Tujuan Baru terlebih dahulu"
                else ->
                    "Sudah memilih ruangan dari dropdown. Kembalikan dropdown ke baris paling atas untuk mengetik manual."
            }
            Toast.makeText(this, msg, Toast.LENGTH_SHORT).show()
        }

        if (isAnyPerpindahan) {
            layoutPerpindahan?.visibility = View.VISIBLE
            etRuanganLama?.setText(itemRuangan)

            if (isPerpindahanRuangan) {
                // MODE 1: Khusus Perpindahan Antar Ruangan (Satu Cabang)
                layoutCabangTujuanSection?.visibility = View.GONE
                tvCabangPerpindahan?.text = "Cabang: $itemCabang"
                tvLabelRuanganBaru?.text = if (itemCabang != "-") {
                    "Ruangan Tujuan Baru (Di Cabang $itemCabang)"
                } else {
                    "Ruangan Tujuan Baru"
                }
                tvLabelRuanganManual?.text = "Atau Ketik Nama Ruangan Baru (Manual)"

                val initialOriginRooms = collectOriginRoomsFromCache(itemCabang, roomsInCabang)
                bindSameBranchRoomSpinner(initialOriginRooms)
                fetchBranchesForRoomMode(itemCabang, roomsInCabang)
            } else {
                // MODE 2: Khusus Perpindahan Antar Cabang (Wajib Beda Cabang)
                layoutCabangTujuanSection?.visibility = View.VISIBLE
                tvCabangPerpindahan?.text = "Cabang Asal: $itemCabang"
                tvLabelCabangTujuan?.text = "Cabang Tujuan Baru (Wajib Pilih Cabang Lain)"
                tvLabelRuanganBaru?.text = "Ruangan / Lokasi di Cabang Tujuan (Opsional)"
                tvLabelRuanganManual?.text = "Atau Ketik Ruangan di Cabang Tujuan (Opsional)"

                setupInitialTargetBranchOptions(itemCabang)
                bindTargetBranchSpinner()
                fetchBranchesForCrossBranchMode(itemCabang)
            }

            spinnerRuanganBaru?.onItemSelectedListener = object : AdapterView.OnItemSelectedListener {
                override fun onItemSelected(parent: AdapterView<*>?, view: View?, position: Int, id: Long) {
                    isDropdownRoomSelected = position > 0
                    updateRoomInputLockState()
                }

                override fun onNothingSelected(parent: AdapterView<*>?) {
                    isDropdownRoomSelected = false
                    updateRoomInputLockState()
                }
            }

            etRuanganBaruManual?.addTextChangedListener(object : TextWatcher {
                override fun beforeTextChanged(s: CharSequence?, start: Int, count: Int, after: Int) {}
                override fun onTextChanged(s: CharSequence?, start: Int, before: Int, count: Int) {
                    if (!isSubmitting && !isDropdownRoomSelected) {
                        updateRoomInputLockState()
                    }
                }
                override fun afterTextChanged(s: Editable?) {}
            })
        } else {
            layoutPerpindahan?.visibility = View.GONE
        }

        // 3. Upload File / Foto Kamera (Otomatis Kompresi Foto) + Lihat & Hapus Lampiran
        tvSelectedFileName = findViewById(R.id.tvSelectedFileName)
        tvSelectedFileInfo = findViewById(R.id.tvSelectedFileInfo)
        btnAmbilFotoKamera = findViewById(R.id.btnAmbilFotoKamera)
        btnPilihFile = findViewById(R.id.btnPilihFile)
        btnLihatFile = findViewById(R.id.btnLihatFile)
        btnHapusFile = findViewById(R.id.btnHapusFile)
        layoutSelectedFileActions = findViewById(R.id.layoutSelectedFileActions)

        val openFilePicker = {
            if (isSubmitting) {
                Toast.makeText(this, "Tidak dapat mengubah saat mengirim", Toast.LENGTH_SHORT).show()
            } else {
                pickAnyFileLauncher.launch(arrayOf("*/*"))
            }
        }
        btnAmbilFotoKamera.setOnClickListener { openCameraCapture() }
        btnPilihFile.setOnClickListener { openFilePicker() }

        btnLihatFile.setOnClickListener {
            openSelectedFilePreview()
        }
        btnHapusFile.setOnClickListener {
            if (isSubmitting) {
                Toast.makeText(this, "Tidak dapat menghapus saat mengirim", Toast.LENGTH_SHORT).show()
            } else {
                resetSelectedFile()
                Toast.makeText(this, "Lampiran dihapus", Toast.LENGTH_SHORT).show()
            }
        }

        // 4. Deskripsi (Opsional)
        val etDeskripsi = findViewById<EditText>(R.id.etDeskripsi)
        etDeskripsiRef = etDeskripsi

        // 5. Tombol Kembali
        findViewById<ImageView>(R.id.ivBack)?.setOnClickListener { handleAttemptBack() }
        findViewById<Button>(R.id.btnBatalForm)?.setOnClickListener { handleAttemptBack() }
        onBackPressedDispatcher.addCallback(this, object : OnBackPressedCallback(true) {
            override fun handleOnBackPressed() {
                handleAttemptBack()
            }
        })

        // 6. Tombol Ajukan
        val btnSubmit = findViewById<Button>(R.id.btnSubmitPengajuan)
        btnSubmitRef = btnSubmit
        defaultSubmitBtnText = when {
            isPerpindahanRuangan -> "Ajukan Pindah Ruangan"
            isPerpindahanCabang  -> "Ajukan Pindah Cabang"
            else                 -> "Ajukan ${jenisPengajuan.removePrefix("Pengajuan ").trim()}"
        }
        btnSubmit?.text = defaultSubmitBtnText

        btnSubmit?.setOnClickListener {
            var cabangAsalSubmit = itemCabang
            var cabangTujuanName = itemCabang
            var cabangTujuanId: Int? = originCabangId?.takeIf { it > 0 }
            var ruanganTujuanSelected: String? = null
            var lokasiSubmit = itemLocation

            if (isFromUnusedAset) {
                val chosenBranch = selectedPengajuanAsetBranch
                if (requestCabangName == "-") {
                    if (chosenBranch == null || chosenBranch.isPlaceholder || chosenBranch.namaCabang.isBlank()) {
                        Toast.makeText(
                            this,
                            "Silakan pilih Cabang Tujuan Penempatan Aset terlebih dahulu!",
                            Toast.LENGTH_LONG
                        ).show()
                        spinnerCabangPengajuanAsetRef?.performClick()
                        return@setOnClickListener
                    }
                    cabangAsalSubmit = chosenBranch.namaCabang
                    cabangTujuanName = chosenBranch.namaCabang
                    cabangTujuanId = chosenBranch.id?.takeIf { it > 0 }
                } else {
                    cabangAsalSubmit = requestCabangName
                    cabangTujuanName = requestCabangName
                    cabangTujuanId = requestCabangId?.takeIf { it > 0 }
                }
                val ruangPenempatan = etRuanganPengajuanAsetRef?.text?.toString()?.trim() ?: ""
                ruanganTujuanSelected = ruangPenempatan.ifBlank { "-" }
                lokasiSubmit = if (ruangPenempatan.isNotBlank()) {
                    "Cabang $cabangTujuanName • $ruangPenempatan"
                } else {
                    "Cabang $cabangTujuanName"
                }
            } else if (isPerpindahanRuangan) {
                // Validasi khusus Perpindahan Antar Ruangan (Satu Cabang)
                val pos = spinnerRuanganBaru?.selectedItemPosition ?: 0
                val manualInput = etRuanganBaruManual?.text?.toString()?.trim() ?: ""

                if (pos > 0) {
                    ruanganTujuanSelected = spinnerRuanganBaru?.selectedItem?.toString()?.trim()
                } else if (manualInput.isNotEmpty()) {
                    ruanganTujuanSelected = manualInput
                } else {
                    etRuanganBaruManual?.error = "Ketik nama ruangan baru atau pilih dari dropdown"
                    etRuanganBaruManual?.requestFocus()
                    Toast.makeText(
                        this,
                        "Silakan pilih Ruangan Tujuan Baru dari dropdown atau ketik manual nama ruangan baru!",
                        Toast.LENGTH_LONG
                    ).show()
                    return@setOnClickListener
                }

                if (itemRuangan != "-" && ruanganTujuanSelected.equals(itemRuangan, ignoreCase = true)) {
                    Toast.makeText(
                        this,
                        "Ruangan baru tidak boleh sama dengan ruangan lama ($itemRuangan)!",
                        Toast.LENGTH_LONG
                    ).show()
                    return@setOnClickListener
                }
            } else if (isPerpindahanCabang) {
                // Validasi khusus Perpindahan Antar Cabang (Wajib Pilih Cabang Lain)
                val chosenBranch = selectedTargetBranch
                if (chosenBranch == null || chosenBranch.isPlaceholder || chosenBranch.namaCabang.isBlank()) {
                    Toast.makeText(
                        this,
                        "Silakan pilih Cabang Tujuan Baru terlebih dahulu!",
                        Toast.LENGTH_LONG
                    ).show()
                    spinnerCabangTujuan?.performClick()
                    return@setOnClickListener
                }

                cabangTujuanName = chosenBranch.namaCabang
                cabangTujuanId = chosenBranch.id?.takeIf { it > 0 }

                val posRoom = spinnerRuanganBaru?.selectedItemPosition ?: 0
                val manualRoom = etRuanganBaruManual?.text?.toString()?.trim() ?: ""

                ruanganTujuanSelected = when {
                    posRoom > 0 -> spinnerRuanganBaru?.selectedItem?.toString()?.trim()
                    manualRoom.isNotEmpty() -> manualRoom
                    else -> "Kantor Cabang $cabangTujuanName"
                }
            }

            val deskripsiText = etDeskripsi?.text?.toString()?.trim()
            submitFormPengajuan(
                userId = if (userId > 0) userId else null,
                userName = userName,
                asetId = if (isFromUnusedAset) null else asetId,
                kodeAset = if (isFromUnusedAset) "REQ-ASET" else rawCode,
                namaAset = itemName,
                kategori = itemCategory,
                lokasi = lokasiSubmit,
                cabangAsal = cabangAsalSubmit,
                ruanganAsal = itemRuangan,
                cabangTujuanId = cabangTujuanId,
                cabangTujuan = cabangTujuanName,
                ruanganTujuan = ruanganTujuanSelected ?: itemRuangan,
                jenisLabel = jenisPengajuan,
                deskripsi = deskripsiText,
                fileName = selectedFileName,
                fileBase64 = selectedFileBase64
            )
        }
    }

    private fun setupBranchesForPengajuanAset() {
        val buildOptions: (List<Pair<Int?, String>>) -> Unit = { pairs ->
            pengajuanAsetBranchOptions.clear()
            pengajuanAsetBranchOptions.add(
                BranchOption(
                    id = null,
                    namaCabang = "",
                    rooms = emptyList(),
                    isPlaceholder = true,
                    placeholderText = "-- Pilih Cabang Tujuan --"
                )
            )
            pairs.distinctBy { it.second.lowercase(Locale.ROOT) }
                .sortedBy { it.second.lowercase(Locale.ROOT) }
                .forEach { (id, name) ->
                    pengajuanAsetBranchOptions.add(
                        BranchOption(id = id, namaCabang = name, rooms = emptyList(), isPlaceholder = false)
                    )
                }
            val sp = spinnerCabangPengajuanAsetRef
            sp?.adapter = createReadableSpinnerAdapter(pengajuanAsetBranchOptions.toList())
            sp?.onItemSelectedListener = object : AdapterView.OnItemSelectedListener {
                override fun onItemSelected(parent: AdapterView<*>?, view: View?, position: Int, id: Long) {
                    selectedPengajuanAsetBranch = pengajuanAsetBranchOptions.getOrNull(position)
                }
                override fun onNothingSelected(parent: AdapterView<*>?) {}
            }
        }

        val cachedPairs = ScanActivity.cachedInventory
            .mapNotNull { a ->
                val n = a.cabang?.trim()?.takeIf { it.isNotEmpty() && it != "-" } ?: return@mapNotNull null
                Pair(a.cabangId?.takeIf { it > 0 }, n)
            }
        buildOptions(cachedPairs)

        ApiClient.instance.getBranches().enqueue(object : Callback<BranchListResponse> {
            override fun onResponse(call: Call<BranchListResponse>, response: Response<BranchListResponse>) {
                if (isFinishing || isDestroyed) return
                val list = response.body()?.data ?: return
                val pairs = list.mapNotNull { b ->
                    val n = b.namaCabang?.trim()?.takeIf { it.isNotEmpty() && it != "-" } ?: return@mapNotNull null
                    Pair(b.id.takeIf { it > 0 }, n)
                }
                if (pairs.isNotEmpty()) buildOptions(pairs)
            }
            override fun onFailure(call: Call<BranchListResponse>, t: Throwable) {}
        })
    }

    private fun collectOriginRoomsFromCache(originCabang: String, passedRooms: List<String>): List<String> {
        val originKey = originCabang.lowercase(Locale.ROOT)
        val roomSet = linkedSetOf<String>()
        passedRooms.map { it.trim() }.filter { it.isNotEmpty() && it != "-" }.forEach { roomSet.add(it) }

        for (asset in ScanActivity.cachedInventory) {
            val cName = asset.cabang?.trim() ?: continue
            if (cName.lowercase(Locale.ROOT) == originKey) {
                if (originCabangId == null && asset.cabangId != null) {
                    originCabangId = asset.cabangId
                }
                asset.ruangan?.trim()?.takeIf { it.isNotEmpty() && it != "-" }?.let { roomSet.add(it) }
                asset.ruanganCabang?.forEach { r ->
                    r.trim().takeIf { it.isNotEmpty() && it != "-" }?.let { roomSet.add(it) }
                }
            }
        }
        return roomSet.toList()
    }

    private fun <T> createReadableSpinnerAdapter(items: List<T>): ArrayAdapter<T> {
        return object : ArrayAdapter<T>(this, android.R.layout.simple_spinner_item, items) {
            override fun getView(position: Int, convertView: View?, parent: ViewGroup): View {
                val view = super.getView(position, convertView, parent)
                if (view is TextView) {
                    view.setTextColor(
                        if (position == 0) Color.parseColor("#64748B") else Color.parseColor("#0F172A")
                    )
                    view.textSize = 14f
                    view.setPadding(6, 12, 6, 12)
                }
                return view
            }

            override fun getDropDownView(position: Int, convertView: View?, parent: ViewGroup): View {
                val view = super.getDropDownView(position, convertView, parent)
                if (view is TextView) {
                    view.setTextColor(
                        if (position == 0) Color.parseColor("#64748B") else Color.parseColor("#0F172A")
                    )
                    view.setBackgroundColor(Color.WHITE)
                    view.textSize = 14f
                    view.setPadding(28, 22, 28, 22)
                }
                return view
            }
        }
    }

    private fun bindSameBranchRoomSpinner(allRoomsInOrigin: List<String>) {
        val prevSelected = if (isDropdownRoomSelected) {
            spinnerRuanganBaruRef?.selectedItem?.toString()?.trim()
        } else {
            null
        }

        val candidateRooms = allRoomsInOrigin
            .map { it.trim() }
            .filter { it.isNotEmpty() && it != "-" && !it.equals(originRuanganName, ignoreCase = true) }
            .distinct()

        val header = if (candidateRooms.isNotEmpty()) {
            "-- Pilih Ruangan Tujuan Baru --"
        } else {
            "-- Tidak ada ruangan lain (Ketik Manual) --"
        }

        val items = mutableListOf(header).apply { addAll(candidateRooms) }
        spinnerRuanganBaruRef?.adapter = createReadableSpinnerAdapter(items)

        if (!prevSelected.isNullOrBlank()) {
            val idx = items.indexOfFirst { it.equals(prevSelected, ignoreCase = true) }
            if (idx > 0) {
                spinnerRuanganBaruRef?.setSelection(idx)
                isDropdownRoomSelected = true
            } else {
                isDropdownRoomSelected = false
            }
        } else {
            isDropdownRoomSelected = false
        }
        overlayLockRuanganBaru?.visibility = if (isSubmitting) View.VISIBLE else View.GONE
        updateRoomInputLockState()
    }

    private fun fetchBranchesForRoomMode(originCabang: String, passedRooms: List<String>) {
        val call = ApiClient.instance.getBranches()
        currentBranchesCall = call
        call.enqueue(object : Callback<BranchListResponse> {
            override fun onResponse(call: Call<BranchListResponse>, response: Response<BranchListResponse>) {
                if (isFinishing || isDestroyed) return
                val serverBranches = response.body()?.data ?: return
                val matchedOrigin = serverBranches.firstOrNull {
                    it.namaCabang?.trim().equals(originCabang, ignoreCase = true)
                } ?: return

                originCabangId = matchedOrigin.id.takeIf { it > 0 }
                val mergedRooms = linkedSetOf<String>().apply {
                    collectOriginRoomsFromCache(originCabang, passedRooms).forEach { add(it) }
                    matchedOrigin.ruangan?.map { it.trim() }?.filter { it.isNotEmpty() && it != "-" }?.forEach { add(it) }
                }.toList()

                bindSameBranchRoomSpinner(mergedRooms)
            }

            override fun onFailure(call: Call<BranchListResponse>, t: Throwable) {}
        })
    }

    private fun setupInitialTargetBranchOptions(originCabang: String) {
        targetBranchOptions.clear()
        val originKey = originCabang.lowercase(Locale.ROOT)

        val cachedByBranch = LinkedHashMap<String, Triple<Int?, String, MutableSet<String>>>()
        for (asset in ScanActivity.cachedInventory) {
            val cName = asset.cabang?.trim()?.takeIf { it.isNotEmpty() && it != "-" } ?: continue
            val key = cName.lowercase(Locale.ROOT)
            if (key == originKey) continue

            val existing = cachedByBranch[key]
            val id = existing?.first ?: asset.cabangId?.takeIf { it > 0 }
            val displayName = existing?.second ?: cName
            val roomSet = existing?.third ?: linkedSetOf()
            asset.ruangan?.trim()?.takeIf { it.isNotEmpty() && it != "-" }?.let { roomSet.add(it) }
            asset.ruanganCabang?.forEach { r ->
                r.trim().takeIf { it.isNotEmpty() && it != "-" }?.let { roomSet.add(it) }
            }
            cachedByBranch[key] = Triple(id, displayName, roomSet)
        }

        val placeholderLabel = if (cachedByBranch.isEmpty()) {
            "-- Memuat daftar cabang tujuan... --"
        } else {
            "-- Pilih Cabang Tujuan Baru --"
        }
        targetBranchOptions.add(
            BranchOption(
                id = null,
                namaCabang = "",
                rooms = emptyList(),
                isPlaceholder = true,
                placeholderText = placeholderLabel
            )
        )

        cachedByBranch.values
            .sortedBy { it.second.lowercase(Locale.ROOT) }
            .forEach { (id, name, rooms) ->
                targetBranchOptions.add(
                    BranchOption(
                        id = id,
                        namaCabang = name,
                        rooms = rooms.toList(),
                        isPlaceholder = false
                    )
                )
            }

        selectedTargetBranch = targetBranchOptions.firstOrNull()
    }

    private fun fetchBranchesForCrossBranchMode(originCabang: String) {
        val call = ApiClient.instance.getBranches()
        currentBranchesCall = call
        call.enqueue(object : Callback<BranchListResponse> {
            override fun onResponse(call: Call<BranchListResponse>, response: Response<BranchListResponse>) {
                if (isFinishing || isDestroyed) return
                val serverBranches = response.body()?.data
                if (serverBranches.isNullOrEmpty()) {
                    fallbackLoadBranchesFromInventory(originCabang)
                    return
                }
                val originKey = originCabang.lowercase(Locale.ROOT)
                val prevSelectedName = selectedTargetBranch
                    ?.takeIf { !it.isPlaceholder }
                    ?.namaCabang
                val prevSelectedRoom = if (isDropdownRoomSelected) {
                    spinnerRuanganBaruRef?.selectedItem?.toString()?.trim()
                } else {
                    null
                }

                val otherBranches = serverBranches
                    .filter {
                        val n = it.namaCabang?.trim()
                        !n.isNullOrBlank() && n != "-" && n.lowercase(Locale.ROOT) != originKey
                    }
                    .sortedBy { it.namaCabang?.lowercase(Locale.ROOT) ?: "" }

                val newOptions = mutableListOf<BranchOption>()
                newOptions.add(
                    BranchOption(
                        id = null,
                        namaCabang = "",
                        rooms = emptyList(),
                        isPlaceholder = true,
                        placeholderText = if (otherBranches.isNotEmpty()) {
                            "-- Pilih Cabang Tujuan Baru --"
                        } else {
                            "-- Belum ada cabang lain terdaftar --"
                        }
                    )
                )

                otherBranches.forEach { b ->
                    val cleanRooms = b.ruangan
                        ?.map { it.trim() }
                        ?.filter { it.isNotEmpty() && it != "-" }
                        ?.distinct()
                        ?: emptyList()
                    newOptions.add(
                        BranchOption(
                            id = b.id.takeIf { it > 0 },
                            namaCabang = b.namaCabang!!.trim(),
                            rooms = cleanRooms,
                            isPlaceholder = false
                        )
                    )
                }

                val oldNames = targetBranchOptions.filter { !it.isPlaceholder }.map { it.namaCabang.lowercase(Locale.ROOT) }
                val newNames = newOptions.filter { !it.isPlaceholder }.map { it.namaCabang.lowercase(Locale.ROOT) }

                targetBranchOptions.clear()
                targetBranchOptions.addAll(newOptions)

                // Jika daftar cabang tidak berubah dan user sudah memilih cabang valid,
                // perbarui data branch secara senyap tanpa mereset Spinner (mencegah dropdown tertutup tiba-tiba).
                if (!prevSelectedName.isNullOrBlank() && oldNames == newNames) {
                    val refreshedBranch = targetBranchOptions.firstOrNull {
                        !it.isPlaceholder && it.namaCabang.equals(prevSelectedName, ignoreCase = true)
                    }
                    if (refreshedBranch != null) {
                        selectedTargetBranch = refreshedBranch
                        return
                    }
                }

                bindTargetBranchSpinner(
                    preserveBranchName = prevSelectedName,
                    preserveRoomName = prevSelectedRoom
                )
            }

            override fun onFailure(call: Call<BranchListResponse>, t: Throwable) {
                if (isFinishing || isDestroyed) return
                fallbackLoadBranchesFromInventory(originCabang)
            }
        })
    }

    private fun fallbackLoadBranchesFromInventory(originCabang: String) {
        if (targetBranchOptions.size > 1) return
        ApiClient.instance.getInventory().enqueue(object : Callback<InventoryListResponse> {
            override fun onResponse(call: Call<InventoryListResponse>, response: Response<InventoryListResponse>) {
                if (isFinishing || isDestroyed) return
                val list = response.body()?.data
                if (response.isSuccessful && !list.isNullOrEmpty()) {
                    ScanActivity.cachedInventory = list
                    setupInitialTargetBranchOptions(originCabang)
                    if (targetBranchOptions.size > 1) {
                        bindTargetBranchSpinner()
                        return
                    }
                }
                showBranchLoadError(originCabang)
            }

            override fun onFailure(call: Call<InventoryListResponse>, t: Throwable) {
                if (isFinishing || isDestroyed) return
                showBranchLoadError(originCabang)
            }
        })
    }

    private fun showBranchLoadError(originCabang: String) {
        if (targetBranchOptions.size <= 1) {
            tvInfoCabangTujuan?.text = "⚠ Gagal memuat daftar cabang. Ketuk di sini untuk muat ulang."
            tvInfoCabangTujuan?.setTextColor(Color.parseColor("#C62828"))
            tvInfoCabangTujuan?.setOnClickListener {
                tvInfoCabangTujuan?.text = "Memuat ulang daftar cabang tujuan..."
                tvInfoCabangTujuan?.setTextColor(Color.parseColor("#1C4E8F"))
                fetchBranchesForCrossBranchMode(originCabang)
            }
        }
    }

    private fun bindTargetBranchSpinner(
        preserveBranchName: String? = null,
        preserveRoomName: String? = null
    ) {
        val spinner = spinnerCabangTujuanRef ?: return
        spinner.onItemSelectedListener = null
        spinner.adapter = createReadableSpinnerAdapter(targetBranchOptions.toList())

        val targetIndex = if (!preserveBranchName.isNullOrBlank()) {
            targetBranchOptions.indexOfFirst {
                !it.isPlaceholder && it.namaCabang.equals(preserveBranchName, ignoreCase = true)
            }.takeIf { it > 0 } ?: 0
        } else {
            0
        }

        spinner.setSelection(targetIndex, false)
        targetBranchOptions.getOrNull(targetIndex)?.let {
            selectedTargetBranch = it
            updateCrossBranchRooms(
                branch = it,
                resetManualIfChanged = false,
                preserveRoomName = preserveRoomName
            )
        }

        spinner.onItemSelectedListener = object : AdapterView.OnItemSelectedListener {
            override fun onItemSelected(parent: AdapterView<*>?, view: View?, position: Int, id: Long) {
                val chosen = targetBranchOptions.getOrNull(position) ?: targetBranchOptions.firstOrNull() ?: return
                val sameBranch = selectedTargetBranch?.isPlaceholder == chosen.isPlaceholder &&
                    selectedTargetBranch?.namaCabang.equals(chosen.namaCabang, ignoreCase = true)
                if (sameBranch && spinnerRuanganBaruRef?.adapter != null) {
                    selectedTargetBranch = chosen
                    return
                }
                selectedTargetBranch = chosen
                updateCrossBranchRooms(chosen, resetManualIfChanged = !sameBranch)
            }

            override fun onNothingSelected(parent: AdapterView<*>?) {}
        }
    }

    private fun updateCrossBranchRooms(
        branch: BranchOption,
        resetManualIfChanged: Boolean,
        preserveRoomName: String? = null
    ) {
        if (resetManualIfChanged) {
            etRuanganBaruManualRef?.error = null
        }

        if (branch.isPlaceholder) {
            tvInfoCabangTujuan?.text = "*Pilih kantor cabang tujuan tempat aset akan dipindahkan"
            tvInfoCabangTujuan?.setTextColor(Color.parseColor("#64748B"))

            spinnerRuanganBaruRef?.adapter = createReadableSpinnerAdapter(
                listOf("-- Pilih Cabang Tujuan terlebih dahulu --")
            )
            spinnerRuanganBaruRef?.isEnabled = false
            overlayLockRuanganBaru?.visibility = View.VISIBLE
            isDropdownRoomSelected = false
            updateRoomInputLockState()
            return
        }

        tvInfoCabangTujuan?.text = "✓ Mutasi Antar Cabang: $originCabangName ➔ Cabang ${branch.namaCabang}"
        tvInfoCabangTujuan?.setTextColor(Color.parseColor("#047857"))
        tvInfoCabangTujuan?.setOnClickListener(null)

        val candidateRooms = mutableListOf<String>()
        candidateRooms.addAll(branch.rooms)
        val defaultBranchOffice = "Kantor Cabang ${branch.namaCabang}"
        if (candidateRooms.none { it.equals(defaultBranchOffice, ignoreCase = true) }) {
            candidateRooms.add(defaultBranchOffice)
        }

        val spinnerItems = mutableListOf("-- Pilih Ruangan di Cabang ${branch.namaCabang} (Opsional) --").apply {
            addAll(candidateRooms)
        }

        spinnerRuanganBaruRef?.adapter = createReadableSpinnerAdapter(spinnerItems)
        spinnerRuanganBaruRef?.isEnabled = !isSubmitting
        overlayLockRuanganBaru?.visibility = if (isSubmitting) View.VISIBLE else View.GONE

        if (!preserveRoomName.isNullOrBlank()) {
            val roomIdx = spinnerItems.indexOfFirst { it.equals(preserveRoomName, ignoreCase = true) }
            if (roomIdx > 0) {
                spinnerRuanganBaruRef?.setSelection(roomIdx, false)
                isDropdownRoomSelected = true
            } else {
                isDropdownRoomSelected = false
            }
        } else {
            isDropdownRoomSelected = false
        }
        updateRoomInputLockState()
    }

    private fun openSelectedFilePreview() {
        val uri = selectedFileUri
        if (uri == null) {
            Toast.makeText(this, "Belum ada file yang dipilih", Toast.LENGTH_SHORT).show()
            return
        }

        val mime = selectedFileMime ?: contentResolver.getType(uri) ?: "*/*"

        if (mime.startsWith("image/")) {
            try {
                val bounds = BitmapFactory.Options().apply { inJustDecodeBounds = true }
                contentResolver.openInputStream(uri)?.use { s ->
                    BitmapFactory.decodeStream(s, null, bounds)
                }
                var sample = 1
                while (maxOf(bounds.outWidth, bounds.outHeight) / sample > 1280) {
                    sample *= 2
                }
                val opts = BitmapFactory.Options().apply { inSampleSize = sample }
                contentResolver.openInputStream(uri)?.use { stream ->
                    val bitmap = BitmapFactory.decodeStream(stream, null, opts)
                    if (bitmap != null) {
                        val iv = ImageView(this).apply {
                            setImageBitmap(bitmap)
                            adjustViewBounds = true
                            setPadding(24, 24, 24, 8)
                        }
                        AlertDialog.Builder(this)
                            .setTitle(selectedFileName ?: "Preview Lampiran")
                            .setView(iv)
                            .setPositiveButton("Tutup", null)
                            .setNeutralButton("Buka di Aplikasi Lain") { _, _ ->
                                launchExternalViewer(uri, mime)
                            }
                            .show()
                        return
                    }
                }
            } catch (_: Exception) {}
        }

        launchExternalViewer(uri, mime)
    }

    private fun launchExternalViewer(uri: Uri, mime: String) {
        try {
            val viewIntent = Intent(Intent.ACTION_VIEW).apply {
                setDataAndType(uri, mime)
                addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
            }
            startActivity(Intent.createChooser(viewIntent, "Lihat File: ${selectedFileName ?: ""}"))
        } catch (_: Exception) {
            Toast.makeText(
                this,
                "File \"${selectedFileName ?: "lampiran"}\" siap dilampirkan (Tidak ada aplikasi pembuka format ini di HP).",
                Toast.LENGTH_LONG
            ).show()
        }
    }

    private fun submitFormPengajuan(
        userId: Int?,
        userName: String,
        asetId: Int?,
        kodeAset: String,
        namaAset: String,
        kategori: String?,
        lokasi: String?,
        cabangAsal: String,
        ruanganAsal: String,
        cabangTujuanId: Int?,
        cabangTujuan: String,
        ruanganTujuan: String,
        jenisLabel: String,
        deskripsi: String?,
        fileName: String?,
        fileBase64: String?
    ) {
        val jenisApi = when {
            jenisLabel.contains("Peleburan", ignoreCase = true)   -> "peleburan"
            isPerpindahanRuangan || isPerpindahanCabang ||
                jenisLabel.contains("Perpindahan", ignoreCase = true) -> "perpindahan"
            jenisLabel.contains("Servis", ignoreCase = true)      -> "servis"
            else                                                  -> "lainnya_aset"
        }

        val isAntarCabang = isPerpindahanCabang || (
            jenisApi == "perpindahan" &&
            cabangAsal != "-" && cabangTujuan != "-" &&
            !cabangAsal.equals(cabangTujuan, ignoreCase = true)
        )

        val combinedKeterangan = buildString {
            if (isFromUnusedAset) {
                val sisaVal = if (unusedCountFromList >= 0) unusedCountFromList else 0
                if (sisaVal == 0) {
                    append("[Pengajuan Aset • Sisa Tidak Terpakai: 0 • Usulan Pengadaan Barang Baru]")
                } else {
                    append("[Pengajuan Aset • Sisa Tidak Terpakai: $sisaVal unit]")
                }
                if (cabangTujuan != "-") {
                    append(" Untuk Cabang $cabangTujuan")
                    if (ruanganTujuan != "-") append(" (Ruang $ruanganTujuan)")
                }
            } else if (jenisApi == "perpindahan") {
                if (isAntarCabang) {
                    append("[Perpindahan Antar Cabang] Mutasi dari Cabang $cabangAsal (Ruang $ruanganAsal) ke Cabang $cabangTujuan ($ruanganTujuan)")
                } else {
                    append("[Perpindahan Antar Ruangan] Pindah dari Ruang $ruanganAsal ke Ruang $ruanganTujuan (Cabang $cabangAsal)")
                }
            }
            if (!deskripsi.isNullOrBlank()) {
                if (isNotEmpty()) append(" — ")
                append(deskripsi)
            }
            if (isEmpty()) {
                append("$jenisLabel oleh $userName")
            }
        }

        setSubmittingState(true)

        val requestBody = PengajuanRequest(
            userId = userId,
            namaUser = userName,
            pemohon = userName,
            asetId = asetId,
            kodeAset = kodeAset,
            namaAset = namaAset,
            kategori = kategori,
            kategoriNama = kategori,
            lokasi = lokasi,
            cabangAsal = cabangAsal,
            ruanganAsal = ruanganAsal,
            cabangTujuanId = cabangTujuanId,
            cabangTujuan = cabangTujuan,
            ruanganTujuan = ruanganTujuan,
            jenis = jenisApi,
            jenisPengajuan = jenisApi,
            keterangan = combinedKeterangan,
            fileName = fileName,
            fileBase64 = fileBase64
        )

        val call = ApiClient.instance.submitPengajuan(requestBody)
        currentSubmitCall = call
        call.enqueue(object : Callback<PengajuanSubmitResponse> {
            override fun onResponse(
                call: Call<PengajuanSubmitResponse>,
                response: Response<PengajuanSubmitResponse>
            ) {
                if (!isSubmitting || call.isCanceled) return
                setSubmittingState(false)

                val body = response.body()
                val isOk = response.isSuccessful && body != null && (body.status == "success" || body.success == true)
                if (isOk) {
                    val localLokasi = when {
                        isAntarCabang -> "$cabangAsal ($ruanganAsal) → $cabangTujuan ($ruanganTujuan)"
                        jenisApi == "perpindahan" -> "Ruang Lama: $ruanganAsal → Ruang Baru: $ruanganTujuan ($cabangAsal)"
                        else -> lokasi
                    }

                    PengajuanLocalStore.saveSubmission(
                        context = this@FormPengajuanActivity,
                        serverItem = body.data,
                        userId = userId,
                        userName = userName,
                        kodeAset = kodeAset,
                        namaAset = namaAset,
                        kategori = kategori,
                        lokasi = localLokasi,
                        cabangAsal = cabangAsal,
                        ruanganAsal = ruanganAsal,
                        cabangTujuan = cabangTujuan,
                        ruanganTujuan = ruanganTujuan,
                        jenisPengajuan = jenisApi,
                        keterangan = combinedKeterangan,
                        fileName = fileName,
                        localFileUri = selectedFileUri?.toString()
                    )
                    Toast.makeText(
                        this@FormPengajuanActivity,
                        "✅ $jenisLabel berhasil dikirim ke Admin!\nStatus saat ini: MENUNGGU persetujuan Admin.",
                        Toast.LENGTH_LONG
                    ).show()
                    setResult(RESULT_OK)
                    finish()
                } else {
                    val fallback = "Gagal mengirim pengajuan (HTTP ${response.code()})."
                    val errMsg = body?.message?.takeIf { it.isNotBlank() }
                        ?: ApiClient.extractErrorMessage(response, fallback)
                    Toast.makeText(this@FormPengajuanActivity, "❌ $errMsg", Toast.LENGTH_LONG).show()
                }
            }

            override fun onFailure(call: Call<PengajuanSubmitResponse>, t: Throwable) {
                if (call.isCanceled) return
                setSubmittingState(false)
                Toast.makeText(
                    this@FormPengajuanActivity,
                    "❌ Koneksi ke server gagal: ${t.localizedMessage}",
                    Toast.LENGTH_LONG
                ).show()
            }
        })
    }

    private fun updateRoomInputLockState() {
        val etManual = etRuanganBaruManualRef ?: return
        val chosenBranch = selectedTargetBranch
        val waitingForBranch = isPerpindahanCabang && (chosenBranch == null || chosenBranch.isPlaceholder)

        if (isSubmitting) {
            etManual.isEnabled = false
            etManual.isFocusable = false
            etManual.isFocusableInTouchMode = false
            etManual.alpha = 0.55f
            overlayLockRuanganManual?.visibility = View.VISIBLE
            return
        }

        if (waitingForBranch) {
            etManual.isEnabled = false
            etManual.isFocusable = false
            etManual.isFocusableInTouchMode = false
            etManual.alpha = 0.55f
            etManual.hint = "Pilih Cabang Tujuan terlebih dahulu"
            overlayLockRuanganManual?.visibility = View.VISIBLE
            tvInfoRuanganCabang?.text = "*Pilih Cabang Tujuan Baru di atas terlebih dahulu"
            tvInfoRuanganCabang?.setTextColor(Color.parseColor("#64748B"))
            return
        }

        if (isDropdownRoomSelected) {
            if (!etManual.text.isNullOrEmpty()) {
                etManual.setText("")
            }
            etManual.error = null
            etManual.isEnabled = false
            etManual.isFocusable = false
            etManual.isFocusableInTouchMode = false
            etManual.alpha = 0.55f
            etManual.hint = "Dikunci (sudah memilih dari dropdown)"
            overlayLockRuanganManual?.visibility = View.VISIBLE
            val selected = spinnerRuanganBaruRef?.selectedItem?.toString()?.trim() ?: ""
            tvInfoRuanganCabang?.text = "✓ Tujuan dipilih dari daftar: \"$selected\" (Input manual dikunci)"
            tvInfoRuanganCabang?.setTextColor(Color.parseColor("#1C4E8F"))
        } else {
            etManual.isEnabled = true
            etManual.isFocusable = true
            etManual.isFocusableInTouchMode = true
            etManual.alpha = 1.0f
            etManual.hint = if (isPerpindahanCabang && chosenBranch != null) {
                "Ketik ruangan di Cabang ${chosenBranch.namaCabang} (opsional)"
            } else {
                "Ketik ruangan baru jika belum ada di daftar"
            }
            overlayLockRuanganManual?.visibility = View.GONE
            val manualTxt = etManual.text?.toString()?.trim() ?: ""
            if (manualTxt.isNotEmpty()) {
                tvInfoRuanganCabang?.text = "✓ Menggunakan ruangan tujuan (input manual): \"$manualTxt\""
                tvInfoRuanganCabang?.setTextColor(Color.parseColor("#2E7D32"))
            } else if (isPerpindahanCabang && chosenBranch != null) {
                tvInfoRuanganCabang?.text = "*Jika dikosongkan, otomatis tercatat menuju \"Kantor Cabang ${chosenBranch.namaCabang}\""
                tvInfoRuanganCabang?.setTextColor(Color.parseColor("#047857"))
            } else {
                tvInfoRuanganCabang?.text = "*Pilih ruangan dari dropdown atau ketik manual nama ruangan baru jika belum tersedia"
                tvInfoRuanganCabang?.setTextColor(Color.parseColor("#1C4E8F"))
            }
        }
    }

    private fun setSubmittingState(submitting: Boolean) {
        isSubmitting = submitting
        btnSubmitRef?.isEnabled = !submitting
        btnSubmitRef?.text = if (submitting) "Mengirim..." else defaultSubmitBtnText
        overlayLockCabangTujuan?.visibility = if (submitting) View.VISIBLE else View.GONE

        val waitingForBranch = isPerpindahanCabang &&
            (selectedTargetBranch == null || selectedTargetBranch?.isPlaceholder == true)
        overlayLockRuanganBaru?.visibility = if (submitting || waitingForBranch) View.VISIBLE else View.GONE
        spinnerCabangTujuanRef?.isEnabled = !submitting
        spinnerRuanganBaruRef?.isEnabled = !submitting && !waitingForBranch
        etDeskripsiRef?.isEnabled = !submitting
        btnAmbilFotoKamera.isEnabled = !submitting
        btnPilihFile.isEnabled = !submitting
        btnHapusFile.isEnabled = !submitting

        if (submitting) {
            tvInfoRuanganCabang?.text = "⚠ Sedang mengirim pengajuan ke server..."
            tvInfoRuanganCabang?.setTextColor(Color.parseColor("#C62828"))
        }
        updateRoomInputLockState()
    }

    private fun handleAttemptBack() {
        if (!isSubmitting) {
            finish()
            return
        }
        AlertDialog.Builder(this)
            .setTitle("Pengiriman Sedang Berlangsung")
            .setMessage("Jika kembali pengajuan gagal. Apakah Anda yakin ingin membatalkan pengiriman?")
            .setPositiveButton("Ya, Kembali") { _, _ ->
                currentSubmitCall?.cancel()
                isSubmitting = false
                finish()
            }
            .setNegativeButton("Lanjutkan Mengirim", null)
            .show()
    }

    override fun onDestroy() {
        currentBranchesCall?.cancel()
        super.onDestroy()
    }
}
