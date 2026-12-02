package com.example.aplikasi_inventaris_dmk.network

import android.content.Context
import android.net.Uri
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import org.json.JSONObject
import retrofit2.Response
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.util.concurrent.TimeUnit

object ApiClient {
    const val DEFAULT_PRODUCTION_URL = "https://dmkcargo.id/ga/api/"
    const val LEGACY_HOSTING_URL = "https://inventarisdmk.cu.ma/api/"
    const val DEFAULT_HOST_IP = "192.168.1.117"
    const val DEFAULT_APACHE_URL = "http://$DEFAULT_HOST_IP/INVENTARIS-DMK/public/api/"
    const val DEFAULT_ARTISAN_URL = "http://$DEFAULT_HOST_IP:8000/api/"
    const val LOCALHOST_USB_URL = "http://127.0.0.1:8000/api/"
    const val DEFAULT_TUNNEL_URL = "https://category-namespace-floating-obtaining.trycloudflare.com/INVENTARIS-DMK/public/api/"
    const val DEFAULT_BASE_URL = DEFAULT_PRODUCTION_URL

    private const val PREF_NAME = "ApiClientPrefs"
    private const val KEY_BASE_URL = "base_url"
    private const val KEY_CUSTOM_LOCKED = "custom_locked"
    private const val KEY_DEFAULT_URL_VERSION = "default_url_version"
    private const val CURRENT_DEFAULT_URL_VERSION = 5

    @Volatile
    private var currentBaseUrl: String = DEFAULT_BASE_URL

    @Volatile
    private var isCustomSaved: Boolean = false

    @Volatile
    private var cachedUrl: String? = null

    @Volatile
    private var cachedService: ApiService? = null

    private val okHttpClient: OkHttpClient by lazy {
        val logging = HttpLoggingInterceptor().apply {
            level = HttpLoggingInterceptor.Level.BASIC
        }

        OkHttpClient.Builder()
            .addInterceptor { chain ->
                val req = chain.request().newBuilder()
                    .header("Accept", "application/json")
                    .header("ngrok-skip-browser-warning", "true")
                    .header("User-Agent", "Mozilla/5.0 (Linux; Android 14; Mobile; Aplikasi-Inventaris-DMK) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36")
                    .build()
                chain.proceed(req)
            }
            .addInterceptor(logging)
            .connectTimeout(10, TimeUnit.SECONDS)
            .readTimeout(30, TimeUnit.SECONDS)
            .writeTimeout(60, TimeUnit.SECONDS)
            .build()
    }

    fun init(context: Context) {
        val prefs = context.applicationContext.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
        val savedVersion = prefs.getInt(KEY_DEFAULT_URL_VERSION, 1)
        if (savedVersion < CURRENT_DEFAULT_URL_VERSION) {
            currentBaseUrl = DEFAULT_BASE_URL
            isCustomSaved = false
            cachedUrl = null
            cachedService = null
            prefs.edit()
                .putString(KEY_BASE_URL, DEFAULT_BASE_URL)
                .putBoolean(KEY_CUSTOM_LOCKED, false)
                .putInt(KEY_DEFAULT_URL_VERSION, CURRENT_DEFAULT_URL_VERSION)
                .apply()
            return
        }
        val saved = prefs.getString(KEY_BASE_URL, null)
        isCustomSaved = prefs.getBoolean(KEY_CUSTOM_LOCKED, false)
        currentBaseUrl = if (!saved.isNullOrBlank()) normalizeBaseUrl(saved) else DEFAULT_BASE_URL
    }

    val instance: ApiService
        get() {
            val url = currentBaseUrl
            val existing = cachedService
            if (existing != null && cachedUrl == url) {
                return existing
            }
            synchronized(this) {
                val recheck = cachedService
                if (recheck != null && cachedUrl == currentBaseUrl) {
                    return recheck
                }
                val created = buildServiceForUrl(currentBaseUrl)
                cachedUrl = currentBaseUrl
                cachedService = created
                return created
            }
        }

    fun buildServiceForUrl(baseUrl: String): ApiService {
        val normalized = normalizeBaseUrl(baseUrl)
        val retrofit = Retrofit.Builder()
            .baseUrl(normalized)
            .client(okHttpClient)
            .addConverterFactory(GsonConverterFactory.create())
            .build()
        return retrofit.create(ApiService::class.java)
    }

    fun getBaseUrl(context: Context? = null): String {
        if (context != null) {
            init(context)
        }
        return currentBaseUrl
    }

    fun isCustomUrlLocked(context: Context? = null): Boolean {
        if (context != null) {
            init(context)
        }
        return isCustomSaved
    }

    fun setBaseUrl(context: Context, rawUrl: String, markAsCustom: Boolean = true): String {
        val normalized = normalizeBaseUrl(rawUrl)
        currentBaseUrl = normalized
        isCustomSaved = markAsCustom
        cachedUrl = null
        cachedService = null
        context.applicationContext.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
            .edit()
            .putString(KEY_BASE_URL, normalized)
            .putBoolean(KEY_CUSTOM_LOCKED, markAsCustom)
            .putInt(KEY_DEFAULT_URL_VERSION, CURRENT_DEFAULT_URL_VERSION)
            .apply()
        return normalized
    }

