package com.example.aplikasi_inventaris_dmk

import android.Manifest
import android.content.Intent
import android.content.pm.PackageManager
import android.graphics.BitmapFactory
import android.graphics.Color
import android.graphics.drawable.ColorDrawable
import android.net.Uri
import android.os.Bundle
import android.provider.OpenableColumns
import android.text.Editable
import android.text.TextWatcher
import android.util.Base64
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.view.WindowManager
import android.webkit.MimeTypeMap
import android.widget.AdapterView
import android.widget.ArrayAdapter
import android.widget.Button
import android.widget.EditText
import android.widget.ImageView
import android.widget.LinearLayout
import android.widget.ProgressBar
import android.widget.Spinner
import android.widget.TextView
import android.widget.Toast
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.cardview.widget.CardView
import androidx.core.content.ContextCompat
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout
import com.example.aplikasi_inventaris_dmk.network.ApiClient
import com.example.aplikasi_inventaris_dmk.network.AttachmentHelper
import com.example.aplikasi_inventaris_dmk.network.BranchListResponse
import com.example.aplikasi_inventaris_dmk.network.PengajuanLocalStore
import com.example.aplikasi_inventaris_dmk.network.PengajuanRequest
import com.example.aplikasi_inventaris_dmk.network.PengajuanStokItemPayload
import com.example.aplikasi_inventaris_dmk.network.PengajuanSubmitResponse
import com.example.aplikasi_inventaris_dmk.network.StokItem
import com.example.aplikasi_inventaris_dmk.network.StokListResponse
import java.text.NumberFormat
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response

class DataStokActivity : AppCompatActivity() {

    private enum class FilterStatus {
        SEMUA,
        TERSEDIA,
        HABIS
    }

    data class SatuanConversionOption(
        val displayLabel: String,
        val shortLabel: String,
        val multiplier: Int,
        val baseSatuan: String
    ) {
        override fun toString(): String = displayLabel
    }

    data class SelectedAttachment(
        val uri: Uri,
        val fileName: String,
        val fileSizeStr: String,
        val mimeType: String,
        val base64Data: String
    )

    data class StokCartEntry(
        val stokItem: StokItem,
        val kodeStok: String,
        val inputQty: Int,
        val option: SatuanConversionOption,
        val totalBaseQty: Int,
        val itemNote: String
    ) {
        fun shortBadgeLabel(): String = "$inputQty ${option.shortLabel}"

        fun detailQtyLabel(nf: NumberFormat): String {
            return if (option.multiplier > 1) {
                "${nf.format(inputQty)} ${option.shortLabel} (= ${nf.format(totalBaseQty)} ${option.baseSatuan})"
            } else {
                "${nf.format(totalBaseQty)} ${option.baseSatuan}"
            }
        }
    }

    data class LainnyaManualEntry(
        val namaBarang: String,
        val qty: Int,
        val satuan: String,
        val hargaLong: Long
    )

    private var onFilePickedForDialog: ((SelectedAttachment) -> Unit)? = null
    private var pendingCameraUri: Uri? = null

    private val pickAnyFileLauncher = registerForActivityResult(
        ActivityResultContracts.OpenDocument()
    ) { uri: Uri? ->
        if (uri != null) {
            handlePickedUriForDialog(uri, fromCamera = false)
        }
    }

    private val takePictureLauncher = registerForActivityResult(
        ActivityResultContracts.TakePicture()
    ) { success: Boolean ->
        val capturedUri = pendingCameraUri
        pendingCameraUri = null
        if (success && capturedUri != null) {
            handlePickedUriForDialog(capturedUri, fromCamera = true)
        }
    }

    private val requestCameraPermissionLauncher = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { granted: Boolean ->
        if (granted) {
            launchCameraInternalForDialog()
        } else {
            Toast.makeText(
                this,
                "Izin kamera diperlukan untuk mengambil foto langsung dari kamera.",
                Toast.LENGTH_LONG
            ).show()
        }
    }

