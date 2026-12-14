package com.example.aplikasi_inventaris_dmk.network

import android.content.Context
import org.json.JSONArray
import org.json.JSONObject
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale

data class ActiveUserSession(
    val userId: Int,
    val userName: String,
    val userEmail: String,
    val userRole: String,
    val isLoggedIn: Boolean,
    val rememberMe: Boolean = false,
    val cabangId: Int? = null,
    val cabangName: String? = null
)

object PengajuanLocalStore {
    private const val PREF_NAME = "PengajuanLocalPrefs"
    private const val KEY_ITEMS = "local_pengajuan_items"
    private const val KEY_NOTIFIED_STATUS = "notified_status_map"
    private const val KEY_SESSION_USER_ID = "session_user_id"
    private const val KEY_SESSION_USER_NAME = "session_user_name"
    private const val KEY_SESSION_USER_EMAIL = "session_user_email"
    private const val KEY_SESSION_USER_ROLE = "session_user_role"
    private const val KEY_SESSION_CABANG_ID = "session_cabang_id"
    private const val KEY_SESSION_CABANG_NAME = "session_cabang_name"
    private const val KEY_SESSION_LOGGED_IN = "session_logged_in"
    private const val KEY_SESSION_REMEMBER_ME = "session_remember_me"

    fun saveActiveSession(
        context: Context,
        userId: Int,
        userName: String,
        userEmail: String,
        userRole: String,
        rememberMe: Boolean? = null,
        cabangId: Int? = null,
        cabangName: String? = null
    ) {
        val prefs = context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
        val prevUserId = prefs.getInt(KEY_SESSION_USER_ID, -1)
        val prevUserName = prefs.getString(KEY_SESSION_USER_NAME, "") ?: ""
        val isDifferentAccount = (prevUserId != -1 && prevUserId != userId) ||
                (prevUserName.isNotBlank() && !prevUserName.trim().equals(userName.trim(), ignoreCase = true))

        val resolvedRememberMe = when {
            rememberMe != null -> rememberMe
            isDifferentAccount -> false
            else -> prefs.getBoolean(KEY_SESSION_REMEMBER_ME, false)
        }

        val editor = prefs.edit()
            .putInt(KEY_SESSION_USER_ID, userId)
            .putString(KEY_SESSION_USER_NAME, userName)
            .putString(KEY_SESSION_USER_EMAIL, userEmail)
            .putString(KEY_SESSION_USER_ROLE, userRole)
            .putBoolean(KEY_SESSION_LOGGED_IN, true)
            .putBoolean(KEY_SESSION_REMEMBER_ME, resolvedRememberMe)

        if (cabangId != null && cabangId > 0) {
            editor.putInt(KEY_SESSION_CABANG_ID, cabangId)
        } else if (isDifferentAccount) {
            editor.remove(KEY_SESSION_CABANG_ID)
        }

        if (!cabangName.isNullOrBlank()) {
            editor.putString(KEY_SESSION_CABANG_NAME, cabangName.trim())
        } else if (isDifferentAccount) {
            editor.remove(KEY_SESSION_CABANG_NAME)
        }

        if (isDifferentAccount) {
            editor.remove(KEY_ITEMS)
            editor.remove(KEY_NOTIFIED_STATUS)
        }
        editor.apply()
    }

    fun isRememberMeEnabled(context: Context): Boolean {
        val prefs = context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
        return prefs.getBoolean(KEY_SESSION_LOGGED_IN, false) &&
                prefs.getBoolean(KEY_SESSION_REMEMBER_ME, false)
    }

    fun getActiveSession(context: Context): ActiveUserSession? {
        val prefs = context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
        if (!prefs.getBoolean(KEY_SESSION_LOGGED_IN, false)) return null
        return ActiveUserSession(
            userId = prefs.getInt(KEY_SESSION_USER_ID, 0),
            userName = prefs.getString(KEY_SESSION_USER_NAME, "Pengguna") ?: "Pengguna",
            userEmail = prefs.getString(KEY_SESSION_USER_EMAIL, "") ?: "",
            userRole = prefs.getString(KEY_SESSION_USER_ROLE, "") ?: "",
            isLoggedIn = true,
            rememberMe = prefs.getBoolean(KEY_SESSION_REMEMBER_ME, false),
            cabangId = prefs.getInt(KEY_SESSION_CABANG_ID, 0).takeIf { it > 0 },
            cabangName = prefs.getString(KEY_SESSION_CABANG_NAME, "")?.takeIf { it.isNotBlank() }
        )
    }

