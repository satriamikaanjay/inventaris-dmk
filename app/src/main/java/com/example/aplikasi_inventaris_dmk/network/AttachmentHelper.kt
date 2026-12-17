package com.example.aplikasi_inventaris_dmk.network

import android.content.Context
import android.graphics.Bitmap
import android.graphics.BitmapFactory
import android.graphics.Canvas
import android.graphics.Color
import android.graphics.Matrix
import android.media.ExifInterface
import android.net.Uri
import android.provider.OpenableColumns
import android.util.Base64
import android.webkit.MimeTypeMap
import androidx.core.content.FileProvider
import java.io.ByteArrayOutputStream
import java.io.File
import java.io.InputStream
import java.nio.charset.StandardCharsets
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import kotlin.math.max
import kotlin.math.roundToInt

object AttachmentHelper {

    data class PreparedAttachment(
        val uri: Uri,
        val fileName: String,
        val fileSizeStr: String,
        val originalSizeStr: String,
        val mimeType: String,
        val base64Data: String,
        val wasCompressed: Boolean
    )

    private val imageExtensions = setOf(
        "jpg", "jpeg", "png", "webp", "gif", "bmp", "heic", "heif", "avif"
    )

    private val allowedDocExtensions = setOf(
        "pdf", "doc", "docx", "xls", "xlsx"
    )

    private const val MAX_IMAGE_DIMENSION = 1280
    private const val TARGET_MAX_IMAGE_BYTES = 450 * 1024 // ~450 KB (~600 KB Base64 agar cepat & pasti bisa di-upload)
    private const val MAX_RAW_DOC_BYTES = 2 * 1024 * 1024 // Maks 2 MB untuk dokumen non-foto agar tidak timeout

    /**
     * Membuat file sementara di cache aplikasi & mengembalikan content:// URI via FileProvider
     * untuk digunakan langsung oleh ActivityResultContracts.TakePicture().
     */
    fun createCameraPhotoUri(context: Context): Uri {
        val dir = File(context.cacheDir, "camera_uploads").apply {
            if (!exists()) mkdirs()
        }
        // Bersihkan file kamera lama (> 12 jam) agar cache tetap bersih
        runCatching {
            val cutoff = System.currentTimeMillis() - (12L * 60L * 60L * 1000L)
            dir.listFiles()?.forEach { f ->
                if (f.isFile && f.lastModified() < cutoff) f.delete()
            }
        }
        val stamp = SimpleDateFormat("yyyyMMdd_HHmmss", Locale.US).format(Date())
        val photoFile = File(dir, "KAMERA_${stamp}_${System.currentTimeMillis() % 1000}.jpg")
        return FileProvider.getUriForFile(
            context,
            "${context.packageName}.fileprovider",
            photoFile
        )
    }

    private val blockedTokens = listOf(
        "<?php",
        "<?=",
        "<script",
        "<svg",
        "<iframe",
        "<object",
        "<embed",
        "<applet",
        "<meta",
        "<link",
        "<base",
        "<form",
        "__halt_compiler",
        "<%",
        "<?"
    )

    fun prepareAttachment(context: Context, uri: Uri): Result<PreparedAttachment> {
        return try {
            val resolver = context.contentResolver
            val rawMime = resolver.getType(uri)?.trim()?.lowercase(Locale.ROOT) ?: ""
            val (rawDisplayName, rawSizeBytes) = resolveFileMeta(context, uri)
            val originalSizeStr = formatFileSize(rawSizeBytes)

            val rawExt = extractExtension(rawDisplayName, rawMime)
            val looksLikeImage = rawMime.startsWith("image/") ||
                rawExt in imageExtensions ||
                (rawExt.isEmpty() && canDecodeImageBounds(context, uri))

            if (looksLikeImage) {
                prepareCompressedImage(
                    context = context,
                    uri = uri,
                    rawDisplayName = rawDisplayName,
                    originalSizeStr = originalSizeStr
                )
            } else {
                prepareDocument(
                    context = context,
                    uri = uri,
                    rawDisplayName = rawDisplayName,
                    rawMime = rawMime,
                    rawExt = rawExt,
                    rawSizeBytes = rawSizeBytes
                )
            }
        } catch (oom: OutOfMemoryError) {
            Result.failure(Exception("Memori tidak cukup untuk memproses file ini. Silakan pilih foto/file dengan ukuran lebih kecil."))
        } catch (e: Exception) {
            Result.failure(Exception(e.message ?: "Gagal membaca file lampiran."))
        }
    }