    fun getAlternateDefaultUrl(url: String = currentBaseUrl): String? {
        return try {
            val parsed = Uri.parse(url)
            val host = parsed.host ?: return null
            val scheme = parsed.scheme ?: "http"
            if (scheme.equals("https", ignoreCase = true)) {
                return null
            }
            if (url.contains("/INVENTARIS-DMK/public", ignoreCase = true)) {
                "$scheme://$host:8000/api/"
            } else if (parsed.port == 8000 && host != "127.0.0.1" && host != "localhost") {
                "$scheme://$host/INVENTARIS-DMK/public/api/"
            } else {
                null
            }
        } catch (_: Exception) {
            null
        }
    }

    fun getDisplayHost(url: String = currentBaseUrl): String {
        return try {
            val parsed = Uri.parse(url)
            val host = parsed.host ?: return url
            val scheme = parsed.scheme ?: "http"
            val port = parsed.port
            val isApache = url.contains("/INVENTARIS-DMK/public", ignoreCase = true)
            when {
                host.contains("dmkcargo.id", ignoreCase = true) -> "dmkcargo.id/ga (Online)"
                host.contains("inventarisdmk.cu.ma", ignoreCase = true) -> "inventarisdmk.cu.ma (Online)"
                scheme.equals("https", ignoreCase = true) -> "$host (HTTPS)"
                port > 0 && port != 80 && port != 443 -> "$host:$port"
                isApache -> "$host (Apache)"
                else -> host
            }
        } catch (_: Exception) {
            url
        }
    }

    fun extractHostIp(url: String = currentBaseUrl): String {
        return try {
            Uri.parse(url).host?.takeIf { it.isNotBlank() } ?: DEFAULT_HOST_IP
        } catch (_: Exception) {
            DEFAULT_HOST_IP
        }
    }

    fun isIpv4(host: String): Boolean {
        val parts = host.split(".")
        if (parts.size != 4) return false
        return parts.all { it.toIntOrNull() in 0..255 }
    }

    fun normalizeBaseUrl(rawInput: String, preferArtisanPortIfNoPath: Boolean = false): String {
        var cleaned = rawInput.trim()
        if (cleaned.isEmpty()) return DEFAULT_BASE_URL

        if (!cleaned.startsWith("http://", ignoreCase = true) &&
            !cleaned.startsWith("https://", ignoreCase = true)
        ) {
            val hostPart = cleaned.substringBefore("/").substringBefore(":")
            cleaned = if (isIpv4(hostPart)) {
                "http://$cleaned"
            } else {
                "https://$cleaned"
            }
        }

        val uri = try {
            Uri.parse(cleaned)
        } catch (_: Exception) {
            return DEFAULT_BASE_URL
        }

        val scheme = uri.scheme ?: "http"
        val host = uri.host ?: return DEFAULT_BASE_URL
        val port = uri.port
        val rawPath = (uri.path ?: "").trim()

        val authority = if (port > 0) "$host:$port" else host

        val finalPath = when {
            rawPath.isEmpty() || rawPath == "/" -> {
                if (port == 8000) {
                    "/api/"
                } else if (preferArtisanPortIfNoPath && port <= 0) {
                    return "$scheme://$host:8000/api/"
                } else if (host == "127.0.0.1" || host == "localhost") {
                    "/api/"
                } else if (host.contains("dmkcargo.id", ignoreCase = true)) {
                    "/ga/api/"
                } else if (!isIpv4(host)) {
                    "/api/"
                } else {
                    "/INVENTARIS-DMK/public/api/"
                }
            }
            rawPath.equals("/ga", ignoreCase = true) || rawPath.equals("/ga/", ignoreCase = true) -> "/ga/api/"
            rawPath.endsWith("/api", ignoreCase = true) -> "$rawPath/"
            rawPath.endsWith("/api/", ignoreCase = true) -> rawPath
            else -> "${rawPath.trimEnd('/')}/api/"
        }

        val normalizedPath = if (finalPath.startsWith("/")) finalPath else "/$finalPath"
        return "$scheme://$authority$normalizedPath"
    }

    fun parseErrorJson(rawErrorBody: String): JSONObject? {
        if (rawErrorBody.isBlank()) return null
        return try {
            JSONObject(rawErrorBody)
        } catch (_: Exception) {
            null
        }
    }

    fun extractErrorMessage(response: Response<*>, fallback: String): String {
        val raw = try {
            response.errorBody()?.string() ?: ""
        } catch (_: Exception) {
            ""
        }
        val msg = parseErrorJson(raw)?.optString("message", "")?.trim()
        return if (!msg.isNullOrBlank()) msg else fallback
    }
}
