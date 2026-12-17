package com.example.aplikasi_inventaris_dmk

import android.Manifest
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.content.IntentFilter
import android.content.pm.PackageManager
import android.graphics.Color
import android.os.Build
import android.os.Bundle
import android.view.View
import android.widget.ImageView
import android.widget.LinearLayout
import android.widget.ScrollView
import android.widget.TextView
import android.widget.Toast
import androidx.activity.OnBackPressedCallback
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.cardview.widget.CardView
import androidx.core.content.ContextCompat
import com.example.aplikasi_inventaris_dmk.network.ApiClient
import com.example.aplikasi_inventaris_dmk.network.PengajuanItem
import com.example.aplikasi_inventaris_dmk.network.PengajuanLocalStore
import com.example.aplikasi_inventaris_dmk.network.PengajuanUserResponse
import com.example.aplikasi_inventaris_dmk.network.ServerAutoDiscovery
import com.example.aplikasi_inventaris_dmk.network.ServerConfigDialog
import com.example.aplikasi_inventaris_dmk.network.UserAccessStatusResponse
import com.example.aplikasi_inventaris_dmk.notification.NotificationHelper
import com.example.aplikasi_inventaris_dmk.notification.PengajuanNotificationService
import com.example.aplikasi_inventaris_dmk.notification.StatusPollScheduler
import java.util.Locale
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response

class HomeActivity : AppCompatActivity() {

    private var userId: Int = 0
    private var userName: String = "Pengguna"
    private var userEmail: String = ""
    private var userRole: String = ""
    private var userCabangId: Int = 0
    private var userCabangName: String = ""
    private var latestPengajuanList: List<PengajuanItem> = emptyList()

    private val requestNotificationPermissionLauncher = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { isGranted ->
        if (isGranted) {
            PengajuanNotificationService.startMonitoring(this)
        }
    }