    private fun prepareCompressedImage(
        context: Context,
        uri: Uri,
        rawDisplayName: String,
        originalSizeStr: String
    ): Result<PreparedAttachment> {
        val resolver = context.contentResolver

        // 1. Baca ukuran dimensi asli tanpa memuat seluruh piksel ke RAM
        val boundsOpts = BitmapFactory.Options().apply {
            inJustDecodeBounds = true
        }
        resolver.openInputStream(uri)?.use { stream ->
            BitmapFactory.decodeStream(stream, null, boundsOpts)
        }

        if (boundsOpts.outWidth <= 0 || boundsOpts.outHeight <= 0) {
            return Result.failure(
                Exception("Foto tidak dapat dibaca. Pastikan file foto tidak rusak atau gunakan format JPG/PNG.")
            )
        }

        // 2. Baca rotasi EXIF agar foto kamera tidak miring/terbalik
        val exifOrientation = try {
            resolver.openInputStream(uri)?.use { stream ->
                ExifInterface(stream).getAttributeInt(
                    ExifInterface.TAG_ORIENTATION,
                    ExifInterface.ORIENTATION_NORMAL
                )
            } ?: ExifInterface.ORIENTATION_NORMAL
        } catch (_: Exception) {
            ExifInterface.ORIENTATION_NORMAL
        }

        // 3. Hitung inSampleSize hemat memori
        val sampleSize = calculateInSampleSize(
            width = boundsOpts.outWidth,
            height = boundsOpts.outHeight,
            maxDimension = MAX_IMAGE_DIMENSION
        )

        val decodeOpts = BitmapFactory.Options().apply {
            inSampleSize = sampleSize
            inPreferredConfig = Bitmap.Config.ARGB_8888
        }

        val decodedBitmap = resolver.openInputStream(uri)?.use { stream ->
            BitmapFactory.decodeStream(stream, null, decodeOpts)
        } ?: return Result.failure(Exception("Gagal memproses gambar yang dipilih."))

        // 4. Putar sesuai EXIF & kecilkan proporsional maksimal 1280px
        val transformedBitmap = transformAndScaleBitmap(
            source = decodedBitmap,
            exifOrientation = exifOrientation,
            maxDimension = MAX_IMAGE_DIMENSION
        )
        if (transformedBitmap !== decodedBitmap) {
            decodedBitmap.recycle()
        }

        // 5. Jika gambar memiliki transparansi (misal PNG), gambar di atas latar putih agar tidak hitam di JPEG
        var workingBitmap = flattenAlphaOnWhite(transformedBitmap)
        if (workingBitmap !== transformedBitmap) {
            transformedBitmap.recycle()
        }

        // 6. Kompres bertahap (multi-pass kualitas & skala) agar foto kamera resolusi tinggi pasti muat di-upload
        var jpegBytes = ByteArray(0)
        val dimensionPasses = intArrayOf(MAX_IMAGE_DIMENSION, 960, 720, 540)
        val qualitySteps = intArrayOf(82, 72, 62, 52, 42, 34)

        passLoop@ for (passIndex in dimensionPasses.indices) {
            val maxDim = dimensionPasses[passIndex]
            if (passIndex > 0) {
                val longest = max(workingBitmap.width, workingBitmap.height)
                if (longest > maxDim) {
                    val scale = maxDim.toFloat() / longest.toFloat()
                    val newW = (workingBitmap.width * scale).roundToInt().coerceAtLeast(1)
                    val newH = (workingBitmap.height * scale).roundToInt().coerceAtLeast(1)
                    val scaled = Bitmap.createScaledBitmap(workingBitmap, newW, newH, true)
                    if (scaled !== workingBitmap) {
                        workingBitmap.recycle()
                        workingBitmap = scaled
                    }
                }
            }
            for (baseQuality in qualitySteps) {
                jpegBytes = compressToSafeJpeg(workingBitmap, baseQuality)
                if (jpegBytes.size <= TARGET_MAX_IMAGE_BYTES) {
                    break@passLoop
                }
            }
        }
        workingBitmap.recycle()

        if (jpegBytes.isEmpty()) {
            return Result.failure(Exception("Gagal mengompresi foto lampiran."))
        }

        val safeFileName = buildSafeFileName(rawDisplayName, "jpg", fallbackPrefix = "foto_aset")
        val base64 = Base64.encodeToString(jpegBytes, Base64.NO_WRAP)
        val compressedSizeStr = formatFileSize(jpegBytes.size.toLong())
        val effectiveOriginalSizeStr = if (originalSizeStr == "Ukuran tidak diketahui") {
            "${boundsOpts.outWidth}x${boundsOpts.outHeight}px"
        } else {
            originalSizeStr
        }

        return Result.success(
            PreparedAttachment(
                uri = uri,
                fileName = safeFileName,
                fileSizeStr = compressedSizeStr,
                originalSizeStr = effectiveOriginalSizeStr,
                mimeType = "image/jpeg",
                base64Data = base64,
                wasCompressed = true
            )
        )
    }

