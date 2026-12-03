package com.example.aplikasi_inventaris_dmk

import android.app.Activity
import android.app.DownloadManager
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.content.IntentFilter
import android.net.Uri
import android.os.Environment
import android.os.Handler
import android.os.Looper
import android.util.Log
import android.widget.Toast
import androidx.appcompat.app.AlertDialog
import androidx.core.content.ContextCompat
import androidx.core.content.FileProvider
import com.example.aplikasi_inventaris_dmk.notification.NotificationHelper
import okhttp3.CacheControl
import okhttp3.OkHttpClient
import okhttp3.Request
import org.json.JSONObject
import java.io.File
import java.lang.ref.WeakReference
import java.util.concurrent.Executors
import java.util.concurrent.TimeUnit
import java.util.concurrent.atomic.AtomicBoolean

object AppUpdateChecker {

    private const val TAG = "AppUpdateChecker"
    private const val VERSION_JSON_URL = "https://dmkcargo.id/ga/download/version.json"
    private const val APK_FILE_NAME = "Aplikasi-Pengajuan_DMK.apk"
    private const val APK_MIME_TYPE = "application/vnd.android.package-archive"
    private const val PREFS_NAME = "app_update_prefs"
    private const val KEY_LAST_NOTIFIED_VERSION = "last_notified_version_code"
    private const val FOREGROUND_THROTTLE_MS = 15_000L
    private const val BACKGROUND_THROTTLE_MS = 60_000L

    private val executor = Executors.newSingleThreadExecutor()
    private val mainHandler = Handler(Looper.getMainLooper())
    private val isChecking = AtomicBoolean(false)

    @Volatile
    private var dismissedVersionCode: Int = -1

    @Volatile
    private var isDialogShowing: Boolean = false

    @Volatile
    private var lastForegroundCheckAt: Long = 0L

    @Volatile
    private var lastBackgroundCheckAt: Long = 0L

    @Volatile
    private var activeDownloadId: Long = -1L

    private val httpClient: OkHttpClient by lazy {
        OkHttpClient.Builder()
            .connectTimeout(8, TimeUnit.SECONDS)
            .readTimeout(8, TimeUnit.SECONDS)
            .build()
    }

    data class UpdateInfo(
        val versionCode: Int,
        val versionName: String,
        val apkUrl: String,
        val releaseNotes: String,
    )

    /**
     * Memeriksa pembaruan aplikasi secara asynchronous saat layar Login/Dashboard aktif.
     * - Jika ada versi baru, menampilkan notifikasi heads-up (sekali per versi) dan popup AlertDialog.
     * - Jika manualTrigger = true (user menekan teks versi), memberi tahu walau sudah versi terbaru.
     */
    fun checkForUpdate(
        activity: Activity,
        forcePrompt: Boolean = false,
        manualTrigger: Boolean = false
    ) {
        val now = System.currentTimeMillis()
        if (!forcePrompt && !manualTrigger && (now - lastForegroundCheckAt) < FOREGROUND_THROTTLE_MS) {
            return
        }
        if (!isChecking.compareAndSet(false, true)) return

        lastForegroundCheckAt = now
        val activityRef = WeakReference(activity)
        val appContext = activity.applicationContext

        executor.execute {
            try {
                val updateInfo = fetchRemoteUpdateInfo()
                if (updateInfo == null) {
                    if (manualTrigger) {
                        mainHandler.post {
                            Toast.makeText(
                                appContext,
                                "Gagal memeriksa pembaruan. Pastikan internet aktif.",
                                Toast.LENGTH_SHORT
                            ).show()
                        }
                    }
                    return@execute
                }

                if (updateInfo.versionCode > BuildConfig.VERSION_CODE) {
                    notifyIfNewVersion(appContext, updateInfo)
                    val shouldShowDialog = forcePrompt ||
                        manualTrigger ||
                        (updateInfo.versionCode != dismissedVersionCode)
                    if (shouldShowDialog) {
                        mainHandler.post {
                            val targetActivity = activityRef.get()
                            if (targetActivity != null && !targetActivity.isFinishing && !targetActivity.isDestroyed) {
                                showUpdateDialog(targetActivity, updateInfo)
                            }
                        }
                    }
                } else if (manualTrigger) {
                    mainHandler.post {
                        Toast.makeText(
                            appContext,
                            "Aplikasi sudah menggunakan versi terbaru (v${BuildConfig.VERSION_NAME})",
                            Toast.LENGTH_SHORT
                        ).show()
                    }
                }
            } catch (e: Exception) {
                Log.d(TAG, "Pengecekan pembaruan dilewati: ${e.message}")
            } finally {
                isChecking.set(false)
            }
        }
    }