    private val statusUpdateReceiver = object : BroadcastReceiver() {
        override fun onReceive(context: Context?, intent: Intent?) {
            val uid = if (userId > 0) userId else null
            val cached = PengajuanLocalStore.getSubmissionsForUser(this@HomeActivity, uid, userName)
            latestPengajuanList = cached
            updateStatsUi(cached)
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_home)

        readUserIntent(intent)
        bindUserHeader()
        PengajuanLocalStore.saveActiveSession(
            context = this,
            userId = userId,
            userName = userName,
            userEmail = userEmail,
            userRole = userRole,
            cabangId = userCabangId.takeIf { it > 0 },
            cabangName = userCabangName.takeIf { it.isNotBlank() }
        )
        StatusPollScheduler.scheduleAppUpdateCheck(this)
        requestNotificationPermissionAndStartMonitor()

        // Tampilkan informasi versi aplikasi pada header & footer dashboard (klik untuk cek update manual)
        val manualCheckClick = View.OnClickListener {
            AppUpdateChecker.checkForUpdate(this, forcePrompt = true, manualTrigger = true)
        }
        findViewById<TextView>(R.id.tvHomeHeaderVersion)?.apply {
            text = "v${BuildConfig.VERSION_NAME}"
            setOnClickListener(manualCheckClick)
        }
        findViewById<TextView>(R.id.tvHomeAppVersion)?.apply {
            text = "Aplikasi Inventaris DMK • Versi ${BuildConfig.VERSION_NAME} (Build ${BuildConfig.VERSION_CODE})"
            setOnClickListener(manualCheckClick)
        }

        // Cek pembaruan APK otomatis di background saat membuka dashboard utama
        val fromUpdateNotif = intent.getBooleanExtra(NotificationHelper.EXTRA_OPEN_UPDATE_PROMPT, false)
        if (fromUpdateNotif) {
            intent.removeExtra(NotificationHelper.EXTRA_OPEN_UPDATE_PROMPT)
        }
        AppUpdateChecker.checkForUpdate(this, forcePrompt = fromUpdateNotif)

        // Navigasi ke Inventory (1x klik langsung berpindah)
        val openInventory = {
            val nextIntent = Intent(this, InventoryActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_REORDER_TO_FRONT
                putExtra("USER_NAME", userName)
                putExtra("USER_EMAIL", userEmail)
                putExtra("USER_ROLE", userRole)
                putExtra("USER_ID", userId)
                putExtra("USER_CABANG_ID", userCabangId)
                putExtra("USER_CABANG_NAME", userCabangName)
            }
            startActivity(nextIntent)
        }

        findViewById<LinearLayout>(R.id.btnNavHome)?.setOnClickListener {
            findViewById<ScrollView>(R.id.scrollViewProfile)?.smoothScrollTo(0, 0)
        }
        findViewById<LinearLayout>(R.id.btnNavInventory)?.setOnClickListener { openInventory() }
        findViewById<CardView>(R.id.btnAjukanBaru)?.setOnClickListener { openInventory() }

        // Navigasi ke Data Stok Barang (Sinkron Web)
        val openDataStok = {
            val nextIntent = Intent(this, DataStokActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_REORDER_TO_FRONT
                putExtra("USER_NAME", userName)
                putExtra("USER_EMAIL", userEmail)
                putExtra("USER_ROLE", userRole)
                putExtra("USER_ID", userId)
                putExtra("USER_CABANG_ID", userCabangId)
                putExtra("USER_CABANG_NAME", userCabangName)
            }
            startActivity(nextIntent)
        }
        findViewById<CardView>(R.id.btnDataStok)?.setOnClickListener { openDataStok() }
        findViewById<LinearLayout>(R.id.btnNavStok)?.setOnClickListener { openDataStok() }

        // Navigasi ke Scan QR
        val openScan = {
            val nextIntent = Intent(this, ScanActivity::class.java).apply {
                putExtra("USER_NAME", userName)
                putExtra("USER_EMAIL", userEmail)
                putExtra("USER_ROLE", userRole)
                putExtra("USER_ID", userId)
                putExtra("USER_CABANG_ID", userCabangId)
                putExtra("USER_CABANG_NAME", userCabangName)
            }
            startActivity(nextIntent)
        }

        findViewById<CardView>(R.id.btnScanQR)?.setOnClickListener { openScan() }
        findViewById<android.view.View>(R.id.btnNavScan)?.setOnClickListener { openScan() }

        // Navigasi ke History (1x klik langsung berpindah)
        val openHistory = {
            val nextIntent = Intent(this, HistoryActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_REORDER_TO_FRONT
                putExtra("USER_NAME", userName)
                putExtra("USER_EMAIL", userEmail)
                putExtra("USER_ROLE", userRole)
                putExtra("USER_ID", userId)
                putExtra("USER_CABANG_ID", userCabangId)
                putExtra("USER_CABANG_NAME", userCabangName)
            }
            startActivity(nextIntent)
        }
        findViewById<LinearLayout>(R.id.btnNavHistory)?.setOnClickListener { openHistory() }
        findViewById<CardView>(R.id.cardLatestNotif)?.setOnClickListener { openHistory() }

        // Tombol Lonceng Notifikasi -> Tampilkan Popup Daftar Notifikasi Status Pengajuan (Menunggu, Diterima, Ditolak)
        findViewById<ImageView>(R.id.ivNotification)?.setOnClickListener {
            showNotificationDialog(openHistory)
        }

        findViewById<ImageView>(R.id.ivUserIcon)?.setOnClickListener {
            showLogoutDialog()
        }

        findViewById<CardView>(R.id.cardHomeServerStatus)?.setOnClickListener {
            syncWithWebServer(allowAutoDiscover = true)
        }
        findViewById<TextView>(R.id.btnHomeConfigServer)?.setOnClickListener {
            ServerConfigDialog.show(this) {
                syncWithWebServer(allowAutoDiscover = false)
            }
        }

        // Ketika user menekan tombol Back di HP pada halaman Home -> muncul peringatan keluar & logout
        onBackPressedDispatcher.addCallback(this, object : OnBackPressedCallback(true) {
            override fun handleOnBackPressed() {
                showBackExitLogoutDialog()
            }
        })
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        setIntent(intent)
        readUserIntent(intent)
        bindUserHeader()
        PengajuanLocalStore.saveActiveSession(
            context = this,
            userId = userId,
            userName = userName,
            userEmail = userEmail,
            userRole = userRole,
            cabangId = userCabangId.takeIf { it > 0 },
            cabangName = userCabangName.takeIf { it.isNotBlank() }
        )
        PengajuanNotificationService.startMonitoring(this)
        if (intent.getBooleanExtra(NotificationHelper.EXTRA_OPEN_UPDATE_PROMPT, false)) {
            intent.removeExtra(NotificationHelper.EXTRA_OPEN_UPDATE_PROMPT)
            AppUpdateChecker.checkForUpdate(this, forcePrompt = true)
        }
    }

