package com.example.aplikasi_inventaris_dmk.network

import android.content.Context
import android.graphics.Color
import android.text.InputType
import android.util.TypedValue
import android.widget.Button
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.RadioButton
import android.widget.RadioGroup
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AlertDialog

object ServerConfigDialog {

    fun show(context: Context, onSaved: () -> Unit) {
        ApiClient.init(context)
        val currentUrl = ApiClient.getBaseUrl(context)
        val currentHost = ApiClient.extractHostIp(currentUrl)

        val dp: (Int) -> Int = { value ->
            TypedValue.applyDimension(
                TypedValue.COMPLEX_UNIT_DIP,
                value.toFloat(),
                context.resources.displayMetrics
            ).toInt()
        }

        val container = LinearLayout(context).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(dp(20), dp(14), dp(20), dp(8))
        }

        val tvHintInfo = TextView(context).apply {
            text = "Aplikasi otomatis mencari server saat pindah Wi-Fi. Anda juga dapat memindai manual atau memasukkan IP Laptop (cek lewat cmd: ipconfig):"
            textSize = 12f
            setTextColor(Color.parseColor("#475569"))
        }
        container.addView(tvHintInfo)

        val tvCurrent = TextView(context).apply {
            text = "URL aktif saat ini:\n$currentUrl"
            textSize = 11f
            setTextColor(Color.parseColor("#64748B"))
            setPadding(0, dp(8), 0, dp(6))
        }

        val tvLabelIp = TextView(context).apply {
            text = "IP Laptop atau URL Lengkap"
            textSize = 12f
            setTextColor(Color.parseColor("#0F172A"))
            setPadding(0, dp(10), 0, dp(4))
        }
        container.addView(tvLabelIp)

        val etInput = EditText(context).apply {
            setText(
                when {
                    currentUrl.contains("127.0.0.1") -> ApiClient.DEFAULT_HOST_IP
                    currentUrl.startsWith("https://", ignoreCase = true) -> "https://$currentHost"
                    else -> currentHost
                }
            )
            hint = "Contoh: ${ApiClient.DEFAULT_HOST_IP} atau https://xxx.trycloudflare.com"
            inputType = InputType.TYPE_CLASS_TEXT or InputType.TYPE_TEXT_VARIATION_URI
            textSize = 14f
            setSingleLine(true)
        }
        container.addView(etInput)

        val tvLabelMode = TextView(context).apply {
            text = "Mode Server"
            textSize = 12f
            setTextColor(Color.parseColor("#0F172A"))
            setPadding(0, dp(10), 0, dp(4))
        }
        container.addView(tvLabelMode)

        val rgMode = RadioGroup(context)

        val rbHosting = RadioButton(context).apply {
            id = android.view.View.generateViewId()
            text = "Hosting Online (dmkcargo.id/ga)"
            textSize = 12.5f
        }
        val rbApache = RadioButton(context).apply {
            id = android.view.View.generateViewId()
            text = "Laragon Apache Wi-Fi (Lokal, Port 80)"
            textSize = 12.5f
        }
        val rbArtisan = RadioButton(context).apply {
            id = android.view.View.generateViewId()
            text = "Artisan Serve Wi-Fi (--host=0.0.0.0:8000)"
            textSize = 12.5f
        }
        val rbUsb = RadioButton(context).apply {
            id = android.view.View.generateViewId()
            text = "Kabel USB / adb reverse (127.0.0.1:8000)"
            textSize = 12.5f
        }

        rgMode.addView(rbHosting)
        rgMode.addView(rbApache)
        rgMode.addView(rbArtisan)
        rgMode.addView(rbUsb)

        when {
            currentUrl.contains("dmkcargo.id") -> rbHosting.isChecked = true
            currentUrl.contains("inventarisdmk.cu.ma") -> rbHosting.isChecked = true
            currentUrl.contains("127.0.0.1") || currentUrl.contains("localhost") -> rbUsb.isChecked = true
            currentUrl.contains(":8000") -> rbArtisan.isChecked = true
            currentUrl.startsWith("https://") -> rbHosting.isChecked = true
            else -> rbApache.isChecked = true
        }

        rbHosting.setOnClickListener {
            etInput.setText("https://dmkcargo.id/ga")
        }
        rbUsb.setOnClickListener {
            etInput.setText(ApiClient.LOCALHOST_USB_URL)
        }
        rbApache.setOnClickListener {
            etInput.setText(ApiClient.DEFAULT_HOST_IP)
        }
        rbArtisan.setOnClickListener {
            etInput.setText(ApiClient.DEFAULT_HOST_IP)
        }