    private fun compressToSafeJpeg(bitmap: Bitmap, startQuality: Int): ByteArray {
        var q = startQuality.coerceIn(30, 92)
        var lastBytes = ByteArray(0)
        repeat(6) {
            val out = ByteArrayOutputStream()
            bitmap.compress(Bitmap.CompressFormat.JPEG, q, out)
            val candidate = out.toByteArray()
            lastBytes = candidate
            if (!containsAccidentalBlockedBytes(candidate)) {
                return candidate
            }
            q = (q - 1).coerceAtLeast(25)
        }
        return lastBytes
    }

    private fun prepareDocument(
        context: Context,
        uri: Uri,
        rawDisplayName: String,
        rawMime: String,
        rawExt: String,
        rawSizeBytes: Long
    ): Result<PreparedAttachment> {
        val ext = rawExt.lowercase(Locale.ROOT)
        if (ext !in allowedDocExtensions) {
            return Result.failure(
                Exception(
                    "Format file \"${rawDisplayName}\" belum didukung server.\n" +
                        "Gunakan Foto (JPG/PNG/WEBP/HEIC), PDF, Word (DOC/DOCX), atau Excel (XLS/XLSX)."
                )
            )
        }

        if (rawSizeBytes > MAX_RAW_DOC_BYTES) {
            return Result.failure(
                Exception(
                    "Ukuran dokumen terlalu besar (${formatFileSize(rawSizeBytes)}). " +
                        "Maksimal 2 MB untuk dokumen PDF/Office agar pengiriman stabil."
                )
            )
        }

        val stream = context.contentResolver.openInputStream(uri)
            ?: return Result.failure(Exception("Gagal membuka file dokumen yang dipilih."))

        val bytes = stream.use { input ->
            readStreamBounded(input, MAX_RAW_DOC_BYTES)
        } ?: return Result.failure(
            Exception("Ukuran dokumen melebihi batas maksimal 2 MB.")
        )

        if (bytes.isEmpty()) {
            return Result.failure(Exception("File dokumen kosong (0 byte) dan tidak dapat dilampirkan."))
        }

        val safeFileName = buildSafeFileName(rawDisplayName, ext, fallbackPrefix = "dokumen_lampiran")
        val resolvedMime = if (rawMime.isNotBlank() && rawMime != "*/*") {
            rawMime
        } else {
            MimeTypeMap.getSingleton().getMimeTypeFromExtension(ext) ?: "application/octet-stream"
        }

        return Result.success(
            PreparedAttachment(
                uri = uri,
                fileName = safeFileName,
                fileSizeStr = formatFileSize(bytes.size.toLong()),
                originalSizeStr = formatFileSize(bytes.size.toLong()),
                mimeType = resolvedMime,
                base64Data = Base64.encodeToString(bytes, Base64.NO_WRAP),
                wasCompressed = false
            )
        )
    }

    private fun readStreamBounded(input: InputStream, maxBytes: Int): ByteArray? {
        val buffer = ByteArrayOutputStream()
        val chunk = ByteArray(8192)
        var total = 0
        while (true) {
            val read = input.read(chunk)
            if (read <= 0) break
            total += read
            if (total > maxBytes) {
                return null
            }
            buffer.write(chunk, 0, read)
        }
        return buffer.toByteArray()
    }