    override fun onStart() {
        super.onStart()
        ContextCompat.registerReceiver(
            this,
            statusUpdateReceiver,
            IntentFilter(NotificationHelper.ACTION_STATUS_UPDATED),
            ContextCompat.RECEIVER_NOT_EXPORTED
        )
    }

    override fun onStop() {
        try {
            unregisterReceiver(statusUpdateReceiver)
        } catch (_: Exception) {
        }
        super.onStop()
    }

    override fun onResume() {
        super.onResume()
        syncWithWebServer(allowAutoDiscover = true)
        val fromUpdateNotif = intent.getBooleanExtra(NotificationHelper.EXTRA_OPEN_UPDATE_PROMPT, false)
        if (fromUpdateNotif) {
            intent.removeExtra(NotificationHelper.EXTRA_OPEN_UPDATE_PROMPT)
        }
        AppUpdateChecker.checkForUpdate(this, forcePrompt = fromUpdateNotif)
    }

    private fun syncWithWebServer(allowAutoDiscover: Boolean = true) {
        val currentUrl = ApiClient.getBaseUrl(this)
        val currentHost = ApiClient.extractHostIp(currentUrl)
        val host = ApiClient.getDisplayHost(currentUrl)

        // Jika IP lokal lama berbeda subnet dengan Wi-Fi saat ini (mis. bekas IP USB), langsung pindai server Wi-Fi tanpa tunggu timeout
        if (allowAutoDiscover &&
            !ServerAutoDiscovery.isHostOnActiveWifiSubnet(this, currentHost)
        ) {
            updateHomeServerStatus(
                connected = null,
                title = "Mencari server di Wi-Fi...",
                subtitle = "Menyesuaikan jaringan Wi-Fi aktif"
            )
            ServerAutoDiscovery.discoverAsync(
                context = this,
                onStatus = { statusText ->
                    if (!isFinishing && !isDestroyed) {
                        updateHomeServerStatus(
                            connected = null,
                            title = "Mencari server di Wi-Fi...",
                            subtitle = statusText
                        )
                    }
                },
                onFinished = { result ->
                    if (isFinishing || isDestroyed) return@discoverAsync
                    val foundUrl = result.foundUrl
                    if (foundUrl != null) {
                        ApiClient.setBaseUrl(this@HomeActivity, foundUrl, markAsCustom = false)
                    }
                    syncWithWebServer(allowAutoDiscover = false)
                }
            )
            return
        }

        updateHomeServerStatus(
            connected = null,
            title = "Menyinkronkan dengan server...",
            subtitle = "Memeriksa koneksi web ($host)"
        )
        verifyUserAccessStillAllowed()
        fetchUserPengajuanStats(userId, userName, allowAutoDiscover)
    }

    private fun updateHomeServerStatus(connected: Boolean?, title: String, subtitle: String) {
        runOnUiThread {
            val card = findViewById<CardView>(R.id.cardHomeServerStatus) ?: return@runOnUiThread
            val dot = findViewById<View>(R.id.viewHomeServerDot) ?: return@runOnUiThread
            val tvTitle = findViewById<TextView>(R.id.tvHomeServerTitle) ?: return@runOnUiThread
            val tvSub = findViewById<TextView>(R.id.tvHomeServerSubtitle) ?: return@runOnUiThread

            tvTitle.text = title
            tvSub.text = subtitle
            when (connected) {
                true -> {
                    card.setCardBackgroundColor(Color.parseColor("#E8F5E9"))
                    dot.setBackgroundResource(R.drawable.bg_circle_blue)
                    tvTitle.setTextColor(Color.parseColor("#2E7D32"))
                    tvSub.setTextColor(Color.parseColor("#1B5E20"))
                }
                false -> {
                    card.setCardBackgroundColor(Color.parseColor("#FFEBEE"))
                    dot.setBackgroundResource(R.drawable.bg_circle_red)
                    tvTitle.setTextColor(Color.parseColor("#C62828"))
                    tvSub.setTextColor(Color.parseColor("#7F1D1D"))
                }
                null -> {
                    card.setCardBackgroundColor(Color.parseColor("#F1F5F9"))
                    dot.setBackgroundResource(R.drawable.bg_circle_orange)
                    tvTitle.setTextColor(Color.parseColor("#1E293B"))
                    tvSub.setTextColor(Color.parseColor("#64748B"))
                }
            }
        }
    }