        container.addView(rgMode)

        val btnAutoScan = Button(context).apply {
            text = "Cari Server Otomatis di Wi-Fi (${ServerAutoDiscovery.getActiveWifiSubnetLabel(context)})"
            textSize = 12f
            isAllCaps = false
        }
        val btnParams = LinearLayout.LayoutParams(
            LinearLayout.LayoutParams.MATCH_PARENT,
            LinearLayout.LayoutParams.WRAP_CONTENT
        ).apply {
            topMargin = dp(10)
        }
        container.addView(btnAutoScan, btnParams)
        container.addView(tvCurrent)

        btnAutoScan.setOnClickListener {
            btnAutoScan.isEnabled = false
            btnAutoScan.text = "Memindai Wi-Fi..."
            ServerAutoDiscovery.discoverAsync(
                context = context,
                onStatus = { status ->
                    tvCurrent.text = status
                },
                onFinished = { result ->
                    btnAutoScan.isEnabled = true
                    btnAutoScan.text = "Cari Server Otomatis di Wi-Fi (${result.scannedLabel})"
                    val found = result.foundUrl
                    if (found != null) {
                        val detectedHost = ApiClient.extractHostIp(found)
                        etInput.setText(detectedHost)
                        when {
                            found.contains("127.0.0.1") || found.contains("localhost") -> rbUsb.isChecked = true
                            found.contains(":8000") -> rbArtisan.isChecked = true
                            else -> rbApache.isChecked = true
                        }
                        tvCurrent.text = "Ditemukan server aktif:\n$found"
                        tvCurrent.setTextColor(Color.parseColor("#1B5E20"))
                        Toast.makeText(context, "Server ditemukan: $detectedHost", Toast.LENGTH_SHORT).show()
                    } else {
                        tvCurrent.text = "Server belum ditemukan di ${result.scannedLabel}.\nPastikan server web di laptop aktif & satu Wi-Fi."
                        tvCurrent.setTextColor(Color.parseColor("#C62828"))
                    }
                }
            )
        }

        AlertDialog.Builder(context)
            .setTitle("Pengaturan Server")
            .setView(container)
            .setPositiveButton("Simpan & Hubungkan") { _, _ ->
                val raw = etInput.text.toString().trim()
                val newUrl = when (rgMode.checkedRadioButtonId) {
                    rbHosting.id -> {
                        if (raw.isNotBlank()) {
                            ApiClient.normalizeBaseUrl(raw, preferArtisanPortIfNoPath = false)
                        } else {
                            ApiClient.DEFAULT_PRODUCTION_URL
                        }
                    }
                    rbUsb.id -> ApiClient.LOCALHOST_USB_URL
                    rbArtisan.id -> {
                        if (raw.contains("/")) {
                            ApiClient.normalizeBaseUrl(raw, preferArtisanPortIfNoPath = true)
                        } else {
                            val hostOnly = raw.removePrefix("http://").removePrefix("https://").substringBefore(":").ifBlank { ApiClient.DEFAULT_HOST_IP }
                            "http://$hostOnly:8000/api/"
                        }
                    }
                    else -> {
                        val isHttpsDomain = raw.startsWith("https://", ignoreCase = true) ||
                            !ApiClient.isIpv4(raw.removePrefix("http://").removePrefix("https://").substringBefore("/").substringBefore(":"))
                        if (raw.contains("/") || isHttpsDomain) {
                            val withScheme = if (!raw.startsWith("http://", ignoreCase = true) &&
                                !raw.startsWith("https://", ignoreCase = true) &&
                                isHttpsDomain
                            ) "https://$raw" else raw
                            ApiClient.normalizeBaseUrl(withScheme, preferArtisanPortIfNoPath = false)
                        } else {
                            val hostOnly = raw.removePrefix("http://").removePrefix("https://").substringBefore(":").ifBlank { ApiClient.DEFAULT_HOST_IP }
                            "http://$hostOnly/INVENTARIS-DMK/public/api/"
                        }
                    }
                }
                val saved = ApiClient.setBaseUrl(context, newUrl, markAsCustom = true)
                Toast.makeText(context, "Server diatur ke: $saved", Toast.LENGTH_SHORT).show()
                onSaved()
            }
            .setNeutralButton("Reset Default") { _, _ ->
                val resetUrl = ApiClient.setBaseUrl(context, ApiClient.DEFAULT_BASE_URL, markAsCustom = false)
                Toast.makeText(context, "Reset ke default: $resetUrl", Toast.LENGTH_SHORT).show()
                onSaved()
            }
            .setNegativeButton("Batal", null)
            .show()
    }
}