    /**
     * Dipanggil dari layanan latar belakang (PengajuanNotificationService / StatusCheckJobService / StatusPollReceiver)
     * agar notifikasi pop-up seperti WhatsApp langsung muncul meskipun aplikasi tidak sedang dibuka
     * dan TANPA mengharuskan pengguna login terlebih dahulu.
     */
    fun checkForUpdateInBackground(
        context: Context,
        ignoreThrottle: Boolean = false,
        onComplete: (() -> Unit)? = null
    ) {
        val now = System.currentTimeMillis()
        if (!ignoreThrottle && (now - lastBackgroundCheckAt) < BACKGROUND_THROTTLE_MS) {
            onComplete?.invoke()
            return
        }
        if (!isChecking.compareAndSet(false, true)) {
            onComplete?.invoke()
            return
        }

        lastBackgroundCheckAt = now
        val appContext = context.applicationContext

        executor.execute {
            try {
                val updateInfo = fetchRemoteUpdateInfo()
                if (updateInfo != null && updateInfo.versionCode > BuildConfig.VERSION_CODE) {
                    notifyIfNewVersion(appContext, updateInfo)
                }
            } catch (e: Exception) {
                Log.d(TAG, "Pengecekan pembaruan background dilewati: ${e.message}")
            } finally {
                isChecking.set(false)
                onComplete?.invoke()
            }
        }
    }

    private fun fetchRemoteUpdateInfo(): UpdateInfo? {
        val request = Request.Builder()
            .url(VERSION_JSON_URL)
            .cacheControl(CacheControl.FORCE_NETWORK)
            .header("Accept", "application/json")
            .get()
            .build()

        return httpClient.newCall(request).execute().use { response ->
            if (!response.isSuccessful) return@use null
            val body = response.body?.string()?.trim().orEmpty()
            if (body.isEmpty()) return@use null
            parseUpdateInfo(body)
        }
    }

    private fun notifyIfNewVersion(context: Context, info: UpdateInfo) {
        val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
        val lastNotified = prefs.getInt(KEY_LAST_NOTIFIED_VERSION, -1)
        if (info.versionCode > lastNotified) {
            prefs.edit().putInt(KEY_LAST_NOTIFIED_VERSION, info.versionCode).apply()
            NotificationHelper.showAppUpdateNotification(
                context = context,
                versionName = info.versionName,
                releaseNotes = info.releaseNotes
            )
        }
    }

    private fun parseUpdateInfo(jsonText: String): UpdateInfo? {
        return try {
            val json = JSONObject(jsonText)
            val versionCode = json.optInt("versionCode", -1)
            val versionName = json.optString("versionName", "").trim()
            val apkUrl = json.optString("apkUrl", "").trim()
            val releaseNotes = json.optString(
                "releaseNotes",
                "Pembaruan fitur dan perbaikan bug terbaru."
            ).trim()

            if (versionCode <= 0 || versionName.isEmpty() || !apkUrl.startsWith("http")) {
                null
            } else {
                UpdateInfo(
                    versionCode = versionCode,
                    versionName = versionName,
                    apkUrl = apkUrl,
                    releaseNotes = releaseNotes.ifEmpty { "Pembaruan fitur dan perbaikan bug terbaru." }
                )
            }
        } catch (_: Exception) {
            null
        }
    }

    private fun showUpdateDialog(activity: Activity, info: UpdateInfo) {
        if (isDialogShowing) return
        try {
            val message = buildString {
                append("Versi baru v${info.versionName} tersedia ")
                append("(versi terpasang: v${BuildConfig.VERSION_NAME}).\n\n")
                append("Catatan pembaruan:\n")
                append(info.releaseNotes)
            }

            isDialogShowing = true
            AlertDialog.Builder(activity)
                .setTitle("Pembaruan Tersedia")
                .setMessage(message)
                .setCancelable(true)
                .setPositiveButton("Update Sekarang") { _, _ ->
                    downloadAndInstallApk(activity, info)
                }
                .setNegativeButton("Nanti") { _, _ ->
                    dismissedVersionCode = info.versionCode
                }
                .setOnDismissListener {
                    isDialogShowing = false
                }
                .show()
        } catch (e: Exception) {
            isDialogShowing = false
            Log.w(TAG, "Gagal menampilkan dialog pembaruan: ${e.message}")
        }
    }