    private fun verifyUserAccessStillAllowed() {
        ApiClient.instance.getUserAccessStatus().enqueue(object : Callback<UserAccessStatusResponse> {
            override fun onResponse(
                call: Call<UserAccessStatusResponse>,
                response: Response<UserAccessStatusResponse>
            ) {
                val body = response.body()
                val rawErr = if (!response.isSuccessful) {
                    try { response.errorBody()?.string() ?: "" } catch (_: Exception) { "" }
                } else ""
                val errJson = ApiClient.parseErrorJson(rawErr)

                val isMasterAdminBlocked =
                    body?.blocked == true ||
                    body?.allowed == false ||
                    body?.status.equals("blocked", ignoreCase = true) ||
                    (errJson != null && (
                        errJson.optBoolean("blocked", false) ||
                        (errJson.has("allowed") && !errJson.optBoolean("allowed", true)) ||
                        errJson.optString("status", "").equals("blocked", ignoreCase = true) ||
                        errJson.optString("message", "").contains("master admin", ignoreCase = true)
                    ))

                if (isMasterAdminBlocked && !isFinishing && !isDestroyed) {
                    PengajuanNotificationService.stopMonitoring(this@HomeActivity)
                    PengajuanLocalStore.clearActiveSession(this@HomeActivity)
                    Toast.makeText(
                        this@HomeActivity,
                        "Akses user di blokir oleh master admin",
                        Toast.LENGTH_LONG
                    ).show()
                    val loginIntent = Intent(this@HomeActivity, LoginActivity::class.java).apply {
                        flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
                        putExtra("FORCE_BLOCKED_LOGOUT", true)
                    }
                    startActivity(loginIntent)
                    finish()
                }
            }

            override fun onFailure(call: Call<UserAccessStatusResponse>, t: Throwable) {
            }
        })
    }

