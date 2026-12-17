package com.example.aplikasi_inventaris_dmk

import android.content.Intent
import android.graphics.Color
import android.os.Bundle
import android.text.Editable
import android.text.TextWatcher
import android.view.View
import android.widget.Button
import android.widget.EditText
import android.widget.ImageView
import android.widget.LinearLayout
import android.widget.ProgressBar
import android.widget.RadioButton
import android.widget.RadioGroup
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.cardview.widget.CardView
import androidx.recyclerview.widget.GridLayoutManager
import androidx.recyclerview.widget.RecyclerView
import com.example.aplikasi_inventaris_dmk.network.ApiClient
import com.example.aplikasi_inventaris_dmk.network.AssetItem
import com.example.aplikasi_inventaris_dmk.network.BranchItem
import com.example.aplikasi_inventaris_dmk.network.BranchListResponse
import com.example.aplikasi_inventaris_dmk.network.CategoryItem
import com.example.aplikasi_inventaris_dmk.network.CategoryListResponse
import com.example.aplikasi_inventaris_dmk.network.InventoryListResponse
import com.example.aplikasi_inventaris_dmk.network.PengajuanLocalStore
import com.example.aplikasi_inventaris_dmk.notification.PengajuanNotificationService
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response

class InventoryActivity : AppCompatActivity() {

    private lateinit var rvInventory: RecyclerView
    private lateinit var progressBarLoading: ProgressBar
    private lateinit var layoutEmptyState: LinearLayout
    private lateinit var tvEmptyMessage: TextView
    private lateinit var btnRetry: Button
    private lateinit var tvTotalItems: TextView
    private lateinit var tvActiveFilter: TextView
    private lateinit var tvFilterLabel: TextView
    private lateinit var adapter: InventoryAdapter

    private var allItems: List<AssetItem> = emptyList()
    private var currentSearch = ""

    // Filter aktif
    private var selectedKategoriId: Int? = null
    private var selectedKategoriName: String? = null
    private var selectedNamaAset: String? = null
    private var selectedCabangId: Int? = null
    private var selectedCabangName: String? = null
    private var onlyUnusedFilter: Boolean = false
    private var isUnusedSectionExpanded: Boolean = false

    // Cabang milik akun yang sedang login (membatasi grid aset di bawah Aset Tidak Terpakai)
    private var userCabangId: Int? = null
    private var userCabangName: String? = null

    // Master data dari database sebagai default
    private val defaultKategoris = listOf(
        CategoryItem(0, "Alat Kantor", "H"),
        CategoryItem(0, "Alat Logistik", "F"),
        CategoryItem(0, "Alat Rumah Tangga", "E"),
        CategoryItem(0, "Dekorasi", "G"),
        CategoryItem(0, "Elektronik", "C"),
        CategoryItem(0, "Furniture", "B"),
        CategoryItem(0, "Kendaraan Operasional", "D"),
        CategoryItem(0, "Tanah dan Bangunan", "A")
    )

    private val defaultCabangs = listOf(
        BranchItem(0, "Head Office"),
        BranchItem(0, "Bali"),
        BranchItem(0, "Batu"),
        BranchItem(0, "Juanda"),
        BranchItem(0, "Kediri"),
        BranchItem(0, "KOE"),
        BranchItem(0, "Labuan Bajo"),
        BranchItem(0, "Perak"),
        BranchItem(0, "Semarang"),
        BranchItem(0, "Solo"),
        BranchItem(0, "Tower"),
        BranchItem(0, "YIA"),
        BranchItem(0, "Yogyakarta")
    )