    fun clearActiveSession(context: Context) {
        val prefs = context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
        prefs.edit()
            .putBoolean(KEY_SESSION_LOGGED_IN, false)
            .putBoolean(KEY_SESSION_REMEMBER_ME, false)
            .remove(KEY_SESSION_USER_ID)
            .remove(KEY_SESSION_USER_NAME)
            .remove(KEY_SESSION_USER_EMAIL)
            .remove(KEY_SESSION_USER_ROLE)
            .remove(KEY_SESSION_CABANG_ID)
            .remove(KEY_SESSION_CABANG_NAME)
            .remove(KEY_ITEMS)
            .remove(KEY_NOTIFIED_STATUS)
            .apply()
    }

    fun saveSubmission(
        context: Context,
        serverItem: PengajuanItem? = null,
        userId: Int?,
        userName: String,
        dataStokId: Int? = null,
        kodeAset: String,
        namaAset: String,
        kategori: String?,
        unitJumlah: Int? = null,
        satuan: String? = null,
        nilaiEstimasi: Double? = null,
        lokasi: String?,
        cabangAsal: String? = null,
        ruanganAsal: String? = null,
        cabangTujuan: String? = null,
        ruanganTujuan: String? = null,
        jenisPengajuan: String,
        keterangan: String?,
        fileName: String?,
        localFileUri: String? = null
    ): PengajuanItem {
        val prefs = context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
        val rawJson = prefs.getString(KEY_ITEMS, "[]") ?: "[]"
        val arr = try {
            JSONArray(rawJson)
        } catch (_: Exception) {
            JSONArray()
        }

        val today = serverItem?.tanggalPengajuan
            ?: SimpleDateFormat("yyyy-MM-dd", Locale.getDefault()).format(Date())
        val newId = serverItem?.id ?: (System.currentTimeMillis() % 1000000).toInt()
        val nomorAjuan = serverItem?.nomorPengajuan ?: "AJU-$newId"
        val statusVal = serverItem?.status ?: "Menunggu"

        val cleanKet = keterangan?.trim()?.ifBlank { "-" } ?: "-"
        val resolvedQty = unitJumlah ?: serverItem?.unitJumlah ?: 1
        val resolvedSatuan = satuan ?: serverItem?.satuan ?: "-"
        val resolvedStokId = dataStokId ?: serverItem?.dataStokId
        val resolvedHarga = nilaiEstimasi ?: serverItem?.nilaiEstimasi ?: 0.0

        val obj = JSONObject().apply {
            put("id", newId)
            put("nomor_pengajuan", nomorAjuan)
            put("user_id", userId ?: 0)
            if (resolvedStokId != null && resolvedStokId > 0) {
                put("data_stok_id", resolvedStokId)
            }
            put("nama_user", userName)
            put("kode_aset", kodeAset)
            put("nama_aset", namaAset)
            put("kategori", kategori ?: "-")
            put("unit_jumlah", resolvedQty)
            put("satuan", resolvedSatuan)
            put("nilai_estimasi", resolvedHarga)
            put("lokasi", lokasi ?: "-")
            put("cabang_asal", cabangAsal ?: "-")
            put("ruangan_asal", ruanganAsal ?: "-")
            put("cabang_tujuan", cabangTujuan ?: cabangAsal ?: "-")
            put("ruangan_tujuan", ruanganTujuan ?: "-")
            put("jenis_pengajuan", jenisPengajuan)
            put("keterangan", cleanKet)
            put("lampiran_nama", fileName ?: serverItem?.lampiranNama ?: "")
            put("lampiran_url", serverItem?.lampiranUrl ?: localFileUri ?: "")
            put("status", statusVal)
            put("keputusan_aset", serverItem?.keputusanAset ?: "")
            put("tanggal_pengajuan", today)
        }

        val newArr = JSONArray()
        newArr.put(obj)
        for (i in 0 until arr.length()) {
            val existing = arr.optJSONObject(i) ?: continue
            if (existing.optInt("id") != newId) {
                newArr.put(existing)
            }
        }

        prefs.edit().putString(KEY_ITEMS, newArr.toString()).apply()

        // Catat status awal ("Menunggu") agar saat Admin ACC / Tolak langsung terdeteksi perubahan statusnya
        val rawMap = prefs.getString(KEY_NOTIFIED_STATUS, "{}") ?: "{}"
        val mapObj = try {
            JSONObject(rawMap)
        } catch (_: Exception) {
            JSONObject()
        }
        mapObj.put(nomorAjuan, statusVal)
        prefs.edit().putString(KEY_NOTIFIED_STATUS, mapObj.toString()).apply()

        return PengajuanItem(
            id = newId,
            nomorPengajuan = nomorAjuan,
            userId = userId,
            dataStokId = resolvedStokId,
            namaUser = userName,
            kodeAset = kodeAset,
            namaAset = namaAset,
            kategori = kategori,
            unitJumlah = resolvedQty,
            satuan = resolvedSatuan,
            nilaiEstimasi = resolvedHarga,
            lokasi = lokasi,
            cabangAsal = cabangAsal,
            ruanganAsal = ruanganAsal,
            cabangTujuan = cabangTujuan ?: cabangAsal,
            ruanganTujuan = ruanganTujuan,
            jenisPengajuan = jenisPengajuan,
            keterangan = cleanKet,
            lampiran = serverItem?.lampiran,
            lampiranNama = fileName ?: serverItem?.lampiranNama,
            lampiranUrl = serverItem?.lampiranUrl ?: localFileUri,
            status = statusVal,
            keputusanAset = serverItem?.keputusanAset,
            alasanPenolakan = null,
            tanggalPengajuan = today,
            tanggalRespon = null,
            responOleh = null
        )
    }