    private fun openCameraForDialog(onPicked: (SelectedAttachment) -> Unit) {
        onFilePickedForDialog = onPicked
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.CAMERA) == PackageManager.PERMISSION_GRANTED) {
            launchCameraInternalForDialog()
        } else {
            requestCameraPermissionLauncher.launch(Manifest.permission.CAMERA)
        }
    }

    private fun launchCameraInternalForDialog() {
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

    private fun handlePickedUriForDialog(uri: Uri, fromCamera: Boolean) {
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
        }.onSuccess { prepared ->
            val sizeLabel = if (prepared.wasCompressed) {
                "${prepared.fileSizeStr} (otomatis dikompresi dari ${prepared.originalSizeStr})"
            } else {
                prepared.fileSizeStr
            }
            val attachment = SelectedAttachment(
                uri = prepared.uri,
                fileName = prepared.fileName,
                fileSizeStr = sizeLabel,
                mimeType = prepared.mimeType,
                base64Data = prepared.base64Data
            )
            onFilePickedForDialog?.invoke(attachment)
        }
    }

    private lateinit var rvDataStok: RecyclerView
    private lateinit var swipeRefresh: SwipeRefreshLayout
    private lateinit var progressBar: ProgressBar
    private lateinit var layoutEmptyState: LinearLayout
    private lateinit var tvEmptyTitle: TextView
    private lateinit var tvEmptySubtitle: TextView
    private lateinit var btnRetry: Button

    private lateinit var cardServerStatus: CardView
    private lateinit var viewServerDot: View
    private lateinit var tvServerStatus: TextView
    private lateinit var tvLastUpdated: TextView

    private lateinit var tvStatTotalJenis: TextView
    private lateinit var tvStatTersedia: TextView
    private lateinit var tvStatKosong: TextView

    private lateinit var etSearch: EditText
    private lateinit var btnClearSearch: ImageView

    private lateinit var btnFilterSemua: TextView
    private lateinit var btnFilterTersedia: TextView
    private lateinit var btnFilterHabis: TextView
    private lateinit var btnPengajuanLainnyaLuar: Button

    private lateinit var cardCartBarStok: CardView
    private lateinit var tvCartBarTitle: TextView
    private lateinit var tvCartBarSummary: TextView
    private lateinit var btnCartBarReview: Button

    private lateinit var adapter: DataStokAdapter

    private var masterStokList: List<StokItem> = emptyList()
    private val stokCartMap: LinkedHashMap<Int, StokCartEntry> = LinkedHashMap()
    private var availableBranches: MutableList<String> = mutableListOf("Head Office")
    private var currentFilter: FilterStatus = FilterStatus.SEMUA
    private var currentQuery: String = ""

    private var currentUserId: Int = 0
    private var currentUserName: String = "Pengguna"
    private var currentUserEmail: String = ""
    private var currentUserRole: String = ""
    private var currentUserCabangId: Int = 0
    private var currentUserCabangName: String = ""

    private val numberFormat = NumberFormat.getNumberInstance(Locale.Builder().setLanguage("id").setRegion("ID").build())
    private val timeFormat = SimpleDateFormat("HH:mm:ss", Locale.getDefault())

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_data_stok)

        resolveActiveUserAccount()
        initViews()
        setupRecyclerView()
        setupListeners()
        loadDataStok(showLoadingIndicator = true)
        loadBranchesForStok()
    }

    private fun canonicalBranchName(raw: String?): String {
        val cleaned = (raw ?: "").trim()
        if (cleaned.isEmpty()) return ""
        val lower = cleaned.lowercase(Locale.ROOT).replace(Regex("^cabang\\s+"), "").replace(Regex("\\s+"), " ")
        return if (lower == "ho" || lower == "h.o" || lower == "h.o." || lower == "head office" || lower == "headoffice" || lower == "kantor pusat") {
            "Head Office"
        } else {
            cleaned
        }
    }

    private fun resolveEffectiveBranchForStok(): String {
        return currentUserCabangName.takeIf { it.isNotBlank() } ?: "Head Office"
    }

    private fun resolveActiveUserAccount() {
        val activeSession = PengajuanLocalStore.getActiveSession(this)
        val intentUserId = intent.getIntExtra("USER_ID", 0)
        val intentUserName = intent.getStringExtra("USER_NAME")?.trim()
        val intentUserEmail = intent.getStringExtra("USER_EMAIL")?.trim()
        val intentUserRole = intent.getStringExtra("USER_ROLE")?.trim()
        val intentCabangId = intent.getIntExtra("USER_CABANG_ID", 0)
        val intentCabangName = intent.getStringExtra("USER_CABANG_NAME")?.trim()

        currentUserId = if (intentUserId > 0) intentUserId else (activeSession?.userId ?: 0)
        currentUserName = if (!intentUserName.isNullOrBlank() && !intentUserName.equals("Pengguna", ignoreCase = true)) {
            intentUserName
        } else {
            activeSession?.userName?.takeIf { it.isNotBlank() } ?: (intentUserName ?: "Pengguna")
        }
        currentUserEmail = if (!intentUserEmail.isNullOrBlank()) intentUserEmail else (activeSession?.userEmail ?: "")
        currentUserRole = if (!intentUserRole.isNullOrBlank()) intentUserRole else (activeSession?.userRole ?: "")
        currentUserCabangId = if (intentCabangId > 0) intentCabangId else (activeSession?.cabangId ?: 0)
        currentUserCabangName = canonicalBranchName(
            intentCabangName?.takeIf { it.isNotBlank() } ?: activeSession?.cabangName
        )
        if (currentUserCabangName.isBlank()) {
            val combined = "$currentUserName $currentUserEmail".lowercase(Locale.ROOT)
            val emailLocal = currentUserEmail.substringBefore("@").lowercase(Locale.ROOT)
            if (Regex("\\b(ho|head[\\s._-]*office|kantor[\\s._-]*pusat)\\b").containsMatchIn(combined) ||
                emailLocal == "ho" || emailLocal.endsWith(".ho") || emailLocal.startsWith("ho.") ||
                emailLocal.contains("headoffice") || emailLocal.contains("head_office")
            ) {
                currentUserCabangName = "Head Office"
            }
        }
    }

    private fun initViews() {
        rvDataStok = findViewById(R.id.rvDataStok)
        swipeRefresh = findViewById(R.id.swipeRefreshStok)
        progressBar = findViewById(R.id.progressBarStok)
        layoutEmptyState = findViewById(R.id.layoutEmptyStateStok)
        tvEmptyTitle = findViewById(R.id.tvEmptyTitleStok)
        tvEmptySubtitle = findViewById(R.id.tvEmptySubtitleStok)
        btnRetry = findViewById(R.id.btnRetryStok)

        cardServerStatus = findViewById(R.id.cardStokServerStatus)
        viewServerDot = findViewById(R.id.viewStokServerDot)
        tvServerStatus = findViewById(R.id.tvStokServerStatus)
        tvLastUpdated = findViewById(R.id.tvStokLastUpdated)

        tvStatTotalJenis = findViewById(R.id.tvStatTotalJenis)
        tvStatTersedia = findViewById(R.id.tvStatTersedia)
        tvStatKosong = findViewById(R.id.tvStatKosong)

        etSearch = findViewById(R.id.etSearchStok)
        btnClearSearch = findViewById(R.id.btnClearSearch)

        btnFilterSemua = findViewById(R.id.btnFilterSemua)
        btnFilterTersedia = findViewById(R.id.btnFilterTersedia)
        btnFilterHabis = findViewById(R.id.btnFilterHabis)
        btnPengajuanLainnyaLuar = findViewById(R.id.btnPengajuanLainnyaLuar)

        cardCartBarStok = findViewById(R.id.cardCartBarStok)
        tvCartBarTitle = findViewById(R.id.tvCartBarTitle)
        tvCartBarSummary = findViewById(R.id.tvCartBarSummary)
        btnCartBarReview = findViewById(R.id.btnCartBarReview)

        swipeRefresh.setColorSchemeColors(Color.parseColor("#1C4E8F"), Color.parseColor("#2E7D32"))
    }

    private fun setupRecyclerView() {
        adapter = DataStokAdapter(
            itemList = emptyList(),
            onItemClick = { selectedItem ->
                showStokDetailDialog(selectedItem)
            },
            onQuickAddClick = { selectedItem ->
                showFormPengajuanPermintaanStokDialog(selectedItem, quickCartMode = true)
            }
        )
        rvDataStok.layoutManager = LinearLayoutManager(this)
        rvDataStok.adapter = adapter
    }

    private fun loadBranchesForStok() {
        ApiClient.instance.getBranches().enqueue(object : Callback<BranchListResponse> {
            override fun onResponse(
                call: Call<BranchListResponse>,
                response: Response<BranchListResponse>
            ) {
                val names = response.body()?.data
                    ?.mapNotNull { it.namaCabang?.trim()?.takeIf { n -> n.isNotEmpty() } }
                    ?.distinct()
                    ?: emptyList()
                if (names.isNotEmpty()) {
                    availableBranches.clear()
                    availableBranches.addAll(names)
                }
            }

            override fun onFailure(call: Call<BranchListResponse>, t: Throwable) {}
        })
    }

    private fun refreshCartBarUi() {
        val badgeMap = LinkedHashMap<Int, String>()
        stokCartMap.forEach { (id, entry) ->
            badgeMap[id] = entry.shortBadgeLabel()
        }
        adapter.updateCartSummary(badgeMap)

        val count = stokCartMap.size
        if (count <= 0) {
            cardCartBarStok.visibility = View.GONE
            return
        }

        cardCartBarStok.visibility = View.VISIBLE
        tvCartBarTitle.text = "🛒 Daftar Ajuan ($count Jenis Barang)"
        val summary = stokCartMap.values.joinToString(", ") { entry ->
            val nm = entry.stokItem.namaBarang?.trim().orEmpty().ifEmpty { "Barang" }
            "$nm (${entry.shortBadgeLabel()})"
        }
        tvCartBarSummary.text = summary
        btnCartBarReview.text = "Kirim ($count) →"
    }

    private fun setupListeners() {
        findViewById<ImageView>(R.id.ivBack).setOnClickListener {
            finish()
        }

        findViewById<ImageView>(R.id.btnRefresh).setOnClickListener {
            loadDataStok(showLoadingIndicator = true)
        }

        swipeRefresh.setOnRefreshListener {
            loadDataStok(showLoadingIndicator = false)
        }

        btnRetry.setOnClickListener {
            loadDataStok(showLoadingIndicator = true)
        }

        btnClearSearch.setOnClickListener {
            etSearch.setText("")
        }

        etSearch.addTextChangedListener(object : TextWatcher {
            override fun beforeTextChanged(s: CharSequence?, start: Int, count: Int, after: Int) {}
            override fun onTextChanged(s: CharSequence?, start: Int, before: Int, count: Int) {
                currentQuery = s?.toString()?.trim() ?: ""
                btnClearSearch.visibility = if (currentQuery.isNotEmpty()) View.VISIBLE else View.GONE
                applyFilters()
            }
            override fun afterTextChanged(s: Editable?) {}
        })

        btnFilterSemua.setOnClickListener {
            currentFilter = FilterStatus.SEMUA
            updateFilterTabsUi()
            applyFilters()
        }

        btnFilterTersedia.setOnClickListener {
            currentFilter = FilterStatus.TERSEDIA
            updateFilterTabsUi()
            applyFilters()
        }

        btnFilterHabis.setOnClickListener {
            currentFilter = FilterStatus.HABIS
            updateFilterTabsUi()
            applyFilters()
        }

        // Tombol Pengajuan Lainnya di luar daftar (untuk mengajukan barang yang belum ada di Data Stok)
        btnPengajuanLainnyaLuar.setOnClickListener {
            showFormPengajuanLainnyaStokDialog()
        }

        cardCartBarStok.setOnClickListener {
            showCartCheckoutDialog()
        }
        btnCartBarReview.setOnClickListener {
            showCartCheckoutDialog()
        }

        findViewById<LinearLayout>(R.id.btnNavHome)?.setOnClickListener {
            startActivity(Intent(this, HomeActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_CLEAR_TOP or Intent.FLAG_ACTIVITY_SINGLE_TOP
                putExtra("USER_NAME", currentUserName)
                putExtra("USER_EMAIL", currentUserEmail)
                putExtra("USER_ROLE", currentUserRole)
                putExtra("USER_ID", currentUserId)
            })
            finish()
        }

        findViewById<LinearLayout>(R.id.btnNavInventory)?.setOnClickListener {
            startActivity(Intent(this, InventoryActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_REORDER_TO_FRONT
                putExtra("USER_NAME", currentUserName)
                putExtra("USER_EMAIL", currentUserEmail)
                putExtra("USER_ROLE", currentUserRole)
                putExtra("USER_ID", currentUserId)
            })
            finish()
        }

        findViewById<View>(R.id.btnNavScan)?.setOnClickListener {
            startActivity(Intent(this, ScanActivity::class.java).apply {
                putExtra("USER_NAME", currentUserName)
                putExtra("USER_EMAIL", currentUserEmail)
                putExtra("USER_ROLE", currentUserRole)
                putExtra("USER_ID", currentUserId)
            })
        }

        findViewById<LinearLayout>(R.id.btnNavStok)?.setOnClickListener {
            rvDataStok.smoothScrollToPosition(0)
        }

        findViewById<LinearLayout>(R.id.btnNavHistory)?.setOnClickListener {
            startActivity(Intent(this, HistoryActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_REORDER_TO_FRONT
                putExtra("USER_NAME", currentUserName)
                putExtra("USER_EMAIL", currentUserEmail)
                putExtra("USER_ROLE", currentUserRole)
                putExtra("USER_ID", currentUserId)
            })
            finish()
        }
    }

    private fun updateFilterTabsUi() {
        val selectedBg = R.drawable.bg_btn_blue_square
        val unselectedBg = R.drawable.bg_nik_badge

        when (currentFilter) {
            FilterStatus.SEMUA -> {
                btnFilterSemua.setBackgroundResource(selectedBg)
                btnFilterSemua.setTextColor(Color.WHITE)

                btnFilterTersedia.setBackgroundResource(unselectedBg)
                btnFilterTersedia.setTextColor(Color.parseColor("#1C4E8F"))

                btnFilterHabis.setBackgroundResource(unselectedBg)
                btnFilterHabis.setTextColor(Color.parseColor("#C62828"))
            }
            FilterStatus.TERSEDIA -> {
                btnFilterSemua.setBackgroundResource(unselectedBg)
                btnFilterSemua.setTextColor(Color.parseColor("#64748B"))

                btnFilterTersedia.setBackgroundResource(selectedBg)
                btnFilterTersedia.setTextColor(Color.WHITE)

                btnFilterHabis.setBackgroundResource(unselectedBg)
                btnFilterHabis.setTextColor(Color.parseColor("#C62828"))
            }
            FilterStatus.HABIS -> {
                btnFilterSemua.setBackgroundResource(unselectedBg)
                btnFilterSemua.setTextColor(Color.parseColor("#64748B"))

                btnFilterTersedia.setBackgroundResource(unselectedBg)
                btnFilterTersedia.setTextColor(Color.parseColor("#1C4E8F"))

                btnFilterHabis.setBackgroundResource(R.drawable.bg_circle_red)
                btnFilterHabis.setTextColor(Color.WHITE)
            }
        }
    }

    private fun loadDataStok(showLoadingIndicator: Boolean) {
        if (showLoadingIndicator) {
            progressBar.visibility = View.VISIBLE
        }

        val currentUrl = ApiClient.getBaseUrl(this)
        val hostDisplay = ApiClient.getDisplayHost(currentUrl)

        tvServerStatus.text = "Menyinkronkan data stok dari $hostDisplay..."
        tvServerStatus.setTextColor(Color.parseColor("#1E293B"))
        cardServerStatus.setCardBackgroundColor(Color.parseColor("#F1F5F9"))
        viewServerDot.setBackgroundResource(R.drawable.bg_circle_orange)

        ApiClient.instance.getDataStok().enqueue(object : Callback<StokListResponse> {
            override fun onResponse(
                call: Call<StokListResponse>,
                response: Response<StokListResponse>
            ) {
                progressBar.visibility = View.GONE
                swipeRefresh.isRefreshing = false

                if (response.isSuccessful && response.body()?.status == "success") {
                    val list = response.body()?.data ?: emptyList()
                    masterStokList = list

                    updateSummaryCards(list)
                    updateServerStatusSuccess(hostDisplay, list.size)
                    applyFilters()
                } else {
                    updateServerStatusError("Gagal mengambil data stok (HTTP ${response.code()})")
                    if (masterStokList.isEmpty()) {
                        showEmptyState(
                            "Gagal Sinkronisasi",
                            "Server web merespons kode HTTP ${response.code()} saat memuat data stok."
                        )
                    }
                }
            }

            override fun onFailure(call: Call<StokListResponse>, t: Throwable) {
                progressBar.visibility = View.GONE
                swipeRefresh.isRefreshing = false

                val errMsg = t.localizedMessage ?: "Timeout"
                updateServerStatusError("Offline • Tidak dapat terhubung ke $hostDisplay")
                if (masterStokList.isEmpty()) {
                    showEmptyState(
                        "Koneksi Gagal",
                        "Pastikan laptop dan HP terhubung ke Wi-Fi yang sama dan web aktif di $hostDisplay.\n\nDetail: $errMsg"
                    )
                } else {
                    Toast.makeText(
                        this@DataStokActivity,
                        "Gagal menyinkronkan data stok terbaru dari server.",
                        Toast.LENGTH_SHORT
                    ).show()
                }
            }
        })
    }

    private fun updateSummaryCards(items: List<StokItem>) {
        val totalJenis = items.size
        val totalTersedia = items.count { (it.tersedia == true) || ((it.jumlah ?: 0) > 0) }
        val totalKosong = items.count { (it.tersedia == false) || ((it.jumlah ?: 0) <= 0) }

        tvStatTotalJenis.text = numberFormat.format(totalJenis)
        tvStatTersedia.text = numberFormat.format(totalTersedia)
        tvStatKosong.text = numberFormat.format(totalKosong)
    }

    private fun updateServerStatusSuccess(host: String, itemCount: Int) {
        cardServerStatus.setCardBackgroundColor(Color.parseColor("#E8F5E9"))
        viewServerDot.setBackgroundResource(R.drawable.bg_circle_blue)
        tvServerStatus.text = "Sinkron dengan web ($host) • $itemCount jenis barang"
        tvServerStatus.setTextColor(Color.parseColor("#2E7D32"))
        tvLastUpdated.text = "Diperbarui ${timeFormat.format(Date())}"
        tvLastUpdated.setTextColor(Color.parseColor("#1B5E20"))
    }

    private fun updateServerStatusError(message: String) {
        cardServerStatus.setCardBackgroundColor(Color.parseColor("#FFEBEE"))
        viewServerDot.setBackgroundResource(R.drawable.bg_circle_red)
        tvServerStatus.text = message
        tvServerStatus.setTextColor(Color.parseColor("#C62828"))
        tvLastUpdated.text = "Offline"
        tvLastUpdated.setTextColor(Color.parseColor("#7F1D1D"))
    }

    private fun applyFilters() {
        var filtered = masterStokList

        filtered = when (currentFilter) {
            FilterStatus.SEMUA -> filtered
            FilterStatus.TERSEDIA -> filtered.filter { (it.tersedia == true) || ((it.jumlah ?: 0) > 0) }
            FilterStatus.HABIS -> filtered.filter { (it.tersedia == false) || ((it.jumlah ?: 0) <= 0) }
        }

        if (currentQuery.isNotEmpty()) {
            val q = currentQuery.lowercase(Locale.ROOT)
            filtered = filtered.filter { item ->
                val nama = item.namaBarang?.lowercase(Locale.ROOT) ?: ""
                val satuan = item.satuan?.lowercase(Locale.ROOT) ?: ""
                val ket = item.keterangan?.lowercase(Locale.ROOT) ?: ""
                nama.contains(q) || satuan.contains(q) || ket.contains(q)
            }
        }

        adapter.updateData(filtered)

        if (filtered.isEmpty()) {
            if (masterStokList.isEmpty()) {
                showEmptyState(
                    "Belum Ada Data Stok",
                    "Tidak ada data stok barang yang tercatat pada sistem web."
                )
            } else {
                showEmptyState(
                    "Barang Tidak Ditemukan",
                    "Tidak ada stok yang cocok dengan kata kunci \"$currentQuery\" atau filter aktif saat ini."
                )
            }
        } else {
            layoutEmptyState.visibility = View.GONE
            rvDataStok.visibility = View.VISIBLE
        }
    }

    private fun showEmptyState(title: String, subtitle: String) {
        layoutEmptyState.visibility = View.VISIBLE
        rvDataStok.visibility = View.GONE
        tvEmptyTitle.text = title
        tvEmptySubtitle.text = subtitle
    }

    /**
     * Menghasilkan opsi satuan (satuan dasar + satuan besar/konversi) berdasarkan nama barang & satuan dasar:
     * 1. Lakban DMK: 1 dus = 54 roll atau 9 roll, 1 slop = 6 roll
     * 2. Lakban Bening atau Warna: 1 dus = 12 Slop atau 72 roll, 1 slop = 6 roll
     * 3. 1 slop = 6 roll (untuk barang satuan Roll)
     * 4. HVS / Kertas A4: 1 dus = 5 rim
     * 5. Wrapping: 1 dus = 6 roll
     */
    private fun getConversionOptionsForItem(item: StokItem): Pair<List<SatuanConversionOption>, String?> {
        val rawName = (item.namaBarang ?: "").trim()
        val lowerName = rawName.lowercase(Locale.ROOT)
        val baseSatuan = item.satuan?.trim()?.takeIf { it.isNotEmpty() && it != "-" } ?: "Unit"
        val lowerSatuan = baseSatuan.lowercase(Locale.ROOT)

        return when {
            // 1. Lakban DMK: 1 dus = 54 roll atau 9 roll, 1 slop = 6 roll
            lowerName.contains("lakban dmk") -> {
                val options = listOf(
                    SatuanConversionOption(
                        displayLabel = "Roll (Satuan — 1 Roll)",
                        shortLabel = "Roll",
                        multiplier = 1,
                        baseSatuan = baseSatuan
                    ),
                    SatuanConversionOption(
                        displayLabel = "Slop (1 Slop = 6 Roll)",
                        shortLabel = "Slop (Isi 6 Roll)",
                        multiplier = 6,
                        baseSatuan = baseSatuan
                    ),
                    SatuanConversionOption(
                        displayLabel = "Dus Isi 9 (1 Dus = 9 Roll)",
                        shortLabel = "Dus (Isi 9 Roll)",
                        multiplier = 9,
                        baseSatuan = baseSatuan
                    ),
                    SatuanConversionOption(
                        displayLabel = "Dus Isi 54 (1 Dus = 54 Roll)",
                        shortLabel = "Dus (Isi 54 Roll)",
                        multiplier = 54,
                        baseSatuan = baseSatuan
                    )
                )
                val info = "• 1 Slop = 6 Roll\n• 1 Dus = 9 Roll atau 54 Roll"
                Pair(options, info)
            }

            // 2. Lakban Bening atau Warna: 1 dus = 12 Slop atau 72 roll, 1 slop = 6 roll
            lowerName.contains("lakban") -> {
                val options = listOf(
                    SatuanConversionOption(
                        displayLabel = "Roll (Satuan — 1 Roll)",
                        shortLabel = "Roll",
                        multiplier = 1,
                        baseSatuan = baseSatuan
                    ),
                    SatuanConversionOption(
                        displayLabel = "Slop (1 Slop = 6 Roll)",
                        shortLabel = "Slop (Isi 6 Roll)",
                        multiplier = 6,
                        baseSatuan = baseSatuan
                    ),
                    SatuanConversionOption(
                        displayLabel = "Dus (1 Dus = 12 Slop / 72 Roll)",
                        shortLabel = "Dus (12 Slop / 72 Roll)",
                        multiplier = 72,
                        baseSatuan = baseSatuan
                    )
                )
                val info = "• 1 Slop = 6 Roll\n• 1 Dus = 12 Slop atau 72 Roll"
                Pair(options, info)
            }

            // 5. Wrapping: 1 dus = 6 roll
            lowerName.contains("wrapping") -> {
                val options = listOf(
                    SatuanConversionOption(
                        displayLabel = "Roll (Satuan — 1 Roll)",
                        shortLabel = "Roll",
                        multiplier = 1,
                        baseSatuan = baseSatuan
                    ),
                    SatuanConversionOption(
                        displayLabel = "Dus (1 Dus = 6 Roll)",
                        shortLabel = "Dus (Isi 6 Roll)",
                        multiplier = 6,
                        baseSatuan = baseSatuan
                    )
                )
                val info = "• 1 Dus = 6 Roll"
                Pair(options, info)
            }

            // 4. HVS / Kertas A4: 1 dus = 5 rim
            lowerName.contains("hvs") || lowerName.contains("kertas a4") || lowerSatuan == "rim" -> {
                val rimLabel = if (lowerSatuan == "rim") baseSatuan else "Rim"
                val options = listOf(
                    SatuanConversionOption(
                        displayLabel = "$rimLabel (Satuan — 1 $rimLabel)",
                        shortLabel = rimLabel,
                        multiplier = 1,
                        baseSatuan = rimLabel
                    ),
                    SatuanConversionOption(
                        displayLabel = "Dus (1 Dus = 5 $rimLabel)",
                        shortLabel = "Dus (Isi 5 $rimLabel)",
                        multiplier = 5,
                        baseSatuan = rimLabel
                    )
                )
                val info = "• 1 Dus = 5 $rimLabel"
                Pair(options, info)
            }

            // 3. Barang lainnya dengan satuan Roll: 1 slop = 6 roll
            lowerSatuan == "roll" -> {
                val options = listOf(
                    SatuanConversionOption(
                        displayLabel = "Roll (Satuan — 1 Roll)",
                        shortLabel = "Roll",
                        multiplier = 1,
                        baseSatuan = baseSatuan
                    ),
                    SatuanConversionOption(
                        displayLabel = "Slop (1 Slop = 6 Roll)",
                        shortLabel = "Slop (Isi 6 Roll)",
                        multiplier = 6,
                        baseSatuan = baseSatuan
                    )
                )
                val info = "• 1 Slop = 6 Roll"
                Pair(options, info)
            }

            // Barang dengan satuan dasar lainnya (Ball, Kg, Botol, Kilo, Buah, Ikat, Biji, dll.)
            else -> {
                val options = listOf(
                    SatuanConversionOption(
                        displayLabel = "$baseSatuan (Satuan — 1 $baseSatuan)",
                        shortLabel = baseSatuan,
                        multiplier = 1,
                        baseSatuan = baseSatuan
                    )
                )
                Pair(options, null)
            }
        }
    }

    /**
     * Menampilkan popup Detail Data Stok beserta tombol Pengajuan Permintaan.
     */
    private fun showStokDetailDialog(item: StokItem) {
        val view = LayoutInflater.from(this).inflate(R.layout.dialog_detail_data_stok, null)
        val dialog = AlertDialog.Builder(this)
            .setView(view)
            .create()

        dialog.window?.setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))

        val nomorUrut = item.urutan ?: item.id
        val kodeStok = String.format(Locale.US, "STK-%03d", nomorUrut)
        val satuan = item.satuan?.trim()?.takeIf { it.isNotEmpty() && it != "-" } ?: "Unit"
        val ket = item.keterangan?.trim()?.takeIf { it.isNotEmpty() && it != "-" } ?: "Tidak ada catatan tambahan"

        val tvKode = view.findViewById<TextView>(R.id.tvDetailKodeStok)
        val tvStatusBadge = view.findViewById<TextView>(R.id.tvDetailStatusBadge)
        val btnClose = view.findViewById<TextView>(R.id.btnCloseDetailStok)
        val tvNamaBarang = view.findViewById<TextView>(R.id.tvDetailNamaBarang)
        val tvSubTitle = view.findViewById<TextView>(R.id.tvDetailSubTitle)
        val cardDetailFoto = view.findViewById<CardView>(R.id.cardDetailFotoStok)
        val ivDetailFoto = view.findViewById<ImageView>(R.id.ivDetailFotoStok)
        val tvSatuanDasar = view.findViewById<TextView>(R.id.tvDetailSatuanDasar)
        val layoutInfoKonversi = view.findViewById<LinearLayout>(R.id.layoutDetailInfoKonversi)
        val tvInfoKonversi = view.findViewById<TextView>(R.id.tvDetailInfoKonversi)
        val tvKeterangan = view.findViewById<TextView>(R.id.tvDetailKeteranganStok)
        val btnTambahKeDaftar = view.findViewById<Button>(R.id.btnTambahKeDaftarStok)
        val btnPermintaan = view.findViewById<Button>(R.id.btnPengajuanPermintaanStok)
        val btnTutup = view.findViewById<Button>(R.id.btnTutupDetailStok)

        tvKode.text = kodeStok
        tvStatusBadge.visibility = View.GONE
        val namaBarangDisplay = item.namaBarang ?: "Barang Stok"
        tvNamaBarang.text = namaBarangDisplay
        tvSubTitle.text = "Kategori: Ajukan Stok Persediaan • Nomor Urut #$nomorUrut"
        tvSatuanDasar.text = satuan
        tvKeterangan.text = ket

        // Foto Barang Stok (Klik untuk membuka popup preview ukuran besar)
        cardDetailFoto.visibility = View.GONE
        if (PhotoLoader.hasPhoto(item.fotoBarang, item.fotoUrl)) {
            val openPreview = View.OnClickListener {
                PhotoLoader.showImagePreviewPopup(
                    context = this,
                    title = namaBarangDisplay,
                    subtitle = "$kodeStok • Satuan: $satuan",
                    fotoBarang = item.fotoBarang,
                    fotoUrl = item.fotoUrl
                )
            }
            PhotoLoader.loadInto(
                context = this,
                imageView = ivDetailFoto,
                fotoBarang = item.fotoBarang,
                fotoUrl = item.fotoUrl,
                maxDimPx = 800,
                onLoaded = {
                    cardDetailFoto.visibility = View.VISIBLE
                    cardDetailFoto.setOnClickListener(openPreview)
                    ivDetailFoto.setOnClickListener(openPreview)
                },
                onFailed = {
                    cardDetailFoto.visibility = View.GONE
                }
            )
        }

        val (_, infoKonversiText) = getConversionOptionsForItem(item)
        if (!infoKonversiText.isNullOrBlank()) {
            layoutInfoKonversi.visibility = View.VISIBLE
            tvInfoKonversi.text = infoKonversiText
        } else {
            layoutInfoKonversi.visibility = View.GONE
        }

        val existingInCart = stokCartMap[item.id]
        if (existingInCart != null) {
            btnTambahKeDaftar.text = "✏️ Ubah di Daftar Ajuan (${existingInCart.shortBadgeLabel()})"
        } else {
            btnTambahKeDaftar.text = "🛒 + Tambah ke Daftar Ajuan (Multi-Item)"
        }

        btnClose.setOnClickListener { dialog.dismiss() }
        btnTutup.setOnClickListener { dialog.dismiss() }

        btnTambahKeDaftar.setOnClickListener {
            dialog.dismiss()
            showFormPengajuanPermintaanStokDialog(item, quickCartMode = true)
        }

        // Sesuai revisi: user bisa mengajukan stok berapa pun (termasuk lebih dari yang tersedia);
        // Admin yang menentukan berapa jumlah barang yang di-ACC.
        btnPermintaan.setOnClickListener {
            dialog.dismiss()
            showFormPengajuanPermintaanStokDialog(item, quickCartMode = false)
        }

        dialog.show()
        dialog.window?.setLayout(
            (resources.displayMetrics.widthPixels * 0.92).toInt(),
            ViewGroup.LayoutParams.WRAP_CONTENT
        )
    }

    /**
     * Menampilkan Form Pengajuan Permintaan untuk item yang sudah ada di Data Stok.
     * Mendukung mode tambah ke Daftar Ajuan Multi-Item maupun ajukan langsung 1 barang.
     */
    private fun showFormPengajuanPermintaanStokDialog(
        item: StokItem,
        quickCartMode: Boolean = false,
        onSavedToCart: (() -> Unit)? = null
    ) {
        resolveActiveUserAccount()

        val view = LayoutInflater.from(this).inflate(R.layout.dialog_form_pengajuan_stok, null)
        val dialog = AlertDialog.Builder(this)
            .setView(view)
            .setCancelable(false)
            .create()

        dialog.window?.setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))
        dialog.window?.setSoftInputMode(WindowManager.LayoutParams.SOFT_INPUT_ADJUST_RESIZE)

        val nomorUrut = item.urutan ?: item.id
        val kodeStok = String.format(Locale.US, "STK-%03d", nomorUrut)
        val baseSatuan = item.satuan?.trim()?.takeIf { it.isNotEmpty() && it != "-" } ?: "Unit"
        val existingCartEntry = stokCartMap[item.id]

        val tvBadgeJenis = view.findViewById<TextView>(R.id.tvBadgeJenisFormStok)
        val tvTitleForm = view.findViewById<TextView>(R.id.tvTitleFormStok)
        val btnClose = view.findViewById<TextView>(R.id.btnCloseFormStok)
        val tvNamaBarang = view.findViewById<TextView>(R.id.tvFormStokNamaBarang)
        val tvKode = view.findViewById<TextView>(R.id.tvFormStokKode)
        val tvTersediaBadge = view.findViewById<TextView>(R.id.tvFormStokTersediaBadge)
        val tvKonversiGuide = view.findViewById<TextView>(R.id.tvFormStokKonversiGuide)

        val etNamaPemohon = view.findViewById<EditText>(R.id.etFormStokNamaPemohon)
        val spinnerSatuan = view.findViewById<Spinner>(R.id.spinnerSatuanStok)
        val tvLabelJumlah = view.findViewById<TextView>(R.id.tvLabelJumlahStok)
        val btnMinus = view.findViewById<Button>(R.id.btnMinusJumlahStok)
        val etJumlah = view.findViewById<EditText>(R.id.etJumlahPinjamStok)
        val btnPlus = view.findViewById<Button>(R.id.btnPlusJumlahStok)
        val boxValidasi = view.findViewById<LinearLayout>(R.id.boxValidasiStok)
        val tvValidasiInfo = view.findViewById<TextView>(R.id.tvValidasiStokInfo)
        val layoutSectionUpload = view.findViewById<LinearLayout>(R.id.layoutSectionUploadStok)
        val tvSelectedFileName = view.findViewById<TextView>(R.id.tvSelectedFileNameStok)
        val tvSelectedFileInfo = view.findViewById<TextView>(R.id.tvSelectedFileInfoStok)
        val btnKamera = view.findViewById<Button>(R.id.btnKameraStok)
        val btnPilihFile = view.findViewById<Button>(R.id.btnPilihFileStok)
        val layoutFileActions = view.findViewById<LinearLayout>(R.id.layoutFileActionsStok)
        val btnLihatFile = view.findViewById<Button>(R.id.btnLihatFileStok)
        val btnHapusFile = view.findViewById<Button>(R.id.btnHapusFileStok)
        val tvLabelDeskripsi = view.findViewById<TextView>(R.id.tvLabelDeskripsiStok)
        val etDeskripsi = view.findViewById<EditText>(R.id.etDeskripsiStok)
        val btnTambahKeDaftar = view.findViewById<Button>(R.id.btnTambahKeDaftarFormStok)
        val btnBatal = view.findViewById<Button>(R.id.btnBatalFormStok)
        val btnSubmit = view.findViewById<Button>(R.id.btnSubmitFormStok)

        var selectedAttachment: SelectedAttachment? = null
        var isSubmitting = false

        val applySelectedFileUi: (SelectedAttachment?) -> Unit = { att ->
            selectedAttachment = att
            if (att != null) {
                tvSelectedFileName.text = att.fileName
                tvSelectedFileInfo.text = "Ukuran: ${att.fileSizeStr} • Siap dilampirkan"
                tvSelectedFileInfo.setTextColor(Color.parseColor("#2E7D32"))
                btnPilihFile.text = "📁 Ganti File"
                layoutFileActions.visibility = View.VISIBLE
            } else {
                tvSelectedFileName.text = "Belum ada file dipilih (Opsional)"
                tvSelectedFileInfo.text = "Foto otomatis dikompresi • Mendukung Kamera, Galeri, PDF & Office"
                tvSelectedFileInfo.setTextColor(Color.parseColor("#64748B"))
                btnPilihFile.text = "📁 Pilih File"
                layoutFileActions.visibility = View.GONE
            }
        }

        val triggerPickFile = {
            if (!isSubmitting) {
                onFilePickedForDialog = { att ->
                    applySelectedFileUi(att)
                }
                pickAnyFileLauncher.launch(arrayOf("*/*"))
            }
        }
        btnKamera.setOnClickListener {
            if (!isSubmitting) {
                openCameraForDialog { att -> applySelectedFileUi(att) }
            }
        }
        btnPilihFile.setOnClickListener { triggerPickFile() }
        btnLihatFile.setOnClickListener { openSelectedFilePreview(selectedAttachment) }
        btnHapusFile.setOnClickListener {
            if (!isSubmitting) {
                applySelectedFileUi(null)
            }
        }

        if (quickCartMode) {
            tvBadgeJenis.text = "DAFTAR AJUAN MULTI-ITEM"
            tvTitleForm.text = if (existingCartEntry != null) "Ubah Barang di Daftar Ajuan" else "Tambah ke Daftar Ajuan"
            tvLabelJumlah.text = "Jumlah yang Ingin Diajukan"
            layoutSectionUpload.visibility = View.GONE
            tvLabelDeskripsi.text = "Catatan Khusus Barang Ini (Opsional)"
            etDeskripsi.hint = "Catatan opsional untuk barang ini (lampiran & keterangan umum diisi saat kirim semua)..."
            btnTambahKeDaftar.text = if (existingCartEntry != null) "✓ Simpan Perubahan" else "🛒 + Masukkan ke Daftar Ajuan"
            if (existingCartEntry != null) {
                btnSubmit.text = "Hapus dari Daftar"
                btnSubmit.backgroundTintList = android.content.res.ColorStateList.valueOf(Color.parseColor("#DC2626"))
            } else {
                btnSubmit.visibility = View.GONE
            }
        } else {
            tvBadgeJenis.text = "PENGAJUAN PERMINTAAN (DATA STOK)"
            tvTitleForm.text = "Form Pengajuan Permintaan"
            tvLabelJumlah.text = "Jumlah Stok yang Ingin Dipinjam / Diminta"
            layoutSectionUpload.visibility = View.VISIBLE
            btnTambahKeDaftar.text = if (existingCartEntry != null) {
                "✓ Update di Daftar Ajuan (${stokCartMap.size} Barang)"
            } else {
                "🛒 + Tambah ke Daftar Ajuan (Pilih Barang Lain)"
            }
            btnSubmit.text = "Ajukan Langsung"
            btnSubmit.backgroundTintList = android.content.res.ColorStateList.valueOf(Color.parseColor("#1C4E8F"))
        }

        tvNamaBarang.text = item.namaBarang ?: "Barang Stok"
        tvKode.text = "Kode Stok: $kodeStok • Satuan: $baseSatuan"
        // Jumlah stok tersedia disembunyikan sesuai revisi
        tvTersediaBadge.visibility = View.GONE

        // 1. Permintaan dipatenkan atas nama cabang akun yang login
        val cabangPeminta = resolveEffectiveBranchForStok()
        etNamaPemohon.setText(cabangPeminta)

        // 2. Opsi satuan (Satuan dasar + Satuan konversi lebih besar sesuai aturan foto)
        val (conversionOptions, infoKonversiText) = getConversionOptionsForItem(item)
        if (!infoKonversiText.isNullOrBlank()) {
            tvKonversiGuide.visibility = View.VISIBLE
            tvKonversiGuide.text = "ℹ️ Konversi Satuan:\n$infoKonversiText"
        } else {
            tvKonversiGuide.visibility = View.GONE
        }

        val spinnerAdapter = ArrayAdapter(
            this,
            android.R.layout.simple_spinner_item,
            conversionOptions
        ).also {
            it.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        }
        spinnerSatuan.adapter = spinnerAdapter

        // Prefill jika barang sudah ada di daftar ajuan
        if (existingCartEntry != null) {
            val matchIdx = conversionOptions.indexOfFirst {
                it.shortLabel.equals(existingCartEntry.option.shortLabel, ignoreCase = true) &&
                    it.multiplier == existingCartEntry.option.multiplier
            }
            if (matchIdx >= 0) {
                spinnerSatuan.setSelection(matchIdx)
            }
            etJumlah.setText(existingCartEntry.inputQty.toString())
            etDeskripsi.setText(existingCartEntry.itemNote)
        }

        // Sesuai revisi: tidak membatasi jumlah berdasarkan stok tersedia & tidak menampilkan sisa stok.
        // Admin dapat menentukan berapa jumlah barang yang di-ACC saat persetujuan.
        val validateAndRefreshPreview = {
            val selectedOpt = (spinnerSatuan.selectedItem as? SatuanConversionOption)
                ?: conversionOptions.first()
            val rawInput = etJumlah.text?.toString()?.trim() ?: ""
            val inputQty = rawInput.toIntOrNull() ?: 0
            val totalBaseQty = inputQty.toLong() * selectedOpt.multiplier.toLong()

            if (inputQty <= 0) {
                boxValidasi.setBackgroundResource(R.drawable.bg_badge_orange)
                tvValidasiInfo.setTextColor(Color.parseColor("#E65100"))
                tvValidasiInfo.text = "⚠ Masukkan jumlah minimal 1 ${selectedOpt.shortLabel}."
                btnTambahKeDaftar.isEnabled = false
                btnTambahKeDaftar.alpha = 0.5f
                if (!quickCartMode) {
                    btnSubmit.isEnabled = false
                    btnSubmit.alpha = 0.5f
                }
            } else {
                etJumlah.error = null
                boxValidasi.setBackgroundResource(R.drawable.bg_badge_green)
                tvValidasiInfo.setTextColor(Color.parseColor("#2E7D32"))
                if (selectedOpt.multiplier > 1) {
                    tvValidasiInfo.text = "✓ Total diajukan: ${numberFormat.format(inputQty)} ${selectedOpt.shortLabel} (setara ${numberFormat.format(totalBaseQty)} ${selectedOpt.baseSatuan})\nJumlah yang diberikan akan ditentukan saat ACC Admin."
                } else {
                    tvValidasiInfo.text = "✓ Total diajukan: ${numberFormat.format(totalBaseQty)} ${selectedOpt.baseSatuan}\nJumlah yang diberikan akan ditentukan saat ACC Admin."
                }
                btnTambahKeDaftar.isEnabled = !isSubmitting
                btnTambahKeDaftar.alpha = if (isSubmitting) 0.6f else 1.0f
                if (!quickCartMode) {
                    btnSubmit.isEnabled = !isSubmitting
                    btnSubmit.alpha = if (isSubmitting) 0.6f else 1.0f
                }
            }
        }

        spinnerSatuan.onItemSelectedListener = object : AdapterView.OnItemSelectedListener {
            override fun onItemSelected(parent: AdapterView<*>?, v: View?, position: Int, id: Long) {
                validateAndRefreshPreview()
            }
            override fun onNothingSelected(parent: AdapterView<*>?) {
                validateAndRefreshPreview()
            }
        }

        etJumlah.addTextChangedListener(object : TextWatcher {
            override fun beforeTextChanged(s: CharSequence?, start: Int, count: Int, after: Int) {}
            override fun onTextChanged(s: CharSequence?, start: Int, before: Int, count: Int) {
                validateAndRefreshPreview()
            }
            override fun afterTextChanged(s: Editable?) {}
        })

        btnMinus.setOnClickListener {
            if (isSubmitting) return@setOnClickListener
            val current = etJumlah.text?.toString()?.trim()?.toIntOrNull() ?: 1
            val next = maxOf(1, current - 1)
            etJumlah.setText(next.toString())
            etJumlah.setSelection(etJumlah.text.length)
        }

        btnPlus.setOnClickListener {
            if (isSubmitting) return@setOnClickListener
            val current = etJumlah.text?.toString()?.trim()?.toIntOrNull() ?: 0
            val next = current + 1
            etJumlah.setText(next.toString())
            etJumlah.setSelection(etJumlah.text.length)
        }

        btnClose.setOnClickListener {
            if (!isSubmitting) dialog.dismiss()
        }
        btnBatal.setOnClickListener {
            if (!isSubmitting) dialog.dismiss()
        }

        btnTambahKeDaftar.setOnClickListener {
            if (isSubmitting) return@setOnClickListener

            val selectedOpt = (spinnerSatuan.selectedItem as? SatuanConversionOption)
                ?: conversionOptions.first()
            val inputQty = etJumlah.text?.toString()?.trim()?.toIntOrNull() ?: 0
            val totalBaseQtyLong = inputQty.toLong() * selectedOpt.multiplier.toLong()

            if (inputQty <= 0) {
                etJumlah.error = "Masukkan jumlah minimal 1"
                etJumlah.requestFocus()
                return@setOnClickListener
            }
            if (totalBaseQtyLong > Int.MAX_VALUE) {
                etJumlah.error = "Jumlah terlalu besar"
                etJumlah.requestFocus()
                return@setOnClickListener
            }

            val rawDeskripsi = etDeskripsi.text?.toString()?.trim() ?: ""
            stokCartMap[item.id] = StokCartEntry(
                stokItem = item,
                kodeStok = kodeStok,
                inputQty = inputQty,
                option = selectedOpt,
                totalBaseQty = totalBaseQtyLong.toInt(),
                itemNote = rawDeskripsi
            )
            refreshCartBarUi()
            dialog.dismiss()
            Toast.makeText(
                this,
                "✓ ${item.namaBarang ?: "Barang"} ($inputQty ${selectedOpt.shortLabel}) masuk Daftar Ajuan (${stokCartMap.size} barang)",
                Toast.LENGTH_SHORT
            ).show()
            onSavedToCart?.invoke()
        }

        btnSubmit.setOnClickListener {
            if (isSubmitting) return@setOnClickListener

            if (quickCartMode && existingCartEntry != null) {
                stokCartMap.remove(item.id)
                refreshCartBarUi()
                dialog.dismiss()
                Toast.makeText(this, "Dihapus dari Daftar Ajuan", Toast.LENGTH_SHORT).show()
                onSavedToCart?.invoke()
                return@setOnClickListener
            }

            val selectedOpt = (spinnerSatuan.selectedItem as? SatuanConversionOption)
                ?: conversionOptions.first()
            val inputQty = etJumlah.text?.toString()?.trim()?.toIntOrNull() ?: 0
            val totalBaseQtyLong = inputQty.toLong() * selectedOpt.multiplier.toLong()

            if (inputQty <= 0) {
                etJumlah.error = "Masukkan jumlah minimal 1"
                etJumlah.requestFocus()
                return@setOnClickListener
            }

            if (totalBaseQtyLong > Int.MAX_VALUE) {
                etJumlah.error = "Jumlah terlalu besar"
                etJumlah.requestFocus()
                return@setOnClickListener
            }

            val totalBaseQty = totalBaseQtyLong.toInt()
            val rawDeskripsi = etDeskripsi.text?.toString()?.trim() ?: ""
            val jenisApi = "permintaan"

            val keteranganFinal = buildString {
                if (selectedOpt.multiplier > 1) {
                    append("[Pilihan Satuan: $inputQty ${selectedOpt.shortLabel} = $totalBaseQty ${selectedOpt.baseSatuan}]")
                }
                if (rawDeskripsi.isNotEmpty()) {
                    if (isNotEmpty()) append(" — ")
                    append(rawDeskripsi)
                }
                if (isEmpty()) {
                    append("Permintaan stok sebanyak $totalBaseQty ${selectedOpt.baseSatuan} untuk $cabangPeminta")
                }
            }

            isSubmitting = true
            btnSubmit.isEnabled = false
            btnSubmit.text = "Mengirim..."
            btnTambahKeDaftar.isEnabled = false
            btnBatal.isEnabled = false
            spinnerSatuan.isEnabled = false
            etJumlah.isEnabled = false
            btnKamera.isEnabled = false
            btnPilihFile.isEnabled = false
            btnHapusFile.isEnabled = false
            etDeskripsi.isEnabled = false

            val requestBody = PengajuanRequest(
                userId = if (currentUserId > 0) currentUserId else null,
                namaUser = cabangPeminta,
                pemohon = cabangPeminta,
                asetId = null,
                dataStokId = item.id,
                kodeAset = kodeStok,
                namaAset = item.namaBarang ?: "Barang Stok",
                kategori = "Data Stok",
                kategoriNama = "Data Stok",
                unitJumlah = totalBaseQty,
                satuan = selectedOpt.baseSatuan,
                nilaiEstimasi = null,
                lokasi = "Gudang Data Stok",
                cabangAsal = cabangPeminta,
                ruanganAsal = "Gudang Stok",
                cabangTujuan = cabangPeminta,
                ruanganTujuan = "Gudang Stok",
                jenis = jenisApi,
                jenisPengajuan = jenisApi,
                keterangan = keteranganFinal,
                fileName = selectedAttachment?.fileName,
                fileBase64 = selectedAttachment?.base64Data
            )

            ApiClient.instance.submitPengajuan(requestBody).enqueue(object : Callback<PengajuanSubmitResponse> {
                override fun onResponse(
                    call: Call<PengajuanSubmitResponse>,
                    response: Response<PengajuanSubmitResponse>
                ) {
                    isSubmitting = false
                    val body = response.body()
                    val isOk = response.isSuccessful && body != null && (body.status == "success" || body.success == true)

                    if (isOk) {
                        val savedItem = PengajuanLocalStore.saveSubmission(
                            context = this@DataStokActivity,
                            serverItem = body.data,
                            userId = if (currentUserId > 0) currentUserId else null,
                            userName = currentUserName,
                            dataStokId = item.id,
                            kodeAset = kodeStok,
                            namaAset = item.namaBarang ?: "Barang Stok",
                            kategori = "Data Stok",
                            unitJumlah = totalBaseQty,
                            satuan = selectedOpt.baseSatuan,
                            nilaiEstimasi = null,
                            lokasi = "Gudang Data Stok",
                            cabangAsal = cabangPeminta,
                            ruanganAsal = "Gudang Stok",
                            cabangTujuan = cabangPeminta,
                            ruanganTujuan = "Gudang Stok",
                            jenisPengajuan = jenisApi,
                            keterangan = keteranganFinal,
                            fileName = selectedAttachment?.fileName,
                            localFileUri = selectedAttachment?.uri?.toString()
                        )

                        dialog.dismiss()
                        loadDataStok(showLoadingIndicator = false)

                        val infoSatuanPinjam = if (selectedOpt.multiplier > 1) {
                            "$inputQty ${selectedOpt.shortLabel} (setara ${numberFormat.format(totalBaseQty)} ${selectedOpt.baseSatuan})"
                        } else {
                            "${numberFormat.format(totalBaseQty)} ${selectedOpt.baseSatuan}"
                        }

                        AlertDialog.Builder(this@DataStokActivity)
                            .setTitle("✅ Pengajuan Permintaan Terkirim")
                            .setMessage(
                                "Nomor Pengajuan: ${savedItem.nomorPengajuan ?: "-"}\n" +
                                "Jenis: Pengajuan Permintaan (Data Stok)\n" +
                                "Cabang: $cabangPeminta\n" +
                                "Barang: ${item.namaBarang ?: "-"} ($kodeStok)\n" +
                                "Jumlah: $infoSatuanPinjam\n" +
                                "Lampiran File: ${selectedAttachment?.fileName ?: "Tidak ada (Opsional)"}\n" +
                                "Keterangan: ${rawDeskripsi.ifEmpty { "-" }}\n\n" +
                                "Pengajuan ini telah masuk ke halaman Pengajuan Admin di Web dan menunggu persetujuan (ACC)."
                            )
                            .setPositiveButton("Lihat Riwayat") { _, _ ->
                                startActivity(Intent(this@DataStokActivity, HistoryActivity::class.java).apply {
                                    putExtra("USER_NAME", currentUserName)
                                    putExtra("USER_EMAIL", currentUserEmail)
                                    putExtra("USER_ROLE", currentUserRole)
                                    putExtra("USER_ID", currentUserId)
                                    putExtra("USER_CABANG_ID", currentUserCabangId)
                                    putExtra("USER_CABANG_NAME", currentUserCabangName)
                                })
                            }
                            .setNegativeButton("Selesai", null)
                            .show()
                    } else {
                        btnSubmit.isEnabled = true
                        btnSubmit.text = "Ajukan Langsung"
                        btnTambahKeDaftar.isEnabled = true
                        btnBatal.isEnabled = true
                        spinnerSatuan.isEnabled = true
                        etJumlah.isEnabled = true
                        btnKamera.isEnabled = true
                        btnPilihFile.isEnabled = true
                        btnHapusFile.isEnabled = true
                        etDeskripsi.isEnabled = true

                        val fallback = "Gagal mengirim pengajuan stok (HTTP ${response.code()})."
                        val errMsg = body?.message?.takeIf { it.isNotBlank() }
                            ?: ApiClient.extractErrorMessage(response, fallback)
                        Toast.makeText(this@DataStokActivity, "❌ $errMsg", Toast.LENGTH_LONG).show()
                    }
                }

                override fun onFailure(call: Call<PengajuanSubmitResponse>, t: Throwable) {
                    isSubmitting = false
                    btnSubmit.isEnabled = true
                    btnSubmit.text = "Ajukan Langsung"
                    btnTambahKeDaftar.isEnabled = true
                    btnBatal.isEnabled = true
                    spinnerSatuan.isEnabled = true
                    etJumlah.isEnabled = true
                    btnKamera.isEnabled = true
                    btnPilihFile.isEnabled = true
                    btnHapusFile.isEnabled = true
                    etDeskripsi.isEnabled = true

                    Toast.makeText(
                        this@DataStokActivity,
                        "❌ Koneksi ke server gagal: ${t.localizedMessage}",
                        Toast.LENGTH_LONG
                    ).show()
                }
            })
        }

        validateAndRefreshPreview()
        dialog.show()
        dialog.window?.setLayout(
            (resources.displayMetrics.widthPixels * 0.94).toInt(),
            ViewGroup.LayoutParams.WRAP_CONTENT
        )
    }

    /**
     * Menampilkan dialog Ringkasan Daftar Ajuan (Multi-Item) sehingga user cabang
     * dapat mengajukan beberapa jenis barang sekaligus dalam 1 kali kirim.
     */
    private fun showCartCheckoutDialog() {
        if (stokCartMap.isEmpty()) {
            Toast.makeText(this, "Pilih minimal 1 barang stok terlebih dahulu.", Toast.LENGTH_SHORT).show()
            return
        }
        resolveActiveUserAccount()

        val view = LayoutInflater.from(this).inflate(R.layout.dialog_cart_pengajuan_stok, null)
        val dialog = AlertDialog.Builder(this)
            .setView(view)
            .setCancelable(false)
            .create()

        dialog.window?.setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))
        dialog.window?.setSoftInputMode(WindowManager.LayoutParams.SOFT_INPUT_ADJUST_RESIZE)

        val btnClose = view.findViewById<TextView>(R.id.btnCloseCartDialog)
        val tvItemsHeader = view.findViewById<TextView>(R.id.tvCartItemsHeader)
        val btnKosongkan = view.findViewById<TextView>(R.id.btnCartKosongkan)
        val layoutItemsContainer = view.findViewById<LinearLayout>(R.id.layoutCartItemsContainer)
        val btnTambahBarangLain = view.findViewById<Button>(R.id.btnCartTambahBarangLain)
        val etNamaPemohon = view.findViewById<EditText>(R.id.etCartNamaPemohon)
        val spinnerCabang = view.findViewById<Spinner>(R.id.spinnerCartCabang)
        val tvCartCabangHint = view.findViewById<TextView>(R.id.tvCartCabangHint)
        val tvSelectedFileName = view.findViewById<TextView>(R.id.tvCartSelectedFileName)
        val tvSelectedFileInfo = view.findViewById<TextView>(R.id.tvCartSelectedFileInfo)
        val btnKamera = view.findViewById<Button>(R.id.btnCartKamera)
        val btnPilihFile = view.findViewById<Button>(R.id.btnCartPilihFile)
        val layoutFileActions = view.findViewById<LinearLayout>(R.id.layoutCartFileActions)
        val btnLihatFile = view.findViewById<Button>(R.id.btnCartLihatFile)
        val btnHapusFile = view.findViewById<Button>(R.id.btnCartHapusFile)
        val etDeskripsiUmum = view.findViewById<EditText>(R.id.etCartDeskripsiUmum)
        val btnTutup = view.findViewById<Button>(R.id.btnCartTutup)
        val btnSubmitAll = view.findViewById<Button>(R.id.btnCartSubmitAll)

        val lockedUserBranch = currentUserCabangName.takeIf { it.isNotBlank() }
        etNamaPemohon.setText(lockedUserBranch ?: currentUserName)

        val branchList = if (lockedUserBranch != null) {
            listOf(lockedUserBranch)
        } else if (availableBranches.isNotEmpty()) {
            availableBranches.toList()
        } else {
            listOf("Head Office")
        }
        val branchAdapter = ArrayAdapter(
            this,
            android.R.layout.simple_spinner_item,
            branchList
        ).also {
            it.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        }
        spinnerCabang.adapter = branchAdapter
        if (lockedUserBranch != null) {
            spinnerCabang.isEnabled = false
            tvCartCabangHint?.text = "✓ Permintaan dipatenkan otomatis atas nama $lockedUserBranch"
        } else {
            spinnerCabang.isEnabled = true
            tvCartCabangHint?.text = "✓ Permintaan dipatenkan dengan cabang (tanpa pilihan pemohon)"
        }

        var selectedAttachment: SelectedAttachment? = null
        var isSubmitting = false

        val applySelectedFileUi: (SelectedAttachment?) -> Unit = { att ->
            selectedAttachment = att
            if (att != null) {
                tvSelectedFileName.text = att.fileName
                tvSelectedFileInfo.text = "Ukuran: ${att.fileSizeStr} • Berlaku untuk semua barang"
                tvSelectedFileInfo.setTextColor(Color.parseColor("#2E7D32"))
                btnPilihFile.text = "📁 Ganti File"
                layoutFileActions.visibility = View.VISIBLE
            } else {
                tvSelectedFileName.text = "Belum ada file dipilih (Opsional)"
                tvSelectedFileInfo.text = "Foto otomatis dikompresi • Berlaku untuk semua barang"
                tvSelectedFileInfo.setTextColor(Color.parseColor("#64748B"))
                btnPilihFile.text = "📁 Pilih File"
                layoutFileActions.visibility = View.GONE
            }
        }

        val triggerPickFile = {
            if (!isSubmitting) {
                onFilePickedForDialog = { att -> applySelectedFileUi(att) }
                pickAnyFileLauncher.launch(arrayOf("*/*"))
            }
        }
        btnKamera.setOnClickListener {
            if (!isSubmitting) {
                openCameraForDialog { att -> applySelectedFileUi(att) }
            }
        }
        btnPilihFile.setOnClickListener { triggerPickFile() }
        btnLihatFile.setOnClickListener { openSelectedFilePreview(selectedAttachment) }
        btnHapusFile.setOnClickListener {
            if (!isSubmitting) applySelectedFileUi(null)
        }

        val dp = resources.displayMetrics.density
        fun renderCartRows() {
            layoutItemsContainer.removeAllViews()
            val entries = stokCartMap.values.toList()
            tvItemsHeader.text = "Daftar Barang Dipilih (${entries.size} Jenis)"
            btnSubmitAll.text = "Kirim Semua (${entries.size} Barang)"
            btnSubmitAll.isEnabled = entries.isNotEmpty() && !isSubmitting
            btnSubmitAll.alpha = if (entries.isNotEmpty() && !isSubmitting) 1.0f else 0.5f

            if (entries.isEmpty()) {
                dialog.dismiss()
                return
            }

            entries.forEachIndexed { idx, entry ->
                val row = LinearLayout(this).apply {
                    orientation = LinearLayout.HORIZONTAL
                    gravity = android.view.Gravity.CENTER_VERTICAL
                    setBackgroundResource(R.drawable.bg_input_rounded)
                    setPadding((10 * dp).toInt(), (9 * dp).toInt(), (10 * dp).toInt(), (9 * dp).toInt())
                    layoutParams = LinearLayout.LayoutParams(
                        LinearLayout.LayoutParams.MATCH_PARENT,
                        LinearLayout.LayoutParams.WRAP_CONTENT
                    ).apply {
                        bottomMargin = (7 * dp).toInt()
                    }
                }

                val infoCol = LinearLayout(this).apply {
                    orientation = LinearLayout.VERTICAL
                    layoutParams = LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f).apply {
                        marginEnd = (8 * dp).toInt()
                    }
                }

                val tvTitle = TextView(this).apply {
                    text = "${idx + 1}. ${entry.stokItem.namaBarang ?: "Barang Stok"}"
                    setTextColor(Color.parseColor("#0F172A"))
                    textSize = 13f
                    setTypeface(null, android.graphics.Typeface.BOLD)
                }
                val tvQty = TextView(this).apply {
                    text = "Jumlah: ${entry.detailQtyLabel(numberFormat)}"
                    setTextColor(Color.parseColor("#0F766E"))
                    textSize = 11.5f
                    setTypeface(null, android.graphics.Typeface.BOLD)
                }
                infoCol.addView(tvTitle)
                infoCol.addView(tvQty)

                if (entry.itemNote.isNotBlank()) {
                    val tvNote = TextView(this).apply {
                        text = "Catatan: ${entry.itemNote}"
                        setTextColor(Color.parseColor("#64748B"))
                        textSize = 10.5f
                    }
                    infoCol.addView(tvNote)
                }

                val btnEdit = TextView(this).apply {
                    text = "Ubah"
                    setTextColor(Color.parseColor("#1C4E8F"))
                    textSize = 11.5f
                    setTypeface(null, android.graphics.Typeface.BOLD)
                    setBackgroundResource(R.drawable.bg_nik_badge)
                    setPadding((8 * dp).toInt(), (5 * dp).toInt(), (8 * dp).toInt(), (5 * dp).toInt())
                    setOnClickListener {
                        if (!isSubmitting) {
                            showFormPengajuanPermintaanStokDialog(
                                item = entry.stokItem,
                                quickCartMode = true,
                                onSavedToCart = {
                                    renderCartRows()
                                }
                            )
                        }
                    }
                }

                val btnDelete = TextView(this).apply {
                    text = "✕"
                    setTextColor(Color.parseColor("#C62828"))
                    textSize = 12f
                    setTypeface(null, android.graphics.Typeface.BOLD)
                    setBackgroundResource(R.drawable.bg_badge_red)
                    setPadding((8 * dp).toInt(), (5 * dp).toInt(), (8 * dp).toInt(), (5 * dp).toInt())
                    layoutParams = LinearLayout.LayoutParams(
                        LinearLayout.LayoutParams.WRAP_CONTENT,
                        LinearLayout.LayoutParams.WRAP_CONTENT
                    ).apply {
                        marginStart = (6 * dp).toInt()
                    }
                    setOnClickListener {
                        if (!isSubmitting) {
                            stokCartMap.remove(entry.stokItem.id)
                            refreshCartBarUi()
                            renderCartRows()
                        }
                    }
                }

                row.addView(infoCol)
                row.addView(btnEdit)
                row.addView(btnDelete)
                layoutItemsContainer.addView(row)
            }
        }

        renderCartRows()

        btnClose.setOnClickListener { if (!isSubmitting) dialog.dismiss() }
        btnTutup.setOnClickListener { if (!isSubmitting) dialog.dismiss() }
        btnTambahBarangLain.setOnClickListener { if (!isSubmitting) dialog.dismiss() }

        btnKosongkan.setOnClickListener {
            if (isSubmitting) return@setOnClickListener
            stokCartMap.clear()
            refreshCartBarUi()
            dialog.dismiss()
            Toast.makeText(this, "Daftar ajuan dikosongkan", Toast.LENGTH_SHORT).show()
        }

        btnSubmitAll.setOnClickListener {
            if (isSubmitting) return@setOnClickListener
            val entries = stokCartMap.values.toList()
            if (entries.isEmpty()) {
                Toast.makeText(this, "Belum ada barang di daftar ajuan.", Toast.LENGTH_SHORT).show()
                return@setOnClickListener
            }

            val selectedCabang = lockedUserBranch
                ?: spinnerCabang.selectedItem?.toString()?.trim()?.takeIf { it.isNotEmpty() }
                ?: "Head Office"
            val rawKetUmum = etDeskripsiUmum.text?.toString()?.trim() ?: ""
            val ketUmumFinal = rawKetUmum.ifEmpty {
                "Pengajuan permintaan ${entries.size} jenis barang stok untuk $selectedCabang"
            }

            val itemsPayload = entries.map { entry ->
                val itemKet = buildString {
                    if (entry.option.multiplier > 1) {
                        append("[Pilihan Satuan: ${entry.inputQty} ${entry.option.shortLabel} = ${entry.totalBaseQty} ${entry.option.baseSatuan}]")
                    }
                    if (entry.itemNote.isNotBlank()) {
                        if (isNotEmpty()) append(" — ")
                        append(entry.itemNote)
                    }
                }
                PengajuanStokItemPayload(
                    dataStokId = entry.stokItem.id,
                    namaBarang = entry.stokItem.namaBarang ?: "Barang Stok",
                    namaAset = entry.stokItem.namaBarang ?: "Barang Stok",
                    unitJumlah = entry.totalBaseQty,
                    satuan = entry.option.baseSatuan,
                    nilaiEstimasi = null,
                    keterangan = itemKet.ifBlank { null }
                )
            }

            val firstEntry = entries.first()
            isSubmitting = true
            btnSubmitAll.isEnabled = false
            btnSubmitAll.text = "Mengirim ${entries.size} Barang..."
            btnTutup.isEnabled = false
            btnTambahBarangLain.isEnabled = false
            spinnerCabang.isEnabled = false
            btnKamera.isEnabled = false
            btnPilihFile.isEnabled = false
            btnHapusFile.isEnabled = false
            etDeskripsiUmum.isEnabled = false

            val requestBody = PengajuanRequest(
                userId = if (currentUserId > 0) currentUserId else null,
                namaUser = selectedCabang,
                pemohon = selectedCabang,
                asetId = null,
                dataStokId = firstEntry.stokItem.id,
                kodeAset = firstEntry.kodeStok,
                namaAset = firstEntry.stokItem.namaBarang ?: "Barang Stok",
                kategori = "Data Stok",
                kategoriNama = "Data Stok",
                unitJumlah = firstEntry.totalBaseQty,
                satuan = firstEntry.option.baseSatuan,
                nilaiEstimasi = null,
                lokasi = "Gudang Data Stok",
                cabangAsal = selectedCabang,
                ruanganAsal = "Gudang Stok",
                cabangTujuan = selectedCabang,
                ruanganTujuan = "Gudang Stok",
                jenis = "permintaan",
                jenisPengajuan = "permintaan",
                keterangan = ketUmumFinal,
                fileName = selectedAttachment?.fileName,
                fileBase64 = selectedAttachment?.base64Data,
                items = itemsPayload
            )

            ApiClient.instance.submitPengajuan(requestBody).enqueue(object : Callback<PengajuanSubmitResponse> {
                override fun onResponse(
                    call: Call<PengajuanSubmitResponse>,
                    response: Response<PengajuanSubmitResponse>
                ) {
                    isSubmitting = false
                    val body = response.body()
                    val isOk = response.isSuccessful && body != null && (body.status == "success" || body.success == true)

                    if (isOk) {
                        val returnedItems = body.items?.takeIf { it.isNotEmpty() }
                            ?: listOfNotNull(body.data)

                        val savedSummaryLines = mutableListOf<String>()
                        entries.forEachIndexed { idx, entry ->
                            val srvItem = returnedItems.getOrNull(idx)
                            val saved = PengajuanLocalStore.saveSubmission(
                                context = this@DataStokActivity,
                                serverItem = srvItem,
                                userId = if (currentUserId > 0) currentUserId else null,
                                userName = currentUserName,
                                dataStokId = entry.stokItem.id,
                                kodeAset = entry.kodeStok,
                                namaAset = entry.stokItem.namaBarang ?: "Barang Stok",
                                kategori = "Data Stok",
                                unitJumlah = entry.totalBaseQty,
                                satuan = entry.option.baseSatuan,
                                nilaiEstimasi = null,
                                lokasi = "Gudang Data Stok",
                                cabangAsal = selectedCabang,
                                ruanganAsal = "Gudang Stok",
                                cabangTujuan = selectedCabang,
                                ruanganTujuan = "Gudang Stok",
                                jenisPengajuan = "permintaan",
                                keterangan = srvItem?.keterangan ?: ketUmumFinal,
                                fileName = selectedAttachment?.fileName,
                                localFileUri = selectedAttachment?.uri?.toString()
                            )
                            val noTag = saved.nomorPengajuan?.takeIf { it.isNotBlank() && it != "-" }?.let { " [$it]" } ?: ""
                            savedSummaryLines.add("• ${entry.stokItem.namaBarang ?: "Barang"} — ${entry.detailQtyLabel(numberFormat)}$noTag")
                        }

                        stokCartMap.clear()
                        refreshCartBarUi()
                        dialog.dismiss()
                        loadDataStok(showLoadingIndicator = false)

                        AlertDialog.Builder(this@DataStokActivity)
                            .setTitle("✅ ${entries.size} Barang Berhasil Diajukan")
                            .setMessage(
                                "Cabang: $selectedCabang\n" +
                                "Lampiran: ${selectedAttachment?.fileName ?: "Tidak ada (Opsional)"}\n\n" +
                                "Daftar Barang:\n" +
                                savedSummaryLines.joinToString("\n") +
                                "\n\nSemua barang telah masuk ke halaman Pengajuan Admin di Web dan menunggu ACC."
                            )
                            .setPositiveButton("Lihat Riwayat") { _, _ ->
                                startActivity(Intent(this@DataStokActivity, HistoryActivity::class.java).apply {
                                    putExtra("USER_NAME", currentUserName)
                                    putExtra("USER_EMAIL", currentUserEmail)
                                    putExtra("USER_ROLE", currentUserRole)
                                    putExtra("USER_ID", currentUserId)
                                    putExtra("USER_CABANG_ID", currentUserCabangId)
                                    putExtra("USER_CABANG_NAME", currentUserCabangName)
                                })
                            }
                            .setNegativeButton("Selesai", null)
                            .show()
                    } else {
                        btnSubmitAll.isEnabled = true
                        btnSubmitAll.text = "Kirim Semua (${entries.size} Barang)"
                        btnTutup.isEnabled = true
                        btnTambahBarangLain.isEnabled = true
                        spinnerCabang.isEnabled = lockedUserBranch == null
                        btnKamera.isEnabled = true
                        btnPilihFile.isEnabled = true
                        btnHapusFile.isEnabled = true
                        etDeskripsiUmum.isEnabled = true

                        val fallback = "Gagal mengirim pengajuan multi-item (HTTP ${response.code()})."
                        val errMsg = body?.message?.takeIf { it.isNotBlank() }
                            ?: ApiClient.extractErrorMessage(response, fallback)
                        Toast.makeText(this@DataStokActivity, "❌ $errMsg", Toast.LENGTH_LONG).show()
                    }
                }

                override fun onFailure(call: Call<PengajuanSubmitResponse>, t: Throwable) {
                    isSubmitting = false
                    btnSubmitAll.isEnabled = true
                    btnSubmitAll.text = "Kirim Semua (${entries.size} Barang)"
                    btnTutup.isEnabled = true
                    btnTambahBarangLain.isEnabled = true
                    spinnerCabang.isEnabled = lockedUserBranch == null
                    btnKamera.isEnabled = true
                    btnPilihFile.isEnabled = true
                    btnHapusFile.isEnabled = true
                    etDeskripsiUmum.isEnabled = true

                    Toast.makeText(
                        this@DataStokActivity,
                        "❌ Koneksi ke server gagal: ${t.localizedMessage}",
                        Toast.LENGTH_LONG
                    ).show()
                }
            })
        }

        dialog.show()
        dialog.window?.setLayout(
            (resources.displayMetrics.widthPixels * 0.94).toInt(),
            ViewGroup.LayoutParams.WRAP_CONTENT
        )
    }

    /**
     * Menampilkan Form Pengajuan Lainnya (diletakkan di luar Detail Stok):
     * Digunakan untuk mengajukan barang baru / barang yang belum ada di Data Stok,
     * lengkap dengan input Nama Barang, Jumlah, Satuan, Harga (Rp, opsional), dan Deskripsi (opsional).
     */
    private fun showFormPengajuanLainnyaStokDialog() {
        resolveActiveUserAccount()

        val view = LayoutInflater.from(this).inflate(R.layout.dialog_form_pengajuan_lainnya_stok, null)
        val dialog = AlertDialog.Builder(this)
            .setView(view)
            .setCancelable(false)
            .create()

        dialog.window?.setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))
        dialog.window?.setSoftInputMode(WindowManager.LayoutParams.SOFT_INPUT_ADJUST_RESIZE)

        val btnClose = view.findViewById<TextView>(R.id.btnCloseFormLainnyaStok)
        val etNamaPemohon = view.findViewById<EditText>(R.id.etLainnyaNamaPemohon)
        val etNamaBarang = view.findViewById<EditText>(R.id.etLainnyaNamaBarang)
        val btnMinus = view.findViewById<Button>(R.id.btnMinusLainnyaJumlah)
        val etJumlah = view.findViewById<EditText>(R.id.etLainnyaJumlah)
        val btnPlus = view.findViewById<Button>(R.id.btnPlusLainnyaJumlah)
        val spinnerSatuan = view.findViewById<Spinner>(R.id.spinnerLainnyaSatuan)
        val etHarga = view.findViewById<EditText>(R.id.etLainnyaHarga)
        val tvFormatHarga = view.findViewById<TextView>(R.id.tvLainnyaFormatHarga)
        val btnTambahManualKeDaftar = view.findViewById<Button>(R.id.btnLainnyaTambahKeDaftar)
        val layoutLainnyaCartBox = view.findViewById<LinearLayout>(R.id.layoutLainnyaCartBox)
        val tvLainnyaCartHeader = view.findViewById<TextView>(R.id.tvLainnyaCartHeader)
        val layoutLainnyaCartItems = view.findViewById<LinearLayout>(R.id.layoutLainnyaCartItems)
        val tvSelectedFileName = view.findViewById<TextView>(R.id.tvSelectedFileNameLainnya)
        val tvSelectedFileInfo = view.findViewById<TextView>(R.id.tvSelectedFileInfoLainnya)
        val btnKamera = view.findViewById<Button>(R.id.btnKameraLainnya)
        val btnPilihFile = view.findViewById<Button>(R.id.btnPilihFileLainnya)
        val layoutFileActions = view.findViewById<LinearLayout>(R.id.layoutFileActionsLainnya)
        val btnLihatFile = view.findViewById<Button>(R.id.btnLihatFileLainnya)
        val btnHapusFile = view.findViewById<Button>(R.id.btnHapusFileLainnya)
        val etDeskripsi = view.findViewById<EditText>(R.id.etLainnyaDeskripsi)
        val btnBatal = view.findViewById<Button>(R.id.btnBatalLainnyaStok)
        val btnSubmit = view.findViewById<Button>(R.id.btnSubmitLainnyaStok)

        val manualItemsList = mutableListOf<LainnyaManualEntry>()
        var selectedAttachment: SelectedAttachment? = null
        var isSubmitting = false

        val dp = resources.displayMetrics.density
        fun renderManualCartList() {
            layoutLainnyaCartItems.removeAllViews()
            if (manualItemsList.isEmpty()) {
                layoutLainnyaCartBox.visibility = View.GONE
                btnSubmit.text = "Ajukan Lainnya"
                return
            }
            layoutLainnyaCartBox.visibility = View.VISIBLE
            tvLainnyaCartHeader.text = "📦 Daftar Barang Akan Diajukan (${manualItemsList.size} Jenis)"
            btnSubmit.text = "Ajukan Semua (${manualItemsList.size} Barang)"

            manualItemsList.forEachIndexed { idx, entry ->
                val row = LinearLayout(this).apply {
                    orientation = LinearLayout.HORIZONTAL
                    gravity = android.view.Gravity.CENTER_VERTICAL
                    setPadding(0, (4 * dp).toInt(), 0, (4 * dp).toInt())
                }
                val hargaPart = if (entry.hargaLong > 0L) " • Rp ${numberFormat.format(entry.hargaLong)}" else ""
                val tvInfo = TextView(this).apply {
                    text = "${idx + 1}. ${entry.namaBarang} (${numberFormat.format(entry.qty)} ${entry.satuan}$hargaPart)"
                    setTextColor(Color.parseColor("#0F172A"))
                    textSize = 12f
                    layoutParams = LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f).apply {
                        marginEnd = (6 * dp).toInt()
                    }
                }
                val btnDel = TextView(this).apply {
                    text = "✕"
                    setTextColor(Color.parseColor("#C62828"))
                    textSize = 11.5f
                    setTypeface(null, android.graphics.Typeface.BOLD)
                    setBackgroundResource(R.drawable.bg_badge_red)
                    setPadding((7 * dp).toInt(), (3 * dp).toInt(), (7 * dp).toInt(), (3 * dp).toInt())
                    setOnClickListener {
                        if (!isSubmitting && idx in manualItemsList.indices) {
                            manualItemsList.removeAt(idx)
                            renderManualCartList()
                        }
                    }
                }
                row.addView(tvInfo)
                row.addView(btnDel)
                layoutLainnyaCartItems.addView(row)
            }
        }

        val applySelectedFileUi: (SelectedAttachment?) -> Unit = { att ->
            selectedAttachment = att
            if (att != null) {
                tvSelectedFileName.text = att.fileName
                tvSelectedFileInfo.text = "Ukuran: ${att.fileSizeStr} • Siap dilampirkan"
                tvSelectedFileInfo.setTextColor(Color.parseColor("#047857"))
                btnPilihFile.text = "📁 Ganti File"
                layoutFileActions.visibility = View.VISIBLE
            } else {
                tvSelectedFileName.text = "Belum ada file dipilih (Opsional)"
                tvSelectedFileInfo.text = "Foto otomatis dikompresi • Mendukung Kamera, Galeri, PDF & Office"
                tvSelectedFileInfo.setTextColor(Color.parseColor("#64748B"))
                btnPilihFile.text = "📁 Pilih File"
                layoutFileActions.visibility = View.GONE
            }
        }

        val triggerPickFile = {
            if (!isSubmitting) {
                onFilePickedForDialog = { att ->
                    applySelectedFileUi(att)
                }
                pickAnyFileLauncher.launch(arrayOf("*/*"))
            }
        }
        btnKamera.setOnClickListener {
            if (!isSubmitting) {
                openCameraForDialog { att -> applySelectedFileUi(att) }
            }
        }
        btnPilihFile.setOnClickListener { triggerPickFile() }
        btnLihatFile.setOnClickListener { openSelectedFilePreview(selectedAttachment) }
        btnHapusFile.setOnClickListener {
            if (!isSubmitting) {
                applySelectedFileUi(null)
            }
        }

        // 1. Pengajuan dipatenkan atas nama cabang akun yang login
        val cabangPemintaLainnya = resolveEffectiveBranchForStok()
        etNamaPemohon.setText(cabangPemintaLainnya)

        // 2. Pilihan satuan barang
        val daftarSatuan = listOf(
            "Pcs",
            "Buah",
            "Unit",
            "Roll",
            "Slop",
            "Dus",
            "Rim",
            "Pack",
            "Ball",
            "Botol",
            "Kg",
            "Kilo",
            "Ikat",
            "Biji",
            "Set"
        )
        val satuanAdapter = ArrayAdapter(
            this,
            android.R.layout.simple_spinner_item,
            daftarSatuan
        ).also {
            it.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        }
        spinnerSatuan.adapter = satuanAdapter

        val updatePreviewHarga = {
            val rawHarga = etHarga.text?.toString()?.replace("[^0-9]".toRegex(), "") ?: ""
            val hargaVal = rawHarga.toLongOrNull() ?: 0L
            val qtyVal = (etJumlah.text?.toString()?.trim()?.toIntOrNull() ?: 1).coerceAtLeast(1)
            if (hargaVal > 0L) {
                tvFormatHarga.text = "Nominal Harga: Rp ${numberFormat.format(hargaVal)} (Untuk $qtyVal ${spinnerSatuan.selectedItem ?: "Unit"})"
                tvFormatHarga.setTextColor(Color.parseColor("#047857"))
            } else {
                tvFormatHarga.text = "Opsional • Kosongkan jika harga belum diketahui"
                tvFormatHarga.setTextColor(Color.parseColor("#64748B"))
            }
        }

        etHarga.addTextChangedListener(object : TextWatcher {
            override fun beforeTextChanged(s: CharSequence?, start: Int, count: Int, after: Int) {}
            override fun onTextChanged(s: CharSequence?, start: Int, before: Int, count: Int) {
                updatePreviewHarga()
            }
            override fun afterTextChanged(s: Editable?) {}
        })

        etJumlah.addTextChangedListener(object : TextWatcher {
            override fun beforeTextChanged(s: CharSequence?, start: Int, count: Int, after: Int) {}
            override fun onTextChanged(s: CharSequence?, start: Int, before: Int, count: Int) {
                updatePreviewHarga()
            }
            override fun afterTextChanged(s: Editable?) {}
        })

        spinnerSatuan.onItemSelectedListener = object : AdapterView.OnItemSelectedListener {
            override fun onItemSelected(parent: AdapterView<*>?, v: View?, position: Int, id: Long) {
                updatePreviewHarga()
            }
            override fun onNothingSelected(parent: AdapterView<*>?) {
                updatePreviewHarga()
            }
        }

        btnMinus.setOnClickListener {
            if (isSubmitting) return@setOnClickListener
            val current = etJumlah.text?.toString()?.trim()?.toIntOrNull() ?: 1
            val next = maxOf(1, current - 1)
            etJumlah.setText(next.toString())
            etJumlah.setSelection(etJumlah.text.length)
        }

        btnPlus.setOnClickListener {
            if (isSubmitting) return@setOnClickListener
            val current = etJumlah.text?.toString()?.trim()?.toIntOrNull() ?: 0
            val next = current + 1
            etJumlah.setText(next.toString())
            etJumlah.setSelection(etJumlah.text.length)
        }

        btnTambahManualKeDaftar.setOnClickListener {
            if (isSubmitting) return@setOnClickListener
            val nm = etNamaBarang.text?.toString()?.trim() ?: ""
            if (nm.isEmpty()) {
                etNamaBarang.error = "Isi nama barang dulu"
                etNamaBarang.requestFocus()
                return@setOnClickListener
            }
            val q = etJumlah.text?.toString()?.trim()?.toIntOrNull() ?: 0
            if (q <= 0) {
                etJumlah.error = "Minimal 1"
                etJumlah.requestFocus()
                return@setOnClickListener
            }
            val sat = spinnerSatuan.selectedItem?.toString()?.trim()?.takeIf { it.isNotEmpty() } ?: "Unit"
            val rawH = etHarga.text?.toString()?.replace("[^0-9]".toRegex(), "") ?: ""
            val hLong = rawH.toLongOrNull() ?: 0L

            manualItemsList.add(LainnyaManualEntry(nm, q, sat, hLong))
            etNamaBarang.setText("")
            etJumlah.setText("1")
            etHarga.setText("")
            etNamaBarang.error = null
            renderManualCartList()
            updatePreviewHarga()
            etNamaBarang.requestFocus()
            Toast.makeText(this, "✓ \"$nm\" ditambahkan ke daftar (${manualItemsList.size} barang)", Toast.LENGTH_SHORT).show()
        }

        btnClose.setOnClickListener {
            if (!isSubmitting) dialog.dismiss()
        }
        btnBatal.setOnClickListener {
            if (!isSubmitting) dialog.dismiss()
        }

        btnSubmit.setOnClickListener {
            if (isSubmitting) return@setOnClickListener

            val pendingNama = etNamaBarang.text?.toString()?.trim() ?: ""
            val finalEntries = manualItemsList.toMutableList()
            if (pendingNama.isNotEmpty()) {
                val q = etJumlah.text?.toString()?.trim()?.toIntOrNull() ?: 0
                if (q <= 0) {
                    etJumlah.error = "Minimal 1"
                    etJumlah.requestFocus()
                    Toast.makeText(this, "Jumlah barang minimal 1!", Toast.LENGTH_SHORT).show()
                    return@setOnClickListener
                }
                val sat = spinnerSatuan.selectedItem?.toString()?.trim()?.takeIf { it.isNotEmpty() } ?: "Unit"
                val rawH = etHarga.text?.toString()?.replace("[^0-9]".toRegex(), "") ?: ""
                val hLong = rawH.toLongOrNull() ?: 0L
                finalEntries.add(LainnyaManualEntry(pendingNama, q, sat, hLong))
            }

            if (finalEntries.isEmpty()) {
                etNamaBarang.error = "Nama barang wajib diisi"
                etNamaBarang.requestFocus()
                Toast.makeText(this, "Silakan isi nama barang yang ingin diajukan!", Toast.LENGTH_SHORT).show()
                return@setOnClickListener
            }

            val rawDeskripsi = etDeskripsi.text?.toString()?.trim() ?: ""
            val kodeStokBaru = "STK-BARU"
            val jenisApi = "lainnya_stok"
            val isBatch = finalEntries.size > 1
            val firstEntry = finalEntries.first()

            val firstHargaFormatted = if (firstEntry.hargaLong > 0L) "Rp ${numberFormat.format(firstEntry.hargaLong)}" else null
            val keteranganFinal = buildString {
                if (!isBatch) {
                    if (firstHargaFormatted != null) {
                        append("[Barang Baru di Luar Stok • Harga: $firstHargaFormatted]")
                    } else {
                        append("[Barang Baru di Luar Stok]")
                    }
                    if (rawDeskripsi.isNotEmpty()) {
                        append(" — ")
                        append(rawDeskripsi)
                    }
                } else {
                    append(rawDeskripsi.ifEmpty { "Pengajuan ${finalEntries.size} barang baru di luar stok untuk $cabangPemintaLainnya" })
                }
            }

            val batchItemsPayload = if (isBatch) {
                finalEntries.map { entry ->
                    val hFmt = if (entry.hargaLong > 0L) " • Harga: Rp ${numberFormat.format(entry.hargaLong)}" else ""
                    PengajuanStokItemPayload(
                        dataStokId = null,
                        namaBarang = entry.namaBarang,
                        namaAset = entry.namaBarang,
                        unitJumlah = entry.qty,
                        satuan = entry.satuan,
                        nilaiEstimasi = if (entry.hargaLong > 0L) entry.hargaLong.toDouble() else null,
                        keterangan = "[Barang Baru di Luar Stok$hFmt]"
                    )
                }
            } else {
                null
            }

            isSubmitting = true
            btnSubmit.isEnabled = false
            btnSubmit.text = "Mengirim..."
            btnTambahManualKeDaftar.isEnabled = false
            btnBatal.isEnabled = false
            etNamaBarang.isEnabled = false
            etJumlah.isEnabled = false
            spinnerSatuan.isEnabled = false
            etHarga.isEnabled = false
            btnKamera.isEnabled = false
            btnPilihFile.isEnabled = false
            btnHapusFile.isEnabled = false
            etDeskripsi.isEnabled = false

            val requestBody = PengajuanRequest(
                userId = if (currentUserId > 0) currentUserId else null,
                namaUser = cabangPemintaLainnya,
                pemohon = cabangPemintaLainnya,
                asetId = null,
                dataStokId = null,
                kodeAset = kodeStokBaru,
                namaAset = firstEntry.namaBarang,
                kategori = "Data Stok (Barang Baru)",
                kategoriNama = "Data Stok (Barang Baru)",
                unitJumlah = firstEntry.qty,
                satuan = firstEntry.satuan,
                nilaiEstimasi = if (firstEntry.hargaLong > 0L) firstEntry.hargaLong.toDouble() else null,
                lokasi = "Pengajuan Barang Baru",
                cabangAsal = cabangPemintaLainnya,
                ruanganAsal = "Gudang Stok",
                cabangTujuan = cabangPemintaLainnya,
                ruanganTujuan = "Gudang Stok",
                jenis = jenisApi,
                jenisPengajuan = jenisApi,
                keterangan = keteranganFinal,
                fileName = selectedAttachment?.fileName,
                fileBase64 = selectedAttachment?.base64Data,
                items = batchItemsPayload
            )

            ApiClient.instance.submitPengajuan(requestBody).enqueue(object : Callback<PengajuanSubmitResponse> {
                override fun onResponse(
                    call: Call<PengajuanSubmitResponse>,
                    response: Response<PengajuanSubmitResponse>
                ) {
                    isSubmitting = false
                    val body = response.body()
                    val isOk = response.isSuccessful && body != null && (body.status == "success" || body.success == true)

                    if (isOk) {
                        val returnedItems = body.items?.takeIf { it.isNotEmpty() }
                            ?: listOfNotNull(body.data)

                        val summaryLines = mutableListOf<String>()
                        finalEntries.forEachIndexed { idx, entry ->
                            val srvItem = returnedItems.getOrNull(idx)
                            val savedItem = PengajuanLocalStore.saveSubmission(
                                context = this@DataStokActivity,
                                serverItem = srvItem,
                                userId = if (currentUserId > 0) currentUserId else null,
                                userName = currentUserName,
                                dataStokId = null,
                                kodeAset = kodeStokBaru,
                                namaAset = entry.namaBarang,
                                kategori = "Data Stok (Barang Baru)",
                                unitJumlah = entry.qty,
                                satuan = entry.satuan,
                                nilaiEstimasi = if (entry.hargaLong > 0L) entry.hargaLong.toDouble() else null,
                                lokasi = "Pengajuan Barang Baru",
                                cabangAsal = cabangPemintaLainnya,
                                ruanganAsal = "Gudang Stok",
                                cabangTujuan = cabangPemintaLainnya,
                                ruanganTujuan = "Gudang Stok",
                                jenisPengajuan = jenisApi,
                                keterangan = srvItem?.keterangan ?: keteranganFinal,
                                fileName = selectedAttachment?.fileName,
                                localFileUri = selectedAttachment?.uri?.toString()
                            )
                            val noTag = savedItem.nomorPengajuan?.takeIf { it.isNotBlank() && it != "-" }?.let { " [$it]" } ?: ""
                            summaryLines.add("• ${entry.namaBarang} — ${numberFormat.format(entry.qty)} ${entry.satuan}$noTag")
                        }

                        dialog.dismiss()
                        loadDataStok(showLoadingIndicator = false)

                        val titleText = if (isBatch) {
                            "✅ ${finalEntries.size} Barang Lainnya Terkirim"
                        } else {
                            "✅ Pengajuan Lainnya Terkirim"
                        }

                        AlertDialog.Builder(this@DataStokActivity)
                            .setTitle(titleText)
                            .setMessage(
                                "Jenis: Pengajuan Lainnya (Data Stok)\n" +
                                "Cabang: $cabangPemintaLainnya\n" +
                                "Lampiran File: ${selectedAttachment?.fileName ?: "Tidak ada (Opsional)"}\n" +
                                "Keterangan: ${rawDeskripsi.ifEmpty { "-" }}\n\n" +
                                "Barang Diajukan:\n" +
                                summaryLines.joinToString("\n") +
                                "\n\nPengajuan ini telah masuk ke halaman Pengajuan Admin di Web (tab Pengajuan Lainnya Data Stok)."
                            )
                            .setPositiveButton("Lihat Riwayat") { _, _ ->
                                startActivity(Intent(this@DataStokActivity, HistoryActivity::class.java).apply {
                                    putExtra("USER_NAME", currentUserName)
                                    putExtra("USER_EMAIL", currentUserEmail)
                                    putExtra("USER_ROLE", currentUserRole)
                                    putExtra("USER_ID", currentUserId)
                                    putExtra("USER_CABANG_ID", currentUserCabangId)
                                    putExtra("USER_CABANG_NAME", currentUserCabangName)
                                })
                            }
                            .setNegativeButton("Selesai", null)
                            .show()
                    } else {
                        btnSubmit.isEnabled = true
                        btnSubmit.text = if (manualItemsList.isNotEmpty()) "Ajukan Semua (${manualItemsList.size} Barang)" else "Ajukan Lainnya"
                        btnTambahManualKeDaftar.isEnabled = true
                        btnBatal.isEnabled = true
                        etNamaBarang.isEnabled = true
                        etJumlah.isEnabled = true
                        spinnerSatuan.isEnabled = true
                        etHarga.isEnabled = true
                        btnKamera.isEnabled = true
                        btnPilihFile.isEnabled = true
                        btnHapusFile.isEnabled = true
                        etDeskripsi.isEnabled = true

                        val fallback = "Gagal mengirim pengajuan lainnya (HTTP ${response.code()})."
                        val errMsg = body?.message?.takeIf { it.isNotBlank() }
                            ?: ApiClient.extractErrorMessage(response, fallback)
                        Toast.makeText(this@DataStokActivity, "❌ $errMsg", Toast.LENGTH_LONG).show()
                    }
                }

                override fun onFailure(call: Call<PengajuanSubmitResponse>, t: Throwable) {
                    isSubmitting = false
                    btnSubmit.isEnabled = true
                    btnSubmit.text = if (manualItemsList.isNotEmpty()) "Ajukan Semua (${manualItemsList.size} Barang)" else "Ajukan Lainnya"
                    btnTambahManualKeDaftar.isEnabled = true
                    btnBatal.isEnabled = true
                    etNamaBarang.isEnabled = true
                    etJumlah.isEnabled = true
                    spinnerSatuan.isEnabled = true
                    etHarga.isEnabled = true
                    btnKamera.isEnabled = true
                    btnPilihFile.isEnabled = true
                    btnHapusFile.isEnabled = true
                    etDeskripsi.isEnabled = true

                    Toast.makeText(
                        this@DataStokActivity,
                        "❌ Koneksi ke server gagal: ${t.localizedMessage}",
                        Toast.LENGTH_LONG
                    ).show()
                }
            })
        }

        updatePreviewHarga()
        dialog.show()
        dialog.window?.setLayout(
            (resources.displayMetrics.widthPixels * 0.94).toInt(),
            ViewGroup.LayoutParams.WRAP_CONTENT
        )
    }

    private fun openSelectedFilePreview(attachment: SelectedAttachment?) {
        if (attachment == null) {
            Toast.makeText(this, "Belum ada file yang dipilih", Toast.LENGTH_SHORT).show()
            return
        }

        val uri = attachment.uri
        val mime = attachment.mimeType.ifBlank { contentResolver.getType(uri) ?: "*/*" }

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
                            .setTitle(attachment.fileName)
                            .setView(iv)
                            .setPositiveButton("Tutup", null)
                            .setNeutralButton("Buka di Aplikasi Lain") { _, _ ->
                                launchExternalViewer(uri, mime, attachment.fileName)
                            }
                            .show()
                        return
                    }
                }
            } catch (_: Exception) {}
        }

        launchExternalViewer(uri, mime, attachment.fileName)
    }

    private fun launchExternalViewer(uri: Uri, mime: String, fileName: String) {
        try {
            val viewIntent = Intent(Intent.ACTION_VIEW).apply {
                setDataAndType(uri, mime)
                addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
            }
            startActivity(Intent.createChooser(viewIntent, "Lihat File: $fileName"))
        } catch (_: Exception) {
            Toast.makeText(
                this,
                "File \"$fileName\" siap dilampirkan (Tidak ada aplikasi pembuka format ini di perangkat).",
                Toast.LENGTH_LONG
            ).show()
        }
    }
}
