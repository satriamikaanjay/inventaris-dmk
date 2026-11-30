package com.example.aplikasi_inventaris_dmk

import android.content.Intent
import android.graphics.BitmapFactory
import android.graphics.Color
import android.net.Uri
import android.os.Bundle
import android.text.Editable
import android.text.TextWatcher
import android.view.View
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
import com.example.aplikasi_inventaris_dmk.network.ApiClient
import com.example.aplikasi_inventaris_dmk.network.AttachmentHelper
import com.example.aplikasi_inventaris_dmk.network.BranchListResponse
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
        val isOriginBranch: Boolean
    ) {
        override fun toString(): String {
            return if (isOriginBranch) {
                "$namaCabang (Cabang Saat Ini)"
            } else {
                "Cabang $namaCabang (Antar Cabang)"
            }
        }
    }

    private var selectedFileUri: Uri? = null
    private var selectedFileName: String? = null
    private var selectedFileBase64: String? = null
    private var selectedFileMime: String? = null

    private lateinit var tvSelectedFileName: TextView
    private lateinit var tvSelectedFileInfo: TextView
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

    private val branchOptions = mutableListOf<BranchOption>()
    private var selectedBranchOption: BranchOption? = null
    private var originCabangName: String = "-"
    private var originRuanganName: String = "-"

    private val pickAnyFileLauncher = registerForActivityResult(
        ActivityResultContracts.OpenDocument()
    ) { uri: Uri? ->
        if (uri != null) {
            try {
                contentResolver.takePersistableUriPermission(
                    uri,
                    Intent.FLAG_GRANT_READ_URI_PERMISSION
                )
            } catch (_: Exception) {}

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
                    "Siap dikirim • ${prepared.fileSizeStr} (dikompresi otomatis dari ${prepared.originalSizeStr})"
                } else {
                    "Ukuran file: ${prepared.fileSizeStr} • Siap dilampirkan"
                }
                btnPilihFile.text = "Ganti File"
                layoutSelectedFileActions.visibility = View.VISIBLE
            }
        }
    }

    private fun resetSelectedFile() {
        selectedFileUri = null
        selectedFileName = null
        selectedFileBase64 = null
        selectedFileMime = null
        tvSelectedFileName.text = "Belum ada file dipilih (Opsional)"
        tvSelectedFileInfo.text = "Foto otomatis dikompresi • Mendukung Foto, PDF, Word & Excel"
        btnPilihFile.text = "Pilih File"
        layoutSelectedFileActions.visibility = View.GONE
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_form_pengajuan)

        val jenisPengajuan = intent.getStringExtra("JENIS_PENGAJUAN") ?: "Pengajuan Lainnya (Aset)"
        val itemName       = intent.getStringExtra("ITEM_NAME")       ?: "Aset Inventaris"
        val itemCode       = intent.getStringExtra("ITEM_CODE")       ?: "Kode: -"
        val itemLocation   = intent.getStringExtra("ITEM_LOCATION")   ?: "-"
        val itemCategory   = intent.getStringExtra("ITEM_CATEGORY")   ?: "Umum"
        val itemCabang     = intent.getStringExtra("ITEM_CABANG")?.trim()?.ifBlank { "-" } ?: "-"
        val itemRuangan    = intent.getStringExtra("ITEM_RUANGAN")?.trim()?.ifBlank { "-" } ?: "-"
        val roomsInCabang  = intent.getStringArrayListExtra("ITEM_RUANGAN_CABANG") ?: arrayListOf()
        val asetId         = intent.getIntExtra("ITEM_ASET_ID", 0).takeIf { it > 0 }

        originCabangName = itemCabang
        originRuanganName = itemRuangan

        val userId   = intent.getIntExtra("USER_ID", 0)
        val userName = intent.getStringExtra("USER_NAME") ?: "Pengguna"

        val isPerpindahan = jenisPengajuan.contains("Perpindahan", ignoreCase = true)
        val rawCode = itemCode.removePrefix("Kode:").trim()

        // Tampilkan informasi di Header & Card Ringkasan
        findViewById<TextView>(R.id.tvHeaderTitle)?.text = "Form $jenisPengajuan"
        findViewById<TextView>(R.id.tvBadgeJenisPengajuan)?.text = jenisPengajuan.uppercase(Locale.getDefault())
        findViewById<TextView>(R.id.tvFormAssetName)?.text = itemName
        findViewById<TextView>(R.id.tvFormAssetCode)?.text = itemCode

        // 1. Nama otomatis terisi sesuai akun yang login
        val etNamaPengaju = findViewById<EditText>(R.id.etNamaPengaju)
        etNamaPengaju?.setText(userName)

        // 2. Pengaturan Seksi Perpindahan (Satu Cabang & Antar Cabang)
        val layoutPerpindahan = findViewById<LinearLayout>(R.id.layoutPerpindahanRuangan)
        val tvCabangPerpindahan = findViewById<TextView>(R.id.tvCabangPerpindahan)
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

        val showLockedWhileSubmittingToast = View.OnClickListener {
            Toast.makeText(this, "Tidak dapat mengubah saat mengirim", Toast.LENGTH_SHORT).show()
        }
        overlayLockCabangTujuan?.setOnClickListener(showLockedWhileSubmittingToast)
        overlayLockRuanganBaru?.setOnClickListener(showLockedWhileSubmittingToast)

        overlayLockRuanganManual?.setOnClickListener {
            val msg = if (isSubmitting) {
                "Tidak dapat mengubah saat mengirim"
            } else {
                "Sudah memilih ruangan dari dropdown. Kembalikan dropdown ke baris paling atas untuk mengetik manual."
            }
            Toast.makeText(this, msg, Toast.LENGTH_SHORT).show()
        }

        if (isPerpindahan) {
            layoutPerpindahan?.visibility = View.VISIBLE
            tvCabangPerpindahan?.text = "Cabang Asal: $itemCabang"
            etRuanganLama?.setText(itemRuangan)

            setupInitialBranchOptions(itemCabang, roomsInCabang)
            bindBranchSpinner()
            fetchBranchesFromServer(itemCabang, roomsInCabang)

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

        // 3. Upload File / Foto (Otomatis Kompresi Foto) + Lihat & Hapus Lampiran
        tvSelectedFileName = findViewById(R.id.tvSelectedFileName)
        tvSelectedFileInfo = findViewById(R.id.tvSelectedFileInfo)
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
        btnPilihFile.setOnClickListener { openFilePicker() }
        findViewById<LinearLayout>(R.id.layoutUploadBox)?.setOnClickListener { openFilePicker() }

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
        val shortJenis = jenisPengajuan.removePrefix("Pengajuan ").trim()
        defaultSubmitBtnText = "Ajukan $shortJenis"
        btnSubmit?.text = defaultSubmitBtnText

        btnSubmit?.setOnClickListener {
            var cabangTujuanName = itemCabang
            var cabangTujuanId: Int? = null
            var ruanganTujuanSelected: String? = null

            if (isPerpindahan) {
                val chosenBranch = selectedBranchOption
                cabangTujuanName = chosenBranch?.namaCabang?.takeIf { it.isNotBlank() } ?: itemCabang
                cabangTujuanId = chosenBranch?.id
                val isAntarCabang = chosenBranch != null && !chosenBranch.isOriginBranch &&
                    !cabangTujuanName.equals(itemCabang, ignoreCase = true)

                val pos = spinnerRuanganBaru?.selectedItemPosition ?: 0
                val manualInput = etRuanganBaruManual?.text?.toString()?.trim() ?: ""

                if (pos > 0) {
                    ruanganTujuanSelected = spinnerRuanganBaru?.selectedItem?.toString()?.trim()
                } else if (manualInput.isNotEmpty()) {
                    ruanganTujuanSelected = manualInput
                } else if (isAntarCabang) {
                    // Jika pindah antar cabang dan cabang tujuan belum punya daftar ruangan spesifik,
                    // otomatis gunakan label Kantor Cabang tujuan agar langsung valid di server.
                    ruanganTujuanSelected = "Kantor Cabang $cabangTujuanName"
                } else {
                    etRuanganBaruManual?.error = "Ketik nama ruangan baru atau pilih dari dropdown"
                    etRuanganBaruManual?.requestFocus()
                    Toast.makeText(
                        this,
                        "Silakan pilih Ruangan Baru dari dropdown atau ketik manual nama ruangan baru (atau pilih Cabang lain untuk pindah antar cabang)!",
                        Toast.LENGTH_LONG
                    ).show()
                    return@setOnClickListener
                }

                // Tolak ruangan yang sama HANYA jika masih di cabang yang sama
                if (!isAntarCabang && itemRuangan != "-" && ruanganTujuanSelected.equals(itemRuangan, ignoreCase = true)) {
                    Toast.makeText(
                        this,
                        "Ruangan baru tidak boleh sama dengan ruangan lama ($itemRuangan) pada cabang yang sama!",
                        Toast.LENGTH_LONG
                    ).show()
                    return@setOnClickListener
                }
            }

            val deskripsiText = etDeskripsi?.text?.toString()?.trim()
            submitFormPengajuan(
                userId = if (userId > 0) userId else null,
                userName = userName,
                asetId = asetId,
                kodeAset = rawCode,
                namaAset = itemName,
                kategori = itemCategory,
                lokasi = itemLocation,
                cabangAsal = itemCabang,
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

    private fun setupInitialBranchOptions(originCabang: String, originRooms: List<String>) {
        branchOptions.clear()

        val cachedByBranch = LinkedHashMap<String, Pair<Int?, MutableSet<String>>>()
        for (asset in ScanActivity.cachedInventory) {
            val cName = asset.cabang?.trim()?.takeIf { it.isNotEmpty() && it != "-" } ?: continue
            val key = cName.lowercase(Locale.ROOT)
            val entry = cachedByBranch.getOrPut(key) { Pair(asset.cabangId, linkedSetOf()) }
            val currentId = entry.first ?: asset.cabangId
            val roomSet = entry.second
            asset.ruangan?.trim()?.takeIf { it.isNotEmpty() && it != "-" }?.let { roomSet.add(it) }
            asset.ruanganCabang?.forEach { r ->
                r.trim().takeIf { it.isNotEmpty() && it != "-" }?.let { roomSet.add(it) }
            }
            cachedByBranch[key] = Pair(currentId, roomSet)
        }

        val originKey = originCabang.lowercase(Locale.ROOT)
        val cachedOrigin = cachedByBranch[originKey]
        val mergedOriginRooms = linkedSetOf<String>().apply {
            originRooms.map { it.trim() }.filter { it.isNotEmpty() && it != "-" }.forEach { add(it) }
            cachedOrigin?.second?.forEach { add(it) }
        }.toList()

        val originDisplay = if (originCabang == "-") "Cabang Saat Ini" else originCabang
        branchOptions.add(
            BranchOption(
                id = cachedOrigin?.first,
                namaCabang = originDisplay,
                rooms = mergedOriginRooms,
                isOriginBranch = true
            )
        )

        for ((key, pair) in cachedByBranch) {
            if (key == originKey) continue
            val sampleName = ScanActivity.cachedInventory
                .firstOrNull { it.cabang?.trim()?.lowercase(Locale.ROOT) == key }
                ?.cabang?.trim() ?: continue
            branchOptions.add(
                BranchOption(
                    id = pair.first,
                    namaCabang = sampleName,
                    rooms = pair.second.toList(),
                    isOriginBranch = false
                )
            )
        }

        selectedBranchOption = branchOptions.firstOrNull()
    }

    private fun fetchBranchesFromServer(originCabang: String, originRooms: List<String>) {
        val call = ApiClient.instance.getBranches()
        currentBranchesCall = call
        call.enqueue(object : Callback<BranchListResponse> {
            override fun onResponse(
                call: Call<BranchListResponse>,
                response: Response<BranchListResponse>
            ) {
                if (isFinishing || isDestroyed) return
                val serverBranches = response.body()?.data ?: return
                if (serverBranches.isEmpty()) return

                val previouslySelectedName = selectedBranchOption?.namaCabang
                val originKey = originCabang.lowercase(Locale.ROOT)

                val matchedOrigin = serverBranches.firstOrNull {
                    it.namaCabang?.trim()?.lowercase(Locale.ROOT) == originKey
                }

                val mergedOriginRooms = linkedSetOf<String>().apply {
                    originRooms.map { it.trim() }.filter { it.isNotEmpty() && it != "-" }.forEach { add(it) }
                    matchedOrigin?.ruangan?.map { it.trim() }?.filter { it.isNotEmpty() && it != "-" }?.forEach { add(it) }
                }.toList()

                val newOptions = mutableListOf<BranchOption>()
                newOptions.add(
                    BranchOption(
                        id = matchedOrigin?.id,
                        namaCabang = matchedOrigin?.namaCabang?.trim()?.ifBlank { originCabang } ?: originCabang,
                        rooms = mergedOriginRooms,
                        isOriginBranch = true
                    )
                )

                serverBranches
                    .filter {
                        val n = it.namaCabang?.trim()
                        !n.isNullOrBlank() && n != "-" && n.lowercase(Locale.ROOT) != originKey
                    }
                    .sortedBy { it.namaCabang?.lowercase(Locale.ROOT) ?: "" }
                    .forEach { b ->
                        val cleanRooms = b.ruangan
                            ?.map { it.trim() }
                            ?.filter { it.isNotEmpty() && it != "-" }
                            ?.distinct()
                            ?: emptyList()
                        newOptions.add(
                            BranchOption(
                                id = b.id,
                                namaCabang = b.namaCabang!!.trim(),
                                rooms = cleanRooms,
                                isOriginBranch = false
                            )
                        )
                    }

                branchOptions.clear()
                branchOptions.addAll(newOptions)
                bindBranchSpinner(preserveBranchName = previouslySelectedName)
            }

            override fun onFailure(call: Call<BranchListResponse>, t: Throwable) {
                // Tetap gunakan daftar cabang dari cache jika koneksi lambat
            }
        })
    }

    private fun bindBranchSpinner(preserveBranchName: String? = null) {
        val spinner = spinnerCabangTujuanRef ?: return
        val adapter = ArrayAdapter(
            this,
            android.R.layout.simple_spinner_item,
            branchOptions.toList()
        ).also {
            it.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        }
        spinner.adapter = adapter

        val targetIndex = if (!preserveBranchName.isNullOrBlank()) {
            branchOptions.indexOfFirst {
                it.namaCabang.equals(preserveBranchName, ignoreCase = true)
            }.takeIf { it >= 0 } ?: 0
        } else {
            0
        }

        spinner.onItemSelectedListener = object : AdapterView.OnItemSelectedListener {
            override fun onItemSelected(parent: AdapterView<*>?, view: View?, position: Int, id: Long) {
                val chosen = branchOptions.getOrNull(position) ?: branchOptions.firstOrNull() ?: return
                val changedBranch = selectedBranchOption?.namaCabang != chosen.namaCabang
                selectedBranchOption = chosen
                updateBranchSubtitleAndRooms(chosen, resetManualIfChanged = changedBranch)
            }

            override fun onNothingSelected(parent: AdapterView<*>?) {}
        }

        spinner.setSelection(targetIndex)
        branchOptions.getOrNull(targetIndex)?.let {
            selectedBranchOption = it
            updateBranchSubtitleAndRooms(it, resetManualIfChanged = false)
        }
    }

    private fun updateBranchSubtitleAndRooms(branch: BranchOption, resetManualIfChanged: Boolean) {
        if (branch.isOriginBranch) {
            tvInfoCabangTujuan?.text = "*Pilih cabang lain di atas jika ingin mengajukan perpindahan antar cabang"
            tvInfoCabangTujuan?.setTextColor(Color.parseColor("#64748B"))
        } else {
            tvInfoCabangTujuan?.text = "✓ Perpindahan Antar Cabang: $originCabangName ➔ Cabang ${branch.namaCabang}"
            tvInfoCabangTujuan?.setTextColor(Color.parseColor("#047857"))
        }

        if (resetManualIfChanged) {
            etRuanganBaruManualRef?.error = null
        }

        val candidateRooms = mutableListOf<String>()
        if (branch.isOriginBranch) {
            branch.rooms
                .filter { !it.equals(originRuanganName, ignoreCase = true) }
                .forEach { candidateRooms.add(it) }
        } else {
            candidateRooms.addAll(branch.rooms)
            val defaultBranchOffice = "Kantor Cabang ${branch.namaCabang}"
            if (candidateRooms.none { it.equals(defaultBranchOffice, ignoreCase = true) }) {
                candidateRooms.add(defaultBranchOffice)
            }
        }

        val headerLabel = when {
            !branch.isOriginBranch -> "-- Pilih Ruangan di Cabang ${branch.namaCabang} (Opsional) --"
            candidateRooms.isNotEmpty() -> "-- Pilih Ruangan Tujuan Baru --"
            else -> "-- Tidak ada ruangan lain (Ketik Manual) --"
        }

        val spinnerItems = mutableListOf(headerLabel).apply {
            addAll(candidateRooms)
        }

        val roomAdapter = ArrayAdapter(
            this,
            android.R.layout.simple_spinner_item,
            spinnerItems
        ).also {
            it.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        }
        spinnerRuanganBaruRef?.adapter = roomAdapter
        isDropdownRoomSelected = false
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
            jenisLabel.contains("Perpindahan", ignoreCase = true) -> "perpindahan"
            jenisLabel.contains("Servis", ignoreCase = true)      -> "servis"
            else                                                  -> "lainnya_aset"
        }

        val isAntarCabang = jenisApi == "perpindahan" &&
            cabangAsal != "-" && cabangTujuan != "-" &&
            !cabangAsal.equals(cabangTujuan, ignoreCase = true)

        val combinedKeterangan = buildString {
            if (jenisApi == "perpindahan") {
                if (isAntarCabang) {
                    append("Pindah Antar Cabang dari Cabang $cabangAsal (Ruang $ruanganAsal) ke Cabang $cabangTujuan ($ruanganTujuan)")
                } else {
                    append("Pindah dari Ruang $ruanganAsal ke Ruang $ruanganTujuan (Cabang $cabangAsal)")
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
                        serverItem = body?.data,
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
        val chosenBranch = selectedBranchOption
        val isAntarCabang = chosenBranch != null && !chosenBranch.isOriginBranch

        if (isSubmitting) {
            etManual.isEnabled = false
            etManual.isFocusable = false
            etManual.isFocusableInTouchMode = false
            etManual.alpha = 0.55f
            overlayLockRuanganManual?.visibility = View.VISIBLE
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
            etManual.hint = if (isAntarCabang) {
                "Ketik ruangan di Cabang ${chosenBranch?.namaCabang ?: ""} (opsional)"
            } else {
                "Ketik ruangan baru jika belum ada di daftar"
            }
            overlayLockRuanganManual?.visibility = View.GONE
            val manualTxt = etManual.text?.toString()?.trim() ?: ""
            if (manualTxt.isNotEmpty()) {
                tvInfoRuanganCabang?.text = "✓ Menggunakan ruangan tujuan (input manual): \"$manualTxt\""
                tvInfoRuanganCabang?.setTextColor(Color.parseColor("#2E7D32"))
            } else if (isAntarCabang) {
                tvInfoRuanganCabang?.text = "*Jika dikosongkan, otomatis tercatat menuju \"Kantor Cabang ${chosenBranch?.namaCabang}\""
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
        overlayLockRuanganBaru?.visibility = if (submitting) View.VISIBLE else View.GONE
        spinnerCabangTujuanRef?.isEnabled = !submitting
        spinnerRuanganBaruRef?.isEnabled = !submitting
        etDeskripsiRef?.isEnabled = !submitting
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