    fun getSubmissionsForUser(context: Context, userId: Int?, userName: String): List<PengajuanItem> {
        val prefs = context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
        val rawJson = prefs.getString(KEY_ITEMS, "[]") ?: "[]"
        val arr = try {
            JSONArray(rawJson)
        } catch (_: Exception) {
            return emptyList()
        }

        val cleanTargetName = userName.trim()
        val result = mutableListOf<PengajuanItem>()
        for (i in 0 until arr.length()) {
            val o = arr.optJSONObject(i) ?: continue
            val itemUserId = o.optInt("user_id", 0)
            val itemUserName = o.optString("nama_user", "").trim()

            val matchUser = when {
                userId != null && userId > 0 -> {
                    if (itemUserId > 0) {
                        itemUserId == userId
                    } else {
                        cleanTargetName.isNotEmpty() && itemUserName.equals(cleanTargetName, ignoreCase = true)
                    }
                }
                cleanTargetName.isNotEmpty() -> {
                    itemUserName.equals(cleanTargetName, ignoreCase = true)
                }
                else -> false
            }

            if (matchUser) {
                result.add(
                    PengajuanItem(
                        id = o.optInt("id", i + 1),
                        nomorPengajuan = o.optString("nomor_pengajuan", "").takeIf { it.isNotBlank() },
                        userId = itemUserId,
                        dataStokId = o.optInt("data_stok_id", 0).takeIf { it > 0 },
                        namaUser = itemUserName,
                        kodeAset = o.optString("kode_aset", "-"),
                        namaAset = o.optString("nama_aset", "-"),
                        kategori = o.optString("kategori", "-"),
                        unitJumlah = o.optInt("unit_jumlah", 1).takeIf { it > 0 } ?: 1,
                        satuan = o.optString("satuan", "-"),
                        nilaiEstimasi = o.optDouble("nilai_estimasi", 0.0).takeIf { !it.isNaN() && it > 0.0 },
                        lokasi = o.optString("lokasi", "-"),
                        cabangAsal = o.optString("cabang_asal", "-"),
                        ruanganAsal = o.optString("ruangan_asal", "-"),
                        cabangTujuan = o.optString("cabang_tujuan", "-"),
                        ruanganTujuan = o.optString("ruangan_tujuan", "-"),
                        jenisPengajuan = o.optString("jenis_pengajuan", "-"),
                        keterangan = o.optString("keterangan", "-"),
                        lampiran = o.optString("lampiran", "").takeIf { it.isNotBlank() },
                        lampiranNama = o.optString("lampiran_nama", "").takeIf { it.isNotBlank() },
                        lampiranUrl = o.optString("lampiran_url", "").takeIf { it.isNotBlank() },
                        status = o.optString("status", "Menunggu"),
                        keputusanAset = o.optString("keputusan_aset", "").takeIf { it.isNotBlank() },
                        alasanPenolakan = o.optString("alasan_penolakan", "").takeIf { it.isNotBlank() },
                        tanggalPengajuan = o.optString("tanggal_pengajuan", "-"),
                        tanggalRespon = o.optString("tanggal_respon", "").takeIf { it.isNotBlank() },
                        responOleh = o.optString("respon_oleh", "").takeIf { it.isNotBlank() }
                    )
                )
            }
        }
        return result
    }