    private fun canDecodeImageBounds(context: Context, uri: Uri): Boolean {
        return try {
            val opts = BitmapFactory.Options().apply { inJustDecodeBounds = true }
            context.contentResolver.openInputStream(uri)?.use { stream ->
                BitmapFactory.decodeStream(stream, null, opts)
            }
            opts.outWidth > 0 && opts.outHeight > 0
        } catch (_: Exception) {
            false
        }
    }

    private fun calculateInSampleSize(width: Int, height: Int, maxDimension: Int): Int {
        var sampleSize = 1
        val longest = max(width, height)
        if (longest > maxDimension) {
            while ((longest / sampleSize) > maxDimension * 2) {
                sampleSize *= 2
            }
        }
        return sampleSize.coerceAtLeast(1)
    }

    private fun transformAndScaleBitmap(
        source: Bitmap,
        exifOrientation: Int,
        maxDimension: Int
    ): Bitmap {
        val matrix = Matrix()
        when (exifOrientation) {
            ExifInterface.ORIENTATION_ROTATE_90 -> matrix.postRotate(90f)
            ExifInterface.ORIENTATION_ROTATE_180 -> matrix.postRotate(180f)
            ExifInterface.ORIENTATION_ROTATE_270 -> matrix.postRotate(270f)
            ExifInterface.ORIENTATION_FLIP_HORIZONTAL -> matrix.preScale(-1f, 1f)
            ExifInterface.ORIENTATION_FLIP_VERTICAL -> matrix.preScale(1f, -1f)
            ExifInterface.ORIENTATION_TRANSPOSE -> {
                matrix.postRotate(90f)
                matrix.preScale(-1f, 1f)
            }
            ExifInterface.ORIENTATION_TRANSVERSE -> {
                matrix.postRotate(270f)
                matrix.preScale(-1f, 1f)
            }
        }

        val rotatedWidth = if (
            exifOrientation == ExifInterface.ORIENTATION_ROTATE_90 ||
            exifOrientation == ExifInterface.ORIENTATION_ROTATE_270 ||
            exifOrientation == ExifInterface.ORIENTATION_TRANSPOSE ||
            exifOrientation == ExifInterface.ORIENTATION_TRANSVERSE
        ) {
            source.height
        } else {
            source.width
        }

        val rotatedHeight = if (
            exifOrientation == ExifInterface.ORIENTATION_ROTATE_90 ||
            exifOrientation == ExifInterface.ORIENTATION_ROTATE_270 ||
            exifOrientation == ExifInterface.ORIENTATION_TRANSPOSE ||
            exifOrientation == ExifInterface.ORIENTATION_TRANSVERSE
        ) {
            source.width
        } else {
            source.height
        }

        val longest = max(rotatedWidth, rotatedHeight)
        if (longest > maxDimension) {
            val scale = maxDimension.toFloat() / longest.toFloat()
            val targetW = (source.width * scale).roundToInt().coerceAtLeast(1)
            val targetH = (source.height * scale).roundToInt().coerceAtLeast(1)
            val sx = targetW.toFloat() / source.width.toFloat()
            val sy = targetH.toFloat() / source.height.toFloat()
            matrix.preScale(sx, sy)
        }

        return if (matrix.isIdentity) {
            source
        } else {
            try {
                Bitmap.createBitmap(source, 0, 0, source.width, source.height, matrix, true)
            } catch (_: Exception) {
                source
            }
        }
    }

    private fun flattenAlphaOnWhite(bitmap: Bitmap): Bitmap {
        if (!bitmap.hasAlpha() && bitmap.config == Bitmap.Config.ARGB_8888) {
            return bitmap
        }
        return try {
            val output = Bitmap.createBitmap(
                bitmap.width.coerceAtLeast(1),
                bitmap.height.coerceAtLeast(1),
                Bitmap.Config.ARGB_8888
            )
            val canvas = Canvas(output)
            canvas.drawColor(Color.WHITE)
            canvas.drawBitmap(bitmap, 0f, 0f, null)
            output
        } catch (_: Exception) {
            bitmap
        }
    }