    // Data untuk dialog
    private var kategoris: List<CategoryItem> = defaultKategoris
    private var cabangs: List<BranchItem> = defaultCabangs
    private var hasApiCategories = false
    private var hasApiBranches = false
    private var activeUserName: String = "User"
    private var activeUserEmail: String = ""
    private var activeUserRole: String = "Staff"
    private var hasExplicitServerBranch: Boolean = false

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_inventory)

        val savedSession = PengajuanLocalStore.getActiveSession(this)
        val userName  = intent.getStringExtra("USER_NAME")?.takeIf { it.isNotBlank() } ?: savedSession?.userName ?: "User"
        val userEmail = intent.getStringExtra("USER_EMAIL")?.takeIf { it.isNotBlank() } ?: savedSession?.userEmail ?: ""
        val userRole  = intent.getStringExtra("USER_ROLE")?.takeIf { it.isNotBlank() } ?: savedSession?.userRole ?: "Staff"
        val userId    = intent.getIntExtra("USER_ID", 0).takeIf { it > 0 } ?: savedSession?.userId ?: 0
        activeUserName = userName
        activeUserEmail = userEmail
        activeUserRole = userRole

        userCabangId = intent.getIntExtra("USER_CABANG_ID", 0).takeIf { it > 0 } ?: savedSession?.cabangId
        val rawUserCabangName = intent.getStringExtra("USER_CABANG_NAME")?.trim()?.takeIf { it.isNotBlank() }
            ?: savedSession?.cabangName
        hasExplicitServerBranch = (userCabangId != null && userCabangId!! > 0) || !rawUserCabangName.isNullOrBlank()
        userCabangName = com.example.aplikasi_inventaris_dmk.network.BranchScopeHelper
            .resolveEffectiveBranchName(
                rawCabangName = rawUserCabangName,
                userName = userName,
                userEmail = userEmail,
                userRole = userRole
            )

        rvInventory        = findViewById(R.id.rvInventory)
        progressBarLoading = findViewById(R.id.progressBarLoading)
        layoutEmptyState   = findViewById(R.id.layoutEmptyState)
        tvEmptyMessage     = findViewById(R.id.tvEmptyMessage)
        btnRetry           = findViewById(R.id.btnRetry)
        tvTotalItems       = findViewById(R.id.tvTotalItems)
        tvActiveFilter     = findViewById(R.id.tvActiveFilter)
        tvFilterLabel      = findViewById(R.id.tvFilterLabel)

        adapter = InventoryAdapter(
            items = emptyList(),
            onItemClick = { item -> openDetailFromAsset(item) },
            onUnusedAssetClick = { summary -> openPengajuanAsetFromUnused(summary) },
            onToggleOnlyUnusedClick = {
                onlyUnusedFilter = !onlyUnusedFilter
                applyFilterAndSearch()
                updateFilterLabel()
            },
            onToggleExpandUnusedClick = {
                isUnusedSectionExpanded = !isUnusedSectionExpanded
                applyFilterAndSearch()
            }
        )
        val gridLayoutManager = GridLayoutManager(this, 2)
        gridLayoutManager.spanSizeLookup = object : GridLayoutManager.SpanSizeLookup() {
            override fun getSpanSize(position: Int): Int {
                return if (adapter.isHeaderPosition(position)) 2 else 1
            }
        }
        rvInventory.layoutManager = gridLayoutManager
        rvInventory.adapter = adapter

        // Navigasi (1x klik langsung berpindah tanpa menumpuk halaman)
        findViewById<LinearLayout>(R.id.btnNavHome)?.setOnClickListener {
            startActivity(Intent(this, HomeActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_CLEAR_TOP or Intent.FLAG_ACTIVITY_SINGLE_TOP
                putExtra("USER_NAME", userName); putExtra("USER_EMAIL", userEmail)
                putExtra("USER_ROLE", userRole); putExtra("USER_ID", userId)
                putExtra("USER_CABANG_ID", userCabangId ?: 0)
                putExtra("USER_CABANG_NAME", userCabangName ?: "")
            })
            finish()
        }
        findViewById<LinearLayout>(R.id.btnNavInventory)?.setOnClickListener {
            rvInventory.smoothScrollToPosition(0)
        }
        findViewById<android.view.View>(R.id.btnNavScan)?.setOnClickListener {
            startActivity(Intent(this, ScanActivity::class.java).apply {
                putExtra("USER_NAME", userName); putExtra("USER_EMAIL", userEmail)
                putExtra("USER_ROLE", userRole); putExtra("USER_ID", userId)
                putExtra("USER_CABANG_ID", userCabangId ?: 0)
                putExtra("USER_CABANG_NAME", userCabangName ?: "")
            })
        }
        val openDataStok = {
            startActivity(Intent(this, DataStokActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_REORDER_TO_FRONT
                putExtra("USER_NAME", userName); putExtra("USER_EMAIL", userEmail)
                putExtra("USER_ROLE", userRole); putExtra("USER_ID", userId)
                putExtra("USER_CABANG_ID", userCabangId ?: 0)
                putExtra("USER_CABANG_NAME", userCabangName ?: "")
            })
            finish()
        }
        findViewById<LinearLayout>(R.id.btnNavStok)?.setOnClickListener { openDataStok() }
        findViewById<LinearLayout>(R.id.btnNavHistory)?.setOnClickListener {
            startActivity(Intent(this, HistoryActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_REORDER_TO_FRONT
                putExtra("USER_NAME", userName); putExtra("USER_EMAIL", userEmail)
                putExtra("USER_ROLE", userRole); putExtra("USER_ID", userId)
                putExtra("USER_CABANG_ID", userCabangId ?: 0)
                putExtra("USER_CABANG_NAME", userCabangName ?: "")
            })
            finish()
        }

        // Tombol filter icon
        findViewById<LinearLayout>(R.id.btnOpenFilter)?.setOnClickListener { showFilterDialog() }

        // Shortcut ke Data Stok Barang
        findViewById<LinearLayout>(R.id.btnShortcutDataStok)?.setOnClickListener {
            openDataStok()
        }

        // Label filter aktif → klik untuk reset
        tvActiveFilter.setOnClickListener { resetFilter() }

        // Refresh
        findViewById<ImageView>(R.id.ivRefresh)?.setOnClickListener { loadInventoryFromApi() }

        // Notifikasi & Logout
        findViewById<ImageView>(R.id.ivNotification)?.setOnClickListener {
            Toast.makeText(this, "Tidak ada notifikasi baru", Toast.LENGTH_SHORT).show()
        }
        findViewById<ImageView>(R.id.ivUserIcon)?.setOnClickListener { showLogoutDialog(userName) }

        // Retry
        btnRetry.setOnClickListener { loadInventoryFromApi() }

        // Live search
        findViewById<EditText>(R.id.etSearch)?.addTextChangedListener(object : TextWatcher {
            override fun beforeTextChanged(s: CharSequence?, start: Int, count: Int, after: Int) {}
            override fun onTextChanged(s: CharSequence?, start: Int, before: Int, count: Int) {
                currentSearch = s?.toString()?.trim() ?: ""
                applyFilterAndSearch()
            }
            override fun afterTextChanged(s: Editable?) {}
        })

        // Load semua data sekaligus
        loadInventoryFromApi()
        loadCategories()
        loadBranches()
    }

    // ─── Load semua data aset ────────────────────────────────────────────────
    private fun loadInventoryFromApi() {
        showLoading(true)
        layoutEmptyState.visibility = View.GONE

        ApiClient.instance.getInventory().enqueue(object : Callback<InventoryListResponse> {
            override fun onResponse(call: Call<InventoryListResponse>, response: Response<InventoryListResponse>) {
                showLoading(false)
                val body = response.body()
                if (response.isSuccessful && body?.status == "success") {
                    allItems = body.data ?: emptyList()
                    ScanActivity.cachedInventory = allItems
                    syncCategoriesAndBranchesFromItems()
                    applyFilterAndSearch()
                } else {
                    val errMsg = body?.message?.takeIf { it.isNotBlank() }
                        ?: ApiClient.extractErrorMessage(response, "Gagal memuat data (HTTP ${response.code()}).")
                    showEmpty(errMsg)
                }
            }
            override fun onFailure(call: Call<InventoryListResponse>, t: Throwable) {
                showLoading(false)
                showEmpty("Gagal terhubung ke server: ${t.message}")
            }
        })
    }

    private fun getCleanCategoryName(raw: String?): String {
        val s = raw?.trim() ?: ""
        if (s.equals("Kendraan Operasional", ignoreCase = true)) {
            return "Kendaraan Operasional"
        }
        return s
    }

    private fun syncCategoriesAndBranchesFromItems() {
        if (allItems.isNotEmpty()) {
            val extractedCats = allItems
                .filter { !it.kategori.isNullOrBlank() && it.kategori != "-" }
                .map {
                    val cleanName = getCleanCategoryName(it.kategori)
                    CategoryItem(it.kategoriId ?: 0, cleanName, null)
                }
                .distinctBy { it.namaKategori?.trim()?.lowercase() }

            if (extractedCats.isNotEmpty()) {
                val baseCats = if (hasApiCategories) kategoris else emptyList()
                kategoris = (baseCats + extractedCats)
                    .map { CategoryItem(it.id, getCleanCategoryName(it.namaKategori), it.kodeKategori) }
                    .filter { !it.namaKategori.isNullOrBlank() && it.namaKategori != "-" }
                    .distinctBy { it.namaKategori?.trim()?.lowercase() }
                    .sortedBy { it.namaKategori }
            }

            val extractedBranches = allItems
                .filter { !it.cabang.isNullOrBlank() && it.cabang != "-" }
                .map { BranchItem(it.cabangId ?: 0, it.cabang!!.trim()) }
                .distinctBy { it.namaCabang?.trim()?.lowercase() }

            if (extractedBranches.isNotEmpty()) {
                val baseBranches = if (hasApiBranches) cabangs else emptyList()
                cabangs = (baseBranches + extractedBranches)
                    .filter { !it.namaCabang.isNullOrBlank() && it.namaCabang != "-" }
                    .distinctBy { it.namaCabang?.trim()?.lowercase() }
                    .sortedBy { it.namaCabang }
            }
        }
    }

    private fun loadCategories() {
        ApiClient.instance.getCategories().enqueue(object : Callback<CategoryListResponse> {
            override fun onResponse(call: Call<CategoryListResponse>, response: Response<CategoryListResponse>) {
                val data = response.body()?.data
                if (response.isSuccessful && data != null) {
                    hasApiCategories = true
                    kategoris = data
                        .map { CategoryItem(it.id, getCleanCategoryName(it.namaKategori), it.kodeKategori) }
                        .filter { !it.namaKategori.isNullOrBlank() && it.namaKategori != "-" }
                        .distinctBy { it.namaKategori?.trim()?.lowercase() }
                        .sortedBy { it.namaKategori }
                }
            }
            override fun onFailure(call: Call<CategoryListResponse>, t: Throwable) {}
        })
    }

    private fun loadBranches() {
        ApiClient.instance.getBranches().enqueue(object : Callback<BranchListResponse> {
            override fun onResponse(call: Call<BranchListResponse>, response: Response<BranchListResponse>) {
                val data = response.body()?.data
                if (response.isSuccessful && data != null) {
                    hasApiBranches = true
                    cabangs = data
                        .filter { !it.namaCabang.isNullOrBlank() && it.namaCabang != "-" }
                        .distinctBy { it.namaCabang?.trim()?.lowercase() }
                        .sortedBy { it.namaCabang }
                    if (!hasExplicitServerBranch) {
                        val refined = com.example.aplikasi_inventaris_dmk.network.BranchScopeHelper
                            .resolveEffectiveBranchName(
                                rawCabangName = null,
                                userName = activeUserName,
                                userEmail = activeUserEmail,
                                userRole = activeUserRole,
                                knownBranches = cabangs.mapNotNull { it.namaCabang }
                            )
                        if (!refined.isNullOrBlank() && !refined.equals(userCabangName, ignoreCase = true)) {
                            userCabangName = refined
                            applyFilterAndSearch()
                        }
                    }
                }
            }
            override fun onFailure(call: Call<BranchListResponse>, t: Throwable) {}
        })
    }

    private fun normalizeBranchKey(raw: String?): String {
        return com.example.aplikasi_inventaris_dmk.network.BranchScopeHelper.normalizeKey(raw)
    }

    private fun hasAssignedUserBranch(): Boolean {
        return (userCabangId != null && userCabangId!! > 0) || !userCabangName.isNullOrBlank()
    }

    private fun matchesUserBranch(item: AssetItem): Boolean {
        if (!hasAssignedUserBranch()) return true
        val idMatch = userCabangId != null && userCabangId!! > 0 && item.cabangId == userCabangId
        val targetKey = normalizeBranchKey(userCabangName)
        val itemKey = normalizeBranchKey(item.cabang)
        val nameMatch = targetKey.isNotEmpty() && itemKey.isNotEmpty() && itemKey == targetKey
        return idMatch || nameMatch
    }

    private fun openPengajuanAsetFromUnused(summary: UnusedAssetSummary) {
        val savedSession = PengajuanLocalStore.getActiveSession(this)
        val userName  = intent.getStringExtra("USER_NAME")?.takeIf { it.isNotBlank() } ?: savedSession?.userName ?: "Pengguna"
        val userEmail = intent.getStringExtra("USER_EMAIL")?.takeIf { it.isNotBlank() } ?: savedSession?.userEmail ?: ""
        val userRole  = intent.getStringExtra("USER_ROLE")?.takeIf { it.isNotBlank() } ?: savedSession?.userRole ?: ""
        val userId    = intent.getIntExtra("USER_ID", 0).takeIf { it > 0 } ?: savedSession?.userId ?: 0

        val formIntent = Intent(this, FormPengajuanActivity::class.java).apply {
            putExtra("JENIS_PENGAJUAN", "Pengajuan Aset")
            putExtra("FROM_UNUSED_ASET", true)
            putExtra("UNUSED_COUNT", summary.unusedCount)
            putExtra("ITEM_NAME", summary.namaAset)
            putExtra("ITEM_CODE", "REQ-ASET")
            putExtra("ITEM_ASET_ID", 0)
            putExtra("ITEM_CATEGORY", summary.kategori ?: selectedKategoriName ?: "Umum")
            putExtra("ITEM_CABANG", userCabangName ?: "-")
            putExtra("ITEM_CABANG_ID", userCabangId ?: 0)
            putExtra("ITEM_RUANGAN", "-")
            putExtra("ITEM_LOCATION", userCabangName ?: "-")
            putExtra("USER_ID", userId)
            putExtra("USER_NAME", userName)
            putExtra("USER_EMAIL", userEmail)
            putExtra("USER_ROLE", userRole)
            putExtra("USER_CABANG_ID", userCabangId ?: 0)
            putExtra("USER_CABANG_NAME", userCabangName ?: "")
        }
        startActivity(formIntent)
    }

    private fun isAsetTidakTerpakai(item: AssetItem): Boolean {
        val tipe = (item.statusBerjalan ?: "").trim().uppercase(java.util.Locale.ROOT)
        return tipe.contains("TIDAK TERPAKAI") || tipe.contains("TIDAK DIPAKAI")
    }

    /**
     * Menghitung ringkasan seluruh nama aset unik dalam kategori/cabang yang dipilih
     * beserta jumlah aset yang statusnya "Aset Tidak Terpakai".
     */
    private fun buildUnusedSummaries(
        kategoriId: Int?,
        kategoriName: String?,
        cabangId: Int?,
        cabangName: String?,
        searchQuery: String = ""
    ): List<UnusedAssetSummary> {
        var scoped = allItems

        if (!kategoriName.isNullOrBlank()) {
            val cleanSelected = getCleanCategoryName(kategoriName).trim().lowercase()
            scoped = scoped.filter { item ->
                val itemKat = getCleanCategoryName(item.kategori).trim().lowercase()
                itemKat == cleanSelected || (kategoriId != null && kategoriId != 0 && item.kategoriId == kategoriId)
            }
        } else if (kategoriId != null && kategoriId != 0) {
            scoped = scoped.filter { it.kategoriId == kategoriId }
        }

        if (!cabangName.isNullOrBlank()) {
            val cleanCab = cabangName.trim().lowercase()
            scoped = scoped.filter { item ->
                val itemCab = item.cabang?.trim()?.lowercase() ?: ""
                itemCab == cleanCab || (cabangId != null && cabangId != 0 && item.cabangId == cabangId)
            }
        } else if (cabangId != null && cabangId != 0) {
            scoped = scoped.filter { it.cabangId == cabangId }
        }

        val grouped = scoped
            .filter { !it.namaAset.isNullOrBlank() && it.namaAset.trim() != "-" }
            .groupBy { it.namaAset!!.trim().uppercase(java.util.Locale.ROOT) }
            .values
            .map { groupItems ->
                val displayName = groupItems.first().namaAset!!.trim()
                val unusedCnt = groupItems.count { isAsetTidakTerpakai(it) }
                val katName = groupItems.firstOrNull { !it.kategori.isNullOrBlank() && it.kategori != "-" }?.kategori
                UnusedAssetSummary(
                    namaAset = displayName,
                    unusedCount = unusedCnt,
                    totalCount = groupItems.size,
                    kategori = katName
                )
            }

        val filteredByQuery = if (searchQuery.isNotBlank()) {
            val q = searchQuery.trim().lowercase(java.util.Locale.ROOT)
            grouped.filter { it.namaAset.lowercase(java.util.Locale.ROOT).contains(q) }
        } else {
            grouped
        }

        // Urutkan aset yang memiliki sisa tidak terpakai (> 0) di atas, lalu sisanya urut abjad A-Z
        return filteredByQuery.sortedWith(
            compareByDescending<UnusedAssetSummary> { it.unusedCount > 0 }
                .thenByDescending { it.unusedCount }
                .thenBy { it.namaAset.lowercase(java.util.Locale.ROOT) }
        )
    }

    // ─── Popup Filter ────────────────────────────────────────────────────────
    private fun showFilterDialog() {
        val dialogView = layoutInflater.inflate(R.layout.dialog_filter_inventory, null)
        val rgTipePemakaian = dialogView.findViewById<RadioGroup>(R.id.rgTipePemakaian)
        val rbPemakaianSemua = dialogView.findViewById<RadioButton>(R.id.rbPemakaianSemua)
        val rbPemakaianTidakTerpakai = dialogView.findViewById<RadioButton>(R.id.rbPemakaianTidakTerpakai)
        val rgKategori = dialogView.findViewById<RadioGroup>(R.id.rgKategori)
        val rbKategoriSemua = dialogView.findViewById<RadioButton>(R.id.rbKategoriSemua)
        val tvFilterNamaAsetTitle = dialogView.findViewById<TextView>(R.id.tvFilterNamaAsetTitle)
        val tvFilterNamaAsetCount = dialogView.findViewById<TextView>(R.id.tvFilterNamaAsetCount)
        val etSearchFilterNamaAset = dialogView.findViewById<EditText>(R.id.etSearchFilterNamaAset)
        val rgNamaAset = dialogView.findViewById<RadioGroup>(R.id.rgNamaAset)
        val rbNamaAsetSemua = dialogView.findViewById<RadioButton>(R.id.rbNamaAsetSemua)
        val rgCabang = dialogView.findViewById<RadioGroup>(R.id.rgCabang)
        val rbCabangSemua = dialogView.findViewById<RadioButton>(R.id.rbCabangSemua)
        val layoutFilterCabangSection = dialogView.findViewById<LinearLayout>(R.id.layoutFilterCabangSection)
        val tvLockedCabangInfo = dialogView.findViewById<TextView>(R.id.tvLockedCabangInfo)

        // State sementara di dalam dialog
        var tempKatId: Int? = selectedKategoriId
        var tempKatName: String? = selectedKategoriName
        var tempNamaAset: String? = selectedNamaAset
        var tempCabId: Int? = selectedCabangId
        var tempCabName: String? = selectedCabangName
        var tempSearchNamaAset = ""

        val lockedToUserBranch = hasAssignedUserBranch()
        if (lockedToUserBranch) {
            layoutFilterCabangSection.visibility = View.GONE
            tvLockedCabangInfo.visibility = View.VISIBLE
            val displayBranch = userCabangName ?: "Cabang Anda"
            tvLockedCabangInfo.text = if (normalizeBranchKey(displayBranch) == "head office") {
                "Daftar aset di bawah otomatis difilter khusus Head Office (HO)."
            } else {
                "Daftar aset di bawah otomatis difilter khusus Cabang: $displayBranch."
            }
        } else {
            layoutFilterCabangSection.visibility = View.VISIBLE
            tvLockedCabangInfo.visibility = View.GONE
        }

        rbPemakaianTidakTerpakai.isChecked = onlyUnusedFilter
        rbPemakaianSemua.isChecked = !onlyUnusedFilter

        val isKatSemua = (tempKatId == null && tempKatName == null)
        rbKategoriSemua.isChecked = isKatSemua

        val isCabSemua = (tempCabId == null && tempCabName == null)
        rbCabangSemua.isChecked = isCabSemua

        // Daftar kategori unik tanpa duplikasi
        val uniqueKategoris = kategoris
            .map { CategoryItem(it.id, getCleanCategoryName(it.namaKategori), it.kodeKategori) }
            .filter { !it.namaKategori.isNullOrBlank() && it.namaKategori != "-" }
            .distinctBy { it.namaKategori?.trim()?.lowercase() }
            .sortedBy { it.namaKategori }

        uniqueKategoris.forEach { kat ->
            val isCheckedThis = (tempKatName != null && kat.namaKategori.equals(tempKatName, ignoreCase = true)) ||
                (tempKatId != null && tempKatId != 0 && kat.id == tempKatId)

            val rb = RadioButton(this).apply {
                id = View.generateViewId()
                text = kat.namaKategori ?: "-"
                textSize = 13f
                setTextColor(Color.parseColor("#333333"))
                tag = Pair(kat.id, kat.namaKategori)
                isChecked = isCheckedThis
            }
            rgKategori.addView(rb)
        }

        // Daftar cabang unik tanpa duplikasi (hanya dipakai jika akun tidak terikat 1 cabang khusus)
        if (!lockedToUserBranch) {
            val uniqueCabangs = cabangs
                .filter { !it.namaCabang.isNullOrBlank() && it.namaCabang != "-" }
                .distinctBy { it.namaCabang?.trim()?.lowercase() }
                .sortedBy { it.namaCabang }

            uniqueCabangs.forEach { cab ->
                val isCheckedThis = (tempCabName != null && cab.namaCabang.equals(tempCabName, ignoreCase = true)) ||
                    (tempCabId != null && tempCabId != 0 && cab.id == tempCabId)

                val rb = RadioButton(this).apply {
                    id = View.generateViewId()
                    text = cab.namaCabang ?: "-"
                    textSize = 13f
                    setTextColor(Color.parseColor("#333333"))
                    tag = Pair(cab.id, cab.namaCabang)
                    isChecked = isCheckedThis
                }
                rgCabang.addView(rb)
            }
        }

        // Fungsi untuk mengisi ulang daftar Nama Aset sesuai kategori terpilih + jumlah tidak terpakai +(N)
        val rebuildNamaAsetOptions = {
            // Hapus semua child kecuali rbNamaAsetSemua (index 0)
            while (rgNamaAset.childCount > 1) {
                rgNamaAset.removeViewAt(1)
            }

            val summaries = buildUnusedSummaries(
                kategoriId = tempKatId,
                kategoriName = tempKatName,
                cabangId = if (lockedToUserBranch) null else tempCabId,
                cabangName = if (lockedToUserBranch) null else tempCabName,
                searchQuery = tempSearchNamaAset
            )

            tvFilterNamaAsetTitle.text = if (!tempKatName.isNullOrBlank()) {
                "Nama Aset di $tempKatName (Sisa Tidak Terpakai)"
            } else {
                "Nama Aset & Sisa Tidak Terpakai"
            }
            tvFilterNamaAsetCount.text = "${summaries.size} Aset"

            var matchedSelected = false
            summaries.forEach { summary ->
                val isCheckedThis = tempNamaAset != null && summary.namaAset.equals(tempNamaAset, ignoreCase = true)
                if (isCheckedThis) matchedSelected = true

                val sisaText = if (summary.unusedCount > 0) {
                    "+(${summary.unusedCount}) Tidak Terpakai"
                } else {
                    "+(0)"
                }

                val rb = RadioButton(this).apply {
                    id = View.generateViewId()
                    text = "${summary.namaAset}   $sisaText"
                    textSize = 12.5f
                    setTextColor(
                        if (summary.unusedCount > 0) Color.parseColor("#1B5E20")
                        else Color.parseColor("#333333")
                    )
                    tag = summary.namaAset
                    isChecked = isCheckedThis
                }
                rgNamaAset.addView(rb)
            }

            if (!matchedSelected) {
                rbNamaAsetSemua.isChecked = true
            }
        }

        rgKategori.setOnCheckedChangeListener { _, checkedId ->
            if (checkedId == R.id.rbKategoriSemua || checkedId == -1) {
                tempKatId = null
                tempKatName = null
            } else {
                val rb = dialogView.findViewById<RadioButton>(checkedId)
                @Suppress("UNCHECKED_CAST")
                val pair = rb?.tag as? Pair<Int, String?>
                tempKatId = pair?.first
                tempKatName = pair?.second ?: rb?.text?.toString()
            }
            rebuildNamaAsetOptions()
        }

        rgCabang.setOnCheckedChangeListener { _, checkedId ->
            if (checkedId == R.id.rbCabangSemua || checkedId == -1) {
                tempCabId = null
                tempCabName = null
            } else {
                val rb = dialogView.findViewById<RadioButton>(checkedId)
                @Suppress("UNCHECKED_CAST")
                val pair = rb?.tag as? Pair<Int, String?>
                tempCabId = pair?.first
                tempCabName = pair?.second ?: rb?.text?.toString()
            }
            rebuildNamaAsetOptions()
        }

        rgNamaAset.setOnCheckedChangeListener { _, checkedId ->
            if (checkedId == R.id.rbNamaAsetSemua || checkedId == -1) {
                tempNamaAset = null
            } else {
                val rb = dialogView.findViewById<RadioButton>(checkedId)
                tempNamaAset = rb?.tag as? String
            }
        }

        etSearchFilterNamaAset.addTextChangedListener(object : TextWatcher {
            override fun beforeTextChanged(s: CharSequence?, start: Int, count: Int, after: Int) {}
            override fun onTextChanged(s: CharSequence?, start: Int, before: Int, count: Int) {
                tempSearchNamaAset = s?.toString()?.trim() ?: ""
                rebuildNamaAsetOptions()
            }
            override fun afterTextChanged(s: Editable?) {}
        })

        // Isi awal daftar nama aset di dialog filter
        rebuildNamaAsetOptions()

        AlertDialog.Builder(this)
            .setTitle(null)
            .setView(dialogView)
            .setPositiveButton("Terapkan") { _, _ ->
                onlyUnusedFilter = (rgTipePemakaian.checkedRadioButtonId == R.id.rbPemakaianTidakTerpakai)
                selectedKategoriId = tempKatId
                selectedKategoriName = tempKatName
                selectedNamaAset = tempNamaAset
                selectedCabangId = tempCabId
                selectedCabangName = tempCabName

                applyFilterAndSearch()
                updateFilterLabel()
            }
            .setNegativeButton("Reset") { _, _ ->
                resetFilter()
            }
            .show()
    }

    private fun resetFilter() {
        selectedKategoriId = null
        selectedKategoriName = null
        selectedNamaAset = null
        selectedCabangId = null
        selectedCabangName = null
        onlyUnusedFilter = false
        applyFilterAndSearch()
        updateFilterLabel()
    }

    private fun updateFilterLabel() {
        val parts = mutableListOf<String>()
        if (onlyUnusedFilter) parts.add("Aset Tidak Terpakai")
        selectedKategoriName?.let { parts.add("Kategori: $it") }
        selectedNamaAset?.let { parts.add("Aset: $it") }
        selectedCabangName?.let { parts.add("Cabang: $it") }

        if (parts.isEmpty()) {
            tvActiveFilter.visibility = View.GONE
            tvFilterLabel.text = "Filter"
            tvFilterLabel.setTextColor(Color.WHITE)
        } else {
            tvActiveFilter.visibility = View.VISIBLE
            tvActiveFilter.text = parts.joinToString("  |  ") + "   ✕ Reset"
            tvFilterLabel.text = "Aktif"
            tvFilterLabel.setTextColor(Color.parseColor("#FFD700"))
        }
    }

    // ─── Terapkan filter + pencarian ────────────────────────────────────────
    private fun applyFilterAndSearch() {
        var filtered = allItems

        selectedKategoriName?.let { katName ->
            val cleanSelected = getCleanCategoryName(katName).trim().lowercase()
            filtered = filtered.filter { item ->
                val itemKat = getCleanCategoryName(item.kategori).trim().lowercase()
                itemKat == cleanSelected || (selectedKategoriId != null && selectedKategoriId != 0 && item.kategoriId == selectedKategoriId)
            }
        } ?: run {
            selectedKategoriId?.let { katId ->
                filtered = filtered.filter { it.kategoriId == katId }
            }
        }

        // Grid bawah: jika user login memiliki cabang, tampilkan HANYA aset milik cabangnya sendiri
        val lockedToUserBranch = hasAssignedUserBranch()
        if (lockedToUserBranch) {
            filtered = filtered.filter { matchesUserBranch(it) }
        } else {
            selectedCabangName?.let { cabName ->
                val cleanSelected = cabName.trim().lowercase()
                filtered = filtered.filter { item ->
                    val itemCab = item.cabang?.trim()?.lowercase() ?: ""
                    itemCab == cleanSelected || (selectedCabangId != null && selectedCabangId != 0 && item.cabangId == selectedCabangId)
                }
            } ?: run {
                selectedCabangId?.let { cabId ->
                    filtered = filtered.filter { it.cabangId == cabId }
                }
            }
        }

        selectedNamaAset?.let { assetName ->
            val targetName = assetName.trim().lowercase(java.util.Locale.ROOT)
            filtered = filtered.filter { item ->
                (item.namaAset ?: "").trim().lowercase(java.util.Locale.ROOT) == targetName
            }
        }

        if (onlyUnusedFilter) {
            filtered = filtered.filter { isAsetTidakTerpakai(it) }
        }

        if (currentSearch.isNotEmpty()) {
            val q = currentSearch.lowercase()
            filtered = filtered.filter { item ->
                (item.namaAset ?: "").lowercase().contains(q) ||
                    (item.kodeAset ?: "").lowercase().contains(q) ||
                    (item.merk ?: "").lowercase().contains(q) ||
                    (item.kategori ?: "").lowercase().contains(q) ||
                    (item.lokasi ?: "").lowercase().contains(q) ||
                    (item.cabang ?: "").lowercase().contains(q)
            }
        }

        // Kartu atas "Aset Tidak Terpakai": selalu dihitung secara global agar cabang bisa mengajukan aset yang tersedia
        val unusedSummaries = buildUnusedSummaries(
            kategoriId = selectedKategoriId,
            kategoriName = selectedKategoriName,
            cabangId = if (lockedToUserBranch) null else selectedCabangId,
            cabangName = if (lockedToUserBranch) null else selectedCabangName,
            searchQuery = currentSearch
        )
        val totalUnusedInScope = unusedSummaries.sumOf { it.unusedCount }

        val scopeParts = mutableListOf<String>()
        scopeParts.add(selectedKategoriName ?: "Semua Kategori")
        if (lockedToUserBranch) {
            scopeParts.add("Global")
        } else {
            selectedCabangName?.let { scopeParts.add(it) }
        }
        val scopeLabel = scopeParts.joinToString(" • ")

        // Jika memilih nama aset dari daftar Aset Tidak Terpakai, tampilkan aset tidak terpakai dulu di urutan atas
        if (!selectedNamaAset.isNullOrBlank()) {
            filtered = filtered.sortedByDescending { isAsetTidakTerpakai(it) }
        }

        // Memperbarui tampilan total aset dengan jumlah data yang sedang tampil/tersedia
        tvTotalItems.text = "${filtered.size}"

        val hasAnyData = allItems.isNotEmpty()
        if (!hasAnyData) {
            showEmpty("Tidak ada barang yang sesuai.")
        } else if (filtered.isEmpty() && unusedSummaries.isEmpty()) {
            showEmpty("Tidak ada barang yang sesuai.")
        } else {
            layoutEmptyState.visibility = View.GONE
            rvInventory.visibility = View.VISIBLE
        }

        adapter.updateData(
            newItems = filtered,
            newUnusedSummaries = unusedSummaries,
            scopeLabel = scopeLabel,
            totalUnused = totalUnusedInScope,
            activeNamaAset = selectedNamaAset,
            onlyUnused = onlyUnusedFilter,
            expanded = isUnusedSectionExpanded,
            hasHeader = hasAnyData,
            userCabangName = if (lockedToUserBranch) userCabangName else null
        )
    }

    private fun openDetailFromAsset(item: AssetItem) {
        val userName  = intent.getStringExtra("USER_NAME")  ?: "Pengguna"
        val userEmail = intent.getStringExtra("USER_EMAIL") ?: ""
        val userRole  = intent.getStringExtra("USER_ROLE")  ?: ""
        val userId    = intent.getIntExtra("USER_ID", 0)

        startActivity(Intent(this, DetailActivity::class.java).apply {
            val statusDisplay = item.status ?: item.statusRaw ?: "-"
            putExtra("ITEM_NAME",              item.namaAset ?: "-")
            putExtra("ITEM_CODE",              "Kode: ${item.kodeAset ?: "-"}")
            putExtra("ITEM_STATUS",            statusDisplay)
            putExtra("ITEM_STATUS_BERJALAN",   item.statusBerjalan ?: "-")
            putExtra("ITEM_LOCATION",          item.lokasi ?: "-")
            putExtra("ITEM_LOKASI_SAAT_INI",   item.lokasiSaatIni ?: item.lokasi ?: "-")
            putExtra("ITEM_RUANGAN",           item.ruangan ?: "-")
            putExtra("ITEM_CATEGORY",          item.kategori ?: "-")

            // User info untuk pengajuan
            putExtra("USER_ID",                userId)
            putExtra("USER_NAME",              userName)
            putExtra("USER_EMAIL",             userEmail)
            putExtra("USER_ROLE",              userRole)
            putExtra("ITEM_ASET_ID",           item.id)

            // Format spesifikasi lengkap dari database
            val infoSpesifikasi = buildSpesifikasiString(item)
            putExtra("ITEM_SPECS",             infoSpesifikasi)

            // Seluruh kolom detail sesuai website
            putExtra("ITEM_MERK",              item.merk ?: "-")
            putExtra("ITEM_SERI",              item.nomorSeri ?: "-")
            putExtra("ITEM_UNIT",              item.unit ?: 0)
            putExtra("ITEM_TGL",               item.tanggalPengadaan ?: "-")
            putExtra("ITEM_HARGA",             item.hargaBeli ?: 0.0)
            putExtra("ITEM_VENDOR",            item.vendorPengadaan ?: "-")
            putExtra("ITEM_NO_BA",             item.noBeritaAcara ?: "-")
            putExtra("ITEM_CABANG",            item.cabang ?: "-")
            putExtra("ITEM_PIC",               item.penanggungJawab ?: "-")
            putExtra("ITEM_STATUS_MAINT",      item.statusMaintenance ?: "-")
            putExtra("ITEM_TEKNISI",           item.teknisi ?: "-")
            putExtra("ITEM_BIAYA_SERVIS",      item.biayaServis ?: 0.0)
            putExtra("ITEM_SERVIS_TERAKHIR",   item.servisTerakhir ?: "-")
            putExtra("ITEM_SERVIS_BERIKUTNYA", item.servisBerikutnya ?: "-")
            putExtra("ITEM_RIWAYAT_MUTASI",    item.riwayatMutasi ?: "-")
            putExtra("ITEM_TGL_MUTASI",        item.tanggalMutasi ?: "-")
            putExtra("ITEM_STATUS_PELEBURAN",  item.statusPeleburan ?: "-")
            putExtra("ITEM_TGL_PELEBURAN",     item.tanggalPeleburan ?: "-")
            putExtra("ITEM_METODE_PELEBURAN",  item.metodePeleburan ?: "-")
            putExtra("ITEM_NILAI_JUAL",        item.nilaiJual ?: 0.0)
            putExtra("ITEM_FOTO_BARANG",       item.fotoBarang ?: "")
            putExtra("ITEM_FOTO_URL",          item.fotoUrl ?: "")
        })
    }

    private fun buildSpesifikasiString(item: AssetItem): String {
        val lines = mutableListOf<String>()

        // 1. Kondisi Fisik (Baik, Rusak Ringan, Rusak Sedang, Rusak Berat)
        val statusVal = (item.status ?: item.statusRaw ?: "Baik").trim()
        if (statusVal.isNotBlank() && statusVal != "-") {
            lines.add("• Kondisi Fisik: $statusVal")
        }

        // 2. Merk / Brand (Prioritas dari field merk atau pola 'Merk | Seri:')
        var merkVal = item.merk?.trim()
        val rawSpecs = item.spesifikasi?.trim() ?: ""
        if ((merkVal.isNullOrBlank() || merkVal == "-") && rawSpecs.contains("| Seri:")) {
            val extracted = rawSpecs.substringBefore("|").trim()
            if (extracted.isNotBlank() && extracted != "-") {
                merkVal = extracted
            }
        }
        if (!merkVal.isNullOrBlank() && merkVal != "-") {
            lines.add("• Merk / Brand: $merkVal")
        }

        // 3. Nomor Seri (Prioritas dari field nomorSeri atau pola 'Merk | Seri:')
        var seriVal = item.nomorSeri?.trim()
        if ((seriVal.isNullOrBlank() || seriVal == "-" || seriVal == "--") && rawSpecs.contains("Seri:")) {
            val extracted = rawSpecs.substringAfter("Seri:").trim()
            if (extracted.isNotBlank() && extracted != "-" && extracted != "--") {
                seriVal = extracted
            }
        }
        if (!seriVal.isNullOrBlank() && seriVal != "-" && seriVal != "--") {
            lines.add("• No. Seri: $seriVal")
        }

        // 4. Jumlah Unit
        val totalUnit = item.unit ?: 1
        lines.add("• Jumlah Unit: $totalUnit Unit")

        // 5. Lokasi Penyimpanan & Cabang
        val lokasiVal = item.lokasi?.trim()
        if (!lokasiVal.isNullOrBlank() && lokasiVal != "-") {
            lines.add("• Lokasi Penyimpanan: $lokasiVal")
        }
        val cabangVal = item.cabang?.trim()
        if (!cabangVal.isNullOrBlank() && cabangVal != "-") {
            lines.add("• Cabang: $cabangVal")
        }

        // 6. Tanggal Pengadaan
        val tglVal = item.tanggalPengadaan?.trim()
        if (!tglVal.isNullOrBlank() && tglVal != "-") {
            lines.add("• Tanggal Pengadaan: $tglVal")
        }

        // 7. Nilai Perolehan / Harga Beli
        val harga = item.hargaBeli ?: 0.0
        if (harga > 0) {
            val formatRupiah = java.text.NumberFormat.getCurrencyInstance(java.util.Locale.forLanguageTag("id-ID"))
            lines.add("• Nilai Perolehan: ${formatRupiah.format(harga).replace("Rp", "Rp ")}")
        }

        // 8. Penanggung Jawab
        val picVal = item.penanggungJawab?.trim()
        if (!picVal.isNullOrBlank() && picVal != "-") {
            lines.add("• Penanggung Jawab: $picVal")
        }

        // 9. Kategori
        val katVal = item.kategori?.trim()
        if (!katVal.isNullOrBlank() && katVal != "-") {
            lines.add("• Kategori: $katVal")
        }

        // 10. Keterangan Tambahan jika ada info spesifik selain pola otomatis
        if (rawSpecs.isNotBlank() && rawSpecs != "-") {
            val isAutoPattern = rawSpecs.contains("| Seri:") || rawSpecs.startsWith("- |")
            if (!isAutoPattern) {
                lines.add("• Keterangan Tambahan: $rawSpecs")
            }
        }

        return if (lines.isNotEmpty()) lines.joinToString("\n") else "• Kondisi Fisik: $statusVal\n• Spesifikasi standar inventaris DMK."
    }

    private fun showLoading(show: Boolean) {
        progressBarLoading.visibility = if (show) View.VISIBLE else View.GONE
        rvInventory.visibility        = if (show) View.GONE    else View.VISIBLE
    }

    private fun showEmpty(msg: String) {
        rvInventory.visibility      = View.GONE
        layoutEmptyState.visibility = View.VISIBLE
        tvEmptyMessage.text         = msg
    }

    private fun showLogoutDialog(userName: String) {
        AlertDialog.Builder(this)
            .setTitle("Konfirmasi Logout")
            .setMessage("Halo $userName, apakah Anda yakin ingin keluar (logout) dari akun ini?")
            .setPositiveButton("Iya") { _, _ ->
                PengajuanNotificationService.stopMonitoring(this)
                PengajuanLocalStore.clearActiveSession(this)
                Toast.makeText(this, "Anda telah keluar dari akun", Toast.LENGTH_SHORT).show()
                startActivity(Intent(this, LoginActivity::class.java).apply {
                    flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
                })
                finish()
            }
            .setNegativeButton("Tidak", null)
            .show()
    }
}