    private fun downloadAndInstallApk(activity: Activity, info: UpdateInfo) {
        val appContext = activity.applicationContext
        try {
            val downloadManager = appContext.getSystemService(Context.DOWNLOAD_SERVICE) as? DownloadManager
            val downloadDir = appContext.getExternalFilesDir(Environment.DIRECTORY_DOWNLOADS)
            if (downloadManager == null || downloadDir == null) {
                openInBrowserFallback(appContext, info.apkUrl)
                return
            }

            val apkFile = File(downloadDir, APK_FILE_NAME)
            if (apkFile.exists()) {
                apkFile.delete()
            }

            val request = DownloadManager.Request(Uri.parse(info.apkUrl)).apply {
                setTitle("Aplikasi Inventaris DMK v${info.versionName}")
                setDescription("Mengunduh pembaruan aplikasi...")
                setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
                setMimeType(APK_MIME_TYPE)
                setAllowedOverMetered(true)
                setAllowedOverRoaming(true)
                setDestinationInExternalFilesDir(
                    appContext,
                    Environment.DIRECTORY_DOWNLOADS,
                    APK_FILE_NAME
                )
            }

            val downloadId = downloadManager.enqueue(request)
            activeDownloadId = downloadId

            Toast.makeText(
                appContext,
                "Mengunduh pembaruan v${info.versionName}...",
                Toast.LENGTH_SHORT
            ).show()

            val receiver = object : BroadcastReceiver() {
                override fun onReceive(context: Context?, intent: Intent?) {
                    val completedId = intent?.getLongExtra(DownloadManager.EXTRA_DOWNLOAD_ID, -1L) ?: -1L
                    if (completedId != downloadId) return

                    try {
                        appContext.unregisterReceiver(this)
                    } catch (_: Exception) {
                    }

                    if (isDownloadSuccessful(downloadManager, downloadId) && apkFile.exists()) {
                        installApkWithFileProvider(appContext, apkFile, info.apkUrl)
                    } else {
                        Toast.makeText(
                            appContext,
                            "Unduhan gagal. Membuka tautan pembaruan di browser...",
                            Toast.LENGTH_LONG
                        ).show()
                        openInBrowserFallback(appContext, info.apkUrl)
                    }
                }
            }

            ContextCompat.registerReceiver(
                appContext,
                receiver,
                IntentFilter(DownloadManager.ACTION_DOWNLOAD_COMPLETE),
                ContextCompat.RECEIVER_EXPORTED
            )
        } catch (e: Exception) {
            Log.w(TAG, "Gagal mengunduh lewat DownloadManager, fallback ke browser: ${e.message}")
            openInBrowserFallback(appContext, info.apkUrl)
        }
    }

    private fun isDownloadSuccessful(downloadManager: DownloadManager, downloadId: Long): Boolean {
        return try {
            val query = DownloadManager.Query().setFilterById(downloadId)
            downloadManager.query(query)?.use { cursor ->
                if (cursor.moveToFirst()) {
                    val statusIdx = cursor.getColumnIndex(DownloadManager.COLUMN_STATUS)
                    statusIdx >= 0 && cursor.getInt(statusIdx) == DownloadManager.STATUS_SUCCESSFUL
                } else {
                    false
                }
            } ?: false
        } catch (_: Exception) {
            false
        }
    }

    private fun installApkWithFileProvider(context: Context, apkFile: File, fallbackUrl: String) {
        try {
            val apkUri = FileProvider.getUriForFile(
                context,
                "${context.packageName}.fileprovider",
                apkFile
            )
            val installIntent = Intent(Intent.ACTION_VIEW).apply {
                setDataAndType(apkUri, APK_MIME_TYPE)
                addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
            }
            context.startActivity(installIntent)
        } catch (e: Exception) {
            Log.w(TAG, "Gagal membuka installer APK via FileProvider: ${e.message}")
            Toast.makeText(
                context,
                "Tidak dapat membuka installer. Membuka browser...",
                Toast.LENGTH_LONG
            ).show()
            openInBrowserFallback(context, fallbackUrl)
        }
    }

    private fun openInBrowserFallback(context: Context, apkUrl: String) {
        try {
            val browserIntent = Intent(Intent.ACTION_VIEW, Uri.parse(apkUrl)).apply {
                addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
            }
            context.startActivity(browserIntent)
        } catch (e: Exception) {
            Log.e(TAG, "Fallback browser juga gagal: ${e.message}")
        }
    }
}