    private fun requestNotificationPermissionAndStartMonitor() {
        NotificationHelper.ensureChannels(this)
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            if (ContextCompat.checkSelfPermission(this, Manifest.permission.POST_NOTIFICATIONS) ==
                PackageManager.PERMISSION_GRANTED
            ) {
                PengajuanNotificationService.startMonitoring(this)
            } else {
                requestNotificationPermissionLauncher.launch(Manifest.permission.POST_NOTIFICATIONS)
            }
        } else {
            PengajuanNotificationService.startMonitoring(this)
        }
    }

    private fun readUserIntent(src: Intent?) {
        val savedSession = PengajuanLocalStore.getActiveSession(this)
        if (src != null) {
            val emailExtra = src.getStringExtra("USER_EMAIL")
            if (!emailExtra.isNullOrBlank()) userEmail = emailExtra

            val rawName = src.getStringExtra("USER_NAME") ?: ""
            if (rawName.isNotBlank()) {
                userName = rawName
            } else if (userEmail.isNotBlank() && userName == "Pengguna") {
                userName = userEmail.substringBefore("@").replaceFirstChar { it.uppercase() }
            }

            val roleExtra = src.getStringExtra("USER_ROLE")
            if (!roleExtra.isNullOrBlank()) userRole = roleExtra

            val idExtra = src.getIntExtra("USER_ID", 0)
            if (idExtra > 0) userId = idExtra

            val cabangIdExtra = src.getIntExtra("USER_CABANG_ID", 0)
            if (cabangIdExtra > 0) userCabangId = cabangIdExtra

            val cabangNameExtra = src.getStringExtra("USER_CABANG_NAME")
            if (!cabangNameExtra.isNullOrBlank()) userCabangName = cabangNameExtra.trim()
        }

        if (userCabangId <= 0 && savedSession?.cabangId != null && savedSession.cabangId > 0) {
            userCabangId = savedSession.cabangId
        }
        if (userCabangName.isBlank() && !savedSession?.cabangName.isNullOrBlank()) {
            userCabangName = savedSession!!.cabangName!!
        }
        val normCabang = userCabangName.trim().lowercase(Locale.ROOT)
        if (normCabang == "ho" || normCabang == "h.o" || normCabang == "head office" || normCabang == "headoffice" || normCabang == "kantor pusat") {
            userCabangName = "Head Office"
        } else if (userCabangName.isBlank()) {
            val roleLower = userRole.trim().lowercase(Locale.ROOT)
            val isNotAdmin = roleLower != "admin" && roleLower != "masteradmin" && roleLower != "master_admin" && roleLower != "superadmin"
            val combined = "$userName $userEmail".lowercase(Locale.ROOT)
            val emailLocal = userEmail.substringBefore("@").lowercase(Locale.ROOT)
            if (isNotAdmin && (
                    Regex("\\b(ho|head[\\s._-]*office|kantor[\\s._-]*pusat)\\b").containsMatchIn(combined) ||
                        emailLocal == "ho" ||
                        emailLocal.endsWith(".ho") ||
                        emailLocal.startsWith("ho.") ||
                        emailLocal.contains("headoffice") ||
                        emailLocal.contains("head_office")
                    )
            ) {
                userCabangName = "Head Office"
            }
        }
    }

    private fun bindUserHeader() {
        val isHeadOffice = userCabangName.equals("Head Office", ignoreCase = true) ||
            userCabangName.equals("HO", ignoreCase = true)
        val lokasiLabel = when {
            userCabangName.isBlank() -> ""
            isHeadOffice -> "Head Office"
            else -> "Cabang $userCabangName"
        }
        findViewById<TextView>(R.id.tvUserName)?.text = userName
        findViewById<TextView>(R.id.tvUserNik)?.text = when {
            lokasiLabel.isNotBlank() && userEmail.isNotBlank() -> "$lokasiLabel • $userEmail"
            lokasiLabel.isNotBlank() -> lokasiLabel
            userEmail.isNotBlank() -> userEmail
            userId > 0 -> String.format(Locale.US, "ID Pengguna: #%03d", userId)
            else -> "Pengguna Aktif"
        }
        findViewById<TextView>(R.id.tvAvatar)?.text = getInitials(userName)
    }

    private fun fetchUserPengajuanStats(userId: Int, userName: String, allowAutoDiscover: Boolean = true) {
        val uid = if (userId > 0) userId else null
        val localItems = PengajuanLocalStore.getSubmissionsForUser(this, uid, userName)

        ApiClient.instance.getUserPengajuan(uid, userName)
            .enqueue(object : Callback<PengajuanUserResponse> {
                override fun onResponse(
                    call: Call<PengajuanUserResponse>,
                    response: Response<PengajuanUserResponse>
                ) {
                    val body = response.body()
                    if (response.isSuccessful && body != null && body.status == "success") {
                        val apiItems = body.riwayat ?: emptyList()
                        val synced = PengajuanLocalStore.mergeWithServer(
                            this@HomeActivity,
                            uid,
                            userName,
                            apiItems
                        )
                        latestPengajuanList = synced
                        updateStatsUi(synced)

                        val host = ApiClient.getDisplayHost()
                        updateHomeServerStatus(
                            connected = true,
                            title = "Terhubung dengan server",
                            subtitle = "Sinkron dengan web ($host) • ${synced.size} riwayat pengajuan"
                        )

                        // Deteksi perubahan status dari Admin -> tampilkan di Panel Notifikasi HP & Pop-up
                        val changed = NotificationHelper.checkAndNotifyStatusChanges(this@HomeActivity, synced)
                        if (changed.isNotEmpty() && !isFinishing && !isDestroyed) {
                        val first = changed.first()
                        val stLabel = formatStatusUser(first.status)
                        val jenisLabel = formatJenisPengajuanLabel(first)
                        AlertDialog.Builder(this@HomeActivity)
                            .setTitle("🔔 Pembaruan Status Pengajuan")
                            .setMessage(
                                "$jenisLabel Anda untuk aset \"${first.namaAset ?: "-"}\" (${first.nomorPengajuan ?: first.kodeAset ?: "-"}) kini berstatus:\n\n" +
                                "👉 $stLabel"
                            )
                            .setPositiveButton("Lihat Riwayat") { _, _ ->
                                val nextIntent = Intent(this@HomeActivity, HistoryActivity::class.java).apply {
                                    flags = Intent.FLAG_ACTIVITY_REORDER_TO_FRONT
                                    putExtra("USER_NAME", userName)
                                    putExtra("USER_EMAIL", userEmail)
                                    putExtra("USER_ROLE", userRole)
                                    putExtra("USER_ID", userId)
                                    putExtra("USER_CABANG_ID", userCabangId)
                                    putExtra("USER_CABANG_NAME", userCabangName)
                                }
                                startActivity(nextIntent)
                            }
                            .setNegativeButton("Tutup", null)
                            .show()
                        }
                    } else {
                        val host = ApiClient.getDisplayHost()
                        updateHomeServerStatus(
                            connected = false,
                            title = "Sinkronisasi server gagal (HTTP ${response.code()})",
                            subtitle = "Ketuk untuk cek ulang atau atur IP ($host)"
                        )
                        latestPengajuanList = localItems
                        updateStatsUi(localItems)
                    }
                }

                override fun onFailure(call: Call<PengajuanUserResponse>, t: Throwable) {
                    latestPengajuanList = localItems
                    updateStatsUi(localItems)

                    val isOnlineDomain = !ApiClient.isIpv4(ApiClient.extractHostIp())
                    if (!isOnlineDomain && allowAutoDiscover && !isFinishing && !isDestroyed) {
                        ServerAutoDiscovery.discoverAsync(
                            context = this@HomeActivity,
                            onStatus = { statusText ->
                                if (!isFinishing && !isDestroyed) {
                                    updateHomeServerStatus(
                                        connected = null,
                                        title = "Mencari server di Wi-Fi...",
                                        subtitle = statusText
                                    )
                                }
                            },
                            onFinished = { result ->
                                if (isFinishing || isDestroyed) return@discoverAsync
                                val foundUrl = result.foundUrl
                                if (foundUrl != null) {
                                    ApiClient.setBaseUrl(this@HomeActivity, foundUrl, markAsCustom = false)
                                    syncWithWebServer(allowAutoDiscover = false)
                                } else {
                                    val host = ApiClient.getDisplayHost()
                                    updateHomeServerStatus(
                                        connected = false,
                                        title = "Tidak terhubung dengan server",
                                        subtitle = "Mode offline • Server belum ditemukan di ${result.scannedLabel} ($host)"
                                    )
                                }
                            }
                        )
                    } else {
                        val host = ApiClient.getDisplayHost()
                        updateHomeServerStatus(
                            connected = false,
                            title = "Tidak terhubung dengan server",
                            subtitle = if (isOnlineDomain) {
                                "Mode offline • Periksa koneksi internet Anda ($host)"
                            } else {
                                "Mode offline • Pastikan Wi-Fi sama dengan laptop ($host)"
                            }
                        )
                    }
                }
            })
    }

    private fun formatStatusUser(rawStatus: String?): String {
        val st = (rawStatus ?: "Menunggu").trim()
        return when {
            st.equals("Disetujui", ignoreCase = true) || st.equals("Selesai", ignoreCase = true) -> "DITERIMA (DI-ACC)"
            st.equals("Ditolak", ignoreCase = true) -> "DITOLAK"
            else -> "MENUNGGU"
        }
    }

    private fun formatJenisPengajuanLabel(item: PengajuanItem): String {
        val raw = (item.jenisPengajuan ?: "").trim().lowercase(Locale.ROOT)
        val cAsal = item.cabangAsal?.takeIf { it.isNotBlank() && it != "-" }
        val cTujuan = item.cabangTujuan?.takeIf { it.isNotBlank() && it != "-" }
        val isAntarCabang = raw == "perpindahan" && (
            (cAsal != null && cTujuan != null && !cAsal.equals(cTujuan, ignoreCase = true)) ||
            (item.keterangan?.contains("Antar Cabang", ignoreCase = true) == true)
        )
        return when {
            raw == "lainnya_aset" || raw == "pengajuan_aset" || raw == "aset" -> "Pengajuan Aset"
            raw == "lainnya_stok" -> "Pengajuan Stok"
            raw == "perpindahan" && isAntarCabang -> "Perpindahan Antar Cabang"
            raw == "perpindahan" -> "Perpindahan Antar Ruangan"
            raw == "peleburan" -> "Pengajuan Peleburan"
            raw == "servis" -> "Pengajuan Servis"
            raw.isNotEmpty() -> "Pengajuan ${raw.replaceFirstChar { it.uppercase() }}"
            else -> "Pengajuan Inventaris"
        }
    }

    private fun updateStatsUi(riwayat: List<PengajuanItem>) {
        val pendingCount = riwayat.count {
            val st = (it.status ?: "Menunggu").trim()
            st.equals("Menunggu", ignoreCase = true) || st.equals("Pending", ignoreCase = true)
        }
        val approvedCount = riwayat.count {
            val st = (it.status ?: "").trim()
            st.equals("Disetujui", ignoreCase = true) || st.equals("Selesai", ignoreCase = true) || st.equals("Diterima", ignoreCase = true)
        }
        val rejectedCount = riwayat.count {
            (it.status ?: "").trim().equals("Ditolak", ignoreCase = true)
        }

        runOnUiThread {
            findViewById<TextView>(R.id.tvPendingCount)?.text = pendingCount.toString()
            findViewById<TextView>(R.id.tvApprovedCount)?.text = approvedCount.toString()
            findViewById<TextView>(R.id.tvRejectedCount)?.text = rejectedCount.toString()

            val latest = riwayat.firstOrNull()
            if (latest != null) {
                val aset = latest.namaAset ?: "Aset"
                val stRaw = (latest.status ?: "Menunggu").trim()
                val stDisplay = when {
                    stRaw.equals("Disetujui", ignoreCase = true) || stRaw.equals("Selesai", ignoreCase = true) -> "Diterima"
                    stRaw.equals("Ditolak", ignoreCase = true) -> "Ditolak"
                    else -> "Menunggu"
                }

                val cAsalLatest = latest.cabangAsal?.takeIf { it.isNotBlank() && it != "-" }
                val cTujuanLatest = latest.cabangTujuan?.takeIf { it.isNotBlank() && it != "-" }
                val isLatestAntarCabang = latest.jenisPengajuan.equals("perpindahan", ignoreCase = true) && (
                    (cAsalLatest != null && cTujuanLatest != null && !cAsalLatest.equals(cTujuanLatest, ignoreCase = true)) ||
                    (latest.keterangan?.contains("Antar Cabang", ignoreCase = true) == true)
                )

                val judulJenisLatest = formatJenisPengajuanLabel(latest)

                findViewById<TextView>(R.id.tvNotifTitle)?.text =
                    "$judulJenisLatest — Status: $stDisplay"

                val perpindahanInfo = if (latest.jenisPengajuan.equals("perpindahan", ignoreCase = true) &&
                    !latest.ruanganTujuan.isNullOrBlank() && latest.ruanganTujuan != "-") {
                    if (isLatestAntarCabang) {
                        " (${cAsalLatest ?: "-"} → ${cTujuanLatest ?: "-"}: ${latest.ruanganTujuan})"
                    } else {
                        " (${latest.ruanganAsal ?: "-"} → ${latest.ruanganTujuan})"
                    }
                } else ""

                findViewById<TextView>(R.id.tvNotifMessage)?.text = when (stDisplay) {
                    "Diterima" -> "✅ Pengajuan \"$aset\"$perpindahanInfo telah DITERIMA (di-ACC) oleh Admin."
                    "Ditolak"  -> "❌ Pengajuan \"$aset\"$perpindahanInfo DITOLAK oleh Admin. Ketuk untuk detail."
                    else       -> "⏳ Pengajuan \"$aset\"$perpindahanInfo sedang MENUNGGU verifikasi Admin."
                }
            } else {
                findViewById<TextView>(R.id.tvNotifTitle)?.text = "Informasi Pengajuan"
                findViewById<TextView>(R.id.tvNotifMessage)?.text =
                    "Pilih menu Ajukan Inventaris atau Scan QR untuk memulai pengajuan inventaris."
            }
        }
    }

    private fun showNotificationDialog(openHistory: () -> Unit) {
        if (latestPengajuanList.isEmpty()) {
            AlertDialog.Builder(this)
                .setTitle("Notifikasi Pengajuan")
                .setMessage("Belum ada notifikasi pengajuan terbaru.")
                .setPositiveButton("Tutup", null)
                .show()
            return
        }

        val lines = latestPengajuanList.take(8).map { item ->
            val st = formatStatusUser(item.status)
            val icon = when {
                st.startsWith("DITERIMA") -> "✅"
                st.startsWith("DITOLAK")  -> "❌"
                else                      -> "⏳"
            }
            val cAsal = item.cabangAsal?.takeIf { it.isNotBlank() && it != "-" }
            val cTujuan = item.cabangTujuan?.takeIf { it.isNotBlank() && it != "-" }
            val isAntarCabang = item.jenisPengajuan.equals("perpindahan", ignoreCase = true) && (
                (cAsal != null && cTujuan != null && !cAsal.equals(cTujuan, ignoreCase = true)) ||
                (item.keterangan?.contains("Antar Cabang", ignoreCase = true) == true)
            )
            val labelPengajuan = formatJenisPengajuanLabel(item)
            val ruangStr = if (item.jenisPengajuan.equals("perpindahan", ignoreCase = true) && !item.ruanganTujuan.isNullOrBlank()) {
                if (isAntarCabang) {
                    "\n   Cabang: ${cAsal ?: "-"} (${item.ruanganAsal ?: "-"}) → ${cTujuan ?: "-"} (${item.ruanganTujuan})"
                } else {
                    "\n   Ruangan: ${item.ruanganAsal ?: "-"} → ${item.ruanganTujuan}"
                }
            } else ""
            "$icon [$st] $labelPengajuan\n   Aset: ${item.namaAset ?: "-"} (${item.kodeAset ?: "-"})$ruangStr"
        }

        AlertDialog.Builder(this)
            .setTitle("Notifikasi Status Pengajuan")
            .setMessage(lines.joinToString("\n\n"))
            .setPositiveButton("Lihat Riwayat") { _, _ -> openHistory() }
            .setNegativeButton("Tutup", null)
            .show()
    }

    private fun getInitials(name: String): String {
        val parts = name.trim().split(" ").filter { it.isNotBlank() }
        return if (parts.size >= 2) {
            "${parts[0].firstOrNull()?.uppercase() ?: ""}${parts[1].firstOrNull()?.uppercase() ?: ""}"
        } else {
            name.take(2).uppercase()
        }
    }

    private fun showLogoutDialog() {
        AlertDialog.Builder(this)
            .setTitle("Konfirmasi Logout")
            .setMessage("Halo $userName, apakah Anda yakin ingin keluar (logout) dari akun ini?")
            .setPositiveButton("Iya") { _, _ ->
                performLogout()
            }
            .setNegativeButton("Tidak", null)
            .show()
    }

    private fun showBackExitLogoutDialog() {
        val rememberMeActive = PengajuanLocalStore.isRememberMeEnabled(this)
        if (rememberMeActive) {
            AlertDialog.Builder(this)
                .setTitle("Keluar Aplikasi")
                .setMessage("Apakah Anda yakin ingin keluar dari aplikasi? Sesi login Anda tetap tersimpan karena \"Ingat saya\" aktif, sehingga tidak perlu login ulang kecuali Anda menekan Logout.")
                .setPositiveButton("Iya") { _, _ ->
                    finishAffinity()
                }
                .setNegativeButton("Tidak", null)
                .show()
        } else {
            AlertDialog.Builder(this)
                .setTitle("Keluar Aplikasi")
                .setMessage("Jika Anda keluar maka akan ter-logout. Apakah Anda yakin ingin keluar?")
                .setPositiveButton("Iya") { _, _ ->
                    performLogout()
                }
                .setNegativeButton("Tidak", null)
                .show()
        }
    }

    private fun performLogout() {
        PengajuanNotificationService.stopMonitoring(this)
        PengajuanLocalStore.clearActiveSession(this)
        Toast.makeText(this, "Anda telah keluar dari akun", Toast.LENGTH_SHORT).show()
        val intent = Intent(this, LoginActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
        }
        startActivity(intent)
        finish()
    }
}