    /**
     * Menyinkronkan cache lokal dengan data resmi dari server database.
     * Data dari server adalah sumber kebenaran utama (jika dihapus dari database/phpMyAdmin,
     * maka cache lokal user ini juga otomatis ikut terhapus agar selalu sinkron).
     */
    fun mergeWithServer(
        context: Context,
        userId: Int?,
        userName: String,
        serverItems: List<PengajuanItem>
    ): List<PengajuanItem> {
        val prefs = context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
        val updatedArr = JSONArray()

        // Simpan seluruh data resmi terbaru dari server
        for (item in serverItems) {
            val obj = JSONObject().apply {
                put("id", item.id)
                put("nomor_pengajuan", item.nomorPengajuan ?: "AJU-${item.id}")
                put("user_id", item.userId ?: userId ?: 0)
                if (item.dataStokId != null && item.dataStokId > 0) {
                    put("data_stok_id", item.dataStokId)
                }
                put("nama_user", item.namaUser ?: userName)
                put("kode_aset", item.kodeAset ?: "-")
                put("nama_aset", item.namaAset ?: "-")
                put("kategori", item.kategori ?: "-")
                put("unit_jumlah", item.unitJumlah ?: 1)
                put("satuan", item.satuan ?: "-")
                put("nilai_estimasi", item.nilaiEstimasi ?: 0.0)
                put("lokasi", item.lokasi ?: "-")
                put("cabang_asal", item.cabangAsal ?: "-")
                put("ruangan_asal", item.ruanganAsal ?: "-")
                put("cabang_tujuan", item.cabangTujuan ?: "-")
                put("ruangan_tujuan", item.ruanganTujuan ?: "-")
                put("jenis_pengajuan", item.jenisPengajuan ?: "-")
                put("keterangan", item.keterangan ?: "-")
                put("lampiran", item.lampiran ?: "")
                put("lampiran_nama", item.lampiranNama ?: "")
                put("lampiran_url", item.lampiranUrl ?: "")
                put("status", item.status ?: "Menunggu")
                put("keputusan_aset", item.keputusanAset ?: "")
                put("alasan_penolakan", item.alasanPenolakan ?: "")
                put("tanggal_pengajuan", item.tanggalPengajuan ?: "-")
                put("tanggal_respon", item.tanggalRespon ?: "")
                put("respon_oleh", item.responOleh ?: "")
            }
            updatedArr.put(obj)
        }

        prefs.edit().putString(KEY_ITEMS, updatedArr.toString()).apply()
        return serverItems
    }

    /**
     * Mengecek apakah ada pengajuan yang statusnya baru berubah (misal dari Menunggu -> Disetujui / Ditolak)
     * untuk ditampilkan sebagai notifikasi di panel notifikasi Android & pop-up ke user.
     */
    @Synchronized
    fun detectStatusUpdates(context: Context, items: List<PengajuanItem>): List<PengajuanItem> {
        val prefs = context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
        val rawMap = prefs.getString(KEY_NOTIFIED_STATUS, "{}") ?: "{}"
        val mapObj = try {
            JSONObject(rawMap)
        } catch (_: Exception) {
            JSONObject()
        }

        val newlyUpdated = mutableListOf<PengajuanItem>()
        for (item in items) {
            val key = item.nomorPengajuan ?: "id_${item.id}"
            val currentStatus = (item.status ?: "Menunggu").trim()
            val prevStatus = mapObj.optString(key, "")

            if (prevStatus.isNotEmpty() && !prevStatus.equals(currentStatus, ignoreCase = true)) {
                newlyUpdated.add(item)
            }
            mapObj.put(key, currentStatus)
        }

        prefs.edit().putString(KEY_NOTIFIED_STATUS, mapObj.toString()).apply()
        return newlyUpdated
    }
}