    private fun containsAccidentalBlockedBytes(bytes: ByteArray): Boolean {
        val rawLatin1 = String(bytes, StandardCharsets.ISO_8859_1).lowercase(Locale.ROOT)
        if (blockedTokens.any { rawLatin1.contains(it) }) {
            return true
        }
        if (rawLatin1.indexOf('\u0000') >= 0) {
            val stripped = rawLatin1.replace("\u0000", "")
            if (blockedTokens.any { stripped.contains(it) }) {
                return true
            }
        }
        return false
    }

    /**
     * Menghasilkan nama file aman hanya dengan 1 titik sebelum ekstensi
     * agar tidak pernah ditolak oleh filter ekstensi ganda / karakter khusus di server.
     */
    private fun buildSafeFileName(
        rawName: String,
        targetExt: String,
        fallbackPrefix: String
    ): String {
        val cleanExt = targetExt.lowercase(Locale.ROOT).replace(Regex("[^a-z0-9]"), "")
        val basePart = if (rawName.contains('.')) {
            rawName.substringBeforeLast('.')
        } else {
            rawName
        }

        val sanitizedBase = basePart
            .replace(Regex("[^a-zA-Z0-9_-]"), "_")
            .replace(Regex("_+"), "_")
            .trim('_', '-')
            .take(45)

        val finalBase = if (sanitizedBase.length >= 2) {
            "lampiran_${sanitizedBase}"
        } else {
            "${fallbackPrefix}_${System.currentTimeMillis() % 100000}"
        }

        return "$finalBase.$cleanExt"
    }

    private fun extractExtension(displayName: String, mime: String): String {
        val nameExt = if (displayName.contains('.')) {
            displayName.substringAfterLast('.', "").trim().lowercase(Locale.ROOT)
        } else {
            ""
        }
        if (nameExt.isNotBlank() && nameExt.length <= 6 && nameExt.all { it.isLetterOrDigit() }) {
            return nameExt
        }
        return when (mime.lowercase(Locale.ROOT)) {
            "image/jpeg", "image/jpg", "image/pjpeg" -> "jpg"
            "image/png", "image/x-png" -> "png"
            "image/webp" -> "webp"
            "image/gif" -> "gif"
            "image/bmp", "image/x-ms-bmp" -> "bmp"
            "image/heic" -> "heic"
            "image/heif" -> "heif"
            "application/pdf", "application/x-pdf" -> "pdf"
            "application/msword" -> "doc"
            "application/vnd.openxmlformats-officedocument.wordprocessingml.document" -> "docx"
            "application/vnd.ms-excel" -> "xls"
            "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" -> "xlsx"
            else -> MimeTypeMap.getSingleton().getExtensionFromMimeType(mime)?.lowercase(Locale.ROOT) ?: ""
        }
    }

    private fun resolveFileMeta(context: Context, uri: Uri): Pair<String, Long> {
        var displayName = "file_lampiran"
        var sizeBytes = -1L

        try {
            context.contentResolver.query(uri, null, null, null, null)?.use { cursor ->
                if (cursor.moveToFirst()) {
                    val nameIndex = cursor.getColumnIndex(OpenableColumns.DISPLAY_NAME)
                    if (nameIndex >= 0) {
                        val name = cursor.getString(nameIndex)
                        if (!name.isNullOrBlank()) displayName = name
                    }
                    val sizeIndex = cursor.getColumnIndex(OpenableColumns.SIZE)
                    if (sizeIndex >= 0 && !cursor.isNull(sizeIndex)) {
                        sizeBytes = cursor.getLong(sizeIndex)
                    }
                }
            }
        } catch (_: Exception) {
            uri.lastPathSegment?.let { displayName = it }
        }

        return Pair(displayName, sizeBytes)
    }

    fun formatFileSize(sizeBytes: Long): String {
        return when {
            sizeBytes < 0 -> "Ukuran tidak diketahui"
            sizeBytes < 1024 -> "$sizeBytes B"
            sizeBytes < 1024 * 1024 -> String.format(Locale.US, "%.1f KB", sizeBytes / 1024.0)
            else -> String.format(Locale.US, "%.2f MB", sizeBytes / (1024.0 * 1024.0))
        }
    }
}